<?php
/**
 * Cron job to process recurring invoices
 * Run this daily: php cron/recurring-invoices.php
 * Or set up in crontab: 0 0 * * * php /path/to/CRM/cron/recurring-invoices.php
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/config.php';

// Get active recurring invoices where next_run_date is today or in the past
$stmt = $pdo->query("SELECT ri.*, i.* 
                     FROM recurring_invoices ri
                     INNER JOIN invoices i ON ri.template_invoice_id = i.id
                     WHERE ri.active = 1 
                     AND ri.next_run_date <= CURDATE()
                     AND (ri.end_date IS NULL OR ri.end_date >= CURDATE())");
$recurring = $stmt->fetchAll();

foreach ($recurring as $rec) {
    try {
        $pdo->beginTransaction();
        
        // Generate new invoice number
        $invoice_number = generateInvoiceNumber($pdo);
        
        // Get template invoice items
        $stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ?");
        $stmt->execute([$rec['template_invoice_id']]);
        $items = $stmt->fetchAll();
        
        // Create new invoice
        $issue_date = date('Y-m-d');
        $due_date = null;
        if ($rec['due_date']) {
            // Calculate due date based on original invoice
            $original_due = strtotime($rec['due_date']);
            $original_issue = strtotime($rec['issue_date']);
            $days_diff = ($original_due - $original_issue) / (60 * 60 * 24);
            $due_date = date('Y-m-d', strtotime("+$days_diff days", strtotime($issue_date)));
        }
        
        $stmt = $pdo->prepare("INSERT INTO invoices (invoice_number, client_id, issue_date, due_date, subtotal, discount, tax_total, total, notes, created_by, status) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')");
        $stmt->execute([
            $invoice_number,
            $rec['client_id'],
            $issue_date,
            $due_date,
            $rec['subtotal'],
            $rec['discount'],
            $rec['tax_total'],
            $rec['total'],
            $rec['notes'],
            1 // System user ID (adjust as needed)
        ]);
        $new_invoice_id = $pdo->lastInsertId();
        
        // Copy invoice items
        $stmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, hsn_sac, quantity, unit_price, discount_amount, tax_percent, line_total) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($items as $item) {
            $stmt->execute([
                $new_invoice_id,
                $item['description'],
                $item['hsn_sac'],
                $item['quantity'],
                $item['unit_price'],
                $item['discount_amount'],
                $item['tax_percent'],
                $item['line_total']
            ]);
        }
        
        // Update next_run_date based on frequency
        $next_run = null;
        switch ($rec['frequency']) {
            case 'monthly':
                $next_run = date('Y-m-d', strtotime('+1 month', strtotime($rec['next_run_date'])));
                break;
            case 'quarterly':
                $next_run = date('Y-m-d', strtotime('+3 months', strtotime($rec['next_run_date'])));
                break;
            case 'yearly':
                $next_run = date('Y-m-d', strtotime('+1 year', strtotime($rec['next_run_date'])));
                break;
        }
        
        if ($next_run) {
            $stmt = $pdo->prepare("UPDATE recurring_invoices SET next_run_date = ? WHERE id = ?");
            $stmt->execute([$next_run, $rec['id']]);
        }
        
        logInvoiceAudit($pdo, $new_invoice_id, 'created', "Auto-generated from recurring invoice #{$rec['id']}", 1);
        
        $pdo->commit();
        
        echo "Generated invoice {$invoice_number} for recurring invoice #{$rec['id']}\n";
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo "Error processing recurring invoice #{$rec['id']}: " . $e->getMessage() . "\n";
    }
}

echo "Recurring invoice processing completed.\n";
?>

