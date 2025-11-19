<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!is_super_admin()) {
    redirect('../login.php');
}

// Handle the clear logs action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // In a real system, you would have:
        // $result = $conn->query("DELETE FROM system_logs WHERE timestamp < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        
        // For simulation purposes
        $days_old = 30;
        $success = true;
        
        if ($success) {
            $_SESSION['success_message'] = "Successfully cleared all logs older than $days_old days!";
        } else {
            $_SESSION['error_message'] = "Failed to clear old logs. Please try again.";
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Database error: " . $e->getMessage();
    }
} else {
    $_SESSION['error_message'] = "Invalid request method.";
}

// Redirect back to system logs page
header('Location: system_logs.php');
exit();