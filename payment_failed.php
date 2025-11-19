<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';

if (!is_logged_in()) {
    redirect('login.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed - Online Bursary System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .error-container {
            max-width: 600px;
            margin: 50px auto;
            text-align: center;
            padding: 2rem;
        }
        .error-icon {
            font-size: 80px;
            color: #dc3545;
            margin-bottom: 1rem;
        }
        .error-message {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="submit_receipt.php">Try Again</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="error-container">
            <div class="error-message">
                <div class="error-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <h1>Payment Failed</h1>
                <p>We were unable to process your bursary payment.</p>
                
                <div style="margin: 2rem 0; padding: 1rem; background: #f8f9fa; border-radius: 5px;">
                    <h3><i class="fas fa-info-circle"></i> Possible reasons:</h3>
                    <ul style="text-align: left; margin: 1rem 0;">
                        <li>Insufficient funds in your account</li>
                        <li>Network connectivity issues</li>
                        <li>Payment was cancelled</li>
                        <li>Bank transfer not completed</li>
                    </ul>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem;">
                    <a href="submit_receipt.php" class="btn btn-primary">
                        <i class="fas fa-redo"></i> Try Payment Again
                    </a>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-tachometer-alt"></i> Back to Dashboard
                    </a>
                </div>
                
                <div style="margin-top: 2rem; padding: 1rem; background: #fff3cd; border-radius: 5px;">
                    <p><i class="fas fa-exclamation-triangle"></i> 
                    <strong>Need help?</strong> Contact support if the problem persists.</p>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Online Bursary System. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>