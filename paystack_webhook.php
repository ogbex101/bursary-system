<?php
// paystack_webhook.php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/paystack_config.php';
require_once 'includes/mailer.php';
require_once 'receipt_generator.php';

// Get input data
$input = file_get_contents("php://input");
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

// Log webhook attempt
error_log("🔔 Webhook called: " . date('Y-m-d H:i:s'));

// Verify webhook signature
if ($signature !== hash_hmac('sha512', $input, PAYSTACK_SECRET_KEY)) {
    error_log("❌ Webhook signature verification failed");
    http_response_code(401);
    exit;
}

$event = json_decode($input, true);
error_log("📨 Webhook event: " . $event['event']);

// Handle charge.success event
if ($event['event'] === 'charge.success') {
    $reference = $event['data']['reference'];
    $amount_paid = $event['data']['amount'] / 100;
    $payment_channel = $event['data']['channel'];
    $paid_at = $event['data']['paid_at'];
    
    error_log("✅ Processing successful payment: $reference");
    
    // Update receipt record
    $stmt = $conn->prepare("UPDATE receipts SET status = 'valid', paystack_status = 'success', amount = ?, payment_channel = ?, paid_at = ?, processed_at = NOW() WHERE paystack_reference = ? AND paystack_status = 'pending'");
    $stmt->bind_param("dsss", $amount_paid, $payment_channel, $paid_at, $reference);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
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
            $pdf_result = generateOfficialReceipt($receipt_id);
            error_log("📄 PDF generation result: " . ($pdf_result ? 'Success' : 'Failed'));
            
            // Send email with download link
            $email_result = send_receipt_validated_with_download($user_id, $receipt_id);
            error_log("📧 Email sending result: " . ($email_result ? 'Success' : 'Failed'));
            
            error_log("🎉 Webhook processing completed for: $reference");
        }
    } else {
        error_log("❌ No pending receipt found for: $reference");
    }
}

http_response_code(200);
echo "Webhook processed successfully";
?>