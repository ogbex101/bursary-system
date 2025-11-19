<?php
// Database configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'bursary_system');

// Email configuration (for notifications)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USERNAME', 'bursary68@gmail.com');
define('SMTP_PASSWORD', 'ynhp fset higl djlj');
define('SMTP_PORT', 465); // Use 465 for SSL
define('SMTP_SECURE', 'ssl'); // Use 'ssl' for port 465
define('SMTP_TIMEOUT', 15);
define('SMTP_KEEP_ALIVE', true);
define('FROM_EMAIL', 'bursary68@gmail.com');
define('FROM_NAME', 'Online Bursary System');

// File upload configuration
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Base URL for the application
define('BASE_URL', 'http://localhost/bursary-system'); // Adjust this to your actual domain









?>