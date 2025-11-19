<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not super admin
if (!is_super_admin()) {
    redirect('../login.php');
}

// Display success/error messages
if (isset($_SESSION['success_message'])) {
    echo '<div class="alert alert-success">' . $_SESSION['success_message'] . '</div>';
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    echo '<div class="alert alert-danger">' . $_SESSION['error_message'] . '</div>';
    unset($_SESSION['error_message']);
}

// Pagination setup
$logs_per_page = 20;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $logs_per_page;

// Get total number of logs for pagination
$count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM system_logs");
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_logs = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_logs / $logs_per_page);

// Get logs from database with pagination
$query = "SELECT sl.*, u.name as user_name 
          FROM system_logs sl 
          LEFT JOIN users u ON sl.user_id = u.id 
          ORDER BY sl.created_at DESC 
          LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $logs_per_page, $offset);
$stmt->execute();
$logs_result = $stmt->get_result();
$logs = $logs_result->fetch_all(MYSQLI_ASSOC);

// Process export logs
if (isset($_POST['export_logs'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="system_logs_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Timestamp', 'User', 'Action', 'Description', 'IP Address']);
    
    $export_stmt = $conn->prepare("SELECT sl.created_at, u.name as user_name, sl.action, sl.description, sl.ip_address 
                                  FROM system_logs sl 
                                  LEFT JOIN users u ON sl.user_id = u.id 
                                  ORDER BY sl.created_at DESC");
    $export_stmt->execute();
    $export_result = $export_stmt->get_result();
    
    while ($log = $export_result->fetch_assoc()) {
        fputcsv($output, [
            $log['created_at'],
            $log['user_name'] ?? 'System',
            $log['action'],
            $log['description'],
            $log['ip_address']
        ]);
    }
    
    fclose($output);
    exit();
}

// Process clear old logs (older than 30 days)
if (isset($_POST['clear_old_logs'])) {
    $stmt = $conn->prepare("DELETE FROM system_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    if ($stmt->execute()) {
        $deleted_rows = $conn->affected_rows;
        $_SESSION['success_message'] = "Successfully cleared $deleted_rows logs older than 30 days.";
        
        // Log this action
        $log_stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, 'logs_cleared', ?, ?)");
        $log_description = "Cleared $deleted_rows logs older than 30 days";
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $log_stmt->bind_param("iss", $_SESSION['user_id'], $log_description, $ip_address);
        $log_stmt->execute();
    } else {
        $_SESSION['error_message'] = "Error clearing old logs: " . $conn->error;
    }
    header("Location: system_logs.php");
    exit();
}

// Process purge all logs
if (isset($_POST['purge_all_logs'])) {
    $stmt = $conn->prepare("DELETE FROM system_logs");
    if ($stmt->execute()) {
        $deleted_rows = $conn->affected_rows;
        $_SESSION['success_message'] = "Successfully purged all $deleted_rows logs.";
        
        // Log this action (this will be the only log remaining)
        $log_stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, 'logs_purged', ?, ?)");
        $log_description = "Purged all $deleted_rows system logs";
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $log_stmt->bind_param("iss", $_SESSION['user_id'], $log_description, $ip_address);
        $log_stmt->execute();
    } else {
        $_SESSION['error_message'] = "Error purging logs: " . $conn->error;
    }
    header("Location: system_logs.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Logs - Super Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Your existing styles here */
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --accent: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --success: #4cc9f0;
            --warning: #f9c74f;
            --danger: #f94144;
            --info: #4895ef;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: var(--dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles */
        header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255,255,255,0.2);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #fff, #e3f2fd);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        nav ul {
            display: flex;
            list-style: none;
            gap: 10px;
        }
        
        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 10px 20px;
            border-radius: 25px;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        nav ul li a:hover,
        nav ul li a.active {
            background: rgba(255,255,255,0.2);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        /* Main Content Styles */
        main {
            padding: 2rem 0;
            min-height: calc(100vh - 180px);
            flex: 1;
        }
        
        .page-title {
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
            color: white;
            position: relative;
            padding-bottom: 10px;
            text-align: center;
        }
        
        .page-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }
        
        /* Card Styles */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #eee;
        }
        
        .card-title {
            font-size: 1.25rem;
            color: var(--primary);
        }
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: #f8f9fa;
            color: var(--primary);
            font-weight: 600;
        }
        
        tr:hover {
            background-color: #f8f9fa;
        }
        
        /* Status badges */
        .badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .badge-success {
            background: rgba(76, 201, 240, 0.15);
            color: #4cc9f0;
        }
        
        .badge-warning {
            background: rgba(249, 199, 79, 0.15);
            color: #f9c74f;
        }
        
        .badge-danger {
            background: rgba(249, 65, 68, 0.15);
            color: #f94144;
        }
        
        .badge-info {
            background: rgba(67, 97, 238, 0.15);
            color: #4361ee;
        }
        
        /* Button Styles */
        button, .btn {
            padding: 12px 24px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-block;
            text-decoration: none;
            text-align: center;
        }
        
        button:hover, .btn:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.25);
        }
        
        .btn-success {
            background: var(--success);
        }
        
        .btn-warning {
            background: var(--warning);
        }
        
        .btn-danger {
            background: var(--danger);
        }
        
        .btn-info {
            background: var(--info);
        }
        
        /* Footer Styles */
        footer {
            background: var(--dark);
            color: white;
            padding: 2rem 0;
            text-align: center;
            margin-top: auto;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-in {
            animation: fadeIn 0.6s ease forwards;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1.5rem;
        }
        
        .pagination button {
            padding: 8px 16px;
            background: #f8f9fa;
            color: var(--dark);
            border: 1px solid #dee2e6;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .pagination button.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .pagination button:hover:not(.active) {
            background: #e9ecef;
        }
        
        /* Alert Styles */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-color: #4caf50;
        }
        
        .alert-danger {
            background: #ffebee;
            color: #c62828;
            border-color: #f44336;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            
            nav ul {
                margin-top: 1rem;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            nav ul li {
                margin: 5px;
            }
            
            .logs-table {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo">
                <img src="../assets/logos.jpeg" alt="Online Bursary System" style="height: 40px; margin-right: 10px;">
                Online Bursary System
            </div>
            <nav>
                <ul>
                    <li><a href="index.php">Super Admin</a></li>
                    <li><a href="system_logs.php" class="active">System Logs</a></li>
                    <li><a href="manage_admins.php">Manage Admins</a></li>
                  
                    <li><a href="add_receipt_type.php">Receipt Types</a></li>
            
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1 class="page-title">System Logs</h1>
        
        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">Recent System Activity</h2>
                <span class="badge badge-info"><?php echo $total_logs; ?> Total Log Entries</span>
            </div>
            
            <div class="logs-table">
                <?php if (count($logs) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr class="log-row">
                                    <td><?php echo date('M j, Y g:i A', strtotime($log['created_at'])); ?></td>
                                    <td><?php echo $log['user_name'] ?? 'System'; ?></td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?php echo ucfirst(str_replace('_', ' ', $log['action'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['description']); ?></td>
                                    <td><?php echo $log['ip_address']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 3rem; color: #6c757d;">
                        <i class="fas fa-clipboard-list" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                        <h3>No Logs Found</h3>
                        <p>No system activity has been logged yet.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($current_page > 1): ?>
                        <a href="?page=<?php echo $current_page - 1; ?>" class="btn">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" class="btn <?php echo $i == $current_page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($current_page < $total_pages): ?>
                        <a href="?page=<?php echo $current_page + 1; ?>" class="btn">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">Log Management</h2>
            </div>
            
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <form method="POST" action="" style="display: inline;">
                    <button type="submit" name="export_logs" class="btn btn-info">
                        <i class="fas fa-download"></i> Export Logs to CSV
                    </button>
                </form>
                
                <form method="POST" action="" onsubmit="return confirm('Are you sure you want to clear logs older than 30 days?')" style="display: inline;">
                    <button type="submit" name="clear_old_logs" class="btn btn-warning">
                        <i class="fas fa-trash"></i> Clear Logs (30+ days)
                    </button>
                </form>
                
                <form method="POST" action="" onsubmit="return confirm('WARNING: This will delete ALL logs except this action. Are you absolutely sure?')" style="display: inline;">
                    <button type="submit" name="purge_all_logs" class="btn btn-danger">
                        <i class="fas fa-broom"></i> Purge All Logs
                    </button>
                </form>
            </div>
            
            <div style="margin-top: 1rem; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                <h4 style="color: var(--primary); margin-bottom: 0.5rem;">Log Statistics</h4>
                <p><strong>Total Logs:</strong> <?php echo $total_logs; ?></p>
                <p><strong>Logs per Page:</strong> <?php echo $logs_per_page; ?></p>
                <p><strong>Current Page:</strong> <?php echo $current_page; ?> of <?php echo $total_pages; ?></p>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Online Bursary System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add animations to elements
            const animatedElements = document.querySelectorAll('.animate-in');
            
            animatedElements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>