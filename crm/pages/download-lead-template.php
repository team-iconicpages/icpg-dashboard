<?php
require_once '../includes/db.php';
requireLogin();

// Create sample Excel file (CSV format for simplicity)
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="lead_import_template.csv"');

// Output UTF-8 BOM for Excel compatibility
echo "\xEF\xBB\xBF";

// Create output stream
$output = fopen('php://output', 'w');

// Headers
fputcsv($output, ['Name', 'Email', 'Phone', 'Source', 'Priority', 'Notes']);

// Sample data rows
fputcsv($output, ['John Doe', 'john.doe@example.com', '+1234567890', 'Website', 'warm', 'Interested in web development']);
fputcsv($output, ['Jane Smith', 'jane.smith@example.com', '+1234567891', 'Facebook', 'hot', 'Looking for digital marketing']);
fputcsv($output, ['Mike Johnson', 'mike.j@example.com', '+1234567892', 'Referral', 'cold', '']);

fclose($output);
exit();
?>

