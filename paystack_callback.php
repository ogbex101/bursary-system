<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/paystack_config.php';
require_once 'includes/mailer.php';
require_once 'receipt_generator.php';

// Verify payment and process automatically
if (isset($_GET['reference'])) {
    $reference = $_GET['reference'];
    
    // Verify payment with Paystack
    $result = verifyPaystackPayment($reference);
    
    if ($result['status'] && $result['data']['status'] == 'success') {
        // Payment successful
        $amount_paid = $result['data']['amount'] / 100;
        $payment_channel = $result['data']['channel'];
        $paid_at = $result['data']['paid_at'];
        
        // Update receipt record
        $stmt = $conn->prepare("UPDATE receipts SET status = 'valid', paystack_status = 'success', amount = ?, payment_channel = ?, paid_at = ?, processed_at = NOW() WHERE paystack_reference = ?");
        $stmt->bind_param("dsss", $amount_paid, $payment_channel, $paid_at, $reference);
        
        if ($stmt->execute()) {
            // Get receipt ID for email and PDF generation
            $stmt = $conn->prepare("SELECT id, user_id FROM receipts WHERE paystack_reference = ?");
            $stmt->bind_param("s", $reference);
            $stmt->execute();
            $receipt_result = $stmt->get_result();
            
            if ($receipt_result->num_rows == 1) {
                $receipt = $receipt_result->fetch_assoc();
                $receipt_id = $receipt['id'];
                $user_id = $receipt['user_id'];
                
                // Generate official receipt PDF
                $receipt_file = generateOfficialReceipt($receipt_id);
                
                // Send email with download link
                if ($receipt_file) {
                    send_receipt_validated_with_download($user_id, $receipt_id);
                }
                
                // Return success for AJAX calls
                if (isset($_GET['ajax'])) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'message' => 'Payment verified successfully']);
                    exit();
                }
                
                // Redirect to success page
                header('Location: payment_success.php?reference=' . $reference);
                exit();
            }
        }
    }
    
    // If we get here, payment failed
    $stmt = $conn->prepare("UPDATE receipts SET status = 'invalid', paystack_status = 'failed' WHERE paystack_reference = ?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    
    // Return failure for AJAX calls
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Payment verification failed']);
        exit();
    }
    
    header('Location: payment_failed.php');
    exit();
}

// Invalid access
header('Location: dashboard.php');
?>