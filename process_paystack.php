<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';
require_once 'includes/paystack_config.php';

session_start();

if (!is_logged_in()) {
    header('Content-Type: application/json');
    echo json_encode(['status' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    if ($action == 'initialize') {
        // Initialize Paystack payment
        $user_id = $_SESSION['user_id'];
        $email = $_SESSION['user_email'];
        $receipt_type_id = $input['receipt_type_id'] ?? 1;
        
        // Generate unique reference
        $reference = 'BURSARY_' . uniqid() . '_' . $user_id;
        
        // Create pending receipt record
        $stmt = $conn->prepare("INSERT INTO receipts (user_id, receipt_type_id, receipt_number, amount, payment_method, paystack_reference, paystack_status, payment_email, status) VALUES (?, ?, ?, ?, 'paystack', ?, 'pending', ?, 'processing')");
        
        $receipt_number = "PYSTK_" . $reference;
        $amount = BURSARY_AMOUNT;
        
        $stmt->bind_param("iissss", $user_id, $receipt_type_id, $receipt_number, $amount, $reference, $email);
        
        if ($stmt->execute()) {
            // Initialize Paystack payment
            $callback_url = BASE_URL . '/paystack_callback.php';
            $result = initializePaystackPayment($email, $amount, $reference, $callback_url);
            
            if ($result['status']) {
                echo json_encode($result);
            } else {
                // Delete the pending record if Paystack failed
                $conn->query("DELETE FROM receipts WHERE paystack_reference = '$reference'");
                echo json_encode(['status' => false, 'message' => 'Payment initialization failed: ' . $result['message']]);
            }
        } else {
            echo json_encode(['status' => false, 'message' => 'Database error: ' . $conn->error]);
        }
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => false, 'message' => 'Invalid request method']);
}
?>