<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not super admin
if (!is_super_admin()) {
    redirect('../login.php');
}

$type = $_GET['type'] ?? '';
$start_date = $_GET['start'] ?? date('Y-m-01');
$end_date = $_GET['end'] ?? date('Y-m-d');

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Create output stream with proper encoding
$output = fopen('php://output', 'w');

// Add BOM for UTF-8 to help with Excel compatibility
fwrite($output, "\xEF\xBB\xBF");

switch($type) {
    case 'user_registration':
        // User Registration Report
        fputcsv($output, ['User ID', 'Full Name', 'Email Address', 'User Role', 'Registration Date', 'Status']);
        
        $stmt = $conn->prepare("SELECT id, name, email, role, DATE(created_at) as reg_date, 
                               CASE WHEN is_active = 1 THEN 'Active' ELSE 'Inactive' END as status 
                               FROM users 
                               WHERE DATE(created_at) BETWEEN ? AND ? 
                               ORDER BY created_at DESC");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['id'],
                $row['name'],
                $row['email'],
                ucfirst(str_replace('_', ' ', $row['role'])),
                $row['reg_date'],
                $row['status']
            ]);
        }
        break;
        
    case 'receipt_submissions':
        // Receipt Submissions Report - FIXED: Join with receipt_types table
        fputcsv($output, ['Receipt ID', 'Student Name', 'Student Email', 'Amount', 'Receipt Type', 'Status', 'Submission Date', 'Processed Date']);
        
        $stmt = $conn->prepare("SELECT r.id, u.name, u.email, r.amount, rt.name as receipt_type_name, r.status, 
                               DATE(r.submitted_at) as submit_date, 
                               DATE(r.processed_at) as processed_date
                               FROM receipts r 
                               JOIN users u ON r.user_id = u.id 
                               JOIN receipt_types rt ON r.receipt_type_id = rt.id
                               WHERE DATE(r.submitted_at) BETWEEN ? AND ? 
                               ORDER BY r.submitted_at DESC");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['id'],
                $row['name'],
                $row['email'],
                'KSh ' . number_format($row['amount'], 2),
                $row['receipt_type_name'],
                ucfirst($row['status']),
                $row['submit_date'],
                $row['processed_date'] ?: 'Not Processed'
            ]);
        }
        break;
        
    case 'financial_summary':
        // Financial Summary Report - FIXED: Join with receipt_types table
        fputcsv($output, ['Period', 'Total Receipts', 'Total Amount', 'Valid Receipts', 'Processing Receipts', 'Invalid Receipts', 'Average Amount']);
        
        $stmt = $conn->prepare("SELECT 
                               COUNT(*) as total_receipts,
                               SUM(r.amount) as total_amount,
                               SUM(CASE WHEN r.status = 'valid' THEN 1 ELSE 0 END) as valid_receipts,
                               SUM(CASE WHEN r.status = 'processing' THEN 1 ELSE 0 END) as processing_receipts,
                               SUM(CASE WHEN r.status = 'invalid' THEN 1 ELSE 0 END) as invalid_receipts,
                               AVG(r.amount) as average_amount
                               FROM receipts r 
                               WHERE DATE(r.submitted_at) BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $summary = $result->fetch_assoc();
        
        fputcsv($output, [
            $start_date . ' to ' . $end_date,
            $summary['total_receipts'] ?? 0,
            'KSh ' . number_format($summary['total_amount'] ?? 0, 2),
            $summary['valid_receipts'] ?? 0,
            $summary['processing_receipts'] ?? 0,
            $summary['invalid_receipts'] ?? 0,
            'KSh ' . number_format($summary['average_amount'] ?? 0, 2)
        ]);
        break;
        
    case 'all_users':
        // All Users Data
        fputcsv($output, ['User ID', 'Full Name', 'Email', 'Role', 'Registration Date', 'Last Login', 'Status']);
        
        $stmt = $conn->prepare("SELECT id, name, email, role, DATE(created_at) as reg_date, 
                               last_login, 
                               CASE WHEN is_active = 1 THEN 'Active' ELSE 'Inactive' END as status 
                               FROM users 
                               ORDER BY created_at DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['id'],
                $row['name'],
                $row['email'],
                ucfirst(str_replace('_', ' ', $row['role'])),
                $row['reg_date'],
                $row['last_login'] ?: 'Never',
                $row['status']
            ]);
        }
        break;
        
    case 'all_receipts':
        // All Receipts Data - FIXED: Join with receipt_types table
        fputcsv($output, ['Receipt ID', 'Student Name', 'Student Email', 'Amount', 'Receipt Type', 'Status', 'Submission Date', 'Processed By', 'Notes']);
        
        $stmt = $conn->prepare("SELECT r.id, u.name, u.email, r.amount, rt.name as receipt_type_name, r.status, 
                               DATE(r.submitted_at) as submit_date, 
                               a.name as admin_name,
                               r.admin_notes as notes
                               FROM receipts r 
                               JOIN users u ON r.user_id = u.id 
                               JOIN receipt_types rt ON r.receipt_type_id = rt.id
                               LEFT JOIN users a ON r.processed_by = a.id
                               ORDER BY r.submitted_at DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['id'],
                $row['name'],
                $row['email'],
                'KSh ' . number_format($row['amount'], 2),
                $row['receipt_type_name'],
                ucfirst($row['status']),
                $row['submit_date'],
                $row['admin_name'] ?: 'Not Processed',
                $row['notes'] ?: 'No notes'
            ]);
        }
        break;
        
    default:
        fputcsv($output, ['Error', 'Invalid export type specified: ' . $type]);
        fputcsv($output, ['Available types', 'user_registration, receipt_submissions, financial_summary, all_users, all_receipts']);
        break;
}

fclose($output);
exit;