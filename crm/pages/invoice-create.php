<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Create Invoice";
$success = '';
$error = '';

$edit_id = $_GET['edit'] ?? 0;
$is_edit = !empty($edit_id);
$pre_selected_client = $_GET['client_id'] ?? 0;

// Get clients
$stmt = $pdo->query("SELECT id, name, company FROM clients ORDER BY name");
$clients = $stmt->fetchAll();

// Get invoice data if editing
$invoice = null;
$items = [];
if ($is_edit) {
    $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
    $stmt->execute([$edit_id]);
    $invoice = $stmt->fetch();
    
    if (!$invoice) {
        header("Location: " . BASE_URL . "/pages/invoices.php");
        exit();
    }
    
    $stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id");
    $stmt->execute([$edit_id]);
    $items = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = $_POST['client_id'] ?? '';
    $issue_date = $_POST['issue_date'] ?? date('Y-m-d');
    $due_date = $_POST['due_date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $item_descriptions = $_POST['item_description'] ?? [];
    $item_hsn_sac = $_POST['item_hsn_sac'] ?? [];
    $item_quantities = $_POST['item_quantity'] ?? [];
    $item_unit_prices = $_POST['item_unit_price'] ?? [];
    $item_discounts = $_POST['item_discount'] ?? [];
    $item_tax_percents = $_POST['item_tax_percent'] ?? [];
    
    // Validation
    if (empty($client_id)) {
        $error = 'Please select a client.';
    } else {
        // Filter out empty descriptions
        $valid_items = array_filter($item_descriptions, function($desc) {
            return !empty(trim($desc));
        });
        
        if (empty($valid_items) || count($valid_items) == 0) {
            $error = 'Please add at least one invoice item with description.';
        } else {
        try {
            $pdo->beginTransaction();
            
            // Calculate totals
            $subtotal = 0;
            $total_discount = 0;
            $tax_total = 0;
            $line_items = [];
            
            $item_line_totals = $_POST['item_line_total'] ?? [];
            
            foreach ($item_descriptions as $index => $description) {
                $description = trim($description);
                if (empty($description)) continue;
                
                $quantity = floatval($item_quantities[$index] ?? 1);
                $unit_price = floatval($item_unit_prices[$index] ?? 0);
                $discount = floatval($item_discounts[$index] ?? 0);
                $tax_percent = floatval($item_tax_percents[$index] ?? 0);
                
                // Check if manual line total is provided (editable price)
                $manual_line_total = isset($item_line_totals[$index]) && $item_line_totals[$index] !== '' ? floatval($item_line_totals[$index]) : null;
                
                if ($manual_line_total !== null) {
                    // Use manual line total if provided
                    $line_total = $manual_line_total;
                    $line_subtotal = $quantity * $unit_price;
                    // Recalculate tax based on manual total
                    $taxable_amount = $line_subtotal - $discount;
                    $tax_amount = $line_total - $taxable_amount;
                } else {
                    // Calculate normally
                    $line_subtotal = $quantity * $unit_price;
                    $taxable_amount = $line_subtotal - $discount;
                    $tax_amount = ($taxable_amount * $tax_percent) / 100;
                    $line_total = $taxable_amount + $tax_amount;
                }
                
                $subtotal += $line_subtotal;
                $total_discount += $discount;
                $tax_total += $tax_amount;
                
                $line_items[] = [
                    'description' => $description,
                    'hsn_sac' => $item_hsn_sac[$index] ?? '',
                    'quantity' => $quantity,
                    'unit_price' => $unit_price,
                    'discount_amount' => $discount,
                    'tax_percent' => $tax_percent,
                    'line_total' => $line_total
                ];
            }
            
            $total = $subtotal - $total_discount + $tax_total;
            
            if ($is_edit) {
                // Update invoice
                $stmt = $pdo->prepare("UPDATE invoices SET client_id = ?, issue_date = ?, due_date = ?, subtotal = ?, discount = ?, tax_total = ?, total = ?, notes = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$client_id, $issue_date, $due_date ?: null, $subtotal, $total_discount, $tax_total, $total, $notes ?: null, $edit_id]);
                
                // Delete old items
                $stmt = $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
                $stmt->execute([$edit_id]);
                
                $invoice_id = $edit_id;
                logInvoiceAudit($pdo, $invoice_id, 'updated', 'Invoice updated');
            } else {
                // Create new invoice
                $invoice_number = generateInvoiceNumber($pdo);
                $stmt = $pdo->prepare("INSERT INTO invoices (invoice_number, client_id, issue_date, due_date, subtotal, discount, tax_total, total, notes, created_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')");
                $stmt->execute([$invoice_number, $client_id, $issue_date, $due_date ?: null, $subtotal, $total_discount, $tax_total, $total, $notes ?: null, $_SESSION['user_id']]);
                $invoice_id = $pdo->lastInsertId();
                logInvoiceAudit($pdo, $invoice_id, 'created', 'Invoice created');
            }
            
            // Insert items
            $stmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, hsn_sac, quantity, unit_price, discount_amount, tax_percent, line_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($line_items as $item) {
                $stmt->execute([
                    $invoice_id,
                    $item['description'],
                    $item['hsn_sac'] ?: null,
                    $item['quantity'],
                    $item['unit_price'],
                    $item['discount_amount'],
                    $item['tax_percent'],
                    $item['line_total']
                ]);
            }
            
            $pdo->commit();
            $success = $is_edit ? 'Invoice updated successfully!' : 'Invoice created successfully!';
            
            if (!$is_edit) {
                header("Location: " . BASE_URL . "/pages/invoice-view.php?id=" . $invoice_id);
                exit();
            }
            
            // Refresh data
            $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
            $stmt->execute([$invoice_id]);
            $invoice = $stmt->fetch();
            
            $stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id");
            $stmt->execute([$invoice_id]);
            $items = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            // Only rollback if transaction is active
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to save invoice: ' . $e->getMessage();
        }
        }
    }
}

include '../includes/header.php';
?>

<div>
    <div class="max-w-5xl mx-auto">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6"><?php echo $is_edit ? 'Edit Invoice' : 'Create Invoice'; ?></h2>
            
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
            
            <form method="POST" action="" id="invoice-form" class="space-y-6">
                <!-- Invoice Header -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label for="client_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Client <span class="text-red-500">*</span></label>
                        <select id="client_id" name="client_id" required>
                            <option value="">Select Client</option>
                            <?php foreach ($clients as $client): ?>
                            <option value="<?php echo $client['id']; ?>" <?php echo (($invoice && $invoice['client_id'] == $client['id']) || (isset($_POST['client_id']) && $_POST['client_id'] == $client['id']) || ($pre_selected_client && $pre_selected_client == $client['id'])) ? 'selected' : ''; ?>>
                                <?php echo escape($client['name'] . ($client['company'] ? ' - ' . $client['company'] : '')); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="issue_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Issue Date <span class="text-red-500">*</span></label>
                        <input type="date" id="issue_date" name="issue_date" required value="<?php echo $invoice ? escape($invoice['issue_date']) : (isset($_POST['issue_date']) ? escape($_POST['issue_date']) : date('Y-m-d')); ?>">
                    </div>
                    <div>
                        <label for="due_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Due Date</label>
                        <input type="date" id="due_date" name="due_date" value="<?php echo $invoice ? escape($invoice['due_date'] ?? '') : (isset($_POST['due_date']) ? escape($_POST['due_date']) : ''); ?>">
                    </div>
                </div>
                
                <!-- Invoice Items -->
                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Invoice Items</h3>
                        <button type="button" onclick="addItemRow()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                            <i class="fas fa-plus mr-2"></i> Add Item
                        </button>
                    </div>
                    <div class="overflow-x-auto mobile-table-container -mx-4 sm:mx-0">
                        <div class="inline-block min-w-full align-middle sm:px-0">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm sm:text-base">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Description</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">HSN/SAC</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Qty</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Unit Price</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Discount</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Tax %</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Total (Editable)</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Action</th>
                                </tr>
                            </thead>
                            <tbody id="items-tbody" class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                <?php if (!empty($items)): ?>
                                <?php foreach ($items as $index => $item): ?>
                                <tr class="item-row">
                                    <td class="px-4 py-3">
                                        <input type="text" name="item_description[]" value="<?php echo escape($item['description']); ?>" required class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="item_hsn_sac[]" value="<?php echo escape($item['hsn_sac'] ?? ''); ?>" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="item_quantity[]" value="<?php echo $item['quantity']; ?>" min="1" step="1" required onchange="calculateRow(this)" class="w-20 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="item_unit_price[]" value="<?php echo $item['unit_price']; ?>" min="0" step="0.01" required onchange="calculateRow(this)" class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="item_discount[]" value="<?php echo $item['discount_amount']; ?>" min="0" step="0.01" onchange="calculateRow(this)" class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="item_tax_percent[]" value="<?php echo $item['tax_percent']; ?>" min="0" max="100" step="0.01" onchange="calculateRow(this)" class="w-20 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="item_line_total[]" value="<?php echo $item['line_total']; ?>" min="0" step="0.01" onchange="updateLineTotal(this)" class="w-28 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm row-total-input">
                                        <span class="row-total text-sm font-medium text-gray-900 dark:text-white ml-2"><?php echo formatCurrency($item['line_total']); ?></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <button type="button" onclick="removeItemRow(this)" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr class="item-row">
                                    <td class="px-4 py-3">
                                        <input type="text" name="item_description[]" required placeholder="Item description" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="item_hsn_sac[]" placeholder="HSN/SAC" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="item_quantity[]" value="1" min="1" step="1" required onchange="calculateRow(this)" class="w-20 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="item_unit_price[]" value="0" min="0" step="0.01" required onchange="calculateRow(this)" class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="item_discount[]" value="0" min="0" step="0.01" onchange="calculateRow(this)" class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="item_tax_percent[]" value="0" min="0" max="100" step="0.01" onchange="calculateRow(this)" class="w-20 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="item_line_total[]" value="0" min="0" step="0.01" onchange="updateLineTotal(this)" class="w-28 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm row-total-input">
                                        <span class="row-total text-sm font-medium text-gray-900 dark:text-white ml-2">₹0.00</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <button type="button" onclick="removeItemRow(this)" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                    <div class="mt-4 flex justify-end">
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg w-full md:w-1/2">
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">Subtotal:</span>
                                    <span id="subtotal" class="text-sm font-medium text-gray-900 dark:text-white">₹0.00</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">Discount:</span>
                                    <span id="discount" class="text-sm font-medium text-gray-900 dark:text-white">₹0.00</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">Tax:</span>
                                    <span id="tax" class="text-sm font-medium text-gray-900 dark:text-white">₹0.00</span>
                                </div>
                                <div class="flex justify-between border-t border-gray-300 dark:border-gray-600 pt-2">
                                    <span class="text-base font-medium text-gray-900 dark:text-white">Total:</span>
                                    <span id="total" class="text-base font-bold text-gray-900 dark:text-white">₹0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</label>
                    <textarea id="notes" name="notes" rows="3"><?php echo $invoice ? escape($invoice['notes'] ?? '') : (isset($_POST['notes']) ? escape($_POST['notes']) : ''); ?></textarea>
                </div>
                
                <div class="flex flex-col sm:flex-row justify-end gap-3 sm:gap-4 sm:space-x-4">
                    <a href="../pages/invoices.php" class="w-full sm:w-auto px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 text-center touch-manipulation">
                        Cancel
                    </a>
                    <button type="submit" class="w-full sm:w-auto px-4 py-3 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 touch-manipulation">
                        <i class="fas fa-save mr-2"></i> <?php echo $is_edit ? 'Update' : 'Create'; ?> Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function addItemRow() {
    const tbody = document.getElementById('items-tbody');
    const row = document.createElement('tr');
    row.className = 'item-row';
    row.innerHTML = `
        <td class="px-4 py-3">
            <input type="text" name="item_description[]" required placeholder="Item description" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
        </td>
        <td class="px-4 py-3">
            <input type="text" name="item_hsn_sac[]" placeholder="HSN/SAC" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
        </td>
        <td class="px-4 py-3">
            <input type="number" name="item_quantity[]" value="1" min="1" step="1" required onchange="calculateRow(this)" class="w-20 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
        </td>
        <td class="px-4 py-3">
            <input type="number" name="item_unit_price[]" value="0" min="0" step="0.01" required onchange="calculateRow(this)" class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
        </td>
        <td class="px-4 py-3">
            <input type="number" name="item_discount[]" value="0" min="0" step="0.01" onchange="calculateRow(this)" class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
        </td>
        <td class="px-4 py-3">
            <input type="number" name="item_tax_percent[]" value="0" min="0" max="100" step="0.01" onchange="calculateRow(this)" class="w-20 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
        </td>
        <td class="px-4 py-3">
            <input type="number" name="item_line_total[]" value="0" min="0" step="0.01" onchange="updateLineTotal(this)" class="w-28 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm row-total-input">
            <span class="row-total text-sm font-medium text-gray-900 dark:text-white ml-2">₹0.00</span>
        </td>
        <td class="px-4 py-3">
            <button type="button" onclick="removeItemRow(this)" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(row);
}

function removeItemRow(btn) {
    const row = btn.closest('tr');
    row.remove();
    calculateTotals();
}

function calculateRow(input) {
    const row = input.closest('tr');
    const quantity = parseFloat(row.querySelector('input[name="item_quantity[]"]').value) || 0;
    const unitPrice = parseFloat(row.querySelector('input[name="item_unit_price[]"]').value) || 0;
    const discount = parseFloat(row.querySelector('input[name="item_discount[]"]').value) || 0;
    const taxPercent = parseFloat(row.querySelector('input[name="item_tax_percent[]"]').value) || 0;
    
    const lineSubtotal = quantity * unitPrice;
    const taxableAmount = lineSubtotal - discount;
    const taxAmount = (taxableAmount * taxPercent) / 100;
    const lineTotal = taxableAmount + taxAmount;
    
    // Update both input and display
    const lineTotalInput = row.querySelector('input[name="item_line_total[]"]');
    const rowTotalSpan = row.querySelector('.row-total');
    if (lineTotalInput) {
        lineTotalInput.value = lineTotal.toFixed(2);
    }
    if (rowTotalSpan) {
        rowTotalSpan.textContent = '₹' + lineTotal.toFixed(2);
    }
    calculateTotals();
}

function updateLineTotal(input) {
    const row = input.closest('tr');
    const manualTotal = parseFloat(input.value) || 0;
    const rowTotalSpan = row.querySelector('.row-total');
    if (rowTotalSpan) {
        rowTotalSpan.textContent = '₹' + manualTotal.toFixed(2);
    }
    calculateTotals();
}

function calculateTotals() {
    const rows = document.querySelectorAll('.item-row');
    let subtotal = 0;
    let totalDiscount = 0;
    let taxTotal = 0;
    
    rows.forEach(row => {
        const quantity = parseFloat(row.querySelector('input[name="item_quantity[]"]').value) || 0;
        const unitPrice = parseFloat(row.querySelector('input[name="item_unit_price[]"]').value) || 0;
        const discount = parseFloat(row.querySelector('input[name="item_discount[]"]').value) || 0;
        const taxPercent = parseFloat(row.querySelector('input[name="item_tax_percent[]"]').value) || 0;
        const lineTotalInput = row.querySelector('input[name="item_line_total[]"]');
        const manualLineTotal = lineTotalInput ? parseFloat(lineTotalInput.value) : null;
        
        const lineSubtotal = quantity * unitPrice;
        const taxableAmount = lineSubtotal - discount;
        
        let taxAmount;
        let lineTotal;
        
        if (manualLineTotal !== null && manualLineTotal !== 0) {
            // Use manual line total
            lineTotal = manualLineTotal;
            taxAmount = lineTotal - taxableAmount;
        } else {
            // Calculate normally
            taxAmount = (taxableAmount * taxPercent) / 100;
            lineTotal = taxableAmount + taxAmount;
        }
        
        subtotal += lineSubtotal;
        totalDiscount += discount;
        taxTotal += taxAmount;
    });
    
    const total = subtotal - totalDiscount + taxTotal;
    
    document.getElementById('subtotal').textContent = '₹' + subtotal.toFixed(2);
    document.getElementById('discount').textContent = '₹' + totalDiscount.toFixed(2);
    document.getElementById('tax').textContent = '₹' + taxTotal.toFixed(2);
    document.getElementById('total').textContent = '₹' + total.toFixed(2);
}

// Initialize calculations on page load
document.addEventListener('DOMContentLoaded', function() {
    calculateTotals();
    // Add change listeners to all inputs
    document.querySelectorAll('input[name="item_quantity[]"], input[name="item_unit_price[]"], input[name="item_discount[]"], input[name="item_tax_percent[]"]').forEach(input => {
        input.addEventListener('change', function() {
            calculateRow(this);
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>

