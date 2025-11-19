<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Receipt - Online Bursary System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Include the manual form CSS styles from your previous code -->
    <style>
        /* Include all the manual form CSS styles from your previous submit_receipt.php */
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
        
        /* ... include all your manual form CSS styles ... */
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
                    <li><a href="submit_receipt.php" class="active">Submit Receipt</a></li>
                    <li><a href="receipt_history.php">Receipt History</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1 class="page-title">Submit Receipt</h1>
        
        <div class="card animate-in receipt-form">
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
            
            <form method="POST" action="" enctype="multipart/form-data" id="receiptForm">
                <div class="form-group">
                    <label for="receipt_type">Receipt Type *</label>
                    <select id="receipt_type" name="receipt_type" required>
                        <option value="">Select Receipt Type</option>
                        <?php 
                        $receipt_types->data_seek(0);
                        while ($type = $receipt_types->fetch_assoc()): ?>
                            <option value="<?php echo $type['id']; ?>" <?php echo (isset($_POST['receipt_type']) && $_POST['receipt_type'] == $type['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="account_name">Account Name *</label>
                    <input type="text" id="account_name" name="account_name" 
                           value="<?php echo htmlspecialchars($_POST['account_name'] ?? ''); ?>" 
                           required placeholder="Enter account name">
                </div>
                
                <div class="form-group">
                    <label for="amount">Amount (₦) *</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0" 
                           value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" 
                           required placeholder="0.00">
                </div>
                
                <div class="form-group">
                    <label>Upload Receipt *</label>
                    <div class="file-upload" id="fileUploadArea" onclick="document.getElementById('receipt_file').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload or drag and drop</p>
                        <p>JPG, PNG, PDF (Max. 5MB)</p>
                        <button type="button" class="btn">
                             Choose File
                        </button>
                    </div>
                    <input type="file" id="receipt_file" name="receipt_file" 
                           accept=".jpg,.jpeg,.png,.pdf" required style="display: none;"
                           onchange="handleFileSelect(this.files[0])">
                    <div id="file-name" style="display: none;">
                        <i class="fas fa-file"></i> <span id="fileNameText"></span>
                    </div>
                    <div class="upload-progress" id="uploadProgress">
                        <div class="progress-bar" id="progressBar"></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="submission_password">Submission Password *</label>
                    <input type="password" id="submission_password" name="submission_password" 
                           required placeholder="Enter your submission password">
                    <small style="color: #6c757d; display: block; margin-top: 5px;">Enter your submission password to confirm receipt submission</small>
                </div>
                
                <button type="submit" class="btn" style="width: 100%;" id="submitButton">
                    <i class="fas fa-paper-plane"></i> Submit Receipt
                </button>
            </form>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Online Bursary System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Include all the manual form JavaScript from your previous code
        function handleFileSelect(file) {
            const fileName = file ? file.name : 'No file chosen';
            const fileDisplay = document.getElementById('file-name');
            const fileNameText = document.getElementById('fileNameText');
            const fileUploadArea = document.getElementById('fileUploadArea');
            
            if (file) {
                fileNameText.textContent = fileName;
                fileDisplay.style.display = 'block';
                fileUploadArea.innerHTML = `
                    <i class="fas fa-check-circle" style="color: var(--success);"></i>
                    <p>File selected successfully!</p>
                    <p>${fileName}</p>
                    <button type="button" class="btn">
                        <i class="fas fa-sync"></i> Change File
                    </button>
                `;
            }
        }
        
        function simulateUpload() {
            const progressBar = document.getElementById('progressBar');
            const uploadProgress = document.getElementById('uploadProgress');
            const submitButton = document.getElementById('submitButton');
            
            uploadProgress.style.display = 'block';
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
            
            let progress = 0;
            const interval = setInterval(() => {
                progress += Math.random() * 10;
                if (progress >= 100) {
                    progress = 100;
                    clearInterval(interval);
                    setTimeout(() => {
                        uploadProgress.style.display = 'none';
                        submitButton.disabled = false;
                        submitButton.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Receipt';
                    }, 500);
                }
                progressBar.style.width = progress + '%';
            }, 200);
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const fileUploadArea = document.getElementById('fileUploadArea');
            const fileInput = document.getElementById('receipt_file');
            
            // Drag and drop functionality
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, preventDefaults, false);
                document.body.addEventListener(eventName, preventDefaults, false);
            });
            
            ['dragenter', 'dragover'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, highlight, false);
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, unhighlight, false);
            });
            
            fileUploadArea.addEventListener('drop', handleDrop, false);
            
            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            function highlight() {
                fileUploadArea.classList.add('dragover');
            }
            
            function unhighlight() {
                fileUploadArea.classList.remove('dragover');
            }
            
            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                fileInput.files = files;
                handleFileSelect(files[0]);
                unhighlight();
            }
            
            // Form submission with upload simulation
            document.getElementById('receiptForm').addEventListener('submit', function(e) {
                const file = fileInput.files[0];
                if (file) {
                    e.preventDefault();
                    simulateUpload();
                    // Submit form after upload simulation
                    setTimeout(() => {
                        this.submit();
                    }, 1500);
                }
            });
            
            // Add animation delay
            const animatedElements = document.querySelectorAll('.animate-in');
            animatedElements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>