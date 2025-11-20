<?php
require_once '../includes/db.php';
require_once '../includes/config.php';
requireLogin();
requireAdmin();

// Update all existing invoice numbers from AGY to ICPG
try {
    $pdo->beginTransaction();
    
    // Get all invoices with AGY prefix
    $stmt = $pdo->query("SELECT id, invoice_number FROM invoices WHERE invoice_number LIKE 'AGY/%'");
    $invoices = $stmt->fetchAll();
    
    $updated_count = 0;
    foreach ($invoices as $invoice) {
        $new_number = str_replace('AGY/', 'ICPG/', $invoice['invoice_number']);
        $update_stmt = $pdo->prepare("UPDATE invoices SET invoice_number = ? WHERE id = ?");
        $update_stmt->execute([$new_number, $invoice['id']]);
        $updated_count++;
    }
    
    $pdo->commit();
    
    $success = "Successfully updated $updated_count invoice(s) from AGY to ICPG prefix.";
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error = "Failed to update invoice numbers: " . $e->getMessage();
}

header("Location: " . BASE_URL . "/pages/invoices.php?" . (isset($success) ? "updated=1" : "error=1"));
exit();
?>

