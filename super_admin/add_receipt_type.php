<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not super admin
if (!is_super_admin()) {
    redirect('../login.php');
}

// Get all receipt types
$stmt = $conn->prepare("SELECT rt.*, u.name as created_by_name FROM receipt_types rt LEFT JOIN users u ON rt.created_by = u.id ORDER BY rt.created_at DESC");
$stmt->execute();
$receipt_types = $stmt->get_result();

$error = '';
$success = '';

// Process new receipt type
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['edit_amount_id'])) {
        // Process amount editing
        $type_id = $_POST['edit_amount_id'];
        $new_amount = $_POST['edit_amount_value'];
        
        $stmt = $conn->prepare("UPDATE receipt_types SET amount = ? WHERE id = ?");
        $stmt->bind_param("di", $new_amount, $type_id);
        
        if ($stmt->execute()) {
            $success = 'Amount updated successfully!';
            header("Refresh:0");
            exit();
        } else {
            $error = 'Error updating amount: ' . $conn->error;
        }
    } else {
        // Process new receipt type
        $name = $_POST['name'];
        $amount = $_POST['amount'];
        $description = $_POST['description'] ?? '';
        
        if (empty($name)) {
            $error = 'Receipt type name is required';
        } elseif (!is_numeric($amount) || $amount <= 0) {
            $error = 'Valid amount is required';
        } else {
            // Check if receipt type already exists
            $stmt = $conn->prepare("SELECT id FROM receipt_types WHERE name = ?");
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = 'Receipt type already exists';
            } else {
                // Insert new receipt type
                $stmt = $conn->prepare("INSERT INTO receipt_types (name, amount, description, created_by) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("sdsi", $name, $amount, $description, $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $success = 'Receipt type added successfully!';
                    header("Refresh:0");
                    exit();
                } else {
                    $error = 'Error adding receipt type: ' . $conn->error;
                }
            }
        }
    }
}

// Process delete receipt type
if (isset($_GET['delete'])) {
    $type_id = $_GET['delete'];
    
    // Check if it's a default type (ID less than 8)
    if ($type_id < 8) {
        $error = 'Cannot delete default receipt types';
    } else {
        // Check if any receipts use this type
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM receipts WHERE receipt_type_id = ?");
        $stmt->bind_param("i", $type_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        if ($count > 0) {
            $error = 'Cannot delete receipt type that is in use';
        } else {
            $stmt = $conn->prepare("DELETE FROM receipt_types WHERE id = ?");
            $stmt->bind_param("i", $type_id);
            
            if ($stmt->execute()) {
                $success = 'Receipt type deleted successfully!';
                header("Location: add_receipt_type.php");
                exit();
            } else {
                $error = 'Error deleting receipt type: ' . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Receipt Type - Super Admin Panel</title>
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
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.875rem;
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
        
        .receipt-types {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .receipt-type-card {
            position: relative;
        }
        
        .delete-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 5px 10px;
            cursor: pointer;
        }
        
        .default-badge {
            background: var(--info);
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            position: absolute;
            top: 1rem;
            right: 1rem;
        }
        
        .amount-section {
            margin: 1rem 0;
            padding: 0.75rem;
            background: #f8f9fa;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .amount-section strong {
            color: var(--primary);
            font-size: 1.1rem;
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
                    <li><a href="system_logs.php">System Logs</a></li>
                    <li><a href="manage_admins.php" >Manage Admins</a></li>
                    <li><a href="add_receipt_type.php" class="active" >Receipt Types</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1 class="page-title">Manage Receipt Types</h1>
        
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
                <h2 class="card-title">Add New Receipt Type</h2>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Receipt Type Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="amount">Amount (₦)</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description (Optional)</label>
                    <textarea id="description" name="description" rows="3"></textarea>
                </div>
                
                <button type="submit" class="btn">Add Receipt Type</button>
            </form>
        </div>
        
        <div class="card animate-in">
            <div class="card-header">
                <h2 class="card-title">Existing Receipt Types</h2>
                <span class="badge badge-info"><?php echo $receipt_types->num_rows; ?> Types</span>
            </div>
            
            <?php if ($receipt_types->num_rows > 0): ?>
                <div class="receipt-types">
                    <?php while ($type = $receipt_types->fetch_assoc()): ?>
                        <div class="card receipt-type-card">
                            <?php if ($type['id'] < 8): ?>
                                <span class="default-badge">Default</span>
                            <?php else: ?>
                                <form method="GET" action="" style="display: inline;">
                                    <input type="hidden" name="delete" value="<?php echo $type['id']; ?>">
                                    <button type="submit" class="delete-btn" onclick="return confirm('Are you sure you want to delete this receipt type?')">Delete</button>
                                </form>
                            <?php endif; ?>
                            
                            <h3><?php echo $type['name']; ?></h3>
                            
                            <div class="amount-section">
                                <strong>Amount: ₦<?php echo number_format($type['amount'], 2); ?></strong>
                                <button type="button" class="btn btn-sm btn-warning" onclick="editAmount(<?php echo $type['id']; ?>, <?php echo $type['amount']; ?>)">Edit Amount</button>
                            </div>
                            
                            <?php if (!empty($type['description'])): ?>
                                <p><?php echo $type['description']; ?></p>
                            <?php endif; ?>
                            
                            <div style="margin-top: 1rem; color: #6c757d; font-size: 0.9rem;">
                                <p><strong>Created by:</strong> <?php echo $type['created_by_name'] ?? 'System'; ?></p>
                                <p><strong>Created on:</strong> <?php echo date('M j, Y', strtotime($type['created_at'])); ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p>No receipt types found.</p>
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
            // Add animations to elements
            const animatedElements = document.querySelectorAll('.animate-in');
            
            animatedElements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
            });
        });

        function editAmount(typeId, currentAmount) {
            const newAmount = prompt('Enter new amount for this receipt type:', currentAmount);
            if (newAmount !== null && newAmount !== '' && !isNaN(newAmount) && parseFloat(newAmount) > 0) {
                // Submit form to update amount
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const typeIdInput = document.createElement('input');
                typeIdInput.type = 'hidden';
                typeIdInput.name = 'edit_amount_id';
                typeIdInput.value = typeId;
                
                const amountInput = document.createElement('input');
                amountInput.type = 'hidden';
                amountInput.name = 'edit_amount_value';
                amountInput.value = newAmount;
                
                form.appendChild(typeIdInput);
                form.appendChild(amountInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>