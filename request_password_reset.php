<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';
require_once 'includes/mailer.php';

// Only allow logged-in users
if (!is_logged_in()) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password_type = $_POST['password_type'];
    $user_id = $_SESSION['user_id'];
    
    // Get user email
    $stmt = $conn->prepare("SELECT email, name FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    // Generate reset token
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Save token to database
    $stmt = $conn->prepare("INSERT INTO password_resets (user_id, token, password_type, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $token, $password_type, $expires);
    
    if ($stmt->execute()) {
        // Send reset email
        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=$token&type=$password_type";
        
        if (send_password_reset_email($user['email'], $user['name'], $reset_link, $password_type)) {
            echo json_encode(['success' => true, 'message' => 'Password reset link has been sent to your email address.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to send reset email. Please try again.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error generating reset token. Please try again.']);
    }
}
?>