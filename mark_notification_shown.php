<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!is_admin()) {
    http_response_code(403);
    exit();
}

if (isset($_GET['id'])) {
    $notification_id = $_GET['id'];
    $stmt = $conn->prepare("UPDATE notifications SET is_shown = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $_SESSION['user_id']);
    $stmt->execute();
}

http_response_code(200);
?>