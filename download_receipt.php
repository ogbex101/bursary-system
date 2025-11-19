<?php
// download_receipt.php - Secure PDF download endpoint
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';

if (!isset($_GET['token']) || !isset($_GET['receipt_id'])) {
    header('HTTP/1.0 400 Bad Request');
    die("Invalid download request. Missing parameters.");
}

$token = trim($_GET['token']);
$receipt_id = intval($_GET['receipt_id']);

if (empty($token) || $receipt_id <= 0) {
    header('HTTP/1.0 400 Bad Request');
    die("Invalid download request. Invalid parameters.");
}

// Verify the token and receipt ownership
$stmt = $conn->prepare("
    SELECT r.generated_receipt_file, u.id as user_id, u.email, r.status
    FROM receipts r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.id = ? AND SHA1(CONCAT(r.id, u.email, 'receipt_download_salt')) = ? AND r.status = 'valid'
");
$stmt->bind_param("is", $receipt_id, $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    header('HTTP/1.0 404 Not Found');
    die("Invalid or expired download link. Please request a new link from the administration.");
}

$data = $result->fetch_assoc();
$filename = $data['generated_receipt_file'];

if (empty($filename)) {
    header('HTTP/1.0 404 Not Found');
    die("Receipt file not found. Please contact administration.");
}

$filepath = __DIR__ . '/generated_receipts/' . $filename;

if (!file_exists($filepath)) {
    header('HTTP/1.0 404 Not Found');
    die("Receipt file not found on server. Please contact administration.");
}

// Set headers for PDF download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="official_receipt_' . $receipt_id . '.pdf"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: no-cache, must-revalidate');
header('Expires: 0');
header('Pragma: public');

// Output the PDF file
readfile($filepath);
exit;
?>