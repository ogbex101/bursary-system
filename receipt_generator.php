<?php
// receipt_generator.php

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', 'C:/xampp/htdocs/bursary-system');
}
error_log("ROOT_PATH: " . ROOT_PATH);

// Include files with hardcoded paths
require_once 'C:/xampp/htdocs/bursary-system/includes/config.php';
require_once 'C:/xampp/htdocs/bursary-system/includes/database.php';


class ReceiptGenerator {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    public function generateReceipt($receipt_id) {
        error_log("=== RECEIPT GENERATION STARTED ===");
        error_log("Generating receipt for ID: $receipt_id");
        
        // Get receipt data
        $stmt = $this->conn->prepare("
            SELECT r.*, u.name as student_name, u.matric_number, u.department, u.level, 
                   rt.name as receipt_type, admin_user.name as admin_name
            FROM receipts r 
            JOIN users u ON r.user_id = u.id 
            JOIN receipt_types rt ON r.receipt_type_id = rt.id
            LEFT JOIN users admin_user ON r.processed_by = admin_user.id
            WHERE r.id = ?
        ");
        
        if (!$stmt) {
            error_log("✗ Prepare failed: " . $this->conn->error);
            return false;
        }
        
        $stmt->bind_param("i", $receipt_id);
        
        if (!$stmt->execute()) {
            error_log("✗ Execute failed: " . $stmt->error);
            return false;
        }
        
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            error_log("✗ No receipt found with ID: $receipt_id");
            return false;
        }
        
        $receipt = $result->fetch_assoc();
        error_log("✓ Found receipt data for: " . $receipt['student_name']);
        
        // Generate PDF receipt
        $pdf_file_name = $this->generatePDFReceipt($receipt);
        
        if ($pdf_file_name) {
            // Update database with generated receipt filename
            $update_stmt = $this->conn->prepare("UPDATE receipts SET generated_receipt_file = ? WHERE id = ?");
            $update_stmt->bind_param("si", $pdf_file_name, $receipt_id);
            
            if ($update_stmt->execute()) {
                error_log("✓ Database updated with generated receipt: $pdf_file_name");
                return $pdf_file_name;
            } else {
                error_log("✗ Failed to update database: " . $update_stmt->error);
                return false;
            }
        }
        
        return false;
    }
    
    private function generatePDFReceipt($receipt) {
        // Change to .pdf extension
        $filename = 'receipt_' . $receipt['id'] . '_' . time() . '.pdf';
        $generated_dir = ROOT_PATH . '/generated_receipts';
        $filepath = $generated_dir . '/' . $filename;
        
        // Create directory if it doesn't exist
        if (!is_dir($generated_dir)) {
            if (!mkdir($generated_dir, 0755, true)) {
                error_log("Failed to create directory: $generated_dir");
                return false;
            }
        }
        
        // Generate PDF using TCPDF
        if ($this->createPDF($receipt, $filepath)) {
            return $filename;
        }
        
        return false;
    }
    
    private function createPDF($receipt, $filepath) {
        try {
            // Load TCPDF
            require_once ROOT_PATH . '/includes/tcpdf/tcpdf.php';
            
            // Create new PDF document
            $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
            
            // Set document information
            $pdf->SetCreator('Abraham Adesanya Polytechnic');
            $pdf->SetAuthor('Bursary Department');
            $pdf->SetTitle('Official Receipt - ' . $receipt['receipt_number']);
            $pdf->SetSubject('Payment Receipt');
            
            // Remove default header/footer
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            
            // Set margins
            $pdf->SetMargins(15, 15, 15);
            $pdf->SetAutoPageBreak(true, 15);
            
            // Add a page
            $pdf->AddPage();
            
            // Try different fonts that might support Naira symbol
            $fonts_to_try = ['dejavusans', 'helvetica', 'times'];
            $naira_symbol = '₦';
            
            foreach ($fonts_to_try as $font) {
                $pdf->SetFont($font, '', 12);
                // Test if the font supports the symbol
                if ($this->testNairaSymbol($pdf, $font)) {
                    break;
                }
            }
            
            // Generate PDF content with logo
            $html = $this->getReceiptPDFContentWithLogo($receipt, $naira_symbol);
            
            // Write HTML content
            $pdf->writeHTML($html, true, false, true, false, '');
            
            // Save PDF file
            $pdf->Output($filepath, 'F');
            
            error_log("✓ PDF generated successfully: $filepath");
            return true;
            
        } catch (Exception $e) {
            error_log("✗ PDF generation failed: " . $e->getMessage());
            return false;
        }
    }
    
