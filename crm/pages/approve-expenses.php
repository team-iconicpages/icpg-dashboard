<?php
require_once '../includes/db.php';
requireAdmin();

$pageTitle = "Approve Expenses";
$success = '';
$error = '';

// Handle approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $expense_id = $_POST['expense_id'] ?? 0;
    $action = $_POST['action'] ?? '';
    
    if ($expense_id && in_array($action, ['approve', 'reject'])) {
        try {
            $status = $action === 'approve' ? 'approved' : 'rejected';
            $stmt = $pdo->prepare("UPDATE expenses SET status = ? WHERE id = ?");
            $stmt->execute([$status, $expense_id]);
            $success = 'Expense ' . $action . 'd successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to update expense: ' . $e->getMessage();
        }
    }
}

// Get filter
$status_filter = $_GET['status'] ?? 'pending';

// Build query
$where = "e.status = ?";
$params = [$status_filter];

// Get expenses
$sql = "SELECT e.*, ec.category_name, u.name as user_name 
        FROM expenses e 
        INNER JOIN expense_categories ec ON e.category_id = ec.id 
        INNER JOIN users u ON e.user_id = u.id 
        WHERE $where
        ORDER BY e.expense_date DESC, e.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM expenses GROUP BY status");
$stats = $stmt->fetchAll();
$stats_array = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach ($stats as $stat) {
    $stats_array[$stat['status']] = $stat['count'];
}

include '../includes/header.php';

// Determine base path for links
$base_path = '../';
?>

<div>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Approve Expenses</h2>
        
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
        
        <!-- Status Tabs -->
        <div class="border-b border-gray-200 dark:border-gray-700 mb-6">
            <nav class="-mb-px flex space-x-8">
                <a href="../pages/approve-expenses.php?status=pending" class="<?php echo $status_filter === 'pending' ? 'border-blue-500 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600'; ?> whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    Pending (<?php echo $stats_array['pending']; ?>)
                </a>
                <a href="../pages/approve-expenses.php?status=approved" class="<?php echo $status_filter === 'approved' ? 'border-blue-500 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600'; ?> whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    Approved (<?php echo $stats_array['approved']; ?>)
                </a>
                <a href="../pages/approve-expenses.php?status=rejected" class="<?php echo $status_filter === 'rejected' ? 'border-blue-500 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600'; ?> whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    Rejected (<?php echo $stats_array['rejected']; ?>)
                </a>
            </nav>
        </div>
        
        <!-- Expenses Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Submitted By</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Invoice</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php if (empty($expenses)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No expenses found.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($expenses as $expense): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo formatDate($expense['expense_date']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo escape($expense['category_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white"><?php echo formatCurrency($expense['amount']); ?></td>
                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400"><?php echo escape(substr($expense['description'], 0, 50)) . (strlen($expense['description']) > 50 ? '...' : ''); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo escape($expense['user_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php
                            $status_colors = [
                                'pending' => 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200',
                                'approved' => 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200',
                                'rejected' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'
                            ];
                            $status_color = $status_colors[$expense['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200';
                            ?>
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_color; ?>">
                                <?php echo ucfirst($expense['status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                            <?php if ($expense['invoice_file']): ?>
                            <a href="<?php echo defined('UPLOAD_URL') ? upload_url($expense['invoice_file']) : '/CRM/assets/uploads/invoices/' . escape($expense['invoice_file']); ?>" target="_blank" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300">
                                <i class="fas fa-file-pdf mr-1"></i> View
                            </a>
                            <?php else: ?>
                            <span class="text-gray-400 dark:text-gray-500">No file</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <?php if ($expense['status'] === 'pending'): ?>
                                <form method="POST" action="" class="inline">
                                    <input type="hidden" name="expense_id" value="<?php echo $expense['id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="text-green-600 dark:text-green-400 hover:text-green-900 dark:hover:text-green-300" onclick="return confirm('Approve this expense?');">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                </form>
                                <form method="POST" action="" class="inline">
                                    <input type="hidden" name="expense_id" value="<?php echo $expense['id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300" onclick="return confirm('Reject this expense?');">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </form>
                                <?php endif; ?>
                                <a href="<?php echo $base_path; ?>pages/edit-expense.php?id=<?php echo $expense['id']; ?>" class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            </div>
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
