<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!is_admin()) {
    http_response_code(403);
    exit();
}

// Mark all notifications as read and shown for current user
$stmt = $conn->prepare("UPDATE notifications SET is_read = 1, is_shown = 1 WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();

echo json_encode(['success' => true]);
?>