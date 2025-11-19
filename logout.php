<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';
session_start();

// Clear verification session
if (isset($_SESSION['verification_verified'])) {
    unset($_SESSION['verification_verified']);
    unset($_SESSION['verification_time']);
}

// ... rest of your logout code ...
session_destroy();
redirect('login.php');
// Logout user
logout();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging Out - Online Bursary System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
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
        
        .logout-container {
            text-align: center;
            color: white;
            max-width: 500px;
            width: 100%;
        }
        
        .logout-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 25px;
            padding: 3rem;
            box-shadow: var(--glass-shadow);
            transition: all 0.3s ease;
        }
        
        .logout-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        .logo {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .spinner {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(67, 97, 238, 0.3);
            border-top: 4px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 2rem;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        h1 {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: #333;
        }
        
        p {
            font-size: 1.1rem;
            color: #666;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .redirect-message {
            background: rgba(67, 97, 238, 0.1);
            padding: 1rem;
            border-radius: 10px;
            margin-top: 2rem;
        }
        
        .redirect-message a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        
        .redirect-message a:hover {
            text-decoration: underline;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-in {
            animation: fadeIn 0.6s ease forwards;
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <div class="logout-card animate-in">
            <div class="logo">
                <i class="fas fa-receipt"></i> Bursary System
            </div>
            
            <div class="spinner"></div>
            
            <h1>Logging You Out</h1>
            <p>You are being securely logged out of your account. Please wait a moment...</p>
            
            <div class="redirect-message">
                <p>If you are not redirected automatically, <a href="index.php">click here</a> to go to the home page.</p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Redirect to login page after 3 seconds
            setTimeout(function() {
                window.location.href = 'index.php';
            }, 3000);
        });
    </script>
</body>
</html>