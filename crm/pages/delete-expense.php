<?php
require_once '../includes/db.php';
requireLogin();

$expense_id = $_GET['id'] ?? 0;

if ($expense_id) {
    // Get expense
    $stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ?");
    $stmt->execute([$expense_id]);
    $expense = $stmt->fetch();
    
    if ($expense) {
        // Check permission: Employee can only delete their own pending expenses, Admin can delete any
        if (isAdmin() || ($expense['user_id'] == $_SESSION['user_id'] && $expense['status'] == 'pending')) {
            // Delete invoice file if exists
            if ($expense['invoice_file']) {
                $upload_dir = defined('UPLOAD_DIR') ? UPLOAD_DIR . '/' : '../assets/uploads/invoices/';
                $file_path = $upload_dir . $expense['invoice_file'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            
            // Delete expense
            $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
            $stmt->execute([$expense_id]);
        }
    }
}

header("Location: /CRM/pages/view-expenses.php");
exit();
?>
