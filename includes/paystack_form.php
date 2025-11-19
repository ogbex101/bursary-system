<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Payment - Online Bursary System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Include the Paystack form CSS styles from your new code -->
    <style>
         :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --secondary: #f72585;
            --success: #4cc9f0;
            --warning: #f9c74f;
            --danger: #f94144;
        }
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
        
        /* Receipt Form */
        .receipt-form {
            max-width: 700px;
            margin: 0 auto;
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
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
            transform: translateY(-2px);
        }
        
        /* File Upload */
        .file-upload {
            border: 3px dashed #ddd;
            padding: 3rem 2rem;
            text-align: center;
            border-radius: 20px;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            cursor: pointer;
            background: rgba(248, 249, 250, 0.8);
            position: relative;
            overflow: hidden;
        }
        
        .file-upload:hover {
            border-color: var(--primary);
            background: rgba(67, 97, 238, 0.05);
            transform: translateY(-2px);
        }
        
        .file-upload.dragover {
            border-color: var(--primary);
            background: rgba(67, 97, 238, 0.1);
            transform: scale(1.02);
        }
        
        .file-upload i {
            font-size: 4rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
            display: block;
            opacity: 0.7;
        }
        
        .file-upload p {
            margin-bottom: 1rem;
            color: #666;
            font-size: 1.1rem;
        }
        
        /* Buttons */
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
        
        /* Alerts */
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
        
        /* File Name Display */
        #file-name {
            padding: 12px 15px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 10px;
            border-left: 4px solid var(--primary);
            font-weight: 500;
            color: #333;
            margin-top: 10px;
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
        
        /* Progress Bar */
        .upload-progress {
            width: 100%;
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            margin-top: 10px;
            overflow: hidden;
            display: none;
        }
        
        .progress-bar {
            height: 100%;
            background: linear-gradient(135deg, var(--primary), var(--success));
            border-radius: 3px;
            transition: width 0.3s ease;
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
            
            .card {
                padding: 1.5rem;
            }
            
            .file-upload {
                padding: 2rem 1rem;
            }
        }
        .payment-container {
            max-width: 500px;
            margin: 2rem auto;
        }
        
        .payment-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .payment-icon {
            font-size: 4rem;
            color: var(--success);
            margin-bottom: 1rem;
        }
        
        .amount-display {
            font-size: 3rem;
            font-weight: bold;
            color: var(--primary);
            margin: 1rem 0;
            transition: all 0.3s ease;
        }
        
        .benefits-list {
            text-align: left;
            margin: 2rem 0;
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
        }
        
        .benefits-list li {
            margin: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .alert-error {
            background: #fee;
            border: 1px solid var(--danger);
            color: var(--danger);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .btn {
            background: var(--primary);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }
        
        .payment-options {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .payment-option {
            text-align: center;
            padding: 1rem;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .payment-option:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        /* Include all the Paystack form CSS styles from your new submit_receipt.php */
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
        
        /* ... include all your Paystack form CSS styles ... */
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
                    <li><a href="submit_receipt.php" class="active">Make Payment</a></li>
                    <li><a href="receipt_history.php">Receipt History</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="payment-container">
            <div class="payment-card">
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
                
                <div class="payment-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                
                <h1>Complete Your Bursary Payment</h1>
                <p>Secure instant payment via Paystack</p>
                
                <form method="POST" action="" id="paymentForm">
                    <div class="form-group">
                        <label for="receipt_type">Payment Type *</label>
                        <select id="receipt_type" name="receipt_type" required onchange="updateAmount()">
                            <option value="">Select Payment Type</option>
                            <?php while ($type = $receipt_types->fetch_assoc()): ?>
                                <option value="<?php echo $type['id']; ?>" data-amount="<?php echo $type['amount']; ?>">
                                    <?php echo htmlspecialchars($type['name']); ?> - ₦<?php echo number_format($type['amount'], 2); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="amount-display" id="amountDisplay">
                        ₦0.00
                    </div>
                    
                    <div class="benefits-list">
                        <h3>✅ Instant Automated Processing:</h3>
                        <ul>
                            <li><i class="fas fa-bolt" style="color: var(--success);"></i> Immediate payment verification</li>
                            <li><i class="fas fa-file-pdf" style="color: var(--primary);"></i> Automatic PDF receipt generation</li>
                            <li><i class="fas fa-envelope" style="color: var(--secondary);"></i> Email notification with download link</li>
                            <li><i class="fas fa-shield-alt" style="color: var(--warning);"></i> Secure payment processing</li>
                            <li><i class="fas fa-check-circle" style="color: var(--success);"></i> No manual verification needed</li>
                            <li><i class="fas fa-sync" style="color: var(--primary);"></i> Webhook backup for 100% reliability</li>
                        </ul>
                    </div>
                    
                    <button type="submit" name="initiate_payment" class="btn" style="width: 100%; padding: 15px; font-size: 1.2rem;" id="payButton">
                        <i class="fas fa-lock"></i> Pay Securely with Paystack
                    </button>
                    
                    <div style="margin-top: 1rem; font-size: 0.9rem; color: #666; text-align: center;">
                        <i class="fas fa-info-circle"></i> You'll be redirected to Paystack for secure payment
                    </div>
                </form>
            </div>
            
            <div class="payment-card" style="margin-top: 2rem;">
                <h3><i class="fas fa-mobile-alt"></i> Multiple Payment Options</h3>
                <div class="payment-options">
                    <div class="payment-option">
                        <i class="fas fa-credit-card" style="font-size: 2rem; color: var(--primary);"></i>
                        <p><strong>Card Payment</strong></p>
                        <small>Visa, Mastercard, Verve</small>
                    </div>
                    <div class="payment-option">
                        <i class="fas fa-university" style="font-size: 2rem; color: var(--success);"></i>
                        <p><strong>Bank Transfer</strong></p>
                        <small>All Nigerian banks</small>
                    </div>
                    <div class="payment-option">
                        <i class="fas fa-mobile" style="font-size: 2rem; color: var(--secondary);"></i>
                        <p><strong>USSD</strong></p>
                        <small>*906*... for all banks</small>
                    </div>
                    <div class="payment-option">
                        <i class="fas fa-wallet" style="font-size: 2rem; color: var(--warning);"></i>
                        <p><strong>Mobile Money</strong></p>
                        <small>Various wallets</small>
                    </div>
                </div>
            </div>
            
            <!-- Webhook Explanation -->
            <div class="payment-card" style="margin-top: 2rem; background: #f0f8ff;">
                <h3><i class="fas fa-satellite-dish"></i> How It Works</h3>
                <div style="text-align: left; line-height: 1.6;">
                    <p><strong>1.</strong> You click "Pay with Paystack"</p>
                    <p><strong>2.</strong> You complete payment on Paystack's secure page</p>
                    <p><strong>3.</strong> <strong style="color: var(--success);">Webhook:</strong> Paystack instantly notifies our system (even if you close browser)</p>
                    <p><strong>4.</strong> System automatically generates your PDF receipt</p>
                    <p><strong>5.</strong> System automatically emails you the download link</p>
                    <p><strong>6.</strong> You receive receipt instantly - no waiting!</p>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Online Bursary System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function updateAmount() {
            const select = document.getElementById('receipt_type');
            const amountDisplay = document.getElementById('amountDisplay');
            const selectedOption = select.options[select.selectedIndex];
            
            if (selectedOption.value && selectedOption.getAttribute('data-amount')) {
                const amount = selectedOption.getAttribute('data-amount');
                amountDisplay.textContent = '₦' + parseFloat(amount).toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                amountDisplay.style.color = '#4361ee';
            } else {
                amountDisplay.textContent = '₦0.00';
                amountDisplay.style.color = '#666';
            }
        }

        document.addEventListener('DOMContentLoaded', updateAmount);
    </script>
</body>
</html>