<?php
// view_receipt.php - Proxy for viewing HTML receipts
if (isset($_GET['file'])) {
    $file = basename($_GET['file']);
    $filepath = __DIR__ . '/generated_receipts/' . $file;
    
    if (file_exists($filepath) && pathinfo($filepath, PATHINFO_EXTENSION) === 'html') {
        header('Content-Type: text/html; charset=utf-8');
        readfile($filepath);
        exit;
    }
}
header('HTTP/1.0 404 Not Found');
echo 'File not found';
?>