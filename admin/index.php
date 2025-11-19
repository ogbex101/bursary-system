<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not admin
if (!is_admin()) {
    redirect('../login.php');
}

// Get stats for admin dashboard
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM receipts GROUP BY status");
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

// Get recently submitted receipts
$stmt = $conn->prepare("SELECT r.*, u.name as student_name, u.matric_number, u.department, u.level, rt.name as receipt_type 
                       FROM receipts r 
                       JOIN users u ON r.user_id = u.id 
                       JOIN receipt_types rt ON r.receipt_type_id = rt.id 
                       ORDER BY r.submitted_at DESC LIMIT 10");
$stmt->execute();
$recent_receipts = $stmt->get_result();

// Get unconfirmed receipts count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM receipts WHERE status = 'processing'");
$stmt->execute();
$unconfirmed_result = $stmt->get_result();
$unconfirmed_count = $unconfirmed_result->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Online Bursary System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --primary-light: #4895ef;
            --secondary: #f72585;
            --success: #4cc9f0;
            --warning: #f9c74f;
            --danger: #f94144;
            --info: #7209b7;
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
            display: flex;
            flex-direction: column;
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
        
        /* Main Content */
        main {
            padding: 2rem 0;
            flex: 1;
        }
        
        .page-title {
            font-size: 3rem;
            margin-bottom: 2rem;
            color: white;
            text-align: center;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        /* Dashboard Grid */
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
        
        /* Quick Actions */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
        }
        
        @media (max-width: 968px) {
            .quick-actions-grid {
                grid-template-columns: 1fr;
            }
        }
        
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
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .btn {
            padding: 15px 20px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
            text-align: left;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success), #2a9d8f);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #f3722c);
        }
        
        .btn-info {
            background: linear-gradient(135deg, var(--info), #560bad);
        }
        
        .notification-badge {
            background: var(--secondary);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: auto;
        }
        
        /* Table Styles */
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
        
        /* Badges */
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
        
        .badge-info {
            background: rgba(67, 97, 238, 0.15);
            color: var(--primary);
            border: 1px solid rgba(67, 97, 238, 0.3);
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
            
            table {
                display: block;
                overflow-x: auto;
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
        <li><a href="index.php"  class="active">Admin Panel</a></li>
        <li><a href="receipt_confirmation.php">Confirm Receipts</a></li>
     
        <li><a href="submissions.php">All Submissions</a></li>
      
            
   
        <li><a href="../logout.php">Logout</a></li>
        <?php if (has_verification_session()): ?>
        <li><span style="color: var(--success); padding: 10px 20px;">
                <i class="fas fa-shield-alt"></i> Verified
            </span></li>
            <?php endif; ?>
    </ul>
</nav>
        </div>
    </header>

 <main class="container">
        <h1 class="page-title">Admin Dashboard</h1>
        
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
        
        <!-- Admin Actions -->
        <div class="quick-actions-grid">
            <div class="card animate-in">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-bolt"></i>
                        Quick Actions
                    </h2>
                </div>
                <div class="action-buttons">
                    <a href="receipt_confirmation.php" class="btn">
                        <i class="fas fa-check-circle"></i> Confirm Receipts
                        <?php if ($unconfirmed_count > 0): ?>
                            <span class="notification-badge"><?php echo $unconfirmed_count; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="filters.php" class="btn btn-info">
                        <i class="fas fa-filter"></i> Filter Receipts
                    </a>
                    <a href="submissions.php" class="btn btn-success">
                        <i class="fas fa-list"></i> All Submissions
                    </a>
                    <?php if (is_super_admin()): ?>
                        <a href="../super_admin/" class="btn btn-warning">
                            <i class="fas fa-cog"></i> Super Admin Panel
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php
// Check for pending verification code
if (is_admin()) {
    $pending_code = get_pending_verification_code($_SESSION['user_id']);
    
    // Also check for codes without specific target (for all admins)
    if (!$pending_code) {
        $all_admin_stmt = $conn->prepare("SELECT * FROM verification_codes 
                                        WHERE target_admin_id IS NULL AND is_used = 0 AND notification_shown = 0 
                                        AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
        $all_admin_stmt->execute();
        $all_admin_result = $all_admin_stmt->get_result();
        $pending_code = $all_admin_result->num_rows > 0 ? $all_admin_result->fetch_assoc() : null;
    }
}
?>

<!-- Verification Code Modal -->
<?php if (isset($pending_code) && $pending_code): ?>
<div id="verificationModal" class="modal" style="display: block; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
    <div style="background-color: white; margin: 10% auto; padding: 2rem; border-radius: 12px; width: 90%; max-width: 500px; box-shadow: 0 5px 15px rgba(0,0,0,0.3);">
        <div style="text-align: center; margin-bottom: 1.5rem;">
            <i class="fas fa-key" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
            <h2 style="color: var(--primary); margin-bottom: 0.5rem;">New Verification Code</h2>
            <p style="color: #666;">A new verification code has been generated for you</p>
        </div>
        
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; border: 2px dashed #4361ee; margin-bottom: 1.5rem;">
            <p style="margin-bottom: 0.5rem; font-weight: 600; color: #333;">Your Verification Code:</p>
            <div id="verificationCode" style="font-family: 'Courier New', monospace; font-size: 1.4rem; font-weight: bold; color: var(--primary); letter-spacing: 2px; padding: 0.5rem; background: white; border-radius: 4px;">
                <?php echo htmlspecialchars($pending_code['code']); ?>
            </div>
        </div>
        
        <div style="display: flex; gap: 1rem; justify-content: center;">
            <button id="copyCodeBtn" class="btn btn-success" style="flex: 1;">
                <i class="fas fa-copy"></i> Copy Code
            </button>
            <button id="closeModalBtn" class="btn" style="flex: 1;">
                <i class="fas fa-times"></i> Close
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('verificationModal');
    const copyBtn = document.getElementById('copyCodeBtn');
    const closeBtn = document.getElementById('closeModalBtn');
    const codeElement = document.getElementById('verificationCode');
    
    // Copy code to clipboard
    copyBtn.addEventListener('click', function() {
        const code = codeElement.textContent;
        navigator.clipboard.writeText(code).then(function() {
            copyBtn.innerHTML = '<i class="fas fa-check"></i> Copied!';
            copyBtn.style.background = 'var(--success)';
            setTimeout(function() {
                copyBtn.innerHTML = '<i class="fas fa-copy"></i> Copy Code';
                copyBtn.style.background = '';
            }, 2000);
        }).catch(function() {
            alert('Failed to copy code. Please copy manually.');
        });
    });
    
    // Close modal
    closeBtn.addEventListener('click', function() {
        modal.style.display = 'none';
        
        // Mark notification as shown via AJAX
        fetch('mark_notification_shown.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'code_id=<?php echo $pending_code['id']; ?>&type=verification'
        });
    });
});
</script>
<?php endif; ?>

<!-- Request Code Button -->
<div style="position: fixed; bottom: 2rem; right: 2rem; z-index: 100;">
    <button id="requestCodeBtn" class="btn btn-warning" style="padding: 1rem 1.5rem; border-radius: 50px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
        <i class="fas fa-key"></i> Request Verification Code
    </button>
</div>

<script>
document.getElementById('requestCodeBtn').addEventListener('click', function() {
    if (confirm('Are you sure you want to request a verification code from the Super Administrator?')) {
        fetch('request_verification_code.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=request_code'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Verification code request sent successfully!');
            } else {
                alert('Error sending request: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error sending request');
            console.error('Error:', error);
        });
    }
});
</script>
            <!-- Recently Submitted Receipts -->
            <div class="card animate-in">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-history"></i>
                        Recent Submissions
                    </h2>
                    <span class="badge badge-info"><?php echo $recent_receipts->num_rows; ?> Recent</span>
                </div>
                
                <?php if ($recent_receipts->num_rows > 0): ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Matric No.</th>
                                    <th>Department</th>
                                    <th>Level</th>
                                    <th>Receipt Type</th>
                                    <th>Account Name</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($receipt = $recent_receipts->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $receipt['student_name']; ?></td>
                                        <td><?php echo $receipt['matric_number']; ?></td>
                                        <td><?php echo $receipt['department']; ?></td>
                                        <td><?php echo $receipt['level']; ?> Level</td>
                                        <td><?php echo $receipt['receipt_type']; ?></td>
                                        <td><?php echo $receipt['receipt_number']; ?></td>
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
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: #6c757d;">
                        <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                        <h3>No Recent Submissions</h3>
                        <p>No receipts have been submitted recently.</p>
                    </div>
                <?php endif; ?>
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
            // Add staggered animations
            const animatedElements = document.querySelectorAll('.animate-in');
            
            animatedElements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>