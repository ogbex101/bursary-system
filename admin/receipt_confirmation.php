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
            // Generate PDF receipt if marked as valid
            if ($status === 'valid') {
                generateOfficialReceipt($receipt_id);
            }
            
            $_SESSION['success_message'] = "Receipt marked as " . $status . " successfully!";
        } else {
            $_SESSION['error_message'] = "Error updating receipt: " . $conn->error;
        }
        
        header("Location: receipt_confirmation.php");
        exit();
    }
}

// Get all receipts for manual validation (non-Paystack receipts)
$stmt = $conn->prepare("SELECT r.*, u.name as student_name, u.email, u.matric_number, u.department, u.level, rt.name as receipt_type 
                       FROM receipts r 
                       JOIN users u ON r.user_id = u.id 
                       JOIN receipt_types rt ON r.receipt_type_id = rt.id 
                       WHERE r.status = 'processing' AND r.payment_method = 'manual'
                       ORDER BY r.submitted_at DESC");
$stmt->execute();
$manual_receipts = $stmt->get_result();

// Get pending Paystack payments (for monitoring)
$stmt = $conn->prepare("SELECT r.*, u.name as student_name, u.email, u.matric_number, u.department, u.level, rt.name as receipt_type 
                       FROM receipts r 
                       JOIN users u ON r.user_id = u.id 
                       JOIN receipt_types rt ON r.receipt_type_id = rt.id 
                       WHERE r.status = 'processing' AND r.payment_method = 'paystack'
                       ORDER BY r.submitted_at DESC");
$stmt->execute();
$pending_payments = $stmt->get_result();

// Get failed Paystack payments that might need attention
$stmt = $conn->prepare("SELECT r.*, u.name as student_name, u.email, u.matric_number, u.department, u.level, rt.name as receipt_type 
                       FROM receipts r 
                       JOIN users u ON r.user_id = u.id 
                       JOIN receipt_types rt ON r.receipt_type_id = rt.id 
                       WHERE r.paystack_status = 'failed' 
                       ORDER BY r.submitted_at DESC");
$stmt->execute();
$failed_payments = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt Confirmation - Admin Panel</title>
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
        
        /* Payment Container Styles */
        .payment-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        
        .payment-item {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-left: 4px solid var(--warning);
            border-radius: 15px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .payment-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--warning), #f3722c);
        }
        
        .payment-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .payment-item h3 {
            color: var(--primary-dark);
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }
        
        .payment-item p {
            margin-bottom: 0.5rem;
            color: #555;
        }
        
        .payment-item strong {
            color: #333;
        }
        
        .payment-status {
            margin: 1rem 0;
        }
        
        .payment-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }
        
        /* Receipt Container */
        .receipt-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        
        .receipt-item {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-left: 4px solid var(--info);
            border-radius: 15px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .receipt-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--info), var(--primary));
        }
        
        .receipt-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .receipt-item h3 {
            color: var(--primary-dark);
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }
        
        .receipt-item p {
            margin-bottom: 0.5rem;
            color: #555;
        }
        
        .receipt-item strong {
            color: #333;
        }
        
        /* Action Buttons */
        .receipt-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 0.95rem;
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
        
        .btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
        }
        
        .btn-info {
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
        
        /* Badges */
        .badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-info {
            background: rgba(67, 97, 238, 0.15);
            color: var(--primary);
            border: 1px solid rgba(67, 97, 238, 0.3);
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
        
        /* Notes Form */
        .notes-form {
            margin-top: 1rem;
            padding: 1.5rem;
            background: white;
            border-radius: 12px;
            border: 2px dashed #e9ecef;
            display: none;
        }
        
        .notes-form textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            resize: vertical;
            min-height: 80px;
            font-family: inherit;
            transition: all 0.3s ease;
        }
        
        .notes-form textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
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
        
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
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
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            opacity: 0.5;
        }
        
        .empty-state h3 {
            margin-bottom: 1rem;
            color: #495057;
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
            
            .receipt-actions,
            .payment-actions {
                flex-direction: column;
            }
            
            .btn {
                justify-content: center;
            }
            
            .card {
                padding: 1.5rem;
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
                    <li><a href="receipt_confirmation.php" class="active">Payment Monitoring</a></li>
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
        <h1 class="page-title">Payment Monitoring</h1>
        
        <!-- Manual Receipt Validation Section -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-tasks"></i>
                    Manual Receipt Validation
                </h2>
                <span class="badge badge-warning"><?php echo $manual_receipts->num_rows; ?> Pending</span>
            </div>
            
            <?php if ($manual_receipts->num_rows > 0): ?>
                <div class="receipt-container">
                    <?php while ($receipt = $manual_receipts->fetch_assoc()): ?>
                        <div class="receipt-item">
                            <h3><?php echo $receipt['receipt_type']; ?> - <?php echo $receipt['receipt_number']; ?></h3>
                            <p><strong>Student:</strong> <?php echo $receipt['student_name']; ?> (<?php echo $receipt['matric_number']; ?>)</p>
                            <p><strong>Department:</strong> <?php echo $receipt['department']; ?> - Level <?php echo $receipt['level']; ?></p>
                            <p><strong>Amount:</strong> ₦<?php echo number_format($receipt['amount'], 2); ?></p>
                            <p><strong>Submitted:</strong> <?php echo date('M j, Y g:i A', strtotime($receipt['submitted_at'])); ?></p>
                            
                            <div class="receipt-actions">
                                <button type="button" class="btn btn-info btn-sm" onclick="viewReceipt(<?php echo $receipt['id']; ?>, '<?php echo $receipt['receipt_file']; ?>')">
                                    <i class="fas fa-eye"></i> View Receipt
                                </button>
                                <button type="button" class="btn btn-success btn-sm" onclick="showValidationForm(<?php echo $receipt['id']; ?>)">
                                    <i class="fas fa-check"></i> Validate
                                </button>
                            </div>
                            
                            <!-- Validation Form -->
                            <div class="notes-form" id="validationForm-<?php echo $receipt['id']; ?>" style="display: none;">
                                <textarea id="admin_notes-<?php echo $receipt['id']; ?>" placeholder="Add notes (optional)..."></textarea>
                                <div style="display: flex; gap: 10px; margin-top: 10px;">
                                    <button type="button" class="btn btn-success btn-sm" onclick="submitValidation(<?php echo $receipt['id']; ?>, 'valid')">
                                        <i class="fas fa-check-circle"></i> Mark as Valid
                                    </button>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="submitValidation(<?php echo $receipt['id']; ?>, 'invalid')">
                                        <i class="fas fa-times-circle"></i> Mark as Invalid
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h3>No Manual Receipts Pending!</h3>
                    <p>All manual receipts have been processed.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pending Paystack Payments -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-clock"></i>
                    Pending Paystack Payments
                </h2>
                <span class="badge badge-warning"><?php echo $pending_payments->num_rows; ?> Pending</span>
            </div>
            
            <?php if ($pending_payments->num_rows > 0): ?>
                <div class="payment-container">
                    <?php while ($payment = $pending_payments->fetch_assoc()): ?>
                        <div class="payment-item">
                            <h3><?php echo $payment['receipt_type']; ?> - <?php echo $payment['paystack_reference']; ?></h3>
                            <p><strong>Student:</strong> <?php echo $payment['student_name']; ?> (<?php echo $payment['matric_number']; ?>)</p>
                            <p><strong>Department:</strong> <?php echo $payment['department']; ?> - Level <?php echo $payment['level']; ?></p>
                            <p><strong>Amount:</strong> ₦<?php echo number_format($payment['amount'], 2); ?></p>
                            <p><strong>Reference:</strong> <?php echo $payment['paystack_reference']; ?></p>
                            <p><strong>Initiated:</strong> <?php echo date('M j, Y g:i A', strtotime($payment['submitted_at'])); ?></p>
                            
                           <!-- In Pending Payments section -->
<div class="payment-status">
    <span class="badge badge-warning">
        <i class="fas fa-clock"></i> Waiting for Payment
    </span>
    <div style="margin-top: 5px; font-size: 0.85rem; color: #666;">
        <small>Click "Check Status" to verify payment</small>
    </div>
</div>
                            <div class="payment-actions">
                                <button type="button" class="btn btn-info" onclick="checkPaymentStatus('<?php echo $payment['paystack_reference']; ?>')">
                                    <i class="fas fa-sync"></i> Check Status
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h3>No Pending Payments!</h3>
                    <p>All Paystack payments are processed automatically.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Failed Payments -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-exclamation-triangle"></i>
                    Failed Payments
                </h2>
                <span class="badge badge-danger"><?php echo $failed_payments->num_rows; ?> Failed</span>
            </div>
            
            <?php if ($failed_payments->num_rows > 0): ?>
                <div class="payment-container">
                    <?php while ($payment = $failed_payments->fetch_assoc()): ?>
                        <div class="payment-item">
                            <h3><?php echo $payment['receipt_type']; ?> - <?php echo $payment['paystack_reference']; ?></h3>
                            <p><strong>Student:</strong> <?php echo $payment['student_name']; ?> (<?php echo $payment['matric_number']; ?>)</p>
                            <p><strong>Department:</strong> <?php echo $payment['department']; ?> - Level <?php echo $payment['level']; ?></p>
                            <p><strong>Amount:</strong> ₦<?php echo number_format($payment['amount'], 2); ?></p>
                            <p><strong>Reference:</strong> <?php echo $payment['paystack_reference']; ?></p>
                            <p><strong>Initiated:</strong> <?php echo date('M j, Y g:i A', strtotime($payment['submitted_at'])); ?></p>
                            
                            <div class="payment-status">
    <span class="badge badge-danger">
        <i class="fas fa-times-circle"></i> Payment Failed
    </span>
    <div style="margin-top: 5px; font-size: 0.85rem; color: #666;">
        <small>Last checked: <?php echo date('M j, g:i A'); ?></small>
    </div>
</div>
                            
                            <div class="payment-actions">
                                <button type="button" class="btn btn-warning" onclick="retryPaymentCheck('<?php echo $payment['paystack_reference']; ?>')">
                                    <i class="fas fa-redo"></i> Retry Check
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h3>No Failed Payments!</h3>
                    <p>All payments are processing successfully.</p>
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
// Check payment status
function checkPaymentStatus(reference) {
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking...';
    btn.disabled = true;
    
    fetch('../check_payment_status.php?reference=' + reference)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showPaymentNotification('✅ ' + data.message, 'success');
                // Reload page after 2 seconds to show updated status
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                showPaymentNotification('⚠️ ' + data.message, data.status === 'success' ? 'success' : 'warning');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showPaymentNotification('❌ Error checking payment status. Please try again.', 'error');
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
}

// Retry payment check
function retryPaymentCheck(reference) {
    if (confirm('This will re-check the payment status with Paystack. Continue?')) {
        checkPaymentStatus(reference);
    }
}

// Show payment notification
function showPaymentNotification(message, type) {
    // Remove existing notification if any
    const existingNotification = document.getElementById('payment-notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    const notification = document.createElement('div');
    notification.id = 'payment-notification';
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 10px;
        color: white;
        font-weight: 500;
        z-index: 10000;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        max-width: 400px;
        animation: slideInRight 0.5s ease;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.2);
    `;
    
    // Set background based on type
    if (type === 'success') {
        notification.style.background = 'linear-gradient(135deg, #4CAF50, #45a049)';
    } else if (type === 'warning') {
        notification.style.background = 'linear-gradient(135deg, #ff9800, #f57c00)';
    } else {
        notification.style.background = 'linear-gradient(135deg, #f44336, #d32f2f)';
    }
    
    notification.innerHTML = `
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="flex: 1;">${message}</div>
            <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: white; font-size: 16px; cursor: pointer; padding: 2px 6px; border-radius: 50%;">×</button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Manual receipt validation functions
function viewReceipt(receiptId, receiptFile) {
    const modal = document.getElementById('receiptModal');
    const modalImg = document.getElementById('modalReceiptImage');
    const modalTitle = document.getElementById('modalReceiptTitle');
    
    modalTitle.textContent = 'Receipt #' + receiptId;
    modalImg.src = '../uploads/' + receiptFile;
    modal.style.display = 'flex';
}

function closeModal() {
    document.getElementById('receiptModal').style.display = 'none';
}

function showValidationForm(receiptId) {
    const form = document.getElementById('validationForm-' + receiptId);
    form.style.display = form.style.display === 'block' ? 'none' : 'block';
}

function submitValidation(receiptId, action) {
    const notes = document.getElementById('admin_notes-' + receiptId).value;
    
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

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('receiptModal');
    if (event.target === modal) {
        closeModal();
    }
}

// Add CSS animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
`;
document.head.appendChild(style);
</script>
</body>
</html>