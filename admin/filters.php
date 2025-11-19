<?php
define('ROOT_PATH', dirname(dirname(__FILE__)));
require_once ROOT_PATH . '/includes/config.php';
require_once ROOT_PATH . '/includes/database.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/mailer.php';
require_once ROOT_PATH . '/receipt_generator.php';

// Redirect if not admin
if (!is_admin()) {
    redirect('../login.php');
}
require_verification();

// Process manual validation if form submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $receipt_id = $_POST['receipt_id'];
    $action = $_POST['action'];
    $admin_notes = $_POST['admin_notes'] ?? '';
    
    if ($action === 'valid' || $action === 'invalid') {
        $status = $action;
        $processed_by = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("UPDATE receipts SET status = ?, processed_by = ?, processed_at = NOW(), admin_notes = ? WHERE id = ?");
        $stmt->bind_param("sisi", $status, $processed_by, $admin_notes, $receipt_id);
        
        if ($stmt->execute()) {
            // Get receipt details for logging
            $receipt_stmt = $conn->prepare("SELECT r.*, u.name as student_name FROM receipts r JOIN users u ON r.user_id = u.id WHERE r.id = ?");
            $receipt_stmt->bind_param("i", $receipt_id);
            $receipt_stmt->execute();
            $receipt_details = $receipt_stmt->get_result()->fetch_assoc();
            
            // Log code usage for receipt validation
            $current_code_id = get_current_verification_code_id();
            if ($current_code_id && $receipt_details) {
                $action_type = $status === 'valid' ? 'receipt_validation' : 'receipt_rejection';
                $description = $status === 'valid' 
                    ? "Validated receipt #{$receipt_id} for student: {$receipt_details['student_name']} (Amount: ₦{$receipt_details['amount']})"
                    : "Rejected receipt #{$receipt_id} for student: {$receipt_details['student_name']} - Reason: {$admin_notes}";
                
                log_code_usage(
                    $current_code_id,
                    $_SESSION['user_id'],
                    $action_type,
                    $receipt_id,
                    'receipt',
                    $description
                );
            }
            
            // Generate PDF receipt if marked as valid
            if ($status === 'valid') {
                generateOfficialReceipt($receipt_id);
            }
            
            $_SESSION['success_message'] = "Receipt marked as " . $status . " successfully!";
        } else {
            $_SESSION['error_message'] = "Error updating receipt: " . $conn->error;
        }
        
        header("Location: filters.php?" . $_SERVER['QUERY_STRING']);
        exit();
    }
}

// Initialize filter variables
$department = $_GET['department'] ?? '';
$level = $_GET['level'] ?? '';
$status = $_GET['status'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$matric_number = $_GET['matric_number'] ?? '';
$name = $_GET['name'] ?? '';
$receipt_type = $_GET['receipt_type'] ?? '';
$payment_method = $_GET['payment_method'] ?? '';

// Build filter query
$where_conditions = [];
$params = [];
$types = '';

if (!empty($department)) {
    $where_conditions[] = "u.department LIKE ?";
    $params[] = "%$department%";
    $types .= 's';
}

if (!empty($level)) {
    $where_conditions[] = "u.level = ?";
    $params[] = $level;
    $types .= 's';
}

if (!empty($status)) {
    $where_conditions[] = "r.status = ?";
    $params[] = $status;
    $types .= 's';
}

if (!empty($start_date)) {
    $where_conditions[] = "r.submitted_at >= ?";
    $params[] = $start_date;
    $types .= 's';
}

if (!empty($end_date)) {
    $where_conditions[] = "r.submitted_at <= ?";
    $params[] = $end_date . ' 23:59:59';
    $types .= 's';
}

if (!empty($matric_number)) {
    $where_conditions[] = "u.matric_number LIKE ?";
    $params[] = "%$matric_number%";
    $types .= 's';
}

if (!empty($name)) {
    $where_conditions[] = "u.name LIKE ?";
    $params[] = "%$name%";
    $types .= 's';
}

if (!empty($receipt_type)) {
    $where_conditions[] = "r.receipt_type_id = ?";
    $params[] = $receipt_type;
    $types .= 'i';
}

if (!empty($payment_method)) {
    $where_conditions[] = "r.payment_method = ?";
    $params[] = $payment_method;
    $types .= 's';
}

// Get filtered receipts
$query = "SELECT r.*, u.name as student_name, u.matric_number, u.department, u.level, rt.name as receipt_type 
          FROM receipts r 
          JOIN users u ON r.user_id = u.id 
          JOIN receipt_types rt ON r.receipt_type_id = rt.id";
          
if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}

$query .= " ORDER BY r.submitted_at DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$filtered_receipts = $stmt->get_result();

// Get unique departments and levels for filter options
$dept_stmt = $conn->prepare("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != '' ORDER BY department");
$dept_stmt->execute();
$departments = $dept_stmt->get_result();

$level_stmt = $conn->prepare("SELECT DISTINCT level FROM users WHERE level IS NOT NULL AND level != '' ORDER BY level");
$level_stmt->execute();
$levels = $level_stmt->get_result();

// Get receipt types for filter
$receipt_types_stmt = $conn->prepare("SELECT id, name FROM receipt_types ORDER BY name");
$receipt_types_stmt->execute();
$receipt_types = $receipt_types_stmt->get_result();

// Get current verification code info
$current_verification_code = $_SESSION['verification_code'] ?? null;
$verification_info = null;
if ($current_verification_code) {
    $vc_stmt = $conn->prepare("SELECT vc.*, u.name as created_by_name FROM verification_codes vc JOIN users u ON vc.created_by = u.id WHERE vc.code = ?");
    $vc_stmt->bind_param("s", $current_verification_code);
    $vc_stmt->execute();
    $verification_info = $vc_stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Filter Receipts - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --primary-light: #4895ef;
            --secondary: #f72585;
            --success: #4cc9f0;
            --warning: #f9c74f;
            --danger: #f94144;
            --info: #7209b7;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --glass-bg: rgba(255, 255, 255, 0.95);
            --glass-border: rgba(255, 255, 255, 0.2);
            --glass-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: var(--dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles */
        header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--glass-border);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #fff, #e3f2fd);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .logo i {
            margin-right: 10px;
        }
        
        nav ul {
            display: flex;
            list-style: none;
            gap: 10px;
        }
        
        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 10px 20px;
            border-radius: 25px;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        nav ul li a:hover,
        nav ul li a.active {
            background: rgba(255,255,255,0.2);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        /* Main Content */
        main {
            padding: 2rem 0;
            flex: 1;
        }
        
        .page-title {
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
            color: white;
            position: relative;
            padding-bottom: 10px;
            text-align: center;
        }
        
        .page-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--secondary);
            border-radius: 2px;
        }
        
        /* Card Styles */
        .card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            box-shadow: var(--glass-shadow);
            padding: 2rem;
            margin-bottom: 2rem;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(0,0,0,0.1);
        }
        
        .card-title {
            font-size: 1.5rem;
            color: var(--primary);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Filter Form */
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }
        
        .filter-actions {
            grid-column: 1 / -1;
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 1rem;
        }
        
        /* Button Styles */
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success), #2a9d8f);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger), #d00000);
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #f3722c);
            color: white;
        }
        
        .btn-info {
            background: linear-gradient(135deg, var(--info), var(--primary));
            color: white;
        }
        
        .btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
        }
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        th {
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.85rem;
        }
        
        tr:hover {
            background-color: #f8f9fa;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .copy-btn {
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 4px 8px;
            font-size: 0.75rem;
            cursor: pointer;
            margin-left: 5px;
            transition: all 0.3s ease;
        }
        
        .copy-btn:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }
        
        /* Badge Styles */
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-success {
            background: rgba(76, 201, 240, 0.15);
            color: var(--success);
            border: 1px solid rgba(76, 201, 240, 0.3);
        }
        
        .badge-warning {
            background: rgba(249, 199, 79, 0.15);
            color: var(--warning);
            border: 1px solid rgba(249, 199, 79, 0.3);
        }
        
        .badge-danger {
            background: rgba(249, 65, 68, 0.15);
            color: var(--danger);
            border: 1px solid rgba(249, 65, 68, 0.3);
        }
        
        .badge-info {
            background: rgba(67, 97, 238, 0.15);
            color: var(--primary);
            border: 1px solid rgba(67, 97, 238, 0.3);
        }
        
        /* Validation Form */
        .validation-form {
            margin-top: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            border: 1px dashed #dee2e6;
            display: none;
        }
        
        .validation-form textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            resize: vertical;
            min-height: 80px;
            font-family: inherit;
            margin-bottom: 10px;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 2rem;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: var(--glass-shadow);
            animation: modalSlideIn 0.3s ease;
        }
        
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .receipt-preview {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* Footer */
        footer {
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 2rem 0;
            text-align: center;
            margin-top: auto;
        }
        
        /* Popup Notification */
        .popup-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 20px 25px;
            border-radius: 15px;
            z-index: 10000;
            font-weight: 500;
            box-shadow: 0 8px 32px rgba(0,0,0,0.15);
            max-width: 400px;
            animation: slideInRight 0.5s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
        }
        
        .popup-success {
            background: linear-gradient(135deg, #4CAF50, #45a049);
        }
        
        .popup-warning {
            background: linear-gradient(135deg, #ff9800, #f57c00);
        }
        
        .popup-error {
            background: linear-gradient(135deg, #f44336, #d32f2f);
        }
        
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            th, td {
                padding: 0.75rem 0.5rem;
                font-size: 0.8rem;
            }
            
            .card {
                padding: 1.5rem;
            }
        }
        
        @media (max-width: 480px) {
            .filter-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo">
                <i class="fas fa-receipt"></i> Online Bursary System
            </div>
            <nav>
                <ul>
                    <li><a href="index.php">Admin Panel</a></li>
                    <li><a href="receipt_confirmation.php">Payment Monitoring</a></li>
                    <li><a href="submissions.php">All Submissions</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                    <?php if (has_verification_session()): ?>
                        <li><span style="color: green;">
                            <i class="fas fa-shield-alt"></i> Verified
                        </span></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1 class="page-title">Filter Receipts</h1>
        
        <!-- Verification Code Info -->
        <?php if ($verification_info): ?>
        <div class="card" style="margin-bottom: 2rem; background: linear-gradient(135deg, #e3f2fd, #f3e5f5);">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-key"></i>
                    Active Verification Session
                </h2>
            </div>
            <div style="padding: 1rem 2rem;">
                <p><strong>Verification Code:</strong> <?php echo $verification_info['code']; ?></p>
                <p><strong>Generated by:</strong> <?php echo $verification_info['created_by_name']; ?></p>
                <p><strong>Expires:</strong> <?php echo date('M j, Y g:i A', strtotime($verification_info['expires_at'])); ?></p>
                <p><strong>Receipts verified with this code:</strong> 
                    <?php 
                    $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM receipts WHERE verification_code_used = ? AND processed_by = ?");
                    $count_stmt->bind_param("si", $current_verification_code, $_SESSION['user_id']);
                    $count_stmt->execute();
                    $count_result = $count_stmt->get_result()->fetch_assoc();
                    echo $count_result['count'];
                    ?>
                </p>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-filter"></i>
                    Filter Options
                </h2>
            </div>
            
            <form method="GET" action="" class="filter-form">
                <!-- Filter form fields remain the same -->
                <div class="form-group">
                    <label for="department">Department</label>
                    <select id="department" name="department">
                        <option value="">All Departments</option>
                        <?php while ($dept = $departments->fetch_assoc()): ?>
                            <option value="<?php echo $dept['department']; ?>" <?php echo $department == $dept['department'] ? 'selected' : ''; ?>>
                                <?php echo $dept['department']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="level">Level</label>
                    <select id="level" name="level">
                        <option value="">All Levels</option>
                        <?php while ($lvl = $levels->fetch_assoc()): ?>
                            <option value="<?php echo $lvl['level']; ?>" <?php echo $level == $lvl['level'] ? 'selected' : ''; ?>>
                                <?php echo $lvl['level']; ?> Level
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="receipt_type">Receipt Type</label>
                    <select id="receipt_type" name="receipt_type">
                        <option value="">All Receipt Types</option>
                        <?php while ($type = $receipt_types->fetch_assoc()): ?>
                            <option value="<?php echo $type['id']; ?>" <?php echo $receipt_type == $type['id'] ? 'selected' : ''; ?>>
                                <?php echo $type['name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method">
                        <option value="">All Methods</option>
                        <option value="manual" <?php echo $payment_method == 'manual' ? 'selected' : ''; ?>>Manual Upload</option>
                        <option value="paystack" <?php echo $payment_method == 'paystack' ? 'selected' : ''; ?>>Paystack Auto</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="processing" <?php echo $status == 'processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="valid" <?php echo $status == 'valid' ? 'selected' : ''; ?>>Valid</option>
                        <option value="invalid" <?php echo $status == 'invalid' ? 'selected' : ''; ?>>Invalid</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                
                <div class="form-group">
                    <label for="end_date">End Date</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                
                <div class="form-group">
                    <label for="matric_number">Matric Number</label>
                    <input type="text" id="matric_number" name="matric_number" value="<?php echo $matric_number; ?>" placeholder="Enter matric number">
                </div>
                
                <div class="form-group">
                    <label for="name">Student Name</label>
                    <input type="text" id="name" name="name" value="<?php echo $name; ?>" placeholder="Enter student name">
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Apply Filters
                    </button>
                    <a href="filters.php" class="btn btn-danger">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </div>
            </form>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-list"></i>
                    Filter Results
                </h2>
                <span class="badge badge-info"><?php echo $filtered_receipts->num_rows; ?> Records</span>
            </div>
            
            <?php if ($filtered_receipts->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Matric No.</th>
                                <th>Department</th>
                                <th>Level</th>
                                <th>Receipt Type</th>
                                <th>Payment Method</th>
                                <th>Paystack Ref</th>
                                <th>Amount</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th>Actions</th>
                                <th>Official Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($receipt = $filtered_receipts->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $receipt['student_name']; ?></strong>
                                        <button class="copy-btn" onclick="copyToClipboard('<?php echo $receipt['student_name']; ?>')" title="Copy name">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </td>
                                    <td>
                                        <?php echo $receipt['matric_number']; ?>
                                        <button class="copy-btn" onclick="copyToClipboard('<?php echo $receipt['matric_number']; ?>')" title="Copy matric">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </td>
                                    <td><?php echo $receipt['department']; ?></td>
                                    <td><?php echo $receipt['level']; ?> Level</td>
                                    <td><?php echo $receipt['receipt_type']; ?></td>
                                    <td>
                                        <?php if ($receipt['payment_method'] == 'paystack'): ?>
                                            <span class="badge badge-success">Paystack Auto</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Manual Upload</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo $receipt['paystack_reference'] ?? 'N/A'; ?>
                                        <?php if ($receipt['paystack_reference']): ?>
                                            <button class="copy-btn" onclick="copyToClipboard('<?php echo $receipt['paystack_reference']; ?>')" title="Copy reference">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                    <td>₦<?php echo number_format($receipt['amount'], 2); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($receipt['submitted_at'])); ?></td>
                                    <td>
                                        <?php 
                                        $status_class = '';
                                        if ($receipt['status'] == 'valid') $status_class = 'badge-success';
                                        if ($receipt['status'] == 'processing') $status_class = 'badge-warning';
                                        if ($receipt['status'] == 'invalid') $status_class = 'badge-danger';
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <?php echo ucfirst($receipt['status']); ?>
                                        </span>
                                        <?php if ($receipt['verification_code_used']): ?>
                                            <br><small title="Verified with code: <?php echo $receipt['verification_code_used']; ?>">
                                                <i class="fas fa-key"></i> Verified
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($receipt['payment_method'] == 'manual'): ?>
                                                <button type="button" class="btn btn-info btn-sm" onclick="viewReceipt(<?php echo $receipt['id']; ?>, '<?php echo $receipt['receipt_file']; ?>')">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                                
                                                <?php if ($receipt['status'] == 'processing'): ?>
                                                    <button type="button" class="btn btn-success btn-sm" onclick="showValidationForm(<?php echo $receipt['id']; ?>)">
                                                        <i class="fas fa-check"></i> Validate
                                                    </button>
                                                <?php elseif ($receipt['status'] == 'valid'): ?>
                                                    <button type="button" class="btn btn-warning btn-sm" onclick="submitValidation(<?php echo $receipt['id']; ?>, 'processing')">
                                                        <i class="fas fa-redo"></i> Reset
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-info btn-sm" onclick="viewReceiptDetails(<?php echo $receipt['id']; ?>)">
                                                    <i class="fas fa-info"></i> Details
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Validation Form -->
                                        <?php if ($receipt['payment_method'] == 'manual' && $receipt['status'] == 'processing'): ?>
                                            <div class="validation-form" id="validationForm-<?php echo $receipt['id']; ?>" style="display: none; margin-top: 10px;">
                                                <textarea id="admin_notes-<?php echo $receipt['id']; ?>" placeholder="Add notes (optional)..."></textarea>
                                                <div style="display: flex; gap: 8px;">
                                                    <button type="button" class="btn btn-success btn-sm" onclick="submitValidation(<?php echo $receipt['id']; ?>, 'valid')">
                                                        <i class="fas fa-check-circle"></i> Valid
                                                    </button>
                                                    <button type="button" class="btn btn-danger btn-sm" onclick="submitValidation(<?php echo $receipt['id']; ?>, 'invalid')">
                                                        <i class="fas fa-times-circle"></i> Invalid
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($receipt['generated_receipt_file'])): ?>
                                            <a href="../generated_receipts/<?php echo $receipt['generated_receipt_file']; ?>" 
                                               class="btn btn-success btn-sm" download>
                                                <i class="fas fa-download"></i> PDF
                                            </a>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Not Generated</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; color: #666;">
                    <i class="fas fa-search" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <h3>No Receipts Found</h3>
                    <p>No receipts match your current filter criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Online Bursary System. All rights reserved.</p>
        </div>
    </footer>

    <!-- Receipt View Modal -->
    <div id="receiptModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3 id="modalReceiptTitle">Receipt Preview</h3>
                <button type="button" onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #666;">&times;</button>
            </div>
            <img id="modalReceiptImage" class="receipt-preview" src="" alt="Receipt Preview">
            <div style="text-align: center; margin-top: 1rem;">
                <button type="button" class="btn btn-info" onclick="closeModal()">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>
    </div>

    <script>
        // JavaScript functions remain the same
        function viewReceipt(receiptId, receiptFile) {
            const modal = document.getElementById('receiptModal');
            const modalImg = document.getElementById('modalReceiptImage');
            const modalTitle = document.getElementById('modalReceiptTitle');
            
            modalTitle.textContent = 'Receipt #' + receiptId;
            modalImg.src = '../uploads/' + receiptFile;
            modal.style.display = 'flex';
        }

        function viewReceiptDetails(receiptId) {
            alert('Receipt details for ID: ' + receiptId + '\nThis is an automated Paystack payment.');
        }

        function closeModal() {
            document.getElementById('receiptModal').style.display = 'none';
        }

        function showValidationForm(receiptId) {
            const form = document.getElementById('validationForm-' + receiptId);
            form.style.display = form.style.display === 'block' ? 'none' : 'block';
        }

        function submitValidation(receiptId, action) {
            const notes = document.getElementById('admin_notes-' + receiptId)?.value || '';
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            const receiptIdInput = document.createElement('input');
            receiptIdInput.type = 'hidden';
            receiptIdInput.name = 'receipt_id';
            receiptIdInput.value = receiptId;
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = action;
            
            const notesInput = document.createElement('input');
            notesInput.type = 'hidden';
            notesInput.name = 'admin_notes';
            notesInput.value = notes;
            
            form.appendChild(receiptIdInput);
            form.appendChild(actionInput);
            form.appendChild(notesInput);
            document.body.appendChild(form);
            form.submit();
        }

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                showPopupNotification('Copied to clipboard!', 'success');
            }).catch(err => {
                console.error('Could not copy text: ', err);
                showPopupNotification('Failed to copy!', 'error');
            });
        }

        function showPopupNotification(message, type) {
            const popup = document.createElement('div');
            popup.className = `popup-notification popup-${type}`;
            popup.innerHTML = `
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="font-size: 24px; font-weight: bold;">${type === 'success' ? '✓' : type === 'warning' ? '⚠' : '✗'}</div>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; margin-bottom: 5px;">${type === 'success' ? 'Success!' : type === 'warning' ? 'Notice' : 'Error'}</div>
                        <div>${message}</div>
                    </div>
                    <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer; padding: 5px;">×</button>
                </div>
            `;
            
            document.body.appendChild(popup);
            
            setTimeout(() => {
                if (popup.parentNode) {
                    popup.parentNode.removeChild(popup);
                }
            }, 5000);
        }

        window.onclick = function(event) {
            const modal = document.getElementById('receiptModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>