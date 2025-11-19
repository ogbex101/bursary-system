<?php
require_once 'config.php';

// Include PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load PHPMailer classes
require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

// Email templates to avoid rebuilding HTML each time
$email_templates = [
    'password_reset' => "
    <html>
    <head>
        <title>Password Reset Request</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #4361ee, #3a0ca3); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 30px; background: #f9f9f9; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #4361ee, #3a0ca3); color: white; text-decoration: none; border-radius: 5px; font-weight: bold; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Online Bursary System</h1>
                <p>Password Reset Request</p>
            </div>
            <div class='content'>
                <h2>Hello {name},</h2>
                <p>You have requested to reset your <strong>{password_type_text}</strong> {purpose}.</p>
                <p>Click the button below to reset your password:</p>
                <p style='text-align: center; margin: 30px 0;'>
                    <a href='{reset_link}' class='button'>Reset Password</a>
                </p>
                <p>This link will expire in 1 hour for security reasons.</p>
                <p>If you didn't request this password reset, please ignore this email. Your account remains secure.</p>
                <p><strong>Note:</strong> If the button above doesn't work, copy and paste the following link into your browser:</p>
                <p style='word-break: break-all; background: #eee; padding: 10px; border-radius: 5px;'>{reset_link}</p>
            </div>
            <div class='footer'>
                <p>&copy; {year} Online Bursary System. All rights reserved.</p>
                <p>This is an automated message, please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>
    ",
    
    'receipt_status' => "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #4361ee; color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; }
            .footer { background: #eee; padding: 10px; text-align: center; font-size: 12px; }
            .status-valid { color: #4cc9f0; font-weight: bold; }
            .status-invalid { color: #f94144; font-weight: bold; }
            .status-processing { color: #f9c74f; font-weight: bold; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Online Bursary System</h1>
            </div>
            <div class='content'>
                <h2>{title}</h2>
                <p>Dear {name},</p>
                <p>Your <strong>{receipt_type}</strong> with receipt number <strong>{receipt_number}</strong> has been <span class='{status_class}'>{status_message}</span>.</p>
                <p>{additional_message}</p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>
    ",
    
    'receipt_valid_with_download' => "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #4361ee; color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; }
            .footer { background: #eee; padding: 10px; text-align: center; font-size: 12px; }
            .status-valid { color: #4cc9f0; font-weight: bold; }
            .button { display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #4361ee, #3a0ca3); 
                     color: white; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 10px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Online Bursary System</h1>
            </div>
            <div class='content'>
                <h2>Receipt Validated Successfully!</h2>
                <p>Dear {name},</p>
                <p>Your <strong>{receipt_type}</strong> with receipt number <strong>{receipt_number}</strong> has been 
                   <span class='status-valid'>validated successfully</span>.</p>
                
                <p>You can now download your official receipt by clicking the button below:</p>
                
                <p style='text-align: center; margin: 25px 0;'>
                    <a href='{download_link}' class='button'>Download Official Receipt</a>
                </p>
                
                <p><strong>Note:</strong> This download link will expire after 7 days for security reasons.</p>
                <p>You can also download this receipt anytime from your student dashboard.</p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>
    "
];

// Cache for PHPMailer instances
$mailer_cache = null;

/**
 * Get a pre-configured PHPMailer instance (cached for performance)
 */
function get_mailer_instance() {
    global $mailer_cache;
    
    if ($mailer_cache === null) {
        $mailer = new PHPMailer(true);
        
        // Server settings - optimized for speed
        $mailer->SMTPDebug = SMTP::DEBUG_OFF;
        $mailer->isSMTP();
        $mailer->Host       = SMTP_HOST;
        $mailer->SMTPAuth   = true;
        $mailer->Username   = SMTP_USERNAME;
        $mailer->Password   = SMTP_PASSWORD;
        
        // Use the most efficient connection method
        if (defined('SMTP_SECURE') && SMTP_SECURE === 'tls') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->Port       = 587;
        } else {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mailer->Port       = 465;
        }
        
        // Performance optimizations
        $mailer->Timeout = 15; // Reduced from 30 to 15 seconds
        $mailer->SMTPKeepAlive = true; // Keep connection alive for multiple emails
        
        // Security optimizations (balance security vs performance)
        $mailer->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => true, // Keep true for security
                'verify_peer_name' => true,
                'allow_self_signed' => false
            )
        );
        
        // Set from address once
        $mailer->setFrom(FROM_EMAIL, FROM_NAME);
        $mailer->addReplyTo(FROM_EMAIL, FROM_NAME);
        
        $mailer_cache = $mailer;
    }
    
    // Return a clone to avoid state issues between sends
    return clone $mailer_cache;
}

/**
 * Fast email sending with template system
 */
function send_email_fast($to, $subject, $message, $name = '') {
    if (!is_email_configured()) {
        error_log("Email configuration is incomplete");
        return false;
    }
    
    $mail = get_mailer_instance();
    
    try {
        // Clear previous recipients
        $mail->clearAddresses();
        $mail->clearAttachments();
        
        // Add recipient
        $mail->addAddress($to, $name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = strip_tags($message); // Simple text version
        
        // Send with timeout
        $result = $mail->send();
        
        if ($result) {
            error_log("✓ Email sent successfully to: $to");
        }
        
        return $result;
        
    } catch (Exception $e) {
        $error_message = "Mailer Error for $to: " . $mail->ErrorInfo;
        error_log($error_message);
        return false;
    }
}

// Function to send password reset email (optimized)
function send_password_reset_email($to_email, $name, $reset_link, $password_type) {
    global $email_templates;
    
    $subject = "Password Reset Request - Online Bursary System";
    
    if ($password_type == 'submission') {
        $password_type_text = "Submission Password";
        $purpose = "for submitting receipts";
    } else {
        $password_type_text = "Login Password";
        $purpose = "for accessing your account";
    }
    
    // Use template with placeholders for faster processing
    $message = str_replace(
        ['{name}', '{password_type_text}', '{purpose}', '{reset_link}', '{year}'],
        [$name, $password_type_text, $purpose, $reset_link, date('Y')],
        $email_templates['password_reset']
    );
    
    return send_email_fast($to_email, $subject, $message, $name);
}

// Function to send receipt status notification (optimized)
function send_receipt_status_notification($user_id, $receipt_id, $status) {
    global $conn, $email_templates;
    
    error_log("🚀 Fast: Sending receipt notification - User ID: $user_id, Receipt ID: $receipt_id, Status: $status");
    
    // Get user and receipt details in single query for speed
    $query = "SELECT u.name, u.email, r.receipt_number, rt.name as receipt_type 
              FROM users u 
              JOIN receipts r ON u.id = r.user_id 
              JOIN receipt_types rt ON r.receipt_type_id = rt.id 
              WHERE u.id = ? AND r.id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $user_id, $receipt_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows != 1) {
        error_log("✗ Data not found for receipt notification: User ID $user_id, Receipt ID $receipt_id");
        return false;
    }
    
    $data = $result->fetch_assoc();
    
    // Prepare email content based on status using template
    $status_config = [
        'valid' => [
            'subject' => "Receipt Validated: {$data['receipt_number']}",
            'title' => "Receipt Validated",
            'status_class' => 'status-valid',
            'status_message' => 'validated successfully, please login to download the official school receipt',
            'additional_message' => 'Thank you for using our online bursary system.'
        ],
        'invalid' => [
            'subject' => "Receipt Invalid: {$data['receipt_number']}",
            'title' => "Receipt Invalid",
            'status_class' => 'status-invalid',
            'status_message' => 'marked as invalid',
            'additional_message' => 'Please contact the administration for more details or to resolve this issue.'
        ],
        'processing' => [
            'subject' => "Receipt Status Reset: {$data['receipt_number']}",
            'title' => "Receipt Status Updated",
            'status_class' => 'status-processing',
            'status_message' => 'reset to processing',
            'additional_message' => 'The receipt will be reviewed again by our administration team. Thank you for your patience.'
        ]
    ];
    
    if (!isset($status_config[$status])) {
        error_log("✗ Invalid status provided for receipt notification: $status");
        return false;
    }
    
    $config = $status_config[$status];
    
    // Build message from template
    $message = str_replace(
        ['{title}', '{name}', '{receipt_type}', '{receipt_number}', '{status_class}', '{status_message}', '{additional_message}'],
        [$config['title'], $data['name'], $data['receipt_type'], $data['receipt_number'], $config['status_class'], $config['status_message'], $config['additional_message']],
        $email_templates['receipt_status']
    );
    
    // Send email using fast method
    $start_time = microtime(true);
    $result = send_email_fast($data['email'], $config['subject'], $message, $data['name']);
    $end_time = microtime(true);
    
    $duration = round(($end_time - $start_time) * 1000, 2); // Convert to milliseconds
    error_log("📧 Email sent in {$duration}ms to: {$data['email']}");
    
    return $result;
}

// Function to send receipt validated email with download link
function send_receipt_validated_with_download($user_id, $receipt_id) {
    global $conn, $email_templates;
    
    error_log("📧 Sending receipt validated email with download link - User ID: $user_id, Receipt ID: $receipt_id");
    
    // Get user and receipt details
    $query = "SELECT u.name, u.email, r.receipt_number, rt.name as receipt_type, r.id as receipt_id
              FROM users u 
              JOIN receipts r ON u.id = r.user_id 
              JOIN receipt_types rt ON r.receipt_type_id = rt.id 
              WHERE u.id = ? AND r.id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $user_id, $receipt_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows != 1) {
        error_log("✗ Data not found for receipt download email: User ID $user_id, Receipt ID $receipt_id");
        return false;
    }
    
    $data = $result->fetch_assoc();
    
    // Generate secure download token
    $download_token = sha1($receipt_id . $data['email'] . 'receipt_download_salt');
    
    // Use BASE_URL if defined, otherwise fallback to relative path
    if (defined('BASE_URL')) {
        $download_link = BASE_URL . "/download_receipt.php?receipt_id=" . $receipt_id . "&token=" . $download_token;
    } else {
        // Fallback to relative path if BASE_URL not defined
        $download_link = "/download_receipt.php?receipt_id=" . $receipt_id . "&token=" . $download_token;
    }
    
    // Prepare email content
    $subject = "Official Receipt Ready for Download - " . $data['receipt_number'];
    
    // Build message from template
    $message = str_replace(
        ['{name}', '{receipt_type}', '{receipt_number}', '{download_link}'],
        [$data['name'], $data['receipt_type'], $data['receipt_number'], $download_link],
        $email_templates['receipt_valid_with_download']
    );
    
    // Send email using fast method
    $start_time = microtime(true);
    $result = send_email_fast($data['email'], $subject, $message, $data['name']);
    $end_time = microtime(true);
    
    $duration = round(($end_time - $start_time) * 1000, 2);
    
    if ($result) {
        error_log("✓ Receipt download email sent in {$duration}ms to: {$data['email']}");
    } else {
        error_log("✗ Failed to send receipt download email to: {$data['email']}");
    }
    
    return $result;
}

// Function to send welcome email (optimized)
function send_welcome_email($user_id) {
    global $conn, $email_templates;
    
    // Get user details
    $stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows != 1) {
        error_log("User not found for welcome email: User ID $user_id");
        return false;
    }
    
    $user = $result->fetch_assoc();
    
    $subject = "Welcome to Online Bursary System";
    $message = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #4361ee; color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 20px; }
                .footer { background: #eee; padding: 10px; text-align: center; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Welcome to Online Bursary System</h1>
                </div>
                <div class='content'>
                    <h2>Hello {$user['name']}!</h2>
                    <p>Your account has been successfully created in our Online Bursary System.</p>
                    <p>You can now login to submit your payment receipts for verification and track their status.</p>
                    <p><strong>Important:</strong> Remember to use your submission password when submitting receipts for added security.</p>
                </div>
                <div class='footer'>
                    <p>This is an automated message. Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>
    ";
    
    $start_time = microtime(true);
    $result = send_email_fast($user['email'], $subject, $message, $user['name']);
    $end_time = microtime(true);
    
    $duration = round(($end_time - $start_time) * 1000, 2);
    error_log("📧 Welcome email sent in {$duration}ms to: {$user['email']}");
    
    return $result;
}

// Function to check if email configuration is set up
function is_email_configured() {
    return !empty(SMTP_HOST) && !empty(SMTP_USERNAME) && !empty(SMTP_PASSWORD) && !empty(FROM_EMAIL);
}

// Backward compatibility
function send_email($to, $subject, $message, $name = '') {
    return send_email_fast($to, $subject, $message, $name);
}

// Function to send email using PHPMailer (backward compatibility)
function send_email_phpmailer($to, $subject, $message, $name = '') {
    return send_email_fast($to, $subject, $message, $name);
}

// Clean up function (call this at the end of script execution)
function cleanup_mailer() {
    global $mailer_cache;
    if ($mailer_cache !== null) {
        $mailer_cache->smtpClose();
        $mailer_cache = null;
    }
}

// Register cleanup function
register_shutdown_function('cleanup_mailer');
?>