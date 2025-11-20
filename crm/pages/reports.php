<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Expense Reports";

// Get filters
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // First day of current month
$date_to = $_GET['date_to'] ?? date('Y-m-d'); // Today
$category_id = $_GET['category_id'] ?? '';
$user_id = $_GET['user_id'] ?? '';
$status = $_GET['status'] ?? '';
$export_format = $_GET['export'] ?? '';

// Build query
$where = [];
$params = [];

if (!isAdmin() && !$user_id) {
    $where[] = "e.user_id = ?";
    $params[] = $_SESSION['user_id'];
} elseif (isAdmin() && $user_id) {
    $where[] = "e.user_id = ?";
    $params[] = $user_id;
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

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get categories for filter
$stmt = $pdo->query("SELECT id, category_name FROM expense_categories WHERE status = 1 ORDER BY category_name");
$categories = $stmt->fetchAll();

// Get users for filter (admin only)
$users = [];
if (isAdmin()) {
    $stmt = $pdo->query("SELECT id, name FROM users ORDER BY name");
    $users = $stmt->fetchAll();
}

// Handle export
if ($export_format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="expenses_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date', 'Category', 'Amount', 'Description', 'Submitted By', 'Status', 'Invoice']);
    
    $sql = "SELECT e.*, ec.category_name, u.name as user_name 
            FROM expenses e 
            INNER JOIN expense_categories ec ON e.category_id = ec.id 
            INNER JOIN users u ON e.user_id = u.id 
            $where_sql
            ORDER BY e.expense_date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['expense_date'],
            $row['category_name'],
            '₹' . number_format($row['amount'], 2),
            $row['description'],
            $row['user_name'],
            $row['status'],
            $row['invoice_file'] ? 'Yes' : 'No'
        ]);
    }
    
    fclose($output);
    exit();
}

// Get expenses for display
$sql = "SELECT e.*, ec.category_name, u.name as user_name 
        FROM expenses e 
        INNER JOIN expense_categories ec ON e.category_id = ec.id 
        INNER JOIN users u ON e.user_id = u.id 
        $where_sql
        ORDER BY e.expense_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

// Calculate totals
$total_amount = 0;
$pending_amount = 0;
$approved_amount = 0;
$rejected_amount = 0;

foreach ($expenses as $expense) {
    $total_amount += $expense['amount'];
    if ($expense['status'] === 'pending') $pending_amount += $expense['amount'];
    if ($expense['status'] === 'approved') $approved_amount += $expense['amount'];
    if ($expense['status'] === 'rejected') $rejected_amount += $expense['amount'];
}

// Category-wise totals
$category_totals = [];
$sql_category = "SELECT ec.category_name, SUM(e.amount) as total 
                 FROM expenses e 
                 INNER JOIN expense_categories ec ON e.category_id = ec.id 
                 $where_sql
                 GROUP BY ec.category_name 
                 ORDER BY total DESC";
$stmt = $pdo->prepare($sql_category);
$stmt->execute($params);
$category_totals = $stmt->fetchAll();

include '../includes/header.php';
?>

<style>
@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.card-modern {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    animation: slideInUp 0.5s ease-out backwards;
    border: 1px solid rgba(229, 231, 235, 0.8);
    background: rgba(255, 255, 255, 0.95);
}

.dark .card-modern {
    background: rgba(31, 41, 55, 0.95);
    border-color: rgba(75, 85, 99, 0.6);
}

.card-modern:hover {
    transform: translateY(-4px) scale(1.01);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12), 0 0 0 1px rgba(59, 130, 246, 0.1);
    border-color: rgba(59, 130, 246, 0.3);
}

.card-modern::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(99, 102, 241, 0.05) 100%);
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
    border-radius: 1.5rem;
}

.card-modern:hover::before {
    opacity: 1;
}

.card-header-gradient {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(99, 102, 241, 0.1) 100%);
    border-bottom: 2px solid rgba(59, 130, 246, 0.1);
}

.dark .card-header-gradient {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(99, 102, 241, 0.15) 100%);
    border-bottom-color: rgba(59, 130, 246, 0.2);
}
</style>

<div>
    <div class="bg-white shadow rounded-lg p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-900">Expense Reports</h2>
            <div class="flex space-x-2">
                <a href="/CRM/pages/reports.php?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    <i class="fas fa-download mr-2"></i> Export CSV
                </a>
            </div>
        </div>
        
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
                    <span>Filter Reports</span>
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Refine your search to generate specific reports</p>
            </div>
            <form method="GET" action="" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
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
                    <?php if (isAdmin()): ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-user mr-1"></i> User
                        </label>
                        <select name="user_id">
                            <option value="">All Users</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo $user_id == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo escape($user['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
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
                </div>
                <div class="flex flex-wrap gap-4 pt-6 border-t-2 border-gray-200 dark:border-gray-700">
                    <button type="submit" class="px-8 py-3.5 bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 hover:from-blue-700 hover:via-blue-800 hover:to-indigo-800 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-filter text-base"></i>
                        <span>Apply Filters</span>
                    </button>
                    <a href="../pages/reports.php" class="px-8 py-3.5 bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-redo text-base"></i>
                        <span>Clear Filters</span>
                    </a>
                    <?php if (!empty($date_from) || !empty($date_to) || !empty($category_id) || !empty($user_id) || !empty($status)): ?>
                    <div class="ml-auto flex items-center gap-2 px-4 py-2 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
                        <i class="fas fa-info-circle text-blue-600 dark:text-blue-400"></i>
                        <span class="text-sm font-semibold text-blue-700 dark:text-blue-300">Filters Active</span>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-50 dark:bg-blue-900 p-4 rounded-lg">
                <h3 class="text-sm font-medium text-gray-600 dark:text-gray-300">Total Amount</h3>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400"><?php echo formatCurrency($total_amount); ?></p>
            </div>
            <div class="bg-yellow-50 dark:bg-yellow-900 p-4 rounded-lg">
                <h3 class="text-sm font-medium text-gray-600 dark:text-gray-300">Pending</h3>
                <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400"><?php echo formatCurrency($pending_amount); ?></p>
            </div>
            <div class="bg-green-50 dark:bg-green-900 p-4 rounded-lg">
                <h3 class="text-sm font-medium text-gray-600 dark:text-gray-300">Approved</h3>
                <p class="text-2xl font-bold text-green-600 dark:text-green-400"><?php echo formatCurrency($approved_amount); ?></p>
            </div>
            <div class="bg-red-50 dark:bg-red-900 p-4 rounded-lg">
                <h3 class="text-sm font-medium text-gray-600 dark:text-gray-300">Rejected</h3>
                <p class="text-2xl font-bold text-red-600 dark:text-red-400"><?php echo formatCurrency($rejected_amount); ?></p>
            </div>
        </div>
        
        <!-- Category Totals -->
        <?php if (!empty($category_totals)): ?>
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Category-wise Totals</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach ($category_totals as $cat_total): ?>
                <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                    <h4 class="text-sm font-medium text-gray-600 dark:text-gray-300"><?php echo escape($cat_total['category_name']); ?></h4>
                    <p class="text-xl font-bold text-gray-900 dark:text-white"><?php echo formatCurrency($cat_total['total']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Expenses Display -->
        <?php if (empty($expenses)): ?>
        <div class="text-center py-20 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-3xl border-2 border-dashed border-gray-300 dark:border-gray-700 shadow-lg">
            <div class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-gray-200 to-gray-300 dark:from-gray-700 dark:to-gray-800 rounded-full mb-6 shadow-inner">
                <i class="fas fa-chart-line text-5xl text-gray-400 dark:text-gray-500"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-700 dark:text-gray-300 mb-3">No expenses found</h3>
            <p class="text-gray-500 dark:text-gray-400 font-medium mb-2 text-lg">No expenses match your current filters</p>
            <p class="text-sm text-gray-400 dark:text-gray-500">Try adjusting your filters</p>
        </div>
        <?php else: ?>
        <!-- Desktop Table View -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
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
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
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
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Mobile Card View -->
        <div class="md:hidden grid grid-cols-1 gap-4">
            <?php foreach ($expenses as $index => $expense): 
                $status_colors = [
                    'pending' => 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200',
                    'approved' => 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200',
                    'rejected' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'
                ];
                $status_color = $status_colors[$expense['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200';
            ?>
            <div class="card-modern rounded-3xl shadow-xl hover:shadow-2xl overflow-hidden border-2 border-transparent hover:border-blue-200 dark:hover:border-blue-800 transition-all duration-300 relative" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                <!-- Card Header -->
                <div class="card-header-gradient p-6 border-b-2 border-gray-200 dark:border-gray-700 relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-white/5 rounded-full -mr-16 -mt-16"></div>
                    <div class="relative z-10 flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-red-500 to-pink-600 flex items-center justify-center shadow-lg">
                                    <i class="fas fa-receipt text-white text-sm"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-lg font-bold text-gray-900 dark:text-white truncate">
                                        <?php echo formatCurrency($expense['amount']); ?>
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                        <?php echo escape($expense['category_name']); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="flex-shrink-0">
                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_color; ?>">
                                <?php echo ucfirst($expense['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Card Body -->
                <div class="p-6 space-y-4 bg-white dark:bg-gray-800">
                    <!-- Expense Info -->
                    <div class="space-y-3">
                        <div class="p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Description</p>
                            <p class="text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($expense['description']); ?></p>
                        </div>
                        <?php if (isAdmin()): ?>
                        <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                            <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                                <i class="fas fa-user text-blue-600 dark:text-blue-400"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-0.5">Submitted By</p>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white"><?php echo escape($expense['user_name']); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Date -->
                    <div class="flex items-center gap-2 pt-2">
                        <div class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 rounded-xl text-xs font-semibold shadow-sm">
                            <i class="fas fa-calendar-alt text-gray-600 dark:text-gray-400"></i>
                            <span class="text-gray-700 dark:text-gray-300"><?php echo formatDate($expense['expense_date']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Add transition classes for cards
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.card-modern');
    cards.forEach((card, index) => {
        setTimeout(() => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.3s ease';
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 50);
        }, index * 50);
    });
});
</script>

<?php include '../includes/footer.php'; ?>
