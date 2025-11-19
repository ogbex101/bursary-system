<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not super admin
if (!is_super_admin()) {
    redirect('../login.php');
}

$error = '';
$success = '';

// Generate verification code
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $expiry_hours = $_POST['expiry_hours'] ?? 24;
    $target_admin_id = $_POST['target_admin'] ?? null;
    
    // Generate random code (12 characters: letters, numbers, symbols)
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
    $code = '';
    for ($i = 0; $i < 12; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    
    // Calculate expiry time
    $expires_at = date('Y-m-d H:i:s', strtotime("+$expiry_hours hours"));
    
    // Insert into database
    $stmt = $conn->prepare("INSERT INTO verification_codes (code, created_by, target_admin_id, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siis", $code, $_SESSION['user_id'], $target_admin_id, $expires_at);
    
    if ($stmt->execute()) {
        $success = "Verification code generated successfully!";
        
        // If this was for a specific admin, fulfill any pending requests
        if ($target_admin_id) {
            $fulfill_stmt = $conn->prepare("UPDATE code_requests SET status = 'fulfilled', fulfilled_by = ?, fulfilled_at = NOW() 
                                           WHERE admin_id = ? AND status = 'pending'");
            $fulfill_stmt->bind_param("ii", $_SESSION['user_id'], $target_admin_id);
            $fulfill_stmt->execute();
        }
        
        // Log the action
        try {
            $log_stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, 'code_generated', ?, ?)");
            $admin_name = $target_admin_id ? " for admin ID: $target_admin_id" : " for all admins";
            $log_description = "Generated verification code: $code (expires: $expires_at)$admin_name";
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $log_stmt->bind_param("iss", $_SESSION['user_id'], $log_description, $ip_address);
            $log_stmt->execute();
        } catch (Exception $e) {
            error_log("Failed to log code generation: " . $e->getMessage());
        }
    } else {
        $error = "Error generating code: " . $conn->error;
    }
}

