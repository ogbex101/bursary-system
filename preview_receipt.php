<?php
// preview_receipt.php - Optimized receipt preview handler
define('ROOT_PATH', __DIR__);

// Security check - ensure the file is in the generated_receipts directory
$requested_file = $_GET['file'] ?? '';
$receipt_id = $_GET['id'] ?? 0;

// Validate file path
if (empty($requested_file) || !preg_match('/^receipt_\d+_\d+\.html$/', $requested_file)) {
    http_response_code(400);
    die('Invalid file request');
}

$file_path = ROOT_PATH . '/generated_receipts/' . $requested_file;

// Check if file exists and is readable
if (!file_exists($file_path) || !is_readable($file_path)) {
    http_response_code(404);
    die('Receipt file not found');
}

// Set appropriate headers for HTML content
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Output the file content with minimal processing
readfile($file_path);
?>