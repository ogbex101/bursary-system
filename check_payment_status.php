<?php
// check_payment_status.php
define('ROOT_PATH', dirname(__FILE__));
require_once ROOT_PATH . '/includes/config.php';
require_once ROOT_PATH . '/includes/database.php';
require_once ROOT_PATH . '/includes/paystack_config.php';

header('Content-Type: application/json');

if (!isset($_GET['reference'])) {
    echo json_encode(['success' => false, 'message' => 'No reference provided']);
    exit;
}

$reference = $_GET['reference'];

try {
    // Verify payment with Paystack
    $result = verifyPaystackPayment($reference);
    
    if ($result['status']) {
        $payment_data = $result['data'];
        $paystack_status = $payment_data['status'];
        $amount_paid = $payment_data['amount'] / 100;
        $payment_channel = $payment_data['channel'];
        $paid_at = $payment_data['paid_at'];
        
        // Update database based on payment status
        if ($paystack_status === 'success') {
            // Payment successful
            $stmt = $conn->prepare("UPDATE receipts SET paystack_status = 'success', status = 'valid', amount = ?, payment_channel = ?, paid_at = ?, processed_at = NOW() WHERE paystack_reference = ?");
            $stmt->bind_param("dsss", $amount_paid, $payment_channel, $paid_at, $reference);
            
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                // Get receipt ID for processing
                $stmt = $conn->prepare("SELECT id, user_id FROM receipts WHERE paystack_reference = ?");
                $stmt->bind_param("s", $reference);
                $stmt->execute();
                $receipt_result = $stmt->get_result();
                
                if ($receipt_result->num_rows == 1) {
                    $receipt = $receipt_result->fetch_assoc();
                    $receipt_id = $receipt['id'];
                    $user_id = $receipt['user_id'];
                    
                    // Generate PDF receipt
                    require_once ROOT_PATH . '/receipt_generator.php';
                    $pdf_result = generateOfficialReceipt($receipt_id);
                    
                    // Send email notification
                    require_once ROOT_PATH . '/includes/mailer.php';
                    $email_result = send_receipt_validated_with_download($user_id, $receipt_id);
                    
                    echo json_encode([
                        'success' => true, 
                        'message' => 'Payment verified successfully! Receipt processed.',
                        'status' => 'success'
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Payment verified but database update failed',
                    'status' => 'success'
                ]);
            }
        } else {
            // Payment failed or abandoned
            $stmt = $conn->prepare("UPDATE receipts SET paystack_status = ? WHERE paystack_reference = ?");
            $stmt->bind_param("ss", $paystack_status, $reference);
            $stmt->execute();
            
            echo json_encode([
                'success' => false, 
                'message' => 'Payment status: ' . $paystack_status,
                'status' => $paystack_status
            ]);
        }
    } else {
        // Paystack API error
        echo json_encode([
            'success' => false, 
            'message' => 'Paystack API error: ' . ($result['message'] ?? 'Unknown error'),
            'status' => 'api_error'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error checking payment: ' . $e->getMessage(),
        'status' => 'error'
    ]);
}
?>