<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not super admin
if (!is_super_admin()) {
    redirect('../login.php');
}

// Get all admins
$stmt = $conn->prepare("SELECT id, name, email, matric_number, department, level, created_at FROM users WHERE role IN ('admin', 'super_admin') ORDER BY created_at DESC");
$stmt->execute();
$admins = $stmt->get_result();

$error = '';
$success = '';

// Process admin promotion/demotion
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_POST['user_id'];
    $action = $_POST['action'];
    
    // Check if trying to modify own super admin status
    if ($user_id == $_SESSION['user_id'] && $action == 'demote') {
        $error = 'You cannot demote yourself from super admin role.';
    } else {
        $new_role = ($action == 'promote') ? 'admin' : 'student';
        
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $new_role, $user_id);
        
        if ($stmt->execute()) {
            $success = 'User role updated successfully!';
            header("Refresh:0");
            exit();
        } else {
            $error = 'Error updating user role: ' . $conn->error;
        }
    }
}

// Process make super admin
if (isset($_GET['make_super'])) {
    $user_id = $_GET['make_super'];
    
    $stmt = $conn->prepare("UPDATE users SET role = 'super_admin' WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $success = 'User promoted to super admin successfully!';
        header("Location: manage_admins.php");
        exit();
    } else {
        $error = 'Error promoting user to super admin: ' . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins - Super Admin Panel</title>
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
        
        .admin-table {
            overflow-x: auto;
        }
        
        .role-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .role-admin {
            background: rgba(249, 199, 79, 0.15);
            color: #f9c74f;
        }
        
        .role-super-admin {
            background: rgba(67, 97, 238, 0.15);
            color: #4361ee;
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
              <li><a href="code_request_history.php">Code Request History</a></li>
                <li><a href="index.php">Super Admin</a></li>
                    <li><a href="system_logs.php">System Logs</a></li>
                    <li><a href="manage_admins.php" class="active" >Manage Admins</a></li>
                    <li><a href="add_receipt_type.php" >Receipt Types</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1 class="page-title">Manage Administrators</h1>
        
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
                <h2 class="card-title">Current Administrators</h2>
                <span class="badge badge-info"><?php echo $admins->num_rows; ?> Admins</span>
            </div>
            
            <?php if ($admins->num_rows > 0): ?>
                <div class="admin-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Matric Number</th>
                                <th>Department</th>
                                <th>Level</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($admin = $admins->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $admin['name']; ?></td>
                                    <td><?php echo $admin['email']; ?></td>
                                    <td><?php echo $admin['matric_number']; ?></td>
                                    <td><?php echo $admin['department']; ?></td>
                                    <td><?php echo $admin['level']; ?> Level</td>
                                    <td>
                                        <?php 
                                        // Determine role (check if current user is super admin)
                                        $role = ($admin['id'] == $_SESSION['user_id']) ? 'super_admin' : 'admin';
                                        $role_class = ($role == 'super_admin') ? 'role-super-admin' : 'role-admin';
                                        ?>
                                        <span class="role-badge <?php echo $role_class; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $role)); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($admin['created_at'])); ?></td>
                                    <td>
                                        <?php if ($admin['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $admin['id']; ?>">
                                                <input type="hidden" name="action" value="demote">
                                                <button type="submit" class="btn btn-danger">Demote to Student</button>
                                            </form>
                                            
                                            <?php if ($role == 'admin'): ?>
                                                <a href="manage_admins.php?make_super=<?php echo $admin['id']; ?>" class="btn btn-success">Make Super Admin</a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge badge-info">Current User</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No administrators found.</p>
            <?php endif; ?>
        </div>
        
        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">Promote Student to Admin</h2>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="student_id">Select Student</label>
                    <select id="student_id" name="user_id" required>
                        <option value="">Select a student</option>
                        <?php
                        $student_stmt = $conn->prepare("SELECT id, name, matric_number FROM users WHERE role = 'student' ORDER BY name");
                        $student_stmt->execute();
                        $students = $student_stmt->get_result();
                        
                        while ($student = $students->fetch_assoc()): ?>
                            <option value="<?php echo $student['id']; ?>">
                                <?php echo $student['name']; ?> (<?php echo $student['matric_number']; ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <input type="hidden" name="action" value="promote">
                <button type="submit" class="btn">Promote to Admin</button>
            </form>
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