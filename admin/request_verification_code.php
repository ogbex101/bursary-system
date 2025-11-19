<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!is_admin()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'request_code') {
    header('Content-Type: application/json');
    
    try {
        if (create_code_request($_SESSION['user_id'])) {
            echo json_encode(['success' => true, 'message' => 'Request sent successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create request']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}