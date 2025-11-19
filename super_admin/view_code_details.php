<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not super admin
if (!is_super_admin()) {
    redirect('../login.php');
}

if (!isset($_GET['code_id'])) {
    redirect('generate_verification_code.php');
}

$code_id = $_GET['code_id'];

// Get verification code details
$code_stmt = $conn->prepare("SELECT vc.*, u1.name as created_by_name, u2.name as admin_name, u2.email as admin_email 
                            FROM verification_codes vc 
                            LEFT JOIN users u1 ON vc.created_by = u1.id 
                            LEFT JOIN users u2 ON vc.admin_id = u2.id 
                            WHERE vc.id = ?");
$code_stmt->bind_param("i", $code_id);
$code_stmt->execute();
$code_details = $code_stmt->get_result()->fetch_assoc();

if (!$code_details) {
    redirect('generate_verification_code.php');
}

// Get receipts verified with this code
$receipts_stmt = $conn->prepare("SELECT r.*, u.name as student_name, u.matric_number, u.department, u.level, rt.name as receipt_type 
                                FROM receipts r 
                                JOIN users u ON r.user_id = u.id 
                                JOIN receipt_types rt ON r.receipt_type_id = rt.id 
                                WHERE r.verification_code_used = ? AND r.processed_by = ?
                                ORDER BY r.processed_at DESC");
$receipts_stmt->bind_param("si", $code_details['code'], $code_details['admin_id']);
$receipts_stmt->execute();
$verified_receipts = $receipts_stmt->get_result();

// Get verification logs for this code
$logs_stmt = $conn->prepare("SELECT rvl.*, r.receipt_number, u.name as student_name 
                            FROM receipt_verification_logs rvl 
                            JOIN receipts r ON rvl.receipt_id = r.id 
                            JOIN users u ON r.user_id = u.id 
                            WHERE rvl.verification_code_used = ? 
                            ORDER BY rvl.created_at DESC");
$logs_stmt->bind_param("s", $code_details['code']);
$logs_stmt->execute();
$verification_logs = $logs_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Code Details - Super Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Add your CSS styles here */
         :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --primary-light: #4895ef;
            --secondary: #f72585;
            --success: #4cc9f0;
            --warning: #f9c74f;
            --danger: #f94144;
            --info: #7209b7;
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
        
        /* Modern Header */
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
            font-size: 3rem;
            margin-bottom: 2rem;
            color: white;
            text-align: center;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            text-align: center;
            box-shadow: var(--glass-shadow);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }
        
        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .stat-card i {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            display: block;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            color: var(--primary);
            margin: 1rem 0;
            display: block;
            text-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .stat-title {
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
        }
        
        /* Quick Actions */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
        }
        
        @media (max-width: 968px) {
            .quick-actions-grid {
                grid-template-columns: 1fr;
            }
        }
        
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
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .btn {
            padding: 15px 20px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
            text-align: left;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success), #2a9d8f);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #f3722c);
        }
        
        .btn-info {
            background: linear-gradient(135deg, var(--info), #560bad);
        }
        
        .notification-badge {
            background: var(--secondary);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: auto;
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
            padding: 1rem 1.5rem;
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
            background: #f8f9fa;
            transform: scale(1.01);
            transition: all 0.2s ease;
        }
        
        /* Badges */
        .badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.8rem;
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
        
        /* Footer */
        footer {
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 2rem 0;
            text-align: center;
            margin-top: auto;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-in {
            animation: fadeInUp 0.6s ease forwards;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-number {
                font-size: 2.5rem;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        .back-button:hover {
            background: #5a6268;
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo">
                <img src="../assets/logos.jpeg" alt="Online Bursary System" style="height: 40px; margin-right: 10px;">
                Online Bursary System
            </div>
            <nav>
                <ul>
                    <li><a href="index.php">Super Admin</a></li>
                    <li><a href="generate_verification_code.php">Verification Codes</a></li>
                    <li><a href="system_logs.php">System Logs</a></li>
                    <li><a href="manage_admins.php">Manage Admins</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <a href="generate_verification_code.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Back to Codes
        </a>
        
        <h1 class="page-title">Verification Code Details</h1>
        
        <!-- Code Information -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-key"></i>
                    Code Information
                </h2>
            </div>
            <div style="padding: 2rem;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                    <div>
                        <strong>Verification Code:</strong>
                        <p style="font-family: 'Courier New', monospace; font-size: 1.2rem; background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 5px 0 0 0;">
                            <?php echo $code_details['code']; ?>
                        </p>
                    </div>
                    <div>
                        <strong>Status:</strong>
                        <p style="margin: 5px 0 0 0;">
                            <?php 
                            $is_expired = strtotime($code_details['expires_at']) < time();
                            $is_used = $code_details['is_used'];
                            $status = $is_used ? 'used' : ($is_expired ? 'expired' : 'active');
                            $status_class = $status === 'active' ? 'badge-success' : ($status === 'used' ? 'badge-info' : 'badge-danger');
                            ?>
                            <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($status); ?></span>
                        </p>
                    </div>
                    <div>
                        <strong>Created By:</strong>
                        <p style="margin: 5px 0 0 0;"><?php echo $code_details['created_by_name']; ?></p>
                    </div>
                    <div>
                        <strong>Created At:</strong>
                        <p style="margin: 5px 0 0 0;"><?php echo date('M j, Y g:i A', strtotime($code_details['created_at'])); ?></p>
                    </div>
                    <div>
                        <strong>Expires At:</strong>
                        <p style="margin: 5px 0 0 0;"><?php echo date('M j, Y g:i A', strtotime($code_details['expires_at'])); ?></p>
                    </div>
                    <?php if ($code_details['admin_name']): ?>
                    <div>
                        <strong>Assigned To:</strong>
                        <p style="margin: 5px 0 0 0;">
                            <?php echo $code_details['admin_name']; ?><br>
                            <small><?php echo $code_details['admin_email']; ?></small>
                        </p>
                    </div>
                    <?php endif; ?>
                    <?php if ($code_details['is_used']): ?>
                    <div>
                        <strong>Used At:</strong>
                        <p style="margin: 5px 0 0 0;"><?php echo date('M j, Y g:i A', strtotime($code_details['used_at'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Receipts Verified with this Code -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-receipt"></i>
                    Receipts Verified
                </h2>
                <span class="badge badge-info"><?php echo $verified_receipts->num_rows; ?> Receipts</span>
            </div>
            
            <?php if ($verified_receipts->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Receipt ID</th>
                                <th>Student</th>
                                <th>Matric No.</th>
                                <th>Receipt Type</th>
                                <th>Amount</th>
                                <th>Verified At</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($receipt = $verified_receipts->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $receipt['id']; ?></td>
                                    <td><?php echo $receipt['student_name']; ?></td>
                                    <td><?php echo $receipt['matric_number']; ?></td>
                                    <td><?php echo $receipt['receipt_type']; ?></td>
                                    <td>₦<?php echo number_format($receipt['amount'], 2); ?></td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($receipt['processed_at'])); ?></td>
                                    <td>
                                        <span class="badge badge-success">Valid</span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; color: #666;">
                    <i class="fas fa-receipt" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <h3>No Receipts Verified</h3>
                    <p>No receipts were verified using this code.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Verification Logs -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-history"></i>
                    Verification Activity Log
                </h2>
                <span class="badge badge-info"><?php echo $verification_logs->num_rows; ?> Actions</span>
            </div>
            
            <?php if ($verification_logs->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>Receipt</th>
                                <th>Student</th>
                                <th>Action</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($log = $verification_logs->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M j, Y g:i A', strtotime($log['created_at'])); ?></td>
                                    <td>#<?php echo $log['receipt_number']; ?></td>
                                    <td><?php echo $log['student_name']; ?></td>
                                    <td>
                                        <?php 
                                        $action_class = $log['action'] == 'valid' ? 'badge-success' : 'badge-danger';
                                        ?>
                                        <span class="badge <?php echo $action_class; ?>">
                                            <?php echo ucfirst($log['action']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $log['notes'] ?: '—'; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; color: #666;">
                    <i class="fas fa-history" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <h3>No Activity Logs</h3>
                    <p>No verification activity recorded for this code.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Online Bursary System. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>