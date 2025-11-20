<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Client Invoices";
$client_id = $_GET['client_id'] ?? 0;

if (empty($client_id)) {
    header("Location: " . BASE_URL . "/pages/view-clients.php");
    exit();
}

// Get client details
$stmt = $pdo->prepare("SELECT id, name, company FROM clients WHERE id = ?");
$stmt->execute([$client_id]);
$client = $stmt->fetch();

if (!$client) {
    header("Location: " . BASE_URL . "/pages/view-clients.php");
    exit();
}

// Get filters
$status = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$where = ["i.client_id = ?"];
$params = [$client_id];

if (!empty($status)) {
    $where[] = "i.status = ?";
    $params[] = $status;
}

if (!empty($date_from)) {
    $where[] = "i.issue_date >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where[] = "i.issue_date <= ?";
    $params[] = $date_to;
}

$where_sql = 'WHERE ' . implode(' AND ', $where);

// Get invoices with payment totals
$sql = "SELECT i.*, 
               COALESCE(SUM(p.amount), 0) as paid_amount
        FROM invoices i
        LEFT JOIN payments p ON i.id = p.invoice_id AND p.status = 'completed'
        $where_sql
        GROUP BY i.id
        ORDER BY i.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

// Calculate totals
$total_invoiced = 0;
$total_paid = 0;
$total_balance = 0;
foreach ($invoices as $inv) {
    $total_invoiced += $inv['total'];
    $total_paid += $inv['paid_amount'];
    $total_balance += ($inv['total'] - $inv['paid_amount']);
}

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

<div>
    <div class="glass-card rounded-2xl p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-4 sm:mb-6">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">Invoices for <?php echo escape($client['name']); ?></h2>
                <?php if ($client['company']): ?>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1"><?php echo escape($client['company']); ?></p>
                <?php endif; ?>
            </div>
            <div class="flex flex-col sm:flex-row gap-2">
                <a href="../pages/client-details.php?id=<?php echo $client_id; ?>" class="w-full sm:w-auto px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 text-center touch-manipulation">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Client
                </a>
                <a href="../pages/invoice-create.php?client_id=<?php echo $client_id; ?>" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-xl text-sm font-medium text-center touch-manipulation">
                    <i class="fas fa-plus-circle mr-2"></i> Create Invoice
                </a>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="glass-card rounded-xl p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Total Invoiced</div>
                <div class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo formatCurrency($total_invoiced); ?></div>
            </div>
            <div class="glass-card rounded-xl p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Total Paid</div>
                <div class="text-2xl font-bold text-green-600 dark:text-green-400"><?php echo formatCurrency($total_paid); ?></div>
            </div>
            <div class="glass-card rounded-xl p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Outstanding</div>
                <div class="text-2xl font-bold <?php echo $total_balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'; ?>"><?php echo formatCurrency($total_balance); ?></div>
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
                    <span>Filter Invoices</span>
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Refine your search to find specific invoices</p>
            </div>
            <form method="GET" action="" class="space-y-6">
                <input type="hidden" name="client_id" value="<?php echo $client_id; ?>">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-flag mr-1"></i> Status
                        </label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="sent" <?php echo $status === 'sent' ? 'selected' : ''; ?>>Sent</option>
                            <option value="paid" <?php echo $status === 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="partial" <?php echo $status === 'partial' ? 'selected' : ''; ?>>Partial</option>
                            <option value="overdue" <?php echo $status === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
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
                </div>
                <div class="flex flex-wrap gap-4 pt-6 border-t-2 border-gray-200 dark:border-gray-700">
                    <button type="submit" class="px-8 py-3.5 bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 hover:from-blue-700 hover:via-blue-800 hover:to-indigo-800 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-filter text-base"></i>
                        <span>Apply Filters</span>
                    </button>
                    <a href="../pages/client-invoices.php?client_id=<?php echo $client_id; ?>" class="px-8 py-3.5 bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-redo text-base"></i>
                        <span>Clear Filters</span>
                    </a>
                    <?php if (!empty($status) || !empty($date_from) || !empty($date_to)): ?>
                    <div class="ml-auto flex items-center gap-2 px-4 py-2 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
                        <i class="fas fa-info-circle text-blue-600 dark:text-blue-400"></i>
                        <span class="text-sm font-semibold text-blue-700 dark:text-blue-300">Filters Active</span>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Invoices Display -->
        <?php if (empty($invoices)): ?>
        <div class="text-center py-20 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-3xl border-2 border-dashed border-gray-300 dark:border-gray-700 shadow-lg">
            <div class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-gray-200 to-gray-300 dark:from-gray-700 dark:to-gray-800 rounded-full mb-6 shadow-inner">
                <i class="fas fa-file-invoice text-5xl text-gray-400 dark:text-gray-500"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-700 dark:text-gray-300 mb-3">No invoices found</h3>
            <p class="text-gray-500 dark:text-gray-400 font-medium mb-2 text-lg">No invoices match your current filters</p>
            <p class="text-sm text-gray-400 dark:text-gray-500 mb-8">Try adjusting your filters or create a new invoice</p>
            <a href="../pages/invoice-create.php?client_id=<?php echo $client_id; ?>" class="btn-modern bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-8 py-4 rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                <i class="fas fa-plus-circle text-lg"></i>
                <span>Create Invoice</span>
            </a>
        </div>
        <?php else: ?>
        <!-- Desktop Table View -->
        <div class="hidden md:block overflow-x-auto mobile-table-container -mx-4 sm:mx-0">
            <div class="inline-block min-w-full align-middle sm:px-0">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Invoice #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Issue Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Due Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Paid</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Balance</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($invoices as $invoice): 
                        $balance = $invoice['total'] - $invoice['paid_amount'];
                    ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-3 sm:px-6 py-4">
                            <div class="text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($invoice['invoice_number']); ?></div>
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo formatDate($invoice['issue_date']); ?>
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo $invoice['due_date'] ? formatDate($invoice['due_date']) : 'N/A'; ?>
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                            <?php echo formatCurrency($invoice['total']); ?>
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm text-green-600 dark:text-green-400">
                            <?php echo formatCurrency($invoice['paid_amount']); ?>
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm font-medium <?php echo $balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'; ?>">
                            <?php echo formatCurrency($balance); ?>
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$invoice['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                                <?php echo ucfirst($invoice['status']); ?>
                            </span>
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex flex-col sm:flex-row gap-2">
                                <a href="../pages/invoice-view.php?id=<?php echo $invoice['id']; ?>" class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300 touch-manipulation">
                                    <i class="fas fa-eye mr-1"></i> <span class="hidden sm:inline">View</span>
                                </a>
                                <a href="../pages/invoice-pdf.php?id=<?php echo $invoice['id']; ?>" target="_blank" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 touch-manipulation">
                                    <i class="fas fa-file-pdf mr-1"></i> <span class="hidden sm:inline">PDF</span>
                                </a>
                                <?php if ($invoice['status'] === 'draft'): ?>
                                <a href="../pages/invoice-create.php?edit=<?php echo $invoice['id']; ?>" class="text-yellow-600 dark:text-yellow-400 hover:text-yellow-900 dark:hover:text-yellow-300 touch-manipulation">
                                    <i class="fas fa-edit mr-1"></i> <span class="hidden sm:inline">Edit</span>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        
        <!-- Mobile Card View -->
        <div class="md:hidden grid grid-cols-1 gap-4">
            <?php foreach ($invoices as $index => $invoice): 
                $balance = $invoice['total'] - $invoice['paid_amount'];
            ?>
            <div class="card-modern rounded-3xl shadow-xl hover:shadow-2xl overflow-hidden border-2 border-transparent hover:border-blue-200 dark:hover:border-blue-800 transition-all duration-300 relative" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                <!-- Card Header -->
                <div class="card-header-gradient p-6 border-b-2 border-gray-200 dark:border-gray-700 relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-white/5 rounded-full -mr-16 -mt-16"></div>
                    <div class="relative z-10 flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-lg">
                                    <i class="fas fa-file-invoice text-white text-sm"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-lg font-bold text-gray-900 dark:text-white truncate">
                                        <?php echo escape($invoice['invoice_number']); ?>
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1 mt-1">
                                        <i class="fas fa-calendar-alt"></i>
                                        <?php echo formatDate($invoice['issue_date']); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="flex-shrink-0">
                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$invoice['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                                <?php echo ucfirst($invoice['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Card Body -->
                <div class="p-6 space-y-4 bg-white dark:bg-gray-800">
                    <!-- Amount Info -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                                    <i class="fas fa-rupee-sign text-blue-600 dark:text-blue-400"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Total Amount</span>
                            </div>
                            <span class="text-lg font-bold text-gray-900 dark:text-white"><?php echo formatCurrency($invoice['total']); ?></span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-green-50 dark:bg-green-900/20 rounded-xl">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                                    <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Paid</span>
                            </div>
                            <span class="text-lg font-bold text-green-600 dark:text-green-400"><?php echo formatCurrency($invoice['paid_amount']); ?></span>
                        </div>
                        <div class="flex items-center justify-between p-3 <?php echo $balance > 0 ? 'bg-red-50 dark:bg-red-900/20' : 'bg-green-50 dark:bg-green-900/20'; ?> rounded-xl">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg <?php echo $balance > 0 ? 'bg-red-100 dark:bg-red-900/30' : 'bg-green-100 dark:bg-green-900/30'; ?> flex items-center justify-center">
                                    <i class="fas <?php echo $balance > 0 ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?> <?php echo $balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'; ?>"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Balance</span>
                            </div>
                            <span class="text-lg font-bold <?php echo $balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'; ?>"><?php echo formatCurrency($balance); ?></span>
                        </div>
                    </div>
                    
                    <!-- Dates -->
                    <div class="flex items-center gap-2 pt-2">
                        <?php if ($invoice['due_date']): ?>
                        <div class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 rounded-xl text-xs font-semibold shadow-sm">
                            <i class="fas fa-calendar-check text-gray-600 dark:text-gray-400"></i>
                            <span class="text-gray-700 dark:text-gray-300">Due: <?php echo formatDate($invoice['due_date']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Card Footer -->
                <div class="p-6 bg-gradient-to-r from-gray-50 via-gray-100 to-gray-50 dark:from-gray-750 dark:via-gray-800 dark:to-gray-750 border-t-2 border-gray-200 dark:border-gray-700">
                    <div class="flex items-center gap-3">
                        <a href="../pages/invoice-view.php?id=<?php echo $invoice['id']; ?>" 
                           class="flex-1 btn-modern bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-5 py-3.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl inline-flex items-center justify-center gap-2 transform hover:scale-105 transition-all">
                            <i class="fas fa-eye"></i>
                            <span>View</span>
                        </a>
                        <a href="../pages/invoice-pdf.php?id=<?php echo $invoice['id']; ?>" target="_blank"
                           class="flex-1 btn-modern bg-gradient-to-r from-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white px-5 py-3.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl inline-flex items-center justify-center gap-2 transform hover:scale-105 transition-all">
                            <i class="fas fa-file-pdf"></i>
                            <span>PDF</span>
                        </a>
                        <?php if ($invoice['status'] === 'draft'): ?>
                        <a href="../pages/invoice-create.php?edit=<?php echo $invoice['id']; ?>" 
                           class="flex-1 btn-modern bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-700 hover:to-amber-800 text-white px-5 py-3.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl inline-flex items-center justify-center gap-2 transform hover:scale-105 transition-all">
                            <i class="fas fa-edit"></i>
                            <span>Edit</span>
                        </a>
                        <?php endif; ?>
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

