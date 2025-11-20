<?php
require_once '../includes/db.php';
require_once '../includes/config.php';
requireLogin();

$pageTitle = "Invoice Details";
$success = '';
$error = '';

$invoice_id = $_GET['id'] ?? 0;
$action = $_GET['action'] ?? '';

// Get invoice details
$stmt = $pdo->prepare("SELECT i.*, c.name as client_name, c.company as client_company, c.email as client_email, c.phone as client_phone, c.address as client_address, u.name as created_by_name 
                       FROM invoices i 
                       INNER JOIN clients c ON i.client_id = c.id
                       INNER JOIN users u ON i.created_by = u.id
                       WHERE i.id = ?");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    header("Location: " . BASE_URL . "/pages/invoices.php");
    exit();
}

// Get invoice items
$stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id");
$stmt->execute([$invoice_id]);
$items = $stmt->fetchAll();

// Get payments
$stmt = $pdo->prepare("SELECT * FROM payments WHERE invoice_id = ? ORDER BY payment_date DESC");
$stmt->execute([$invoice_id]);
$payments = $stmt->fetchAll();

// Calculate paid amount
$paid_amount = 0;
foreach ($payments as $payment) {
    if ($payment['status'] === 'completed') {
        $paid_amount += $payment['amount'];
    }
}

