<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Payments";

// Get filters
$status = $_GET['status'] ?? '';
$method = $_GET['method'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$reconciled = $_GET['reconciled'] ?? '';

// Build query
$where = [];
$params = [];

if (!empty($status)) {
    $where[] = "p.status = ?";
    $params[] = $status;
}

if (!empty($method)) {
    $where[] = "p.method = ?";
    $params[] = $method;
}

if (!empty($date_from)) {
    $where[] = "DATE(p.payment_date) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where[] = "DATE(p.payment_date) <= ?";
    $params[] = $date_to;
}

if ($reconciled === '1') {
    $where[] = "p.reconciled_flag = 1";
} elseif ($reconciled === '0') {
    $where[] = "p.reconciled_flag = 0";
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get payments
$sql = "SELECT p.*, 
               i.invoice_number,
               i.total as invoice_total,
               c.name as client_name
        FROM payments p
        INNER JOIN invoices i ON p.invoice_id = i.id
        INNER JOIN clients c ON i.client_id = c.id
        $where_sql
        ORDER BY p.payment_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Handle reconciliation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reconcile'])) {
    $payment_id = $_POST['payment_id'] ?? 0;
    try {
        $stmt = $pdo->prepare("UPDATE payments SET reconciled_flag = 1, reconciled_at = NOW() WHERE id = ?");
        $stmt->execute([$payment_id]);
        $success = 'Payment marked as reconciled!';
        header("Location: " . BASE_URL . "/pages/payments.php");
        exit();
    } catch (PDOException $e) {
        $error = 'Failed to reconcile payment: ' . $e->getMessage();
    }
}

// Calculate totals
$total_paid = 0;
$total_reconciled = 0;
foreach ($payments as $payment) {
    if ($payment['status'] === 'completed') {
        $total_paid += $payment['amount'];
        if ($payment['reconciled_flag']) {
            $total_reconciled += $payment['amount'];
        }
    }
}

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

.btn-modern {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    font-weight: 600;
}

.btn-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.btn-modern:active {
    transform: translateY(0) scale(0.98);
}
</style>

<div class="space-y-6">
    <!-- Header Card -->
    <div class="bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 dark:from-blue-800 dark:via-blue-900 dark:to-indigo-900 shadow-2xl rounded-3xl p-8 md:p-10 relative overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-r from-white/10 to-transparent"></div>
        <div class="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full -mr-32 -mt-32"></div>
        <div class="absolute bottom-0 left-0 w-48 h-48 bg-white/5 rounded-full -ml-24 -mb-24"></div>
        <div class="relative z-10">
            <div class="flex items-center gap-4 mb-6">
                <div class="bg-white/20 backdrop-blur-sm p-4 rounded-2xl">
                    <i class="fas fa-money-bill-wave text-white text-3xl"></i>
                </div>
                <div>
                    <h2 class="text-3xl md:text-4xl font-bold text-white mb-2 drop-shadow-lg">Payments</h2>
                    <p class="text-blue-100 text-sm md:text-base">Track and manage all payments</p>
                </div>
            </div>
            
            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="glass-card rounded-xl p-6">
                    <h3 class="text-sm font-medium text-gray-600 dark:text-gray-300 mb-2">Total Payments</h3>
                    <p class="text-3xl font-bold text-blue-600 dark:text-blue-400"><?php echo formatCurrency($total_paid); ?></p>
                </div>
                <div class="glass-card rounded-xl p-6">
                    <h3 class="text-sm font-medium text-gray-600 dark:text-gray-300 mb-2">Reconciled</h3>
                    <p class="text-3xl font-bold text-green-600 dark:text-green-400"><?php echo formatCurrency($total_reconciled); ?></p>
                </div>
                <div class="glass-card rounded-xl p-6">
                    <h3 class="text-sm font-medium text-gray-600 dark:text-gray-300 mb-2">Pending Reconciliation</h3>
                    <p class="text-3xl font-bold text-yellow-600 dark:text-yellow-400"><?php echo formatCurrency($total_paid - $total_reconciled); ?></p>
                </div>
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
                    <span>Filter Payments</span>
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Refine your search to find specific payments</p>
            </div>
            <form method="GET" action="" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-flag mr-1"></i> Status
                        </label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-credit-card mr-1"></i> Method
                        </label>
                        <select name="method">
                            <option value="">All Methods</option>
                            <option value="cash" <?php echo $method === 'cash' ? 'selected' : ''; ?>>Cash</option>
                            <option value="bank_transfer" <?php echo $method === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                            <option value="cheque" <?php echo $method === 'cheque' ? 'selected' : ''; ?>>Cheque</option>
                            <option value="razorpay" <?php echo $method === 'razorpay' ? 'selected' : ''; ?>>Razorpay</option>
                            <option value="payu" <?php echo $method === 'payu' ? 'selected' : ''; ?>>PayU</option>
                            <option value="stripe" <?php echo $method === 'stripe' ? 'selected' : ''; ?>>Stripe</option>
                        </select>
                    </div>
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
                            <i class="fas fa-check-circle mr-1"></i> Reconciled
                        </label>
                        <select name="reconciled">
                            <option value="">All</option>
                            <option value="1" <?php echo $reconciled === '1' ? 'selected' : ''; ?>>Reconciled</option>
                            <option value="0" <?php echo $reconciled === '0' ? 'selected' : ''; ?>>Not Reconciled</option>
                        </select>
                    </div>
                </div>
                <div class="flex flex-wrap gap-4 pt-6 border-t-2 border-gray-200 dark:border-gray-700">
                    <button type="submit" class="px-8 py-3.5 bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 hover:from-blue-700 hover:via-blue-800 hover:to-indigo-800 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-filter text-base"></i>
                        <span>Apply Filters</span>
                    </button>
                    <a href="../pages/payments.php" class="px-8 py-3.5 bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-redo text-base"></i>
                        <span>Clear Filters</span>
                    </a>
                    <?php if (!empty($status) || !empty($method) || !empty($date_from) || !empty($date_to) || $reconciled !== ''): ?>
                    <div class="ml-auto flex items-center gap-2 px-4 py-2 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
                        <i class="fas fa-info-circle text-blue-600 dark:text-blue-400"></i>
                        <span class="text-sm font-semibold text-blue-700 dark:text-blue-300">Filters Active</span>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Payments Display -->
        <div class="glass-card rounded-3xl shadow-2xl overflow-hidden border border-gray-200/50 dark:border-gray-700/50 p-6 md:p-8">
        <?php if (empty($payments)): ?>
        <div class="text-center py-20 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-3xl border-2 border-dashed border-gray-300 dark:border-gray-700 shadow-lg">
            <div class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-gray-200 to-gray-300 dark:from-gray-700 dark:to-gray-800 rounded-full mb-6 shadow-inner">
                <i class="fas fa-money-bill-wave text-5xl text-gray-400 dark:text-gray-500"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-700 dark:text-gray-300 mb-3">No payments found</h3>
            <p class="text-gray-500 dark:text-gray-400 font-medium mb-2 text-lg">No payments match your current filters</p>
            <p class="text-sm text-gray-400 dark:text-gray-500">Try adjusting your filters</p>
        </div>
        <?php else: ?>
        <!-- Desktop Table View -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Invoice</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Client</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Method</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Transaction ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Reconciled</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($payments as $payment): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo formatDate($payment['payment_date']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <a href="../pages/invoice-view.php?id=<?php echo $payment['invoice_id']; ?>" class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300">
                                <?php echo escape($payment['invoice_number']); ?>
                            </a>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo escape($payment['client_name']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                            <?php echo formatCurrency($payment['amount']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo ucfirst(str_replace('_', ' ', $payment['method'])); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo escape($payment['transaction_id'] ?? 'N/A'); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $payment['status'] === 'completed' ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : ($payment['status'] === 'pending' ? 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200' : 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'); ?>">
                                <?php echo ucfirst($payment['status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($payment['reconciled_flag']): ?>
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200">
                                <i class="fas fa-check mr-1"></i> Yes
                            </span>
                            <?php if ($payment['reconciled_at']): ?>
                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?php echo formatDate($payment['reconciled_at']); ?></div>
                            <?php endif; ?>
                            <?php else: ?>
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                                No
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <?php if (!$payment['reconciled_flag'] && $payment['status'] === 'completed'): ?>
                            <form method="POST" action="" class="inline">
                                <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                <button type="submit" name="reconcile" onclick="return confirm('Mark this payment as reconciled?');" class="text-green-600 dark:text-green-400 hover:text-green-900 dark:hover:text-green-300">
                                    <i class="fas fa-check-circle"></i> Reconcile
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Mobile Card View -->
        <div class="md:hidden grid grid-cols-1 gap-4">
            <?php foreach ($payments as $index => $payment): ?>
            <div class="card-modern rounded-3xl shadow-xl hover:shadow-2xl overflow-hidden border-2 border-transparent hover:border-blue-200 dark:hover:border-blue-800 transition-all duration-300 relative" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                <!-- Card Header -->
                <div class="card-header-gradient p-6 border-b-2 border-gray-200 dark:border-gray-700 relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-white/5 rounded-full -mr-16 -mt-16"></div>
                    <div class="relative z-10 flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-green-500 to-emerald-600 flex items-center justify-center shadow-lg">
                                    <i class="fas fa-money-bill-wave text-white text-sm"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-lg font-bold text-gray-900 dark:text-white truncate">
                                        <?php echo formatCurrency($payment['amount']); ?>
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                        <?php echo escape($payment['client_name']); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="flex-shrink-0">
                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $payment['status'] === 'completed' ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : ($payment['status'] === 'pending' ? 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200' : 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'); ?>">
                                <?php echo ucfirst($payment['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Card Body -->
                <div class="p-6 space-y-4 bg-white dark:bg-gray-800">
                    <!-- Payment Info -->
                    <div class="space-y-3">
                        <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                            <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                                <i class="fas fa-file-invoice text-blue-600 dark:text-blue-400"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-0.5">Invoice</p>
                                <a href="../pages/invoice-view.php?id=<?php echo $payment['invoice_id']; ?>" class="text-sm font-semibold text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300">
                                    <?php echo escape($payment['invoice_number']); ?>
                                </a>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                            <div class="w-10 h-10 rounded-lg bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                                <i class="fas fa-credit-card text-purple-600 dark:text-purple-400"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-0.5">Payment Method</p>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white"><?php echo ucfirst(str_replace('_', ' ', $payment['method'])); ?></p>
                            </div>
                        </div>
                        <?php if ($payment['transaction_id']): ?>
                        <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                            <div class="w-10 h-10 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                                <i class="fas fa-hashtag text-indigo-600 dark:text-indigo-400"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-0.5">Transaction ID</p>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white"><?php echo escape($payment['transaction_id']); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="flex items-center gap-3 p-3 <?php echo $payment['reconciled_flag'] ? 'bg-green-50 dark:bg-green-900/20' : 'bg-gray-50 dark:bg-gray-700/50'; ?> rounded-xl">
                            <div class="w-10 h-10 rounded-lg <?php echo $payment['reconciled_flag'] ? 'bg-green-100 dark:bg-green-900/30' : 'bg-gray-100 dark:bg-gray-700'; ?> flex items-center justify-center">
                                <i class="fas <?php echo $payment['reconciled_flag'] ? 'fa-check-circle text-green-600 dark:text-green-400' : 'fa-clock text-gray-600 dark:text-gray-400'; ?>"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-0.5">Reconciled</p>
                                <p class="text-sm font-semibold <?php echo $payment['reconciled_flag'] ? 'text-green-600 dark:text-green-400' : 'text-gray-900 dark:text-white'; ?>">
                                    <?php echo $payment['reconciled_flag'] ? 'Yes' : 'No'; ?>
                                    <?php if ($payment['reconciled_flag'] && $payment['reconciled_at']): ?>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">(<?php echo formatDate($payment['reconciled_at']); ?>)</span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Date -->
                    <div class="flex items-center gap-2 pt-2">
                        <div class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 rounded-xl text-xs font-semibold shadow-sm">
                            <i class="fas fa-calendar-alt text-gray-600 dark:text-gray-400"></i>
                            <span class="text-gray-700 dark:text-gray-300"><?php echo formatDate($payment['payment_date']); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Card Footer -->
                <?php if (!$payment['reconciled_flag'] && $payment['status'] === 'completed'): ?>
                <div class="p-6 bg-gradient-to-r from-gray-50 via-gray-100 to-gray-50 dark:from-gray-750 dark:via-gray-800 dark:to-gray-750 border-t-2 border-gray-200 dark:border-gray-700">
                    <form method="POST" action="">
                        <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                        <button type="submit" name="reconcile" onclick="return confirm('Mark this payment as reconciled?');" 
                                class="w-full btn-modern bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white px-5 py-3.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl inline-flex items-center justify-center gap-2 transform hover:scale-105 transition-all">
                            <i class="fas fa-check-circle"></i>
                            <span>Mark as Reconciled</span>
                        </button>
                    </form>
                </div>
                <?php endif; ?>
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