// Get active verification codes
$stmt = $conn->prepare("SELECT vc.*, u.name as created_by_name, u2.name as used_by_name, u3.name as target_admin_name 
                       FROM verification_codes vc 
                       LEFT JOIN users u ON vc.created_by = u.id 
                       LEFT JOIN users u2 ON vc.admin_id = u2.id 
                       LEFT JOIN users u3 ON vc.target_admin_id = u3.id 
                       ORDER BY vc.created_at DESC 
                       LIMIT 50");
$stmt->execute();
$verification_codes = $stmt->get_result();

// Get all admins for dropdown
$admin_stmt = $conn->prepare("SELECT id, name FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY name");
$admin_stmt->execute();
$admins = $admin_stmt->get_result();

// Revoke code
if (isset($_GET['revoke'])) {
    $code_id = $_GET['revoke'];
    
    $stmt = $conn->prepare("UPDATE verification_codes SET expires_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $code_id);
    
    if ($stmt->execute()) {
        $success = "Verification code revoked successfully!";
        header("Location: generate_verification_code.php");
        exit();
    } else {
        $error = "Error revoking code: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Verification Codes - Super Admin Panel</title>
    <!-- Your existing CSS styles -->
    <style>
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
        /* Add to your existing styles */
        .verification-code {
            font-family: 'Courier New', monospace;
            font-size: 1.2rem;
            font-weight: bold;
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 8px;
            border: 2px dashed #4361ee;
            text-align: center;
            letter-spacing: 2px;
        }
        
        .code-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .status-active {
            background: rgba(76, 201, 240, 0.15);
            color: #4cc9f0;
        }
        
        .status-used {
            background: rgba(67, 97, 238, 0.15);
            color: #4361ee;
        }
        
        .status-expired {
            background: rgba(108, 117, 125, 0.15);
            color: #6c757d;
        }
        
        .codes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .code-card {
            position: relative;
        }
        
        .revoke-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 5px 10px;
            cursor: pointer;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <header>
        <!-- Your existing header -->
        <div class="container header-content">
            <div class="logo">
                <img src="../assets/logos.jpeg" alt="Online Bursary System" style="height: 40px; margin-right: 10px;">
                Online Bursary System
            </div>
            <nav>
                <ul>
                    <li><a href="code_request_history.php">Code Request History</a></li>
                    <li><a href="index.php">Super Admin</a></li>
                    <li><a href="system_logs.php">System Logs</a></li>
                    <li><a href="manage_admins.php">Manage Admins</a></li>
                   
                    <li><a href="add_receipt_type.php">Receipt Types</a></li>
                 
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1 class="page-title">Generate Verification Codes</h1>
        
        <?php if ($error): ?>
            <div class="card" style="color: red; margin-bottom: 15px; padding: 10px; background: #ffebee; border-radius: 5px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="card" style="color: green; margin-bottom: 15px; padding: 10px; background: #e8f5e9; border-radius: 5px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">Generate New Verification Code</h2>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="target_admin">Select Admin (Optional)</label>
                    <select id="target_admin" name="target_admin">
                        <option value="">All Admins</option>
                        <?php while ($admin = $admins->fetch_assoc()): ?>
                            <option value="<?php echo $admin['id']; ?>"><?php echo htmlspecialchars($admin['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                    <small>Leave blank to generate code for all admins</small>
                </div>
                
                <div class="form-group">
                    <label for="expiry_hours">Expiry Time (Hours)</label>
                    <select id="expiry_hours" name="expiry_hours" required>
                        <option value="1">1 Hour</option>
                        <option value="4">4 Hours</option>
                        <option value="8">8 Hours</option>
                        <option value="24" selected>24 Hours</option>
                        <option value="48">48 Hours</option>
                        <option value="168">1 Week</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-success">
                    Generate Verification Code
                </button>
            </form>
        </div>
        
        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">Active Verification Codes</h2>
                <span class="badge badge-info"><?php echo $verification_codes->num_rows; ?> Codes</span>
            </div>
            
            <?php if ($verification_codes->num_rows > 0): ?>
                <div class="codes-grid">
                    <?php while ($code = $verification_codes->fetch_assoc()): 
                        $is_expired = strtotime($code['expires_at']) < time();
                        $is_used = $code['is_used'];
                        $status = $is_used ? 'used' : ($is_expired ? 'expired' : 'active');
                    ?>
                        <div class="card code-card">
                            <?php if ($status === 'active'): ?>
                                <form method="GET" action="" style="display: inline;">
                                    <input type="hidden" name="revoke" value="<?php echo $code['id']; ?>">
                                    <button type="submit" class="revoke-btn" onclick="return confirm('Are you sure you want to revoke this code?')">Revoke</button>
                                </form>
                            <?php endif; ?>
                            
                            <div class="verification-code">
                                <?php echo $code['code']; ?>
                            </div>
                            
                            <div style="margin-top: 1rem;">
                                <span class="code-status status-<?php echo $status; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                                
                                <?php if ($is_used): ?>
                                    <p><strong>Used by:</strong> <?php echo $code['used_by_name'] ?? 'Unknown'; ?></p>
                                    <p><strong>Used at:</strong> <?php echo date('M j, Y g:i A', strtotime($code['used_at'])); ?></p>
                                <?php elseif (!$is_expired): ?>
                                    <p><strong>Expires:</strong> <?php echo date('M j, Y g:i A', strtotime($code['expires_at'])); ?></p>
                                <?php else: ?>
                                    <p><strong>Expired:</strong> <?php echo date('M j, Y g:i A', strtotime($code['expires_at'])); ?></p>
                                <?php endif; ?>
                                
                                <p><strong>Created by:</strong> <?php echo $code['created_by_name']; ?></p>
                                <p><strong>Target Admin:</strong> <?php echo $code['target_admin_name'] ?: 'All Admins'; ?></p>
                                <p><strong>Created:</strong> <?php echo date('M j, Y g:i A', strtotime($code['created_at'])); ?></p>
                                
                                <div style="margin-top: 1rem;">
                                    <a href="verification_code_details.php?code_id=<?php echo $code['id']; ?>" class="btn btn-info">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p>No verification codes found.</p>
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
            const animatedElements = document.querySelectorAll('.animate-in');
            animatedElements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>