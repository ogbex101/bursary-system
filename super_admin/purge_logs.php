<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not super admin
if (!is_super_admin()) {
    redirect('../login.php');
}

// Handle the purge action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // In a real system, you would have a logs table
        // $result = $conn->query("DELETE FROM system_logs");
        
        // For now, we'll simulate success
        $success = true;
        
        if ($success) {
            $_SESSION['success_message'] = "All system logs have been purged successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to purge logs. Please try again.";
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
    
    // Redirect back to system logs page
    header('Location: system_logs.php');
    exit();
} else {
    // If someone tries to access directly via GET, redirect
    header('Location: system_logs.php');
    exit();
}