$balance = $invoice['total'] - $paid_amount;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_invoice']) && isAdmin()) {
        // Delete invoice (only admin, and only if draft or cancelled)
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
                
                header("Location: " . BASE_URL . "/pages/invoices.php?deleted=1");
                exit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Failed to delete invoice: ' . $e->getMessage();
            }
        } else {
            $error = 'Only draft or cancelled invoices can be deleted.';
        }
    } elseif (isset($_POST['update_status'])) {
        $new_status = $_POST['status'] ?? '';
        if (in_array($new_status, ['draft', 'sent', 'cancelled'])) {
            try {
                $stmt = $pdo->prepare("UPDATE invoices SET status = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$new_status, $invoice_id]);
                logInvoiceAudit($pdo, $invoice_id, 'status_changed', "Status changed to $new_status");
                $success = 'Status updated successfully!';
                $invoice['status'] = $new_status;
            } catch (PDOException $e) {
                $error = 'Failed to update status: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['send_invoice'])) {
        // Mark as sent
        try {
            $stmt = $pdo->prepare("UPDATE invoices SET status = 'sent', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$invoice_id]);
            logInvoiceAudit($pdo, $invoice_id, 'sent', 'Invoice sent to client');
            $success = 'Invoice marked as sent!';
            $invoice['status'] = 'sent';
        } catch (PDOException $e) {
            $error = 'Failed to update status: ' . $e->getMessage();
        }
    }
}

// Get audit trail
$stmt = $pdo->prepare("SELECT ia.*, u.name as user_name FROM invoice_audit ia INNER JOIN users u ON ia.performed_by = u.id WHERE ia.invoice_id = ? ORDER BY ia.performed_at DESC");
$stmt->execute([$invoice_id]);
$audit_trail = $stmt->fetchAll();

// Status colors
$status_colors = [
    'draft' => 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200',
    'sent' => 'bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200',
    'paid' => 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200',
    'partial' => 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200',
    'overdue' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200',
    'cancelled' => 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'
];

include '../includes/header.php';
?>

<div>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <div class="flex justify-between items-start mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Invoice <?php echo escape($invoice['invoice_number']); ?></h2>
                <div class="mt-2 flex items-center space-x-4">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$invoice['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                        <?php echo ucfirst($invoice['status']); ?>
                    </span>
                </div>
            </div>
            <div class="flex space-x-2">
                <a href="../pages/invoices.php" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i> Back
                </a>
                <a href="../pages/invoice-pdf.php?id=<?php echo $invoice_id; ?>" target="_blank" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i> PDF
                </a>
                <?php if ($invoice['status'] === 'draft'): ?>
                <a href="../pages/invoice-create.php?edit=<?php echo $invoice_id; ?>" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                    <i class="fas fa-edit mr-2"></i> Edit
                </a>
                <?php endif; ?>
                <?php if ($invoice['status'] === 'sent' && $balance > 0): ?>
                <a href="../pages/invoice-pay.php?id=<?php echo $invoice_id; ?>" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                    <i class="fas fa-money-bill mr-2"></i> Record Payment
                </a>
                <?php endif; ?>
                <?php if (isAdmin() && in_array($invoice['status'], ['draft', 'cancelled'])): ?>
                <form method="POST" action="" class="inline" onsubmit="return confirm('Are you sure you want to delete this invoice? This action cannot be undone and will delete all related items, payments, and audit records.');">
                    <input type="hidden" name="delete_invoice" value="1">
                    <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                        <i class="fas fa-trash mr-2"></i> Delete
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($success): ?>
        <div class="bg-green-100 dark:bg-green-900 border border-green-400 dark:border-green-700 text-green-700 dark:text-green-300 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?php echo escape($success); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="bg-red-100 dark:bg-red-900 border border-red-400 dark:border-red-700 text-red-700 dark:text-red-300 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?php echo escape($error); ?></span>
        </div>
        <?php endif; ?>
        
        <!-- Invoice Details -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Bill To</h3>
                <div class="text-sm text-gray-700 dark:text-gray-300">
                    <p class="font-medium"><?php echo escape($invoice['client_name']); ?></p>
                    <?php if ($invoice['client_company']): ?>
                    <p><?php echo escape($invoice['client_company']); ?></p>
                    <?php endif; ?>
                    <?php if ($invoice['client_address']): ?>
                    <p class="mt-2"><?php echo nl2br(escape($invoice['client_address'])); ?></p>
                    <?php endif; ?>
                    <?php if ($invoice['client_email']): ?>
                    <p class="mt-2"><strong>Email:</strong> <?php echo escape($invoice['client_email']); ?></p>
                    <?php endif; ?>
                    <?php if ($invoice['client_phone']): ?>
                    <p><strong>Phone:</strong> <?php echo escape($invoice['client_phone']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Invoice Information</h3>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-500 dark:text-gray-400">Issue Date:</dt>
                        <dd class="text-gray-900 dark:text-white"><?php echo formatDate($invoice['issue_date']); ?></dd>
                    </div>
                    <?php if ($invoice['due_date']): ?>
                    <div class="flex justify-between">
                        <dt class="text-gray-500 dark:text-gray-400">Due Date:</dt>
                        <dd class="text-gray-900 dark:text-white"><?php echo formatDate($invoice['due_date']); ?></dd>
                    </div>
                    <?php endif; ?>
                    <div class="flex justify-between">
                        <dt class="text-gray-500 dark:text-gray-400">Created By:</dt>
                        <dd class="text-gray-900 dark:text-white"><?php echo escape($invoice['created_by_name']); ?></dd>
                    </div>
                </dl>
            </div>
        </div>
        
        <!-- Invoice Items -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Items</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">HSN/SAC</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Qty</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Unit Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Discount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Tax %</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Total</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <?php foreach ($items as $item): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 text-sm text-gray-900 dark:text-white"><?php echo escape($item['description']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-900 dark:text-white"><?php echo escape($item['hsn_sac'] ?? 'N/A'); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-900 dark:text-white"><?php echo $item['quantity']; ?></td>
                            <td class="px-6 py-4 text-sm text-gray-900 dark:text-white"><?php echo formatCurrency($item['unit_price']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-900 dark:text-white"><?php echo formatCurrency($item['discount_amount']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-900 dark:text-white"><?php echo number_format($item['tax_percent'], 2); ?>%</td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-white"><?php echo formatCurrency($item['line_total']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Totals -->
            <div class="mt-4 flex justify-end">
                <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg w-full md:w-1/2">
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Subtotal:</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo formatCurrency($invoice['subtotal']); ?></span>
                        </div>
                        <?php if ($invoice['discount'] > 0): ?>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Discount:</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo formatCurrency($invoice['discount']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($invoice['tax_total'] > 0): ?>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Tax:</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo formatCurrency($invoice['tax_total']); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="flex justify-between border-t border-gray-300 dark:border-gray-600 pt-2">
                            <span class="text-base font-medium text-gray-900 dark:text-white">Total:</span>
                            <span class="text-base font-bold text-gray-900 dark:text-white"><?php echo formatCurrency($invoice['total']); ?></span>
                        </div>
                        <?php if ($paid_amount > 0): ?>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Paid:</span>
                            <span class="text-sm font-medium text-green-600 dark:text-green-400"><?php echo formatCurrency($paid_amount); ?></span>
                        </div>
                        <div class="flex justify-between border-t border-gray-300 dark:border-gray-600 pt-2">
                            <span class="text-base font-medium text-gray-900 dark:text-white">Balance:</span>
                            <span class="text-base font-bold <?php echo $balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'; ?>"><?php echo formatCurrency($balance); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if ($invoice['notes']): ?>
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Notes</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-700 p-4 rounded"><?php echo nl2br(escape($invoice['notes'])); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Status Actions -->
        <div class="mb-6 flex flex-wrap gap-2">
            <?php if ($invoice['status'] === 'draft'): ?>
            <form method="POST" action="" class="inline">
                <button type="submit" name="send_invoice" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                    <i class="fas fa-paper-plane mr-2"></i> Mark as Sent
                </button>
            </form>
            <?php endif; ?>
            
            <form method="POST" action="" class="inline">
                <select name="status" class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="draft" <?php echo $invoice['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                    <option value="sent" <?php echo $invoice['status'] === 'sent' ? 'selected' : ''; ?>>Sent</option>
                    <option value="cancelled" <?php echo $invoice['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
                <button type="submit" name="update_status" class="ml-2 px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-gray-600 hover:bg-gray-700">
                    Update Status
                </button>
            </form>
            
            <?php if (isAdmin() && in_array($invoice['status'], ['draft', 'cancelled'])): ?>
            <form method="POST" action="" class="inline" onsubmit="return confirm('Are you sure you want to delete this invoice? This action cannot be undone and will delete all related items, payments, and audit records.');">
                <input type="hidden" name="delete_invoice" value="1">
                <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                    <i class="fas fa-trash mr-2"></i> Delete Invoice
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Payments Section -->
    <?php if (!empty($payments)): ?>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Payments</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Method</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Transaction ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($payments as $payment): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo formatDate($payment['payment_date']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white"><?php echo formatCurrency($payment['amount']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo ucfirst(str_replace('_', ' ', $payment['method'])); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo escape($payment['transaction_id'] ?? 'N/A'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $payment['status'] === 'completed' ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : ($payment['status'] === 'pending' ? 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200' : 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'); ?>">
                                <?php echo ucfirst($payment['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Audit Trail -->
    <?php if (!empty($audit_trail)): ?>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Audit Trail</h3>
        <div class="space-y-2">
            <?php foreach ($audit_trail as $audit): ?>
            <div class="flex items-start space-x-4 p-3 bg-gray-50 dark:bg-gray-700 rounded">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($audit['action']); ?></p>
                    <?php if ($audit['remarks']): ?>
                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-1"><?php echo escape($audit['remarks']); ?></p>
                    <?php endif; ?>
                    <p class="text-xs text-gray-500 dark:text-gray-500 mt-1">
                        By <?php echo escape($audit['user_name']); ?> on <?php echo formatDate($audit['performed_at']); ?>
                    </p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>

