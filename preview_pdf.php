<?php
// preview_pdf.php
define('ROOT_PATH', dirname(__DIR__));

if (isset($_GET['file'])) {
    $file = basename($_GET['file']);
    $filepath = ROOT_PATH . '/generated_receipts/' . $file;
    
    if (file_exists($filepath) && pathinfo($filepath, PATHINFO_EXTENSION) === 'pdf') {
        header('Content-type: application/pdf');
        header('Content-Disposition: inline; filename="' . $file . '"');
        header('Content-Transfer-Encoding: binary');
        header('Accept-Ranges: bytes');
        readfile($filepath);
        exit;
    }
}

// If PDF can't be displayed, show error
header('Content-type: text/html');
?>
<!DOCTYPE html>
<html>
<head>
    <title>PDF Preview Error</title>
</head>
<body>
    <div style="text-align: center; padding: 50px;">
        <h2>Unable to preview PDF</h2>
        <p>The PDF file could not be displayed in the browser.</p>
        <p>Please download the file to view it.</p>
        <button onclick="window.close()">Close</button>
    </div>
</body>
</html>