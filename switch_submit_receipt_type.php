<?php
// switch_submit_receipt_type.php
define('ROOT_PATH', __DIR__);
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';

// Redirect if not super admin
if (!is_logged_in() || !is_super_admin()) {
    redirect('login.php');
}

$error = '';
$success = '';

// Get current submission method
$current_method = 'manual';
$stmt = $conn->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'submission_method'");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $current_method = $result->fetch_assoc()['setting_value'];
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $submission_method = $_POST['submission_method'];
    
    if (in_array($submission_method, ['manual', 'paystack'])) {
        $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value, description, updated_by) 
                               VALUES ('submission_method', ?, 'Receipt submission method: manual or paystack', ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?, updated_by = ?, updated_at = NOW()");
        $stmt->bind_param("sisi", $submission_method, $_SESSION['user_id'], $submission_method, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $success = "Submission method updated to " . ($submission_method == 'paystack' ? 'Paystack' : 'Manual') . " successfully!";
            $current_method = $submission_method;
            
            // Log the action
            $log_stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, 'setting_updated', ?, ?)");
            $description = "Changed submission method to: " . $submission_method;
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $log_stmt->bind_param("iss", $_SESSION['user_id'], $description, $ip_address);
            $log_stmt->execute();
        } else {
            $error = "Error updating submission method: " . $conn->error;
        }
    } else {
        $error = "Invalid submission method selected.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Switch Submission Method - Online Bursary System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --secondary: #f72585;
            --success: #4cc9f0;
            --warning: #f9c74f;
            --danger: #f94144;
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
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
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
            color: white;
            background: linear-gradient(135deg, #fff, #e3f2fd);
            background-clip: text;
            -webkit-background-clip: text;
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
        
        .card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 25px;
            box-shadow: var(--glass-shadow);
            padding: 2.5rem;
            margin-bottom: 2rem;
            transition: all 0.3s ease;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border-left: 4px solid;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .alert-error {
            border-color: var(--danger);
            color: #c62828;
            background: #ffebee;
        }
        
        .alert-success {
            border-color: var(--success);
            color: #2e7d32;
            background: #e8f5e9;
        }
        
        .method-option {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .method-option:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        
        .method-option.selected {
            border-color: var(--primary);
            background: rgba(67, 97, 238, 0.05);
        }
        
        .method-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        
        .method-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .method-icon {
            font-size: 2rem;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--primary);
            color: white;
        }
        
        .method-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
        }
        
        .method-description {
            color: #666;
            line-height: 1.6;
        }
        
        .method-features {
            margin-top: 1rem;
            padding-left: 1.5rem;
        }
        
        .method-features li {
            margin: 0.5rem 0;
            color: #555;
        }
        
        .btn {
            padding: 15px 30px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
        }
        
        .current-method {
            background: #e8f5e9;
            border: 2px solid #4caf50;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .current-method h3 {
            color: #2e7d32;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo">
                <i class="fas fa-cogs"></i> System Settings
            </div>
            <nav>
                <ul>
                    <li><a href="admin/index.php">Admin Dashboard</a></li>
                    <li><a href="admin/system_management.php">System Management</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1 class="page-title">Switch Submission Method</h1>
        
        <div class="current-method">
            <h3><i class="fas fa-info-circle"></i> Current Submission Method</h3>
            <p style="font-size: 1.2rem; font-weight: bold; color: #333;">
                <?php echo $current_method == 'paystack' ? 'Paystack Payment' : 'Manual Receipt Submission'; ?>
            </p>
        </div>
        
        <div class="card">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="method-option <?php echo $current_method == 'manual' ? 'selected' : ''; ?>" onclick="selectMethod('manual')">
                    <input type="radio" id="method_manual" name="submission_method" value="manual" <?php echo $current_method == 'manual' ? 'checked' : ''; ?>>
                    <div class="method-header">
                        <div class="method-icon">
                            <i class="fas fa-file-upload"></i>
                        </div>
                        <div class="method-title">Manual Submission Method</div>
                    </div>
                    <div class="method-description">
                        Students upload receipt files manually. Admin reviews and verifies receipts.
                    </div>
                    <ul class="method-features">
                        <li><i class="fas fa-check" style="color: var(--success);"></i> Students upload receipt images/PDFs</li>
                        <li><i class="fas fa-check" style="color: var(--success);"></i> Admin manually verifies each submission</li>
                        <li><i class="fas fa-check" style="color: var(--success);"></i> Submission password required for security</li>
                        <li><i class="fas fa-check" style="color: var(--success);"></i> Full admin control over validation</li>
                    </ul>
                </div>
                
                <div class="method-option <?php echo $current_method == 'paystack' ? 'selected' : ''; ?>" onclick="selectMethod('paystack')">
                    <input type="radio" id="method_paystack" name="submission_method" value="paystack" <?php echo $current_method == 'paystack' ? 'checked' : ''; ?>>
                    <div class="method-header">
                        <div class="method-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <div class="method-title">Paystack Payment Method</div>
                    </div>
                    <div class="method-description">
                        Students pay directly via Paystack. Automatic verification and receipt generation.
                    </div>
                    <ul class="method-features">
                        <li><i class="fas fa-check" style="color: var(--success);"></i> Direct payment integration with Paystack</li>
                        <li><i class="fas fa-check" style="color: var(--success);"></i> Automatic payment verification</li>
                        <li><i class="fas fa-check" style="color: var(--success);"></i> Instant PDF receipt generation</li>
                        <li><i class="fas fa-check" style="color: var(--success);"></i> Email notifications</li>
                        <li><i class="fas fa-check" style="color: var(--success);"></i> No manual admin verification needed</li>
                    </ul>
                </div>
                
                <button type="submit" class="btn" style="width: 100%; margin-top: 2rem;">
                    <i class="fas fa-save"></i> Save Submission Method
                </button>
            </form>
        </div>
    </main>

    <script>
        function selectMethod(method) {
            document.querySelectorAll('.method-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            document.querySelector(`.method-option[onclick="selectMethod('${method}')"]`).classList.add('selected');
            document.getElementById(`method_${method}`).checked = true;
        }
    </script>
</body>
</html>