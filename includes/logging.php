<?php
function log_action($user_id, $action, $conn) {
    $stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, ip_address) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $action, $_SERVER['REMOTE_ADDR']);
    $stmt->execute();
}

// Create system_logs table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255),
    ip_address VARCHAR(45),
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)");