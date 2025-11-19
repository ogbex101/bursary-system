<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';
$valid_token = false;
$user_id = 0;
$password_type = '';

// Verify token
if (isset($_GET['token']) && isset($_GET['type'])) {
    $token = $_GET['token'];
    $password_type = $_GET['type'];
    
    $stmt = $conn->prepare("SELECT pr.*, u.email FROM password_resets pr 
                           JOIN users u ON pr.user_id = u.id 
                           WHERE pr.token = ? AND pr.password_type = ? AND pr.expires_at > NOW() AND pr.used = 0");
    $stmt->bind_param("ss", $token, $password_type);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $reset_data = $result->fetch_assoc();
        $user_id = $reset_data['user_id'];
        $valid_token = true;
    } else {
        $error = "Invalid or expired reset token.";
    }
} else {
    $error = "Invalid reset link.";
}

// Process password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $valid_token) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($new_password) || empty($confirm_password)) {
        $error = 'All fields are required';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Validate password strength for submission password
        if ($password_type == 'submission' && !is_password_strong($new_password)) {
            $error = "Submission password must be at least 8 characters long and contain uppercase, lowercase, number, and special character";
        } else {
            // Hash new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password in database
            $column = $password_type == 'submission' ? 'submission_password' : 'password';
            $stmt = $conn->prepare("UPDATE users SET $column = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($stmt->execute()) {
                // Mark token as used
                $stmt = $conn->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
                $stmt->bind_param("s", $token);
                $stmt->execute();
                
                $success = "Password has been reset successfully. You can now <a href='login.php'>login</a>.";
                $valid_token = false; // Prevent further use
            } else {
                $error = "Error resetting password: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Online Bursary System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --secondary: #f72585;
            --success: #4cc9f0;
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .reset-password-container {
            width: 100%;
            max-width: 500px;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .logo h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: white;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        .logo p {
            color: rgba(255,255,255,0.8);
            font-size: 1.1rem;
        }
        
        .reset-password-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 25px;
            padding: 3rem;
            box-shadow: var(--glass-shadow);
            transition: all 0.3s ease;
        }
        
        .reset-password-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        
        input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
            transform: translateY(-2px);
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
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
        
        .alert-info {
            border-color: var(--primary);
            color: #1565c0;
            background: #e3f2fd;
        }
        
        .password-strength {
            height: 6px;
            width: 100%;
            margin-top: 10px;
            border-radius: 3px;
            background: #e9ecef;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            border-radius: 3px;
            transition: all 0.3s ease;
        }
        
        @keyframes slideIn {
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
            animation: slideIn 0.6s ease forwards;
        }
        
        @media (max-width: 480px) {
            .reset-password-card {
                padding: 2rem;
            }
            
            .logo h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="reset-password-container">
        <div class="logo">
            <h1><i class="fas fa-receipt"></i> Bursary System</h1>
            <p>Create new password</p>
        </div>
        
        <div class="reset-password-card animate-in">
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
            
            <?php if ($valid_token): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> 
                    You are resetting your <strong><?php echo $password_type == 'submission' ? 'Submission Password' : 'Login Password'; ?></strong>
                </div>
                
                <form method="POST" action="" id="resetForm">
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" required 
                               oninput="checkPasswordStrength(this.value)">
                        <div class="password-strength">
                            <div class="password-strength-bar" id="passwordStrengthBar"></div>
                        </div>
                        <?php if ($password_type == 'submission'): ?>
                            <small style="color: #666; display: block; margin-top: 5px;">
                                Must include uppercase, lowercase, number, and special character
                            </small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required
                               oninput="checkPasswordMatch()">
                        <small style="color: #666; display: block; margin-top: 5px;" id="passwordMatchText"></small>
                    </div>
                    
                    <button type="submit" class="btn" id="submitButton">Reset Password</button>
                </form>
            <?php elseif (empty($success)): ?>
                <div style="text-align: center; color: #666;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 1rem; color: var(--danger);"></i>
                    <h3 style="margin-bottom: 1rem; color: #333;">Invalid Reset Link</h3>
                    <p>The password reset link is invalid or has expired.</p>
                    <a href="forgot_password.php" style="color: var(--primary); font-weight: 600; text-decoration: none;">
                        Request a new reset link
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('passwordStrengthBar');
            let strength = 0;
            
            // Length check
            if (password.length >= 8) strength++;
            
            // Contains both lower and uppercase characters
            if (password.match(/([a-z].*[A-Z])|([A-Z].*[a-z])/)) strength++;
            
            // Contains numbers
            if (password.match(/([0-9])/)) strength++;
            
            // Contains special characters
            if (password.match(/([!,@,#,$,%,^,&,*,?,_,~])/)) strength++;
            
            // Update strength bar
            if (strength === 0) {
                strengthBar.style.width = '20%';
                strengthBar.style.background = '#f94144';
            } else if (strength === 1) {
                strengthBar.style.width = '40%';
                strengthBar.style.background = '#f94144';
            } else if (strength === 2) {
                strengthBar.style.width = '60%';
                strengthBar.style.background = '#f9c74f';
            } else if (strength === 3) {
                strengthBar.style.width = '80%';
                strengthBar.style.background = '#4cc9f0';
            } else {
                strengthBar.style.width = '100%';
                strengthBar.style.background = '#43aa8b';
            }
        }
        
        function checkPasswordMatch() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchText = document.getElementById('passwordMatchText');
            
            if (confirmPassword === '') {
                matchText.textContent = '';
                matchText.style.color = '#666';
            } else if (newPassword === confirmPassword) {
                matchText.textContent = '✓ Passwords match';
                matchText.style.color = '#43aa8b';
            } else {
                matchText.textContent = '✗ Passwords do not match';
                matchText.style.color = '#f94144';
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            // Add animation delay
            const animatedElements = document.querySelectorAll('.animate-in');
            animatedElements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
            });
            
            // Form validation
            const form = document.getElementById('resetForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const newPassword = document.getElementById('new_password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('Passwords do not match!');
                        return false;
                    }
                    
                    <?php if ($password_type == 'submission'): ?>
                    // Additional validation for submission password
                    const hasUpperCase = /[A-Z]/.test(newPassword);
                    const hasLowerCase = /[a-z]/.test(newPassword);
                    const hasNumbers = /\d/.test(newPassword);
                    const hasSpecialChar = /[!@#$%^&*?_~]/.test(newPassword);
                    
                    if (!hasUpperCase || !hasLowerCase || !hasNumbers || !hasSpecialChar) {
                        e.preventDefault();
                        alert('Submission password must contain uppercase, lowercase, number, and special character!');
                        return false;
                    }
                    <?php endif; ?>
                });
            }
        });
    </script>
</body>
</html>