<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';

// Redirect if not logged in
if (!is_logged_in()) {
    redirect('login.php');
}

// Initialize variables
$total_receipts = 0;
$valid_receipts = 0;
$processing_receipts = 0;
$invalid_receipts = 0;
$receipt_history = null;

// Get user's receipt history
try {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT r.*, rt.name as receipt_type FROM receipts r 
                           JOIN receipt_types rt ON r.receipt_type_id = rt.id 
                           WHERE r.user_id = ? ORDER BY r.submitted_at DESC");
    
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $receipt_history = $stmt->get_result();
        
        // Calculate stats only if we have results
        if ($receipt_history) {
            $total_receipts = $receipt_history->num_rows;
            
            // Reset pointer and count statuses
            $receipt_history->data_seek(0);
            while ($receipt = $receipt_history->fetch_assoc()) {
                if ($receipt['status'] == 'valid') $valid_receipts++;
                if ($receipt['status'] == 'processing') $processing_receipts++;
                if ($receipt['status'] == 'invalid') $invalid_receipts++;
            }
            // Reset pointer again for display
            $receipt_history->data_seek(0);
        }
    }
} catch (Exception $e) {
    error_log("Error in receipt_history.php: " . $e->getMessage());
    $error = "Unable to load receipt history. Please try again later.";
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt History - Online Bursary System</title>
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
        
        /* Stats Overview */
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-item {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--glass-shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }
        
        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .stat-number {
            display: block;
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        th, td {
            padding: 1rem 1.5rem;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        th {
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.85rem;
        }
        
        tr:hover {
            background: #f8f9fa;
            transform: scale(1.01);
            transition: all 0.2s ease;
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
        
        .badge-success {
            background: rgba(76, 201, 240, 0.15);
            color: var(--success);
            border: 1px solid rgba(76, 201, 240, 0.3);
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
        
        .badge-info {
            background: rgba(67, 97, 238, 0.15);
            color: var(--primary);
            border: 1px solid rgba(67, 97, 238, 0.3);
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }
        
        .btn-info {
            background: var(--primary);
            color: white;
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-warning {
            background: var(--warning);
            color: var(--dark);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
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
        
        .empty-state p {
            margin-bottom: 1.5rem;
        }
        
        /* Error State */
        .error-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--danger);
            background: rgba(249, 65, 68, 0.1);
            border-radius: 15px;
            border: 1px solid rgba(249, 65, 68, 0.3);
        }
        
        .error-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(10px);
            z-index: 10000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .modal-content {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            width: 95%;
            max-width: 900px;
            max-height: 90vh;
            box-shadow: var(--glass-shadow);
            animation: modalSlideIn 0.3s ease;
            display: flex;
            flex-direction: column;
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
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            color: white;
            border-radius: 20px 20px 0 0;
        }
        
        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .modal-body {
            flex: 1;
            padding: 2rem;
            overflow: auto;
        }
        
        .close-modal {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
        
        .close-modal:hover {
            background: rgba(255,255,255,0.2);
            transform: rotate(90deg);
        }
        
        /* PDF Viewer Styles */
        .pdf-viewer {
            width: 100%;
            height: 600px;
            border: none;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            background: white;
        }
        
        .pdf-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 400px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 10px;
            border: 2px dashed #dee2e6;
            color: #6c757d;
        }
        
        .pdf-placeholder i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .pdf-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(0,0,0,0.1);
        }
        
        /* File Type Indicators */
        .file-type-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-left: 8px;
        }
        
        .file-type-pdf {
            background: rgba(249, 65, 68, 0.15);
            color: var(--danger);
        }
        
        .file-type-image {
            background: rgba(67, 97, 238, 0.15);
            color: var(--primary);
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
            
            .stats-overview {
                grid-template-columns: repeat(2, 1fr);
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .pdf-viewer {
                height: 400px;
            }
            
            .modal-body {
                padding: 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .stats-overview {
                grid-template-columns: 1fr;
            }
            
            .card {
                padding: 1.5rem;
            }
            
            .pdf-viewer {
                height: 300px;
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
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="submit_receipt.php">Submit Receipt</a></li>
                    <li><a href="receipt_history.php" class="active">Receipt History</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

 <main class="container">
        <h1 class="page-title">Receipt History</h1>
        
        <!-- Stats Overview -->
        <div class="stats-overview">
            <div class="stat-item animate-in">
                <div class="stat-number"><?php echo $total_receipts; ?></div>
                <div class="stat-label">Total Receipts</div>
            </div>
            <div class="stat-item animate-in">
                <div class="stat-number"><?php echo $valid_receipts; ?></div>
                <div class="stat-label">Valid Receipts</div>
            </div>
            <div class="stat-item animate-in">
                <div class="stat-number"><?php echo $processing_receipts; ?></div>
                <div class="stat-label">Processing</div>
            </div>
            <div class="stat-item animate-in">
                <div class="stat-number"><?php echo $invalid_receipts; ?></div>
                <div class="stat-label">Invalid Receipts</div>
            </div>
        </div>

        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-history"></i>
                    Your Receipt Submissions
                </h2>
                <span class="badge badge-info"><?php echo $total_receipts; ?> Receipts</span>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="error-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Unable to Load Receipts</h3>
                    <p><?php echo $error; ?></p>
                    <p>Please try refreshing the page or contact support if the problem persists.</p>
                </div>
            <?php elseif ($receipt_history && $receipt_history->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Receipt Type</th>
                                <th>Account Name</th>
                                <th>Amount</th>
                                <th>Submission Date</th>
                                <th>Status</th>
                                <th>Official Receipt</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($receipt = $receipt_history->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($receipt['receipt_type']); ?></td>
                                    <td><?php echo htmlspecialchars($receipt['receipt_number']); ?></td>
                                    <td>₦<?php echo number_format($receipt['amount'], 2); ?></td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($receipt['submitted_at'])); ?></td>
                                    <td>
                                        <?php 
                                        $status_class = '';
                                        if ($receipt['status'] == 'valid') $status_class = 'badge-success';
                                        if ($receipt['status'] == 'processing') $status_class = 'badge-warning';
                                        if ($receipt['status'] == 'invalid') $status_class = 'badge-danger';
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <?php echo ucfirst($receipt['status']); ?>
                                        </span>
                                        <?php if ($receipt['admin_notes'] && $receipt['status'] == 'invalid'): ?>
                                            <br><small title="<?php echo htmlspecialchars($receipt['admin_notes']); ?>" style="color: #666; cursor: help;">
                                                <i class="fas fa-info-circle"></i> See notes
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($receipt['generated_receipt_file'])): ?>
                                            <a href="generated_receipts/<?php echo $receipt['generated_receipt_file']; ?>" 
                                               class="btn btn-success" download="official_receipt_<?php echo $receipt['receipt_number']; ?>.pdf">
                                                <i class="fas fa-download"></i> Download PDF
                                            </a>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Not Generated</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <!-- View Original Receipt Button -->
                                            <button type="button" class="btn btn-info" 
                                                    onclick="viewReceipt('<?php echo $receipt['receipt_file']; ?>', '<?php echo pathinfo($receipt['receipt_file'], PATHINFO_EXTENSION); ?>')">
                                                <i class="fas fa-eye"></i> View Original
                                                <span class="file-type-badge file-type-<?php echo pathinfo($receipt['receipt_file'], PATHINFO_EXTENSION) === 'pdf' ? 'pdf' : 'image'; ?>">
                                                    <?php echo strtoupper(pathinfo($receipt['receipt_file'], PATHINFO_EXTENSION)); ?>
                                                </span>
                                            </button>
                                            
                                            <!-- View Official Receipt Button (if available) -->
                                            <?php if (!empty($receipt['generated_receipt_file'])): ?>
                                                <button type="button" class="btn btn-warning" 
                                                        onclick="viewOfficialReceipt('<?php echo $receipt['generated_receipt_file']; ?>')">
                                                    <i class="fas fa-file-pdf"></i> View Official
                                                    <span class="file-type-badge file-type-pdf">PDF</span>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <?php if ($receipt['status'] == 'invalid'): ?>
                                                <a href="submit_receipt.php" class="btn btn-success">
                                                    <i class="fas fa-redo"></i> Resubmit
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-receipt"></i>
                    <h3>No Receipts Yet</h3>
                    <p>You haven't submitted any receipts yet.</p>
                    <a href="submit_receipt.php" class="btn" style="background: var(--primary); color: white; padding: 12px 24px;">
                        <i class="fas fa-plus"></i> Submit Your First Receipt
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Receipt View Modal -->
    <div class="modal" id="receiptModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-receipt"></i> <span id="modalTitle">View Receipt</span></h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div id="pdfViewerContainer">
                    <iframe id="pdfViewer" class="pdf-viewer" src="" frameborder="0"></iframe>
                </div>
                <div id="imageViewerContainer" style="display: none;">
                    <img id="imageViewer" src="" alt="Receipt" style="max-width: 100%; height: auto; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.2);">
                </div>
                <div id="unsupportedViewerContainer" style="display: none;">
                    <div class="pdf-placeholder">
                        <i class="fas fa-file"></i>
                        <h3>File Preview Not Available</h3>
                        <p>This file type cannot be previewed in the browser.</p>
                        <div class="pdf-actions">
                            <a id="downloadFile" href="#" class="btn btn-success" download>
                                <i class="fas fa-download"></i> Download File
                            </a>
                            <button class="btn btn-info" onclick="closeModal()">
                                <i class="fas fa-times"></i> Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Online Bursary System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function viewReceipt(fileName, fileType) {
            const filePath = 'uploads/' + fileName;
            const modal = document.getElementById('receiptModal');
            const modalTitle = document.getElementById('modalTitle');
            const pdfViewerContainer = document.getElementById('pdfViewerContainer');
            const imageViewerContainer = document.getElementById('imageViewerContainer');
            const unsupportedViewerContainer = document.getElementById('unsupportedViewerContainer');
            const pdfViewer = document.getElementById('pdfViewer');
            const imageViewer = document.getElementById('imageViewer');
            const downloadFile = document.getElementById('downloadFile');
            
            // Set modal title
            modalTitle.textContent = 'View Original Receipt';
            
            // Hide all viewers first
            pdfViewerContainer.style.display = 'none';
            imageViewerContainer.style.display = 'none';
            unsupportedViewerContainer.style.display = 'none';
            
            // Show appropriate viewer based on file type
            if (fileType.toLowerCase() === 'pdf') {
                // PDF file - use embedded PDF viewer
                pdfViewer.src = filePath + '#view=FitH&toolbar=1&navpanes=1';
                pdfViewerContainer.style.display = 'block';
            } else if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(fileType.toLowerCase())) {
                // Image file - display directly
                imageViewer.src = filePath;
                imageViewerContainer.style.display = 'block';
            } else {
                // Unsupported file type
                downloadFile.href = filePath;
                downloadFile.download = fileName;
                unsupportedViewerContainer.style.display = 'block';
            }
            
            // Show modal
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function viewOfficialReceipt(fileName) {
            const filePath = 'generated_receipts/' + fileName;
            const modal = document.getElementById('receiptModal');
            const modalTitle = document.getElementById('modalTitle');
            const pdfViewerContainer = document.getElementById('pdfViewerContainer');
            const imageViewerContainer = document.getElementById('imageViewerContainer');
            const unsupportedViewerContainer = document.getElementById('unsupportedViewerContainer');
            const pdfViewer = document.getElementById('pdfViewer');
            const downloadFile = document.getElementById('downloadFile');
            
            // Set modal title
            modalTitle.textContent = 'View Official Receipt';
            
            // Hide all viewers first
            pdfViewerContainer.style.display = 'none';
            imageViewerContainer.style.display = 'none';
            unsupportedViewerContainer.style.display = 'none';
            
            // Official receipts are always PDFs
            pdfViewer.src = filePath + '#view=FitH&toolbar=1&navpanes=1';
            pdfViewerContainer.style.display = 'block';
            
            // Show modal
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal() {
            const modal = document.getElementById('receiptModal');
            const pdfViewer = document.getElementById('pdfViewer');
            
            // Hide modal
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
            
            // Clear PDF viewer to stop any ongoing loading
            pdfViewer.src = '';
        }
        
        // Close modal when clicking outside content
        window.onclick = function(event) {
            const modal = document.getElementById('receiptModal');
            if (event.target === modal) {
                closeModal();
            }
        };
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            // Add staggered animations
            const animatedElements = document.querySelectorAll('.animate-in');
            animatedElements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>