<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not super admin
if (!is_super_admin()) {
    redirect('../login.php');
}

$code_id = $_GET['code_id'] ?? 0;

// Get code details
$stmt = $conn->prepare("SELECT vc.*, u.name as created_by_name, u2.name as used_by_name, u3.name as target_admin_name 
                       FROM verification_codes vc 
                       LEFT JOIN users u ON vc.created_by = u.id 
                       LEFT JOIN users u2 ON vc.admin_id = u2.id 
                       LEFT JOIN users u3 ON vc.target_admin_id = u3.id 
                       WHERE vc.id = ?");
$stmt->bind_param("i", $code_id);
$stmt->execute();
$code_details = $stmt->get_result()->fetch_assoc();

if (!$code_details) {
    redirect('generate_verification_code.php');
}

// Get detailed usage logs for this code
$usage_stmt = $conn->prepare("SELECT cul.*, u.name as user_name 
                             FROM code_usage_logs cul 
                             JOIN users u ON cul.user_id = u.id 
                             WHERE cul.code_id = ? 
                             ORDER BY cul.created_at DESC");
$usage_stmt->bind_param("i", $code_id);
$usage_stmt->execute();
$usage_logs = $usage_stmt->get_result();

// Function to get receipt details
function get_receipt_details($receipt_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT r.*, u.name as student_name, u.matric_number, rt.name as receipt_type 
                           FROM receipts r 
                           JOIN users u ON r.user_id = u.id 
                           JOIN receipt_types rt ON r.receipt_type_id = rt.id 
                           WHERE r.id = ?");
    $stmt->bind_param("i", $receipt_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0 ? $result->fetch_assoc() : null;
}

// Function to get action icon and color
function get_action_details($action_type) {
    $actions = [
        'code_validation' => ['icon' => 'fa-key', 'color' => 'var(--primary)', 'label' => 'Code Validation'],
        'receipt_validation' => ['icon' => 'fa-receipt', 'color' => 'var(--success)', 'label' => 'Receipt Validation'],
        'receipt_rejection' => ['icon' => 'fa-times-circle', 'color' => 'var(--danger)', 'label' => 'Receipt Rejection'],
        'system_access' => ['icon' => 'fa-lock', 'color' => 'var(--warning)', 'label' => 'System Access'],
        'admin_action' => ['icon' => 'fa-cog', 'color' => 'var(--info)', 'label' => 'Admin Action']
    ];
    
    return $actions[$action_type] ?? ['icon' => 'fa-question-circle', 'color' => '#6c757d', 'label' => 'Unknown Action'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Code Details - Super Admin Panel</title>
    <style>
        .action-card {
            border-left: 4px solid;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .action-card:hover {
            transform: translateX(5px);
        }
        
        .receipt-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 0.5rem;
            border-left: 3px solid var(--primary);
        }
        
        .receipt-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.25rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-label {
            font-weight: 600;
            color: #555;
        }
        
        .info-value {
            color: #333;
        }
        
        .no-actions {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
        
        .action-icon {
            font-size: 1.5rem;
            margin-right: 1rem;
        }
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --accent: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --success: #4cc9f0;
            --warning: #f9c74f;
            --danger: #f94144;
            --info: #4895ef;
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
        
         
         
        /* Main Content Styles */
        main {
            padding: 2rem 0;
            min-height: calc(100vh - 180px);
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
            background: var(--accent);
            border-radius: 2px;
        }
        
        /* Hero Section */
        .hero {
            text-align: center;
            padding: 3rem 0;
        }
        
        .hero h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: var(--secondary);
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            color: #555;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        /* Card Styles */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #eee;
        }
        
        .card-title {
            font-size: 1.25rem;
            color: var(--primary);
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }
        
        button, .btn {
            padding: 12px 24px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-block;
            text-decoration: none;
            text-align: center;
        }
        
        button:hover, .btn:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.25);
        }
        
        .btn-success {
            background: var(--success);
        }
        
        .btn-warning {
            background: var(--warning);
        }
        
        .btn-danger {
            background: var(--danger);
        }
        
        .btn-info {
            background: var(--info);
        }
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: #f8f9fa;
            color: var(--primary);
            font-weight: 600;
        }
        
        tr:hover {
            background-color: #f8f9fa;
        }
        
        /* Status badges */
        .badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .badge-success {
            background: rgba(76, 201, 240, 0.15);
            color: #4cc9f0;
        }
        
        .badge-warning {
            background: rgba(249, 199, 79, 0.15);
            color: #f9c74f;
        }
        
        .badge-danger {
            background: rgba(249, 65, 68, 0.15);
            color: #f94144;
        }
        
        /* Dashboard grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .stat-card {
            text-align: center;
            padding: 2rem 1.5rem;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin: 0.75rem 0;
        }
        
        .stat-title {
            color: #6c757d;
            font-weight: 500;
        }
        
        /* Footer Styles */
        footer {
            background: var(--dark);
            color: white;
            padding: 2rem 0;
            text-align: center;
            margin-top: auto;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-in {
            animation: fadeIn 0.6s ease forwards;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            
            nav ul {
                margin-top: 1rem;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            nav ul li {
                margin: 5px;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .hero-buttons {
                flex-direction: column;
            }
        }
        <?php include_once '../assets/css/style.css'; ?>
    </style>
</head>
<body>
    <header>
        <!-- Your existing header -->
    </header>

    <main class="container">
        <h1 class="page-title">Verification Code Details</h1>
        
        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">Code Information</h2>
                <a href="generate_verification_code.php" class="btn">Back to Codes</a>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <p><strong>Code:</strong> <span class="verification-code"><?php echo htmlspecialchars($code_details['code']); ?></span></p>
                    <p><strong>Created by:</strong> <?php echo htmlspecialchars($code_details['created_by_name']); ?></p>
                    <p><strong>Target Admin:</strong> <?php echo $code_details['target_admin_name'] ?: 'All Admins'; ?></p>
                </div>
                <div>
                    <p><strong>Created:</strong> <?php echo date('M j, Y g:i A', strtotime($code_details['created_at'])); ?></p>
                    <p><strong>Expires:</strong> <?php echo date('M j, Y g:i A', strtotime($code_details['expires_at'])); ?></p>
                    <p><strong>Status:</strong> 
                        <?php 
                        $is_expired = strtotime($code_details['expires_at']) < time();
                        $status = $code_details['is_used'] ? 'Used' : ($is_expired ? 'Expired' : 'Active');
                        $status_class = $code_details['is_used'] ? 'status-used' : ($is_expired ? 'status-expired' : 'status-active');
                        ?>
                        <span class="code-status <?php echo $status_class; ?>"><?php echo $status; ?></span>
                    </p>
                </div>
            </div>
            
            <?php if ($code_details['is_used']): ?>
                <div style="margin-top: 1rem; padding: 1rem; background: #e8f5e9; border-radius: 8px;">
                    <h3>Usage Information</h3>
                    <p><strong>Used by:</strong> <?php echo htmlspecialchars($code_details['used_by_name']); ?></p>
                    <p><strong>Used at:</strong> <?php echo date('M j, Y g:i A', strtotime($code_details['used_at'])); ?></p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">Detailed Actions Performed</h2>
                <span class="badge badge-info"><?php echo $usage_logs->num_rows; ?> Actions</span>
            </div>
            
            <?php if ($usage_logs->num_rows > 0): ?>
                <div style="max-height: 600px; overflow-y: auto;">
                    <?php while ($log = $usage_logs->fetch_assoc()): 
                        $action_details = get_action_details($log['action_type']);
                    ?>
                        <div class="card action-card" style="border-left-color: <?php echo $action_details['color']; ?>; margin-bottom: 1rem;">
                            <div style="display: flex; align-items: flex-start;">
                                <div class="action-icon" style="color: <?php echo $action_details['color']; ?>;">
                                    <i class="fas <?php echo $action_details['icon']; ?>"></i>
                                </div>
                                <div style="flex: 1;">
                                    <div style="display: flex; justify-content: between; align-items: center; margin-bottom: 0.5rem;">
                                        <h4 style="margin: 0; color: <?php echo $action_details['color']; ?>;">
                                            <?php echo $action_details['label']; ?>
                                        </h4>
                                        <span style="color: #6c757d; font-size: 0.9rem;">
                                            <?php echo date('M j, Y g:i A', strtotime($log['created_at'])); ?>
                                        </span>
                                    </div>
                                    
                                    <p style="margin-bottom: 0.5rem; color: #555;">
                                        <strong>Performed by:</strong> <?php echo htmlspecialchars($log['user_name']); ?>
                                    </p>
                                    
                                    <p style="margin-bottom: 0.5rem; color: #333;">
                                        <?php echo htmlspecialchars($log['description']); ?>
                                    </p>
                                    
                                    <p style="margin-bottom: 0; color: #6c757d; font-size: 0.9rem;">
                                        <strong>IP Address:</strong> <?php echo htmlspecialchars($log['ip_address']); ?>
                                    </p>
                                    
                                    <?php if ($log['action_type'] === 'receipt_validation' && $log['target_id']): 
                                        $receipt = get_receipt_details($log['target_id']);
                                        if ($receipt):
                                    ?>
                                        <div class="receipt-details">
                                            <h5 style="margin-top: 0; color: var(--primary);">
                                                <i class="fas fa-file-invoice"></i> Receipt Details
                                            </h5>
                                            <div class="receipt-info-grid">
                                                <div class="info-item">
                                                    <span class="info-label">Receipt ID:</span>
                                                    <span class="info-value">#<?php echo $receipt['id']; ?></span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Student:</span>
                                                    <span class="info-value"><?php echo htmlspecialchars($receipt['student_name']); ?></span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Matric No:</span>
                                                    <span class="info-value"><?php echo htmlspecialchars($receipt['matric_number']); ?></span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Receipt Type:</span>
                                                    <span class="info-value"><?php echo htmlspecialchars($receipt['receipt_type']); ?></span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Amount:</span>
                                                    <span class="info-value">₦<?php echo number_format($receipt['amount'], 2); ?></span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Receipt No:</span>
                                                    <span class="info-value"><?php echo htmlspecialchars($receipt['receipt_number']); ?></span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Status:</span>
                                                    <span class="info-value badge badge-<?php echo $receipt['status'] === 'valid' ? 'success' : ($receipt['status'] === 'processing' ? 'warning' : 'danger'); ?>">
                                                        <?php echo ucfirst($receipt['status']); ?>
                                                    </span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Submitted:</span>
                                                    <span class="info-value"><?php echo date('M j, Y g:i A', strtotime($receipt['submitted_at'])); ?></span>
                                                </div>
                                            </div>
                                            <div style="margin-top: 1rem;">
                                                <a href="../admin/view_receipt.php?id=<?php echo $receipt['id']; ?>" target="_blank" class="btn btn-sm btn-info">
                                                    <i class="fas fa-external-link-alt"></i> View Full Receipt Details
                                                </a>
                                            </div>
                                        </div>
                                    <?php endif; endif; ?>
                                    
                                    <?php if ($log['action_type'] === 'receipt_rejection' && $log['target_id']): 
                                        $receipt = get_receipt_details($log['target_id']);
                                        if ($receipt):
                                    ?>
                                        <div class="receipt-details" style="border-left-color: var(--danger);">
                                            <h5 style="margin-top: 0; color: var(--danger);">
                                                <i class="fas fa-times-circle"></i> Rejected Receipt Details
                                            </h5>
                                            <div class="receipt-info-grid">
                                                <div class="info-item">
                                                    <span class="info-label">Receipt ID:</span>
                                                    <span class="info-value">#<?php echo $receipt['id']; ?></span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Student:</span>
                                                    <span class="info-value"><?php echo htmlspecialchars($receipt['student_name']); ?></span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Receipt Type:</span>
                                                    <span class="info-value"><?php echo htmlspecialchars($receipt['receipt_type']); ?></span>
                                                </div>
                                                <div class="info-item">
                                                    <span class="info-label">Amount:</span>
                                                    <span class="info-value">₦<?php echo number_format($receipt['amount'], 2); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-actions">
                    <i class="fas fa-history" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <h3>No Actions Recorded</h3>
                    <p>No detailed actions have been performed using this verification code yet.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- System Logs Section -->
        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">System Logs</h2>
            </div>
            
            <?php
            // Get system logs related to this code
            $log_stmt = $conn->prepare("SELECT sl.*, u.name as user_name 
                                       FROM system_logs sl 
                                       JOIN users u ON sl.user_id = u.id 
                                       WHERE sl.description LIKE ? 
                                       ORDER BY sl.created_at DESC");
            $search_term = "%{$code_details['code']}%";
            $log_stmt->bind_param("s", $search_term);
            $log_stmt->execute();
            $system_logs = $log_stmt->get_result();
            ?>
            
            <?php if ($system_logs->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>IP Address</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($log = $system_logs->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($log['user_name']); ?></td>
                                <td><?php echo htmlspecialchars($log['action']); ?></td>
                                <td><?php echo htmlspecialchars($log['description']); ?></td>
                                <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($log['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No system logs found for this code.</p>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <!-- Your existing footer -->
    </footer>
</body>
</html>