<?php
/**
 * PHPMailer Auto-downloader
 * Run this script once to download PHPMailer automatically
 */

echo "Downloading PHPMailer...<br>";

$phpmailer_url = "https://github.com/PHPMailer/PHPMailer/archive/master.zip";
$zip_file = "phpmailer.zip";
$extract_path = "./";

// Download the file
file_put_contents($zip_file, file_get_contents($phpmailer_url));

// Check if the file was downloaded
if (file_exists($zip_file)) {
    echo "Download successful!<br>";
    
    // Extract the zip file
    $zip = new ZipArchive;
    if ($zip->open($zip_file) === TRUE) {
        $zip->extractTo($extract_path);
        $zip->close();
        echo "Extraction successful!<br>";
        
        // Rename the folder
        if (rename("PHPMailer-master", "PHPMailer")) {
            echo "PHPMailer folder created successfully!<br>";
            // Delete the zip file
            unlink($zip_file);
            echo "Cleanup complete!<br>";
            echo "PHPMailer is now ready to use.";
        } else {
            echo "Error renaming folder.<br>";
        }
    } else {
        echo "Error extracting zip file.<br>";
    }
} else {
    echo "Error downloading PHPMailer.<br>";
    echo "Please manually download from: https://github.com/PHPMailer/PHPMailer<br>";
    echo "And extract to a folder named 'PHPMailer' in your project root.";
}
?>