    private function testNairaSymbol($pdf, $font) {
        // Simple test to see if font supports the symbol
        $pdf->SetFont($font, '', 12);
        $test_text = "₦";
        $width = $pdf->GetStringWidth($test_text);
        return $width > 0; // If width > 0, font probably supports the symbol
    }
    
    private function getReceiptPDFContentWithLogo($receipt, $naira_symbol) {
        $validation_date = $receipt['processed_at'] ? date('F j, Y', strtotime($receipt['processed_at'])) : 'Not validated';
        $submission_date = date('F j, Y', strtotime($receipt['submitted_at']));
        $admin_name = $receipt['admin_name'] ?: 'Bursary Department';
        $amount = number_format($receipt['amount'], 2);
        
        // Get logo path and encode it for HTML
        $logo_path = ROOT_PATH . '/assets/logos.jpeg';
        $logo_html = '';
        
        if (file_exists($logo_path)) {
            $logo_data = base64_encode(file_get_contents($logo_path));
            $logo_info = getimagesize($logo_path);
            $logo_mime = $logo_info['mime'];
            $logo_html = "<img src=\"data:{$logo_mime};base64,{$logo_data}\" style=\"height: 80px; display: block; margin: 0 auto 10px auto;\">";
            error_log("✓ Logo found and encoded: $logo_path");
        } else {
            error_log("✗ Logo not found at: $logo_path");
            // Fallback to text header
            $logo_html = "<div style=\"text-align: center; margin-bottom: 10px;\">";
            $logo_html .= "<strong>ABRAHAM ADESANYA POLYTECHNIC</strong>";
            $logo_html .= "</div>";
        }
        
        return "
        <style>
            .header { 
                text-align: center; 
                margin-bottom: 20px; 
                border-bottom: 2px solid #0044cc; 
                padding-bottom: 10px; 
            }
            .institution-name { 
                font-size: 16px; 
                font-weight: bold; 
                color:rgb(0, 0, 0); 
                margin: 5px 0;
                text-transform: uppercase;
            }
            .institution-address {
                font-size: 11px;
                color: #666;
                margin-bottom: 5px;
            }
            .receipt-title { 
                font-size: 14px; 
                font-weight: bold; 
                margin: 10px 0; 
                text-transform: uppercase;
            }
            .receipt-number {
                background: #0044cc;
                color: white;
                padding: 5px 15px;
                border-radius: 20px;
                display: inline-block;
                margin: 10px 0;
                font-weight: bold;
                font-size: 12px;
            }
            .details-table { 
                width: 100%; 
                border-collapse: collapse; 
                margin: 15px 0; 
                font-size: 11px;
            }
            .details-table td { 
                padding: 8px; 
                border-bottom: 1px solid #ddd; 
                vertical-align: top;
            }
            .label { 
                font-weight: bold; 
                width: 40%; 
                color: #555; 
                background: #f9f9f9;
            }
            .amount-section { 
                background: linear-gradient(135deg, #0044cc, #0066ff); 
                padding: 15px; 
                text-align: center; 
                margin: 20px 0; 
                border-radius: 8px;
                color: white;
            }
            .amount-label { 
                font-size: 12px; 
                margin-bottom: 5px;
                opacity: 0.9;
            }
            .amount { 
                font-size: 20px; 
                font-weight: bold; 
                margin-top: 5px;
            }
            .signature-section { 
                margin-top: 40px; 
                border-top: 2px solid #0044cc;
                padding-top: 15px;
            }
            .signature-line {
                border-top: 1px solid #000;
                width: 200px;
                margin-top: 30px;
            }
            .signature-label {
                font-size: 9px;
                color: #666;
                margin-top: 3px;
            }
            .footer { 
                text-align: center; 
                margin-top: 25px; 
                font-size: 8px; 
                color: #666; 
                border-top: 1px solid #ddd;
                padding-top: 8px;
                line-height: 1.3;
            }
            .status-badge {
                background: #28a745;
                color: white;
                padding: 2px 8px;
                border-radius: 12px;
                font-size: 9px;
                font-weight: bold;
                display: inline-block;
                margin-left: 8px;
            }
        </style>
        
        <div class=\"header\">
            {$logo_html}
            <div class=\"institution-name\">Abraham Adesanya Polytechnic</div>
            <div class=\"institution-address\">IJEBU-IGBO, OGUN STATE, NIGERIA</div>
            <div class=\"receipt-title\">Official Payment Receipt</div>
            <div class=\"receipt-number\">RECEIPT #: {$receipt['receipt_number']}</div>
        </div>
        
        <table class=\"details-table\">
            <tr>
                <td class=\"label\">Student Name:</td>
                <td><strong>{$receipt['student_name']}</strong></td>
            </tr>
            <tr>
                <td class=\"label\">Matric Number:</td>
                <td>{$receipt['matric_number']}</td>
            </tr>
            <tr>
                <td class=\"label\">Department:</td>
                <td>{$receipt['department']}</td>
            </tr>
            <tr>
                <td class=\"label\">Level:</td>
                <td>{$receipt['level']} Level</td>
            </tr>
            <tr>
                <td class=\"label\">Payment Type:</td>
                <td>{$receipt['receipt_type']}</td>
            </tr>
            <tr>
                <td class=\"label\">Date Submitted:</td>
                <td>{$submission_date}</td>
            </tr>
            <tr>
                <td class=\"label\">Date Validated:</td>
                <td>{$validation_date} <span class=\"status-badge\">" . strtoupper($receipt['status']) . "</span></td>
            </tr>
            <tr>
                <td class=\"label\">Validated By:</td>
                <td><strong>{$admin_name}</strong></td>
            </tr>
        </table>
        
        <div class=\"amount-section\">
            <div class=\"amount-label\">TOTAL AMOUNT PAID</div>
            <div class=\"amount\">{$naira_symbol} {$amount}</div>
        </div>
        
        <div class=\"signature-section\">
            <table width=\"100%\">
                <tr>
                    <td width=\"50%\">
                        <div style=\"text-align: left;\">
                            <div><strong>Student's Signature</strong></div>
                            <div class=\"signature-line\"></div>
                            <div class=\"signature-label\">{$receipt['student_name']}</div>
                        </div>
                    </td>
                    <td width=\"50%\">
                        <div style=\"text-align: right;\">
                            <div><strong>Bursary Officer</strong></div>
                            <div class=\"signature-line\"></div>
                            <div class=\"signature-label\">{$admin_name}</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class=\"footer\">
            <p><strong>IMPORTANT:</strong> This is an officially generated receipt from Abraham Adesanya Polytechnic.</p>
            <p>Please keep this document for your records. This receipt serves as proof of payment.</p>
            <p>For any inquiries, please contact the Bursary Department.</p>
            <p>Generated electronically on: " . date('F j, Y \a\t g:i A') . "</p>
        </div>";
    }
}

// Function to be called from other files
function generateOfficialReceipt($receipt_id) {
    global $conn;
    $generator = new ReceiptGenerator($conn);
    return $generator->generateReceipt($receipt_id);
}
?>