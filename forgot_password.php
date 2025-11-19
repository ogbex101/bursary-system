<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';

// Check if mailer functions exist, if not include the file
if (!function_exists('send_password_reset_email')) {
    require_once 'includes/mailer.php';
}

// Redirect if already logged in
if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

// Process forgot password request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password_type = $_POST['password_type']; // 'login' or 'submission'
    
    // Validate email
    if (empty($email)) {
        $error = 'Email address is required';
    } else {
        // Check if user exists
        $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Save token to database
            $stmt = $conn->prepare("INSERT INTO password_resets (user_id, token, password_type, expires_at) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $user['id'], $token, $password_type, $expires);
            
            if ($stmt->execute()) {
                // Send reset email
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=$token&type=$password_type";
                
                // Check if email is configured
                if (!is_email_configured()) {
                    $error = "Email service is not configured. Please contact administrator. Reset link: $reset_link";
                } else {
                    if (send_password_reset_email($email, $user['name'], $reset_link, $password_type)) {
                        $success = "Password reset link has been sent to your email address. The link will expire in 1 hour.";
                    } else {
                        $error = "Failed to send reset email. Please make sure you are connected to the internet or contact administrator.";
                    }
                }
            } else {
                $error = "Error generating reset token. Please try again.";
            }
        } else {
            $error = "No account found with that email address.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Online Bursary System</title>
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .forgot-password-container {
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
        
        .forgot-password-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 25px;
            padding: 3rem;
            box-shadow: var(--glass-shadow);
            transition: all 0.3s ease;
        }
        
        .forgot-password-card:hover {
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
        
        .password-type-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .password-type-option {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 1.5rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .password-type-option input {
            display: none;
        }
        
        .password-type-option.selected {
            border-color: var(--primary);
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.1), rgba(58, 12, 163, 0.1));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.2);
        }
        
        .password-type-option i {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            display: block;
        }
        
        .password-type-option.login-option i {
            color: var(--primary);
        }
        
        .password-type-option.submission-option i {
            color: var(--success);
        }
        
        .password-type-option div {
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: #333;
        }
        
        .password-type-option small {
            color: #666;
            font-size: 0.85rem;
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e9ecef;
        }
        
        .back-to-login a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        
        .back-to-login a:hover {
            color: var(--primary-dark);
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
            .forgot-password-card {
                padding: 2rem;
            }
            
            .logo h1 {
                font-size: 2rem;
            }
            
            .password-type-options {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="forgot-password-container">
        <div class="logo">
            <h1><i class="fas fa-receipt"></i> Bursary System</h1>
            <p>Reset your password</p>
        </div>
        
        <div class="forgot-password-card animate-in">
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
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required placeholder="Enter your registered email">
                </div>
                
                <div class="form-group">
                    <label>Select Password Type to Reset</label>
                    <div class="password-type-options">
                        <label class="password-type-option login-option selected" onclick="selectPasswordType('login')">
                            <input type="radio" name="password_type" value="login" checked>
                            <i class="fas fa-sign-in-alt"></i>
                            <div>Login Password</div>
                            <small>For signing into your account</small>
                        </label>
                        
                        <label class="password-type-option submission-option" onclick="selectPasswordType('submission')">
                            <input type="radio" name="password_type" value="submission">
                            <i class="fas fa-receipt"></i>
                            <div>Submission Password</div>
                            <small>For submitting receipts</small>
                        </label>
                    </div>
                </div>
                
                <button type="submit" class="btn">
                    <i class="fas fa-paper-plane"></i> Send Reset Link
                </button>
            </form>
            
            <div class="back-to-login">
                <p>Remember your password? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>

    <script>
        function selectPasswordType(type) {
            document.querySelectorAll('.password-type-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            const selectedOption = document.querySelector(`.password-type-option input[value="${type}"]`).parentElement;
            selectedOption.classList.add('selected');
            document.querySelector(`.password-type-option input[value="${type}"]`).checked = true;
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            selectPasswordType('login');
            
            // Add animation delay
            const animatedElements = document.querySelectorAll('.animate-in');
            animatedElements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>