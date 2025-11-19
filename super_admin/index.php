<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not super admin
if (!is_super_admin()) {
    redirect('../login.php');
}

// Get stats for super admin dashboard
$user_stmt = $conn->prepare("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$user_stmt->execute();
$user_stats = $user_stmt->get_result();

$total_users = 0;
$students = 0;
$admins = 0;
$super_admins = 0;

while ($row = $user_stats->fetch_assoc()) {
    $total_users += $row['count'];
    
    if ($row['role'] == 'student') {
        $students = $row['count'];
    } elseif ($row['role'] == 'admin') {
        $admins = $row['count'];
    } elseif ($row['role'] == 'super_admin') {
        $super_admins = $row['count'];
    }
}

// Get receipt stats
$receipt_stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM receipts GROUP BY status");
$receipt_stmt->execute();
$receipt_stats = $receipt_stmt->get_result();

$total_receipts = 0;
$valid_receipts = 0;
$processing_receipts = 0;
$invalid_receipts = 0;

while ($row = $receipt_stats->fetch_assoc()) {
    $total_receipts += $row['count'];
    
    if ($row['status'] == 'valid') {
        $valid_receipts = $row['count'];
    } elseif ($row['status'] == 'processing') {
        $processing_receipts = $row['count'];
    } elseif ($row['status'] == 'invalid') {
        $invalid_receipts = $row['count'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - Online Bursary System</title>
    <style>
        /* Reuse styles from index.php */
         /* Modern CSS with animations and professional styling */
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
            border-bottom: 1px solid var(--glass-border);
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
        
        .logo i {
            margin-right: 10px;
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
        
        /* Hero Section */
        .hero {
            text-align: center;
            padding: 3rem 0;
        }
        
        .hero h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: var(--secondary);
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            color: #555;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 2rem;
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
        
        /* Form Styles */
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }
        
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
        
        /* Dashboard grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .stat-card {
            text-align: center;
            padding: 2rem 1.5rem;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin: 0.75rem 0;
        }
        
        .stat-title {
            color: #6c757d;
            font-weight: 500;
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
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .hero-buttons {
                flex-direction: column;
            }
        }
        <?php include_once '../assets/css/style.css'; ?>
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
                  <li><a href="code_request_history.php">Code Request History</a></li>
                    <li><a href="index.php" class="active">Super Admin</a></li>
                    <li><a href="system_logs.php">System Logs</a></li>
                    <li><a href="manage_admins.php" >Manage Admins</a></li>
                   
                    <li><a href="add_receipt_type.php" >Receipt Types</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1 class="page-title">Super Admin Dashboard</h1>
        
        <!-- Statistics Cards -->
        <div class="dashboard-grid">
            <div class="card stat-card animate-in">
                <i class="fas fa-users fa-3x" style="color: var(--primary);"></i>
                <div class="stat-number"><?php echo $total_users; ?></div>
                <div class="stat-title">Total Users</div>
            </div>
            
            <div class="card stat-card animate-in">
                <i class="fas fa-user-graduate fa-3x" style="color: var(--info);"></i>
                <div class="stat-number"><?php echo $students; ?></div>
                <div class="stat-title">Students</div>
            </div>
            
            <div class="card stat-card animate-in">
                <i class="fas fa-user-cog fa-3x" style="color: var(--warning);"></i>
                <div class="stat-number"><?php echo $admins; ?></div>
                <div class="stat-title">Admins</div>
            </div>
            
            <div class="card stat-card animate-in">
                <i class="fas fa-user-shield fa-3x" style="color: var(--success);"></i>
                <div class="stat-number"><?php echo $super_admins; ?></div>
                <div class="stat-title">Super Admins</div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="card stat-card animate-in">
                <i class="fas fa-receipt fa-3x" style="color: var(--primary);"></i>
                <div class="stat-number"><?php echo $total_receipts; ?></div>
                <div class="stat-title">Total Receipts</div>
            </div>
            
            <div class="card stat-card animate-in">
                <i class="fas fa-check-circle fa-3x" style="color: var(--success);"></i>
                <div class="stat-number"><?php echo $valid_receipts; ?></div>
                <div class="stat-title">Valid Receipts</div>
            </div>
            
            <div class="card stat-card animate-in">
                <i class="fas fa-clock fa-3x" style="color: var(--warning);"></i>
                <div class="stat-number"><?php echo $processing_receipts; ?></div>
                <div class="stat-title">Processing</div>
            </div>
            
            <div class="card stat-card animate-in">
                <i class="fas fa-times-circle fa-3x" style="color: var(--danger);"></i>
                <div class="stat-number"><?php echo $invalid_receipts; ?></div>
                <div class="stat-title">Invalid Receipts</div>
            </div>
        </div>
        <?php
// Check for pending code requests
if (is_super_admin()) {
    $pending_requests = get_pending_code_requests();
}
?>

<!-- Code Request Modal -->
<?php if (isset($pending_requests) && $pending_requests->num_rows > 0): ?>
<?php while ($request = $pending_requests->fetch_assoc()): ?>
<div id="requestModal<?php echo $request['id']; ?>" class="modal" style="display: block; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
    <div style="background-color: white; margin: 10% auto; padding: 2rem; border-radius: 12px; width: 90%; max-width: 500px; box-shadow: 0 5px 15px rgba(0,0,0,0.3);">
        <div style="text-align: center; margin-bottom: 1.5rem;">
            <i class="fas fa-bell" style="font-size: 3rem; color: var(--warning); margin-bottom: 1rem;"></i>
            <h2 style="color: var(--warning); margin-bottom: 0.5rem;">Code Request</h2>
            <p style="color: #666;">An admin has requested a verification code</p>
        </div>
        
        <div style="background: #fff3cd; padding: 1.5rem; border-radius: 8px; border: 1px solid #ffeaa7; margin-bottom: 1.5rem;">
            <p style="margin-bottom: 0.5rem; font-weight: 600; color: #856404;">
                <i class="fas fa-user"></i> Requested by: <?php echo htmlspecialchars($request['admin_name']); ?>
            </p>
            <p style="margin-bottom: 0.5rem; color: #856404;">
                <i class="fas fa-clock"></i> Requested at: <?php echo date('M j, Y g:i A', strtotime($request['requested_at'])); ?>
            </p>
        </div>
        
        <div style="display: flex; gap: 1rem; justify-content: center;">
            <a href="generate_verification_code.php?admin_id=<?php echo $request['admin_id']; ?>" class="btn btn-success" style="flex: 1;">
                <i class="fas fa-key"></i> Generate Code
            </a>
            <button class="closeRequestModal btn" style="flex: 1;" data-request-id="<?php echo $request['id']; ?>">
                <i class="fas fa-times"></i> Close
            </button>
        </div>
    </div>
</div>
<?php endwhile; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Close request modals
    document.querySelectorAll('.closeRequestModal').forEach(button => {
        button.addEventListener('click', function() {
            const requestId = this.getAttribute('data-request-id');
            const modal = document.getElementById('requestModal' + requestId);
            modal.style.display = 'none';
            
            // Mark notification as shown via AJAX
            fetch('../admin/mark_notification_shown.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'request_id=' + requestId + '&type=code_request'
            });
        });
    });
});
</script>
<?php endif; ?>
        
        <!-- Super Admin Actions -->
        <div class="dashboard-grid">
            <div class="card animate-in">
                <div class="card-header">
                    <h2 class="card-title">System Management</h2>
                </div>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a href="manage_admins.php" class="btn">
                        <i class="fas fa-user-cog"></i> Manage Admins
                    </a>
                    <a href="create_admin.php" class="btn btn-success">
                        <i class="fas fa-user-plus"></i> Create Admin </a>
                        <a href="generate_verification_code.php" class="btn btn-fail">
                        <i class="fas fa-user-plus"></i> Generate Code </a>
                      
                    <a href="add_receipt_type.php" class="btn btn-info">
                        <i class="fas fa-plus-circle"></i> Add Receipt Type
                    </a>
                    <a href="system_logs.php" class="btn btn-warning">
                        <i class="fas fa-history"></i> System Logs
                    </a>
                    <!-- Add this button to your admin/system_management.php file -->
<div class="management-option">
    <a href="../switch_submit_receipt_type.php" class="btn">
        <i class="fas fa-exchange-alt"></i> Switch Submit Receipt Type
    </a>
    <p>Change between manual receipt submission and Paystack payment methods</p>
</div>
                </div>
            </div>
            
            <div class="card animate-in">
                <div class="card-header">
                    <h2 class="card-title">Quick Reports</h2>
                </div>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a href="../admin/filters.php" class="btn">
                        <i class="fas fa-filter"></i> Filter Receipts
                    </a>
                    <a href="generate_reports.php" class="btn btn-info">
    <i class="fas fa-chart-bar"></i> Generate Reports
</a>
<a href="quick_export.php" class="btn btn-warning">
    <i class="fas fa-download"></i> Export Data
</a>
                </div>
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