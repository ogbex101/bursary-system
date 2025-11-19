<?php
// Include database connection
require_once 'database.php';

// Function to login user
function login($email, $password) {
    global $conn;
    
    // Sanitize inputs
    $email = sanitize_input($email);
    
    // Prepare SQL statement
    $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            return true;
        }
    }
    
    return false;
}

// Function to register user
function register($name, $email, $password, $submission_password, $matric_number, $department, $level) {
    global $conn;
    
    // Sanitize inputs
    $name = sanitize_input($name);
    $email = sanitize_input($email);
    $matric_number = sanitize_input($matric_number);
    $department = sanitize_input($department);
    $level = sanitize_input($level);
    
    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return "Email already exists";
    }
    
    // Check if matric number already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE matric_number = ?");
    $stmt->bind_param("s", $matric_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return "Matric number already exists";
    }
    
    // Validate password strength
    if (!is_password_strong($submission_password)) {
        return "Submission password must be at least 8 characters long and contain uppercase, lowercase, number, and special character";
    }
    
    // Hash passwords
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $hashed_submission_password = password_hash($submission_password, PASSWORD_DEFAULT);
    
    // Insert user into database
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, submission_password, matric_number, department, level) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $name, $email, $hashed_password, $hashed_submission_password, $matric_number, $department, $level);
    
    if ($stmt->execute()) {
        return true;
    } else {
        return "Error creating account: " . $conn->error;
    }
}

// Function to verify submission password
function verify_submission_password($user_id, $password) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT submission_password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        return password_verify($password, $user['submission_password']);
    }
    
    return false;
}

// Function to redirect users based on their role
function redirect_based_on_role() {
    if (is_admin()) {
        redirect('admin/index.php');
    } else {
        redirect('dashboard.php');
    }
}

// Function to logout user
function logout() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page
    redirect("login.php");
}

function has_verification_session() {
    return isset($_SESSION['verification_verified']) && $_SESSION['verification_verified'] === true;
}

/**
 * Check if verification session is still valid (2 hours)
 */
function is_verification_session_valid() {
    if (!has_verification_session()) {
        return false;
    }
    
    // Check if session is older than 2 hours
    $verification_time = $_SESSION['verification_time'] ?? 0;
    return (time() - $verification_time) < (2 * 60 * 60); // 2 hours
}

/**
 * Require verification for admin actions
 */
function require_verification() {
    if (!is_verification_session_valid()) {
        // Store intended destination
        $_SESSION['return_url'] = $_SERVER['REQUEST_URI'];
        redirect('verify_access.php');
    }
}

/**
 * Clear verification session
 */
function clear_verification_session() {
    unset($_SESSION['verification_verified']);
    unset($_SESSION['verification_time']);
    unset($_SESSION['return_url']);
}
/**
 * Check if user is admin (either admin or super_admin)
 */
function is_admin_user() {
    return isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['admin', 'super_admin']);
}

/**
 * Get pending verification code for admin
 */
function get_pending_verification_code($admin_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM verification_codes 
                           WHERE target_admin_id = ? AND is_used = 0 AND notification_shown = 0 
                           AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->num_rows > 0 ? $result->fetch_assoc() : null;
}

/**
 * Mark verification code notification as shown
 */
function mark_verification_notification_shown($code_id) {
    global $conn;
    
    $stmt = $conn->prepare("UPDATE verification_codes SET notification_shown = 1 WHERE id = ?");
    $stmt->bind_param("i", $code_id);
    return $stmt->execute();
}

/**
 * Get pending code requests for super admin
 */
function get_pending_code_requests() {
    global $conn;
    
    $stmt = $conn->prepare("SELECT cr.*, u.name as admin_name 
                           FROM code_requests cr 
                           JOIN users u ON cr.admin_id = u.id 
                           WHERE cr.status = 'pending' AND cr.notification_shown = 0 
                           ORDER BY cr.requested_at DESC");
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Mark code request notification as shown
 */
function mark_code_request_notification_shown($request_id) {
    global $conn;
    
    $stmt = $conn->prepare("UPDATE code_requests SET notification_shown = 1 WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    return $stmt->execute();
}

/**
 * Create code request
 */
function create_code_request($admin_id) {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO code_requests (admin_id) VALUES (?)");
    $stmt->bind_param("i", $admin_id);
    return $stmt->execute();
}

/**
 * Fulfill code request
 */
function fulfill_code_request($request_id, $fulfilled_by) {
    global $conn;
    
    $stmt = $conn->prepare("UPDATE code_requests SET status = 'fulfilled', fulfilled_by = ?, fulfilled_at = NOW() WHERE id = ?");
    $stmt->bind_param("ii", $fulfilled_by, $request_id);
    return $stmt->execute();
}
/**
 * Log detailed code usage
 */
function log_code_usage($code_id, $user_id, $action_type, $target_id = null, $target_type = null, $description = '') {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO code_usage_logs (code_id, user_id, action_type, target_id, target_type, description, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt->bind_param("iississ", $code_id, $user_id, $action_type, $target_id, $target_type, $description, $ip_address);
    return $stmt->execute();
}

/**
 * Get current verification code ID from session
 */
function get_current_verification_code_id() {
    return $_SESSION['current_verification_code_id'] ?? null;
}

/**
 * Update validate_verification_code function to store code ID in session
 */
function validate_verification_code($code) {
    global $conn;
    
    // Clean the code
    $code = trim($code);
    
    // Check if code exists and is valid
    $stmt = $conn->prepare("SELECT vc.*, u.name as admin_name 
                           FROM verification_codes vc 
                           JOIN users u ON vc.created_by = u.id 
                           WHERE vc.code = ? AND vc.is_used = 0 AND vc.expires_at > NOW()");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $code_data = $result->fetch_assoc();
        
        // Mark code as used
        $update_stmt = $conn->prepare("UPDATE verification_codes SET is_used = 1, admin_id = ?, used_at = NOW() WHERE id = ?");
        $update_stmt->bind_param("ii", $_SESSION['user_id'], $code_data['id']);
        $update_stmt->execute();
        
        // Set verification session (valid for 2 hours)
        $_SESSION['verification_verified'] = true;
        $_SESSION['verification_time'] = time();
        $_SESSION['current_verification_code_id'] = $code_data['id'];
        
        // Log the basic usage
        try {
            $log_stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, 'code_used', ?, ?)");
            $log_description = "Used verification code: {$code} (generated by: {$code_data['admin_name']})";
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $log_stmt->bind_param("iss", $_SESSION['user_id'], $log_description, $ip_address);
            $log_stmt->execute();
            
            // Log detailed code usage
            log_code_usage($code_data['id'], $_SESSION['user_id'], 'code_validation', null, null, "Code validated for admin access");
        } catch (Exception $e) {
            error_log("Failed to log code usage: " . $e->getMessage());
        }
        
        return true;
    }
    
    return false;
}
?>  