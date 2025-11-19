<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!is_super_admin()) {
    redirect('../login.php');
}

// Set proper headers for CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="system_logs_export_' . date('Y-m-d_H-i-s') . '.csv"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Create output stream with UTF-8 BOM
$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");

// CSV headers
fputcsv($output, ['Timestamp', 'User', 'Action Performed', 'IP Address', 'User Agent']);

// Simulated log data - in real system, fetch from database
$logs = [];

// Add current action to logs
$logs[] = [
    'timestamp' => date('Y-m-d H:i:s'),
    'user' => $_SESSION['user_name'] ?? 'System',
    'action' => 'Exported system logs',
    'ip' => $_SERVER['REMOTE_ADDR'],
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
];

// Add more sample data
$sample_actions = [
    'User login attempt',
    'Receipt submission',
    'Receipt validation completed',
    'User account created',
    'Password reset requested',
    'Admin privileges granted',
    'System backup performed'
];

$sample_users = ['super_admin', 'admin_user', 'student_user', 'system_auto'];

for ($i = 1; $i <= 50; $i++) {
    $logs[] = [
        'timestamp' => date('Y-m-d H:i:s', strtotime("-$i hours")),
        'user' => $sample_users[array_rand($sample_users)],
        'action' => $sample_actions[array_rand($sample_actions)],
        'ip' => '192.168.1.' . rand(1, 255),
        'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
    ];
}

// Sort by timestamp (newest first)
usort($logs, function($a, $b) {
    return strtotime($b['timestamp']) - strtotime($a['timestamp']);
});

// Output data
foreach ($logs as $log) {
    fputcsv($output, [
        $log['timestamp'],
        $log['user'],
        $log['action'],
        $log['ip'],
        $log['user_agent']
    ]);
}

fclose($output);
exit;