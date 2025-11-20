<?php
require_once '../includes/db.php';
require_once '../includes/config.php';
requireLogin();

if (!isAdmin()) {
    header("Location: " . BASE_URL . "/pages/invoices.php");
    exit();
}

$invoice_id = $_GET['id'] ?? 0;

if ($invoice_id) {
    // Get invoice
    $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
    $stmt->execute([$invoice_id]);
    $invoice = $stmt->fetch();
    
    if ($invoice) {
        // Only allow deletion of draft or cancelled invoices
        if (in_array($invoice['status'], ['draft', 'cancelled'])) {
            try {
                $pdo->beginTransaction();
                
                // Delete related data
                $stmt = $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
                $stmt->execute([$invoice_id]);
                
                $stmt = $pdo->prepare("DELETE FROM payments WHERE invoice_id = ?");
                $stmt->execute([$invoice_id]);
                
                // Delete audit trail
                $stmt = $pdo->prepare("DELETE FROM invoice_audit WHERE invoice_id = ?");
                $stmt->execute([$invoice_id]);
                
                // Delete invoice
                $stmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
                $stmt->execute([$invoice_id]);
                
                $pdo->commit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                header("Location: " . BASE_URL . "/pages/invoices.php?error=1");
                exit();
            }
        }
    }
}

header("Location: " . BASE_URL . "/pages/invoices.php?deleted=1");
exit();
?>

