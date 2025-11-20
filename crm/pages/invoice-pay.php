<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Record Payment";
$success = '';
$error = '';

$invoice_id = $_GET['id'] ?? 0;

// Get invoice details
$stmt = $pdo->prepare("SELECT i.*, c.name as client_name FROM invoices i INNER JOIN clients c ON i.client_id = c.id WHERE i.id = ?");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    header("Location: " . BASE_URL . "/pages/invoices.php");
    exit();
}

// Get payments
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as paid FROM payments WHERE invoice_id = ? AND status = 'completed'");
$stmt->execute([$invoice_id]);
$paid_amount = $stmt->fetchColumn();
$balance = $invoice['total'] - $paid_amount;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d H:i:s');
    $method = $_POST['method'] ?? '';
    $transaction_id = trim($_POST['transaction_id'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (empty($amount) || $amount <= 0) {
        $error = 'Please enter a valid payment amount.';
    } elseif ($amount > $balance) {
        $error = 'Payment amount cannot exceed the invoice balance.';
    } elseif (empty($method)) {
        $error = 'Please select a payment method.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Record payment
            $stmt = $pdo->prepare("INSERT INTO payments (invoice_id, amount, payment_date, method, transaction_id, notes, status) VALUES (?, ?, ?, ?, ?, ?, 'completed')");
            $stmt->execute([$invoice_id, $amount, $payment_date, $method, $transaction_id ?: null, $notes ?: null]);
            
            // Update invoice status
            $new_paid = $paid_amount + $amount;
            if ($new_paid >= $invoice['total']) {
                $new_status = 'paid';
            } elseif ($new_paid > 0) {
                $new_status = 'partial';
            } else {
                $new_status = $invoice['status'];
            }
            
            $stmt = $pdo->prepare("UPDATE invoices SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_status, $invoice_id]);
            
            // Handle overpayment
            if ($amount > $balance) {
                $overpayment = $amount - $balance;
                $stmt = $pdo->prepare("INSERT INTO client_credits (client_id, amount, source, source_id, notes) VALUES (?, ?, 'overpayment', ?, ?)");
                $stmt->execute([$invoice['client_id'], $overpayment, $invoice_id, "Overpayment on invoice {$invoice['invoice_number']}"]);
            }
            
            logInvoiceAudit($pdo, $invoice_id, 'payment_received', "Payment of ₹" . number_format($amount, 2) . " received via $method");
            
            $pdo->commit();
            $success = 'Payment recorded successfully!';
            
            header("Location: " . BASE_URL . "/pages/invoice-view.php?id=" . $invoice_id);
            exit();
        } catch (PDOException $e) {
            // Only rollback if transaction is active
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to record payment: ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div>
    <div class="max-w-2xl mx-auto">
        <div class="glass-card rounded-2xl p-4 sm:p-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Record Payment</h2>
            
            <div class="bg-blue-50 dark:bg-blue-900 border border-blue-200 dark:border-blue-700 text-blue-800 dark:text-blue-300 px-4 py-3 rounded relative mb-4">
                <p class="text-sm"><strong>Invoice:</strong> <?php echo escape($invoice['invoice_number']); ?></p>
                <p class="text-sm"><strong>Client:</strong> <?php echo escape($invoice['client_name']); ?></p>
                <p class="text-sm"><strong>Invoice Total:</strong> <?php echo formatCurrency($invoice['total']); ?></p>
                <p class="text-sm"><strong>Paid:</strong> <?php echo formatCurrency($paid_amount); ?></p>
                <p class="text-sm font-bold"><strong>Balance:</strong> <?php echo formatCurrency($balance); ?></p>
            </div>
            
            <?php if ($error): ?>
            <div class="bg-red-100 dark:bg-red-900 border border-red-400 dark:border-red-700 text-red-700 dark:text-red-300 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo escape($error); ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="space-y-6">
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Amount (₹) <span class="text-red-500">*</span></label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0.01" max="<?php echo $balance; ?>" required value="<?php echo isset($_POST['amount']) ? escape($_POST['amount']) : $balance; ?>">
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Maximum: <?php echo formatCurrency($balance); ?></p>
                </div>
                
                <div>
                    <label for="payment_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Date <span class="text-red-500">*</span></label>
                    <input type="datetime-local" id="payment_date" name="payment_date" required value="<?php echo isset($_POST['payment_date']) ? escape($_POST['payment_date']) : date('Y-m-d\TH:i'); ?>">
                </div>
                
                <div>
                    <label for="method" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Method <span class="text-red-500">*</span></label>
                    <select id="method" name="method" required>
                        <option value="">Select Method</option>
                        <option value="cash" <?php echo (isset($_POST['method']) && $_POST['method'] == 'cash') ? 'selected' : ''; ?>>Cash</option>
                        <option value="bank_transfer" <?php echo (isset($_POST['method']) && $_POST['method'] == 'bank_transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                        <option value="cheque" <?php echo (isset($_POST['method']) && $_POST['method'] == 'cheque') ? 'selected' : ''; ?>>Cheque</option>
                        <option value="razorpay" <?php echo (isset($_POST['method']) && $_POST['method'] == 'razorpay') ? 'selected' : ''; ?>>Razorpay</option>
                        <option value="payu" <?php echo (isset($_POST['method']) && $_POST['method'] == 'payu') ? 'selected' : ''; ?>>PayU</option>
                        <option value="stripe" <?php echo (isset($_POST['method']) && $_POST['method'] == 'stripe') ? 'selected' : ''; ?>>Stripe</option>
                    </select>
                </div>
                
                <div>
                    <label for="transaction_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Transaction ID / Reference</label>
                    <input type="text" id="transaction_id" name="transaction_id" value="<?php echo isset($_POST['transaction_id']) ? escape($_POST['transaction_id']) : ''; ?>">
                </div>
                
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</label>
                    <textarea id="notes" name="notes" rows="3"><?php echo isset($_POST['notes']) ? escape($_POST['notes']) : ''; ?></textarea>
                </div>
                
                <div class="flex flex-col sm:flex-row justify-end gap-3 sm:gap-4 sm:space-x-4">
                    <a href="../pages/invoice-view.php?id=<?php echo $invoice_id; ?>" class="w-full sm:w-auto px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 text-center touch-manipulation">
                        Cancel
                    </a>
                    <button type="submit" class="w-full sm:w-auto px-4 py-3 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700 touch-manipulation">
                        <i class="fas fa-check mr-2"></i> Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

