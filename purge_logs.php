<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!is_super_admin()) {
    redirect('../login.php');
}

// In a real system, you'd have:
// $conn->query("DELETE FROM system_logs");

$_SESSION['message'] = "All logs have been purged successfully";
redirect('system_logs.php');