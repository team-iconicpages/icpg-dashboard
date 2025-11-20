<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Recurring Invoices";
$success = '';
$error = '';

// Handle create recurring invoice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_recurring'])) {
    $client_id = $_POST['client_id'] ?? '';
    $template_invoice_id = $_POST['template_invoice_id'] ?? '';
    $frequency = $_POST['frequency'] ?? '';
    $next_run_date = $_POST['next_run_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    
    if (empty($client_id) || empty($template_invoice_id) || empty($frequency) || empty($next_run_date)) {
        $error = 'Please fill in all required fields.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO recurring_invoices (client_id, template_invoice_id, frequency, next_run_date, end_date, active) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$client_id, $template_invoice_id, $frequency, $next_run_date, $end_date ?: null]);
            $success = 'Recurring invoice created successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to create recurring invoice: ' . $e->getMessage();
        }
    }
}

// Handle toggle active
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_active'])) {
    $recurring_id = $_POST['recurring_id'] ?? 0;
    $active = $_POST['active'] ?? 0;
    try {
        $stmt = $pdo->prepare("UPDATE recurring_invoices SET active = ? WHERE id = ?");
        $stmt->execute([$active, $recurring_id]);
        $success = 'Recurring invoice updated!';
    } catch (PDOException $e) {
        $error = 'Failed to update: ' . $e->getMessage();
    }
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_recurring'])) {
    $recurring_id = $_POST['recurring_id'] ?? 0;
    try {
        $stmt = $pdo->prepare("DELETE FROM recurring_invoices WHERE id = ?");
        $stmt->execute([$recurring_id]);
        $success = 'Recurring invoice deleted!';
    } catch (PDOException $e) {
        $error = 'Failed to delete: ' . $e->getMessage();
    }
}

// Get clients
$stmt = $pdo->query("SELECT id, name, company FROM clients ORDER BY name");
$clients = $stmt->fetchAll();

// Get invoices for template selection
$stmt = $pdo->query("SELECT id, invoice_number, client_id, total FROM invoices WHERE status IN ('paid', 'sent') ORDER BY created_at DESC");
$invoices = $stmt->fetchAll();

// Get recurring invoices
$stmt = $pdo->query("SELECT ri.*, 
                            c.name as client_name,
                            c.company as client_company,
                            i.invoice_number as template_invoice_number
                     FROM recurring_invoices ri
                     INNER JOIN clients c ON ri.client_id = c.id
                     LEFT JOIN invoices i ON ri.template_invoice_id = i.id
                     ORDER BY ri.next_run_date ASC");
$recurring_invoices = $stmt->fetchAll();

include '../includes/header.php';
?>

<div>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Recurring Invoices</h2>
            <button onclick="document.getElementById('create-form').classList.toggle('hidden')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                <i class="fas fa-plus-circle mr-2"></i> Create Recurring Invoice
            </button>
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
        
        <!-- Create Form -->
        <div id="create-form" class="hidden bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Create Recurring Invoice</h3>
            <form method="POST" action="" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Client <span class="text-red-500">*</span></label>
                        <select name="client_id" required class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                            <option value="">Select Client</option>
                            <?php foreach ($clients as $client): ?>
                            <option value="<?php echo $client['id']; ?>">
                                <?php echo escape($client['name'] . ($client['company'] ? ' - ' . $client['company'] : '')); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Template Invoice <span class="text-red-500">*</span></label>
                        <select name="template_invoice_id" required class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                            <option value="">Select Invoice</option>
                            <?php foreach ($invoices as $inv): ?>
                            <option value="<?php echo $inv['id']; ?>">
                                <?php echo escape($inv['invoice_number'] . ' - ₹' . number_format($inv['total'], 2)); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Frequency <span class="text-red-500">*</span></label>
                        <select name="frequency" required class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                            <option value="">Select Frequency</option>
                            <option value="monthly">Monthly</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Next Run Date <span class="text-red-500">*</span></label>
                        <input type="date" name="next_run_date" required class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">End Date</label>
                        <input type="date" name="end_date" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" name="create_recurring" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i> Create
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Recurring Invoices List -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Client</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Template Invoice</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Frequency</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Next Run</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">End Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php if (empty($recurring_invoices)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No recurring invoices found.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($recurring_invoices as $recurring): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <div><?php echo escape($recurring['client_name']); ?></div>
                            <?php if ($recurring['client_company']): ?>
                            <div class="text-xs text-gray-500 dark:text-gray-400"><?php echo escape($recurring['client_company']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo escape($recurring['template_invoice_number'] ?? 'N/A'); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo ucfirst($recurring['frequency']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo formatDate($recurring['next_run_date']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo $recurring['end_date'] ? formatDate($recurring['end_date']) : 'No end date'; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $recurring['active'] ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                                <?php echo $recurring['active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <form method="POST" action="" class="inline">
                                <input type="hidden" name="recurring_id" value="<?php echo $recurring['id']; ?>">
                                <input type="hidden" name="active" value="<?php echo $recurring['active'] ? '0' : '1'; ?>">
                                <button type="submit" name="toggle_active" class="text-yellow-600 dark:text-yellow-400 hover:text-yellow-900 dark:hover:text-yellow-300 mr-3">
                                    <i class="fas fa-toggle-<?php echo $recurring['active'] ? 'on' : 'off'; ?>"></i> <?php echo $recurring['active'] ? 'Deactivate' : 'Activate'; ?>
                                </button>
                            </form>
                            <form method="POST" action="" class="inline">
                                <input type="hidden" name="recurring_id" value="<?php echo $recurring['id']; ?>">
                                <button type="submit" name="delete_recurring" onclick="return confirm('Delete this recurring invoice?');" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

