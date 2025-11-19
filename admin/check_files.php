<?php
// admin/check_files.php - SECURE version
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/includes/config.php';
require_once ROOT_PATH . '/includes/database.php'; // This already creates $conn
require_once ROOT_PATH . '/includes/auth.php';

// Redirect if not admin
if (!is_admin()) {
    header('Location: login.php');
    exit();
}

// Check if this is an AJAX request
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    $result = [];
    
    // Check directories
    $directories = [
        'uploads' => ROOT_PATH . '/uploads',
        'generated_receipts' => ROOT_PATH . '/generated_receipts'
    ];
    
    foreach ($directories as $name => $dir) {
        $result[$name] = [
            'exists' => is_dir($dir),
            'writable' => is_writable($dir),
            'file_count' => is_dir($dir) ? count(scandir($dir)) - 2 : 0
        ];
    }
    
    // Use the existing $conn connection instead of creating a new one
    $db_result = $conn->query("SELECT id, receipt_file, generated_receipt_file FROM receipts ORDER BY id DESC LIMIT 3");
    $receipts = [];
    
    if ($db_result) {
        while ($row = $db_result->fetch_assoc()) {
            $receipts[] = [
                'id' => $row['id'],
                'original_exists' => file_exists(ROOT_PATH . '/uploads/' . $row['receipt_file']),
                'generated_exists' => !empty($row['generated_receipt_file']) ? 
                    file_exists(ROOT_PATH . '/generated_receipts/' . $row['generated_receipt_file']) : false
            ];
        }
    } else {
        // Handle query error
        $receipts[] = ['error' => 'Database query failed: ' . $conn->error];
    }
    
    $result['receipts'] = $receipts;
    echo json_encode($result);
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>File System Check</title>
    <style>
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        .info-box { 
            background: #f8f9fa; 
            padding: 15px; 
            margin: 10px 0; 
            border-radius: 5px;
            border-left: 4px solid #007bff;
        }
    </style>
</head>
<body>
    <h1>File System Diagnostics</h1>
    
    <div class="info-box">
        <strong>Server Information:</strong><br>
        Document Root: <?php echo $_SERVER['DOCUMENT_ROOT']; ?><br>
        ROOT_PATH: <?php echo ROOT_PATH; ?><br>
        PHP Version: <?php echo phpversion(); ?>
    </div>
    
    <div id="results">Loading...</div>
    
    <script>
        function loadFileCheck() {
            fetch('check_files.php?ajax=1')
                .then(response => response.json())
                .then(data => {
                    let html = '<h2>Directory Status</h2>';
                    
                    // Directory status
                    for (const [name, info] of Object.entries(data)) {
                        if (name === 'receipts') continue;
                        
                        html += `<div class="info-box">
                            <h3>/${name}/ Directory</h3>
                            <p>Exists: <span class="${info.exists ? 'success' : 'error'}">${info.exists ? '✓ YES' : '✗ NO'}</span></p>
                            <p>Writable: <span class="${info.writable ? 'success' : 'error'}">${info.writable ? '✓ YES' : '✗ NO'}</span></p>
                            <p>Number of files: ${info.file_count}</p>
                        </div>`;
                    }
                    
                    // Receipt files status
                    html += '<h2>Recent Receipt Files</h2>';
                    if (data.receipts && data.receipts.length > 0) {
                        data.receipts.forEach(receipt => {
                            if (receipt.error) {
                                html += `<div class="info-box error">${receipt.error}</div>`;
                            } else {
                                html += `<div class="info-box">
                                    <h4>Receipt #${receipt.id}</h4>
                                    <p>Original receipt: <span class="${receipt.original_exists ? 'success' : 'error'}">${receipt.original_exists ? '✓ FOUND' : '✗ MISSING'}</span></p>
                                    <p>Generated receipt: <span class="${receipt.generated_exists ? 'success' : receipt.generated_exists === false ? 'warning' : 'error'}">${receipt.generated_exists ? '✓ FOUND' : receipt.generated_exists === false ? '⏳ NOT GENERATED' : '✗ MISSING'}</span></p>
                                </div>`;
                            }
                        });
                    } else {
                        html += '<p>No receipts found in database.</p>';
                    }
                    
                    document.getElementById('results').innerHTML = html;
                })
                .catch(error => {
                    document.getElementById('results').innerHTML = 
                        '<div class="error">Error loading file check: ' + error + '</div>';
                });
        }
        
        // Load on page load
        loadFileCheck();
    </script>
</body>
</html>