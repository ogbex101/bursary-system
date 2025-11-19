<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';

// Redirect if not logged in
if (!is_logged_in()) {
    redirect('login.php');
}

// Get user's receipts
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT r.*, rt.name as receipt_type FROM receipts r 
                       JOIN receipt_types rt ON r.receipt_type_id = rt.id 
                       WHERE r.user_id = ? ORDER BY r.submitted_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_receipts = $stmt->get_result();

// Get stats
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM receipts WHERE user_id = ? GROUP BY status");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$status_result = $stmt->get_result();

$total_receipts = 0;
$valid_receipts = 0;
$processing_receipts = 0;
$invalid_receipts = 0;

while ($row = $status_result->fetch_assoc()) {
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
    <title>Dashboard - Online Bursary System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Modern CSS with Glassmorphism */
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --primary-light: #4895ef;
            --secondary: #f72585;
            --success: #4cc9f0;
            --warning: #f9c74f;
            --danger: #f94144;
            --info: #7209b7;
            --light: #f8f9fa;
            --dark: #212529;
            --glass-bg: rgba(255, 255, 255, 0.95);
            --glass-border: rgba(255, 255, 255, 0.2);
            --glass-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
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
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Modern Header */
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
        
        /* Modern Main Content */
        main {
            padding: 2rem 0;
            min-height: calc(100vh - 180px);
        }
        
        .page-title {
            font-size: 3rem;
            margin-bottom: 2rem;
            color: white;
            position: relative;
            padding-bottom: 15px;
            text-align: center;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        .page-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(135deg, var(--secondary), var(--primary));
            border-radius: 2px;
        }
        
        /* Modern Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            text-align: center;
            box-shadow: var(--glass-shadow);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }
        
        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .stat-card i {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            display: block;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            color: var(--primary);
            margin: 1rem 0;
            display: block;
            text-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .stat-title {
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
        }
        
        /* Modern Card Styles */
        .card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            box-shadow: var(--glass-shadow);
            padding: 2rem;
            margin-bottom: 2rem;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(0,0,0,0.1);
        }
        
        .card-title {
            font-size: 1.5rem;
            color: var(--primary);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Modern Table */
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        th, td {
            padding: 1rem 1.5rem;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        th {
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.85rem;
        }
        
        tr:hover {
            background: #f8f9fa;
            transform: scale(1.01);
            transition: all 0.2s ease;
        }
        
        /* Modern Badges */
        .badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-success {
            background: rgba(76, 201, 240, 0.15);
            color: var(--success);
            border: 1px solid rgba(76, 201, 240, 0.3);
        }
        
        .badge-warning {
            background: rgba(249, 199, 79, 0.15);
            color: var(--warning);
            border: 1px solid rgba(249, 199, 79, 0.3);
        }
        
        .badge-danger {
            background: rgba(249, 65, 68, 0.15);
            color: var(--danger);
            border: 1px solid rgba(249, 65, 68, 0.3);
        }
        
        /* Modern Buttons */
        .btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
        }
        
        /* Footer */
        footer {
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 2rem 0;
            text-align: center;
            margin-top: auto;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-in {
            animation: fadeInUp 0.6s ease forwards;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-number {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo">
                <i class="fas fa-receipt"></i> Online Bursary System
            </div>
            <nav>
                <ul>
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="submit_receipt.php">Submit Receipt</a></li>
                    <li><a href="receipt_history.php">Receipt History</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

 <main class="container">
        <h1 class="page-title">Welcome, <?php echo $_SESSION['user_name']; ?></h1>
        
        <!-- Statistics Cards -->
        <div class="dashboard-grid">
            <div class="stat-card animate-in">
                <i class="fas fa-receipt" style="color: var(--primary);"></i>
                <div class="stat-number"><?php echo $total_receipts; ?></div>
                <div class="stat-title">Total Receipts</div>
            </div>
            
            <div class="stat-card animate-in">
                <i class="fas fa-check-circle" style="color: var(--success);"></i>
                <div class="stat-number"><?php echo $valid_receipts; ?></div>
                <div class="stat-title">Valid Receipts</div>
            </div>
            
            <div class="stat-card animate-in">
                <i class="fas fa-clock" style="color: var(--warning);"></i>
                <div class="stat-number"><?php echo $processing_receipts; ?></div>
                <div class="stat-title">Processing</div>
            </div>
            
            <div class="stat-card animate-in">
                <i class="fas fa-times-circle" style="color: var(--danger);"></i>
                <div class="stat-number"><?php echo $invalid_receipts; ?></div>
                <div class="stat-title">Invalid Receipts</div>
            </div>
        </div>
        
        <!-- Recent Receipts -->
        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-history"></i>
                    Recently Submitted Receipts
                </h2>
                <a href="submit_receipt.php" class="btn">
                    <i class="fas fa-plus"></i> Submit New Receipt
                </a>
            </div>
            
            <?php if ($recent_receipts->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Receipt Type</th>
                            <th>Account Name</th>
                            <th>Amount</th>
                            <th>Submission Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($receipt = $recent_receipts->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $receipt['receipt_type']; ?></td>
                                <td><?php echo $receipt['receipt_number']; ?></td>
                                <td>₦<?php echo number_format($receipt['amount'], 2); ?></td>
                                <td><?php echo date('M j, Y', strtotime($receipt['submitted_at'])); ?></td>
                                <td>
                                    <?php 
                                    $status_class = '';
                                    if ($receipt['status'] == 'valid') $status_class = 'badge-success';
                                    if ($receipt['status'] == 'processing') $status_class = 'badge-warning';
                                    if ($receipt['status'] == 'invalid') $status_class = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php echo ucfirst($receipt['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; color: #6c757d;">
                    <i class="fas fa-receipt" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <h3>No Receipts Yet</h3>
                    <p>You haven't submitted any receipts yet. <a href="submit_receipt.php" style="color: var(--primary);">Submit your first receipt</a>.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Online Bursary System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add staggered animations
            const animatedElements = document.querySelectorAll('.animate-in');
            
            animatedElements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>