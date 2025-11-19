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

// Process registration form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $submission_password = $_POST['submission_password'];
    $matric_number = $_POST['matric_number'];
    $department = $_POST['department'];
    $level = $_POST['level'];
    
    // Validate inputs
    if (empty($name) || empty($email) || empty($password) || empty($submission_password) || 
        empty($matric_number) || empty($department) || empty($level)) {
        $error = 'All fields are required';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Register user
        $result = register($name, $email, $password, $submission_password, $matric_number, $department, $level);
        
        if ($result === true) {
            $success = 'Account created successfully. You can now <a href="login.php">login</a>.';
        } else {
            $error = $result;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Online Bursary System</title>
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
        
        .register-container {
            width: 100%;
            max-width: 800px;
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
        
        .register-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 25px;
            padding: 3rem;
            box-shadow: var(--glass-shadow);
            transition: all 0.3s ease;
        }
        
        .register-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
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
        
        input, select {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        input:focus, select:focus {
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
        
        .login-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e9ecef;
        }
        
        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        
        .login-link a:hover {
            color: var(--primary-dark);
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
        
        .password-requirements {
            margin-top: 5px;
            font-size: 0.85rem;
            color: #666;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 2px;
        }
        
        .requirement.met {
            color: #43aa8b;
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
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .register-card {
                padding: 2rem;
            }
            
            .logo h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">
            <h1><i class="fas fa-receipt"></i> Bursary System</h1>
            <p>Create your student account</p>
        </div>
        
        <div class="register-card animate-in">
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
            
            <form method="POST" action="" id="registerForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required
                               oninput="checkPasswordMatch()">
                        <small style="color: #666; display: block; margin-top: 5px;" id="passwordMatchText"></small>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="submission_password">Submission Password *</label>
                    <input type="password" id="submission_password" name="submission_password" required
                           oninput="checkSubmissionPasswordStrength(this.value)">
                    <div class="password-strength">
                        <div class="password-strength-bar" id="submissionPasswordStrengthBar"></div>
                    </div>
                    <div class="password-requirements" id="submissionPasswordRequirements">
                        <div class="requirement" id="reqLength">
                            <i class="fas fa-times" style="color: #f94144;"></i>
                            <span>At least 8 characters</span>
                        </div>
                        <div class="requirement" id="reqUpper">
                            <i class="fas fa-times" style="color: #f94144;"></i>
                            <span>Uppercase letter</span>
                        </div>
                        <div class="requirement" id="reqLower">
                            <i class="fas fa-times" style="color: #f94144;"></i>
                            <span>Lowercase letter</span>
                        </div>
                        <div class="requirement" id="reqNumber">
                            <i class="fas fa-times" style="color: #f94144;"></i>
                            <span>Number</span>
                        </div>
                        <div class="requirement" id="reqSpecial">
                            <i class="fas fa-times" style="color: #f94144;"></i>
                            <span>Special character</span>
                        </div>
                    </div>
                    <small style="color: #666; display: block; margin-top: 5px;">
                        This password will be required when submitting receipts. Must include uppercase, lowercase, number, and special character.
                    </small>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="matric_number">Matric Number *</label>
                        <input type="text" id="matric_number" name="matric_number" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="department">Department *</label>
                        <input type="text" id="department" name="department" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="level">Level *</label>
                    <select id="level" name="level" required>
                        <option value="">Select Level</option>
                        <option value="100">ND I</option>
                        <option value="200">ND II</option>
                        <option value="300">HND I</option>
                        <option value="400">HND II</option>
                      
                    </select>
                </div>
                
                <button type="submit" class="btn">Register</button>
            </form>
            
            <div class="login-link">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>

    <script>
        function checkSubmissionPasswordStrength(password) {
            const strengthBar = document.getElementById('submissionPasswordStrengthBar');
            const requirements = {
                length: password.length >= 8,
                upper: /[A-Z]/.test(password),
                lower: /[a-z]/.test(password),
                number: /\d/.test(password),
                special: /[!@#$%^&*?_~]/.test(password)
            };
            
            // Update requirement indicators
            document.getElementById('reqLength').className = requirements.length ? 'requirement met' : 'requirement';
            document.getElementById('reqUpper').className = requirements.upper ? 'requirement met' : 'requirement';
            document.getElementById('reqLower').className = requirements.lower ? 'requirement met' : 'requirement';
            document.getElementById('reqNumber').className = requirements.number ? 'requirement met' : 'requirement';
            document.getElementById('reqSpecial').className = requirements.special ? 'requirement met' : 'requirement';
            
            // Update icons
            document.querySelectorAll('.requirement.met i').forEach(icon => {
                icon.className = 'fas fa-check';
                icon.style.color = '#43aa8b';
            });
            
            document.querySelectorAll('.requirement:not(.met) i').forEach(icon => {
                icon.className = 'fas fa-times';
                icon.style.color = '#f94144';
            });
            
            // Calculate strength
            const metCount = Object.values(requirements).filter(Boolean).length;
            const strength = (metCount / 5) * 100;
            
            // Update strength bar
            if (strength <= 20) {
                strengthBar.style.width = '20%';
                strengthBar.style.background = '#f94144';
            } else if (strength <= 40) {
                strengthBar.style.width = '40%';
                strengthBar.style.background = '#f94144';
            } else if (strength <= 60) {
                strengthBar.style.width = '60%';
                strengthBar.style.background = '#f9c74f';
            } else if (strength <= 80) {
                strengthBar.style.width = '80%';
                strengthBar.style.background = '#4cc9f0';
            } else {
                strengthBar.style.width = '100%';
                strengthBar.style.background = '#43aa8b';
            }
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchText = document.getElementById('passwordMatchText');
            
            if (confirmPassword === '') {
                matchText.textContent = '';
                matchText.style.color = '#666';
            } else if (password === confirmPassword) {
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
            document.getElementById('registerForm').addEventListener('submit', function(e) {
                const submissionPassword = document.getElementById('submission_password').value;
                
                // Validate submission password strength
                const hasUpperCase = /[A-Z]/.test(submissionPassword);
                const hasLowerCase = /[a-z]/.test(submissionPassword);
                const hasNumbers = /\d/.test(submissionPassword);
                const hasSpecialChar = /[!@#$%^&*?_~]/.test(submissionPassword);
                const hasMinLength = submissionPassword.length >= 8;
                
                if (!hasUpperCase || !hasLowerCase || !hasNumbers || !hasSpecialChar || !hasMinLength) {
                    e.preventDefault();
                    alert('Submission password must be at least 8 characters long and contain uppercase, lowercase, number, and special character!');
                    return false;
                }
            });
        });
    </script>
</body>
</html>