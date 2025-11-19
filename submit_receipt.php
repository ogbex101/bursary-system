<?php
// submit_receipt.php - UPDATED TO HANDLE BOTH METHODS
define('ROOT_PATH', __DIR__);
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';

// Redirect if not logged in
if (!is_logged_in()) {
    redirect('login.php');
}

// Get current submission method
$submission_method = 'manual';
$stmt = $conn->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'submission_method'");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $submission_method = $result->fetch_assoc()['setting_value'];
}

// FIXED: Correct upload directory path (for manual method)
$upload_dir = ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;

// Create uploads directory if it doesn't exist
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Get receipt types
$stmt = $conn->prepare("SELECT id, name, amount FROM receipt_types WHERE id != 7 ORDER BY name");
$stmt->execute();
$receipt_types = $stmt->get_result();

$error = '';
$success = '';

// Process receipt submission based on method
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($submission_method == 'manual') {
        // MANUAL SUBMISSION PROCESSING
        $receipt_type_id = $_POST['receipt_type'];
        $account_name = $_POST['account_name'];
        $amount = $_POST['amount'];
        $submission_password = $_POST['submission_password'];
        
        // Validate submission password
        if (!verify_submission_password($_SESSION['user_id'], $submission_password)) {
            $error = 'Invalid submission password';
        } else {
            // Handle file upload
            if (isset($_FILES['receipt_file']) && $_FILES['receipt_file']['error'] == UPLOAD_ERR_OK) {
                $file_name = $_FILES['receipt_file']['name'];
                $file_tmp = $_FILES['receipt_file']['tmp_name'];
                $file_size = $_FILES['receipt_file']['size'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                // Validate file
                if (!in_array($file_ext, ALLOWED_FILE_TYPES)) {
                    $error = 'File type not allowed. Please upload JPG, PNG, or PDF files.';
                } elseif ($file_size > MAX_FILE_SIZE) {
                    $error = 'File size too large. Maximum size is 5MB.';
                } else {
                    // Generate unique filename
                    $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
                    $upload_path = $upload_dir . $new_file_name;
                    
                    if (move_uploaded_file($file_tmp, $upload_path)) {
                        // Save receipt to database
                        $stmt = $conn->prepare("INSERT INTO receipts (user_id, receipt_type_id, receipt_number, amount, receipt_file, payment_method, status) VALUES (?, ?, ?, ?, ?, 'manual', 'processing')");
                        $stmt->bind_param("iisds", $_SESSION['user_id'], $receipt_type_id, $account_name, $amount, $new_file_name);
                        
                        if ($stmt->execute()) {
                            $success = 'Receipt submitted successfully! It will be reviewed by an administrator.';
                            // Clear form fields
                            $_POST = array();
                        } else {
                            $error = 'Error submitting receipt: ' . $conn->error;
                            // Remove uploaded file if database insert failed
                            unlink($upload_path);
                        }
                    } else {
                        $error = 'Error uploading file. Please try again.';
                    }
                }
            } else {
                $error = 'Please select a valid file to upload.';
            }
        }
    } else {
        // PAYSTACK SUBMISSION PROCESSING
        require_once 'includes/paystack_config.php';
        
        $receipt_type_id = $_POST['receipt_type'];
        
        // Get amount directly from database based on receipt type
        $stmt = $conn->prepare("SELECT amount FROM receipt_types WHERE id = ?");
        $stmt->bind_param("i", $receipt_type_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $type_data = $result->fetch_assoc();
            $amount = $type_data['amount'];
        } else {
            $amount = 0;
        }

        // Validate receipt type
        if (empty($receipt_type_id)) {
            $error = 'Please select a payment type';
        } elseif ($amount <= 0) {
            $error = 'Invalid amount for selected receipt type. Please contact administrator.';
        } elseif (!isPaystackConfigured()) {
            $error = 'Payment system is currently unavailable. Please try again later.';
        } else {
            // Generate unique reference
            $reference = 'BURSARY_' . uniqid() . '_' . $_SESSION['user_id'];
            
            // Create pending receipt record
            $stmt = $conn->prepare("INSERT INTO receipts (user_id, receipt_type_id, receipt_number, amount, payment_method, paystack_reference, paystack_status, payment_email, status) VALUES (?, ?, ?, ?, 'paystack', ?, 'pending', ?, 'processing')");
            
            $receipt_number = "PYSTK_" . $reference;
            $payment_email = $_SESSION['user_email'];
            
            if ($stmt) {
                $stmt->bind_param("iissss", $_SESSION['user_id'], $receipt_type_id, $receipt_number, $amount, $reference, $payment_email);
                
                if ($stmt->execute()) {
                    // Initialize Paystack payment
                    $callback_url = BASE_URL . '/paystack_callback.php';
                    $result = initializePaystackPayment($payment_email, $amount, $reference, $callback_url);
                    
                    if ($result['status']) {
                        // Redirect to Paystack payment page
                        header('Location: ' . $result['data']['authorization_url']);
                        exit();
                    } else {
                        $error = 'Payment initialization failed: ' . ($result['message'] ?? 'Unknown error');
                        // Delete the pending record
                        $conn->query("DELETE FROM receipts WHERE paystack_reference = '$reference'");
                    }
                } else {
                    $error = 'Database error: ' . $conn->error;
                }
            } else {
                $error = 'Database prepare error: ' . $conn->error;
            }
        }
    }
}

// Determine which form to display
if ($submission_method == 'paystack') {
    // Display Paystack form
    include 'includes/paystack_form.php';
} else {
    // Display Manual form
    include 'includes/manual_form.php';
}
?>