<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not admin
if (!is_admin()) {
    redirect('../login.php');
}

// If already verified, redirect to intended page
if (is_verification_session_valid()) {
    $return_url = $_SESSION['return_url'] ?? 'index.php';
    unset($_SESSION['return_url']);
    redirect($return_url);
}

$error = '';

// Process verification code
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $verification_code = trim($_POST['verification_code']);
    
    if (empty($verification_code)) {
        $error = 'Please enter a verification code';
    } elseif (validate_verification_code($verification_code)) {
        // Mark code as used by this admin
        $stmt = $conn->prepare("UPDATE verification_codes SET is_used = 1, admin_id = ?, used_at = NOW() WHERE code = ? AND (admin_id IS NULL OR admin_id = ?)");
        $stmt->bind_param("isi", $_SESSION['user_id'], $verification_code, $_SESSION['user_id']);
        $stmt->execute();
        
        // Log the action
        $log_stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, 'code_used', ?, ?)");
        $log_description = "Used verification code: $verification_code";
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $log_stmt->bind_param("iss", $_SESSION['user_id'], $log_description, $ip_address);
        $log_stmt->execute();
        
        // Redirect to intended page or dashboard
        $return_url = $_SESSION['return_url'] ?? 'index.php';
        unset($_SESSION['return_url']);
        redirect($return_url);
    } else {
        $error = 'Invalid or expired verification code';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Required - Admin Panel</title>
    <style>
        .verification-container {
            max-width: 500px;
            margin: 100px auto;
            padding: 2rem;
        }
        
        .verification-card {
            text-align: center;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 2rem;
        }
        
        .verification-icon {
            font-size: 3rem;
            color: var(--warning);
            margin-bottom: 1rem;
        }
        
        .verification-input {
            font-family: 'Courier New', monospace;
            font-size: 1.2rem;
            font-weight: bold;
            letter-spacing: 2px;
            text-align: center;
        }
    </style>
</head>
<body>
     <div class="verification-container">
        <div class="verification-card animate-in">
            <div class="verification-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
            
            <h1 style="color: var(--primary); margin-bottom: 1rem;">Verification Required</h1>
            
            <p style="color: var(--dark); margin-bottom: 2rem; line-height: 1.6;">
                To access admin features, you need to enter a verification code provided by the Super Administrator.
                This ensures secure access to receipt verification functions.
            </p>
            
            <?php if ($error): ?>
                <div style="color: red; margin-bottom: 1rem; padding: 10px; background: #ffebee; border-radius: 5px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div style="margin-bottom: 1.5rem;">
                    <label for="verification_code" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Verification Code</label>
                    <input type="text" id="verification_code" name="verification_code" class="verification-input" 
                           placeholder="Enter verification code" required style="width: 100%;">
                </div>
                
                <button type="submit" class="btn" style="width: 100%;">
                    <i class="fas fa-unlock"></i> Verify & Continue
                </button>
            </form>
            
            <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #eee;">
                <p style="color: #6c757d; font-size: 0.9rem;">
                    <i class="fas fa-info-circle"></i>
                    Contact a Super Administrator if you don't have a verification code.
                </p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Focus on verification code input
            document.getElementById('verification_code').focus();
            
            // Convert input to uppercase and remove spaces
            const codeInput = document.getElementById('verification_code');
            codeInput.addEventListener('input', function() {
                this.value = this.value.toUpperCase().replace(/\s/g, '');
            });
        });
    </script>
</body>
</html>