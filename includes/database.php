<?php
// Include configuration file
require_once 'config.php';

// Create database connection
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to sanitize input data
function sanitize_input($data) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($conn->real_escape_string($data))));
}

// Function to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Function to check if user is admin
function is_admin() {
    return isset($_SESSION['user_role']) && ($_SESSION['user_role'] == 'admin' || $_SESSION['user_role'] == 'super_admin');
}

// Function to check if user is super admin
function is_super_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'super_admin';
}

// Function to redirect users
function redirect($url) {
    header("Location: $url");
    exit();
}

// Function to generate random password
function generate_password($length = 12) {
    $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_-=+;:,.?";
    return substr(str_shuffle($chars), 0, $length);
}

// Function to validate password strength
function is_password_strong($password) {
    // Check if password is at least 8 characters long
    if (strlen($password) < 8) {
        return false;
    }
    
    // Check if password contains at least one uppercase letter
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    
    // Check if password contains at least one lowercase letter
    if (!preg_match('/[a-z]/', $password)) {
        return false;
    }
    
    // Check if password contains at least one digit
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    
    // Check if password contains at least one special character
    if (!preg_match('/[!@#$%^&*()_\-=+;:,.?]/', $password)) {
        return false;
    }
    
    return true;
}
?>