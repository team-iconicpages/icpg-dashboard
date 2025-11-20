<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "View Expenses";

// Get filters
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$status = $_GET['status'] ?? '';
$amount_from = $_GET['amount_from'] ?? '';
$amount_to = $_GET['amount_to'] ?? '';

// Build query
$where = [];
$params = [];

if (!isAdmin()) {
    $where[] = "e.user_id = ?";
    $params[] = $_SESSION['user_id'];
}

if (!empty($date_from)) {
    $where[] = "e.expense_date >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where[] = "e.expense_date <= ?";
    $params[] = $date_to;
}

if (!empty($category_id)) {
    $where[] = "e.category_id = ?";
    $params[] = $category_id;
}

if (!empty($status)) {
    $where[] = "e.status = ?";
    $params[] = $status;
}

if (!empty($amount_from)) {
    $where[] = "e.amount >= ?";
    $params[] = $amount_from;
}

if (!empty($amount_to)) {
    $where[] = "e.amount <= ?";
    $params[] = $amount_to;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get categories for filter
$stmt = $pdo->query("SELECT id, category_name FROM expense_categories WHERE status = 1 ORDER BY category_name");
$categories = $stmt->fetchAll();

// Get expenses
$sql = "SELECT e.*, ec.category_name, u.name as user_name 
        FROM expenses e 
        INNER JOIN expense_categories ec ON e.category_id = ec.id 
        INNER JOIN users u ON e.user_id = u.id 
        $where_sql
        ORDER BY e.expense_date DESC, e.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header Card -->
    <div class="bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 dark:from-blue-800 dark:via-blue-900 dark:to-indigo-900 shadow-2xl rounded-3xl p-8 md:p-10 relative overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-r from-white/10 to-transparent"></div>
        <div class="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full -mr-32 -mt-32"></div>
        <div class="absolute bottom-0 left-0 w-48 h-48 bg-white/5 rounded-full -ml-24 -mb-24"></div>
        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="flex items-center gap-4">
                <div class="bg-white/20 backdrop-blur-sm p-4 rounded-2xl">
                    <i class="fas fa-wallet text-white text-3xl"></i>
                </div>
                <div>
                    <h2 class="text-3xl md:text-4xl font-bold text-white mb-2 drop-shadow-lg">View Expenses</h2>
                    <p class="text-blue-100 text-sm md:text-base">Track and manage all your expenses</p>
                </div>
            </div>
            <a href="../pages/add-expense.php" class="btn-modern bg-white hover:bg-gray-50 text-blue-600 px-6 py-3.5 rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                <i class="fas fa-plus-circle text-lg"></i>
                <span>Add New Expense</span>
            </a>
        </div>
    </div>
    
    <div class="glass-card rounded-3xl shadow-2xl overflow-hidden border border-gray-200/50 dark:border-gray-700/50 p-6 md:p-8">
        
        <!-- Mobile Filter Button -->
        <div class="md:hidden mb-6">
            <button onclick="toggleFilters()" class="filter-toggle-btn">
                <i class="fas fa-filter text-lg"></i>
                <span class="font-semibold">Filters</span>
                <i class="fas fa-chevron-down ml-auto transition-transform duration-300" id="filterChevron"></i>
            </button>
        </div>
        
        <!-- Filters -->
        <div id="filtersPanel" class="filter-panel filter-card mb-6">
            <div class="mb-6 pb-4 border-b-2 border-gray-200 dark:border-gray-700">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fas fa-filter text-blue-600 dark:text-blue-400"></i>
                    <span>Filter Expenses</span>
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Refine your search to find specific expenses</p>
            </div>
            <form method="GET" action="" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-calendar-alt mr-1"></i> Date From
                        </label>
                        <input type="date" name="date_from" value="<?php echo escape($date_from); ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-calendar-check mr-1"></i> Date To
                        </label>
                        <input type="date" name="date_to" value="<?php echo escape($date_to); ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-tags mr-1"></i> Category
                        </label>
                        <select name="category_id">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" <?php echo $category_id == $category['id'] ? 'selected' : ''; ?>>
                                <?php echo escape($category['category_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-flag mr-1"></i> Status
                        </label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-rupee-sign mr-1"></i> Amount From
                        </label>
                        <input type="number" name="amount_from" step="0.01" value="<?php echo escape($amount_from); ?>" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-rupee-sign mr-1"></i> Amount To
                        </label>
                        <input type="number" name="amount_to" step="0.01" value="<?php echo escape($amount_to); ?>" placeholder="0.00">
                    </div>
                </div>
                <div class="flex flex-wrap gap-4 pt-6 border-t-2 border-gray-200 dark:border-gray-700">
                    <button type="submit" class="px-8 py-3.5 bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 hover:from-blue-700 hover:via-blue-800 hover:to-indigo-800 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-filter text-base"></i>
                        <span>Apply Filters</span>
                    </button>
                    <a href="../pages/view-expenses.php" class="px-8 py-3.5 bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-redo text-base"></i>
                        <span>Clear Filters</span>
                    </a>
                    <?php if (!empty($date_from) || !empty($date_to) || !empty($category_id) || !empty($status) || !empty($amount_from) || !empty($amount_to)): ?>
                    <div class="ml-auto flex items-center gap-2 px-4 py-2 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
                        <i class="fas fa-info-circle text-blue-600 dark:text-blue-400"></i>
                        <span class="text-sm font-semibold text-blue-700 dark:text-blue-300">Filters Active</span>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Expenses Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Description</th>
                        <?php if (isAdmin()): ?>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Submitted By</th>
                        <?php endif; ?>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Invoice</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php if (empty($expenses)): ?>
                    <tr>
                        <td colspan="<?php echo isAdmin() ? '8' : '7'; ?>" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No expenses found.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($expenses as $expense): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo formatDate($expense['expense_date']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo escape($expense['category_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white"><?php echo formatCurrency($expense['amount']); ?></td>
                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400"><?php echo escape(substr($expense['description'], 0, 50)) . (strlen($expense['description']) > 50 ? '...' : ''); ?></td>
                        <?php if (isAdmin()): ?>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo escape($expense['user_name']); ?></td>
                        <?php endif; ?>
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
                            <a href="../pages/edit-expense.php?id=<?php echo $expense['id']; ?>" class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300 mr-3">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <?php if (isAdmin() || ($expense['user_id'] == $_SESSION['user_id'] && $expense['status'] == 'pending')): ?>
                            <a href="../pages/delete-expense.php?id=<?php echo $expense['id']; ?>" onclick="return confirm('Are you sure you want to delete this expense?');" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                            <?php endif; ?>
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
