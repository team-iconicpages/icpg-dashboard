<?php
require_once 'includes/db.php';
requireLogin();

// Redirect employees to new dashboard
if (!isAdmin()) {
    header("Location: " . BASE_URL . "/pages/employee-dashboard.php");
    exit();
}

$pageTitle = "Dashboard - Leads & Revenue";

// Get date ranges
$current_month_start = date('Y-m-01');
$current_month_end = date('Y-m-d');
$current_year_start = date('Y-01-01');
$current_year_end = date('Y-m-d');
$last_month_start = date('Y-m-01', strtotime('-1 month'));
$last_month_end = date('Y-m-t', strtotime('-1 month'));

// ========== LEAD STATISTICS ==========

// Total Leads
$stmt = $pdo->query("SELECT COUNT(*) FROM leads");
$total_leads = $stmt->fetchColumn();

// New Leads (MTD)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE DATE(created_at) >= ? AND DATE(created_at) <= ?");
$stmt->execute([$current_month_start, $current_month_end]);
$new_leads_mtd = $stmt->fetchColumn();

// Converted Leads
$stmt = $pdo->query("SELECT COUNT(*) FROM leads WHERE status = 'converted'");
$converted_leads = $stmt->fetchColumn();

// Pending/Active Leads
$stmt = $pdo->query("SELECT COUNT(*) FROM leads WHERE status NOT IN ('converted', 'lost')");
$active_leads = $stmt->fetchColumn();

// Lead Conversion Rate
$conversion_rate = $total_leads > 0 ? ($converted_leads / $total_leads) * 100 : 0;

// ========== REVENUE STATISTICS ==========

// Total Revenue (MTD) - from payments
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total 
                       FROM payments 
                       WHERE status = 'completed' 
                       AND DATE(payment_date) >= ? AND DATE(payment_date) <= ?");
$stmt->execute([$current_month_start, $current_month_end]);
$revenue_mtd = $stmt->fetchColumn();

// Total Revenue (YTD) - from payments
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total 
                       FROM payments 
                       WHERE status = 'completed' 
                       AND DATE(payment_date) >= ? AND DATE(payment_date) <= ?");
$stmt->execute([$current_year_start, $current_year_end]);
$revenue_ytd = $stmt->fetchColumn();

// Total Paid Invoices
$stmt = $pdo->query("SELECT COUNT(*) FROM invoices WHERE status = 'paid'");
$paid_invoices_count = $stmt->fetchColumn();

// Outstanding Amount (invoices not fully paid)
$stmt = $pdo->query("SELECT 
                     COALESCE(SUM(i.total - COALESCE(paid.total_paid, 0)), 0) as outstanding
                     FROM invoices i
                     LEFT JOIN (
                         SELECT invoice_id, SUM(amount) as total_paid
                         FROM payments
                         WHERE status = 'completed'
                         GROUP BY invoice_id
                     ) paid ON i.id = paid.invoice_id
                     WHERE i.status NOT IN ('cancelled', 'draft')
                     AND (i.total - COALESCE(paid.total_paid, 0)) > 0");
$outstanding_amount = $stmt->fetchColumn();

// ========== MONTHLY REVENUE (Last 6 months) ==========
$monthly_revenue = [];
for ($i = 5; $i >= 0; $i--) {
    $month_start = date('Y-m-01', strtotime("-$i months"));
    $month_end = date('Y-m-t', strtotime("-$i months"));
    $month_label = date('M Y', strtotime("-$i months"));
    
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total 
                           FROM payments 
                           WHERE status = 'completed' 
                           AND DATE(payment_date) >= ? AND DATE(payment_date) <= ?");
    $stmt->execute([$month_start, $month_end]);
    $monthly_revenue[] = [
        'month' => $month_label,
        'total' => $stmt->fetchColumn()
    ];
}

// ========== LEAD SOURCE PERFORMANCE ==========
$stmt = $pdo->query("SELECT source, COUNT(*) as count, 
                     SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted
                     FROM leads 
                     GROUP BY source 
                     ORDER BY count DESC");
$lead_sources = $stmt->fetchAll();

// ========== LEAD STATUS DISTRIBUTION ==========
$stmt = $pdo->query("SELECT status, COUNT(*) as count 
                     FROM leads 
                     GROUP BY status 
                     ORDER BY count DESC");
$lead_statuses = $stmt->fetchAll();

// ========== TOP CLIENTS BY REVENUE ==========
$stmt = $pdo->query("SELECT c.name, c.company, 
                     COALESCE(SUM(p.amount), 0) as total_revenue,
                     COUNT(DISTINCT i.id) as invoice_count
                     FROM clients c
                     LEFT JOIN invoices i ON c.id = i.client_id
                     LEFT JOIN payments p ON i.id = p.invoice_id AND p.status = 'completed'
                     GROUP BY c.id, c.name, c.company
                     HAVING total_revenue > 0
                     ORDER BY total_revenue DESC
                     LIMIT 5");
$top_clients = $stmt->fetchAll();

// ========== RECENT LEADS ==========
$stmt = $pdo->query("SELECT l.*, u.name as assigned_to_name
                     FROM leads l
                     LEFT JOIN users u ON l.assigned_to = u.id
                     ORDER BY l.created_at DESC
                     LIMIT 5");
$recent_leads = $stmt->fetchAll();

// ========== RECENT PAYMENTS ==========
$stmt = $pdo->query("SELECT p.*, i.invoice_number, c.name as client_name
                     FROM payments p
                     INNER JOIN invoices i ON p.invoice_id = i.id
                     INNER JOIN clients c ON i.client_id = c.id
                     WHERE p.status = 'completed'
                     ORDER BY p.payment_date DESC
                     LIMIT 5");
$recent_payments = $stmt->fetchAll();

// Check if this is an AJAX request
if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    header('Content-Type: application/json');
    
    $response = [
        'success' => true,
        'kpis' => [
            'total_leads' => $total_leads,
            'new_leads_mtd' => $new_leads_mtd,
            'converted_leads' => $converted_leads,
            'active_leads' => $active_leads,
            'revenue_mtd' => $revenue_mtd,
            'revenue_ytd' => $revenue_ytd,
            'paid_invoices_count' => $paid_invoices_count,
            'outstanding_amount' => $outstanding_amount
        ],
        'monthly_revenue' => $monthly_revenue,
        'lead_sources' => $lead_sources
    ];
    
    echo json_encode($response);
    exit();
}

include 'includes/header.php';
?>

<div class="space-y-4 sm:space-y-6 lg:space-y-8 px-2 sm:px-0" id="dashboard-auto-refresh">
    <?php if (isAdmin()): ?>
    <!-- Admin KPI Cards - Leads & Revenue -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6">
        <!-- Total Leads -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:scale-[1.02] sm:hover:scale-105 transition-all duration-300 group">
            <div class="flex items-start justify-between mb-3 sm:mb-4">
                <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-lg sm:rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
                    <i class="fas fa-users text-white text-base sm:text-xl"></i>
                </div>
                <div class="px-2 py-1 rounded-lg bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 text-xs font-semibold">Total</div>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-300 mb-1">Total Leads</p>
                <p class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white break-words kpi-total-leads"><?php echo number_format($total_leads); ?></p>
            </div>
        </div>
        
        <!-- New Leads MTD -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:scale-[1.02] sm:hover:scale-105 transition-all duration-300 group">
            <div class="flex items-start justify-between mb-3 sm:mb-4">
                <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-lg sm:rounded-xl bg-gradient-to-br from-green-500 to-green-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
                    <i class="fas fa-user-plus text-white text-base sm:text-xl"></i>
                </div>
                <div class="px-2 py-1 rounded-lg bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 text-xs font-semibold">MTD</div>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-300 mb-1">New Leads</p>
                <p class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white break-words kpi-new-leads-mtd"><?php echo number_format($new_leads_mtd); ?></p>
            </div>
        </div>
        
        <!-- Revenue MTD -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:scale-[1.02] sm:hover:scale-105 transition-all duration-300 group">
            <div class="flex items-start justify-between mb-3 sm:mb-4">
                <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-lg sm:rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
                    <i class="fas fa-rupee-sign text-white text-base sm:text-xl"></i>
                </div>
                <div class="px-2 py-1 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 text-xs font-semibold">MTD</div>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-300 mb-1">Revenue</p>
                <p class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white break-words kpi-revenue-mtd"><?php echo formatCurrency($revenue_mtd); ?></p>
            </div>
        </div>
        
        <!-- Revenue YTD -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:scale-[1.02] sm:hover:scale-105 transition-all duration-300 group">
            <div class="flex items-start justify-between mb-3 sm:mb-4">
                <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-lg sm:rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
                    <i class="fas fa-chart-line text-white text-base sm:text-xl"></i>
                </div>
                <div class="px-2 py-1 rounded-lg bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 text-xs font-semibold">YTD</div>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-300 mb-1">Revenue</p>
                <p class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white break-words kpi-revenue-ytd"><?php echo formatCurrency($revenue_ytd); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Secondary KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6">
        <!-- Converted Leads -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:scale-[1.02] sm:hover:scale-105 transition-all duration-300 group">
            <div class="flex items-start justify-between mb-3 sm:mb-4">
                <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-lg sm:rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
                    <i class="fas fa-check-circle text-white text-base sm:text-xl"></i>
                </div>
                <div class="px-2 py-1 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 text-xs font-semibold"><?php echo number_format($conversion_rate, 1); ?>%</div>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-300 mb-1">Converted Leads</p>
                <p class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white break-words kpi-converted-leads"><?php echo number_format($converted_leads); ?></p>
            </div>
        </div>
        
        <!-- Active Leads -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:scale-[1.02] sm:hover:scale-105 transition-all duration-300 group">
            <div class="flex items-start justify-between mb-3 sm:mb-4">
                <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-lg sm:rounded-xl bg-gradient-to-br from-yellow-500 to-yellow-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
                    <i class="fas fa-clock text-white text-base sm:text-xl"></i>
                </div>
                <div class="px-2 py-1 rounded-lg bg-yellow-100 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400 text-xs font-semibold">Active</div>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-300 mb-1">Active Leads</p>
                <p class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white break-words kpi-active-leads"><?php echo number_format($active_leads); ?></p>
            </div>
        </div>
        
        <!-- Paid Invoices -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:scale-[1.02] sm:hover:scale-105 transition-all duration-300 group">
            <div class="flex items-start justify-between mb-3 sm:mb-4">
                <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-lg sm:rounded-xl bg-gradient-to-br from-teal-500 to-teal-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
                    <i class="fas fa-file-invoice-dollar text-white text-base sm:text-xl"></i>
                </div>
                <div class="px-2 py-1 rounded-lg bg-teal-100 dark:bg-teal-900/30 text-teal-600 dark:text-teal-400 text-xs font-semibold"><?php echo $paid_invoices_count; ?></div>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-300 mb-1">Paid Invoices</p>
                <p class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white break-words kpi-paid-invoices"><?php echo number_format($paid_invoices_count); ?></p>
            </div>
        </div>
        
        <!-- Outstanding Amount -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:scale-[1.02] sm:hover:scale-105 transition-all duration-300 group">
            <div class="flex items-start justify-between mb-3 sm:mb-4">
                <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-lg sm:rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
                    <i class="fas fa-exclamation-triangle text-white text-base sm:text-xl"></i>
                </div>
                <div class="px-2 py-1 rounded-lg bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 text-xs font-semibold">Pending</div>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-300 mb-1">Outstanding</p>
                <p class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white break-words kpi-outstanding"><?php echo formatCurrency($outstanding_amount); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
        <!-- Monthly Revenue Line Chart -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6">
            <div class="flex items-center justify-between mb-4 sm:mb-6">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white">Monthly Revenue</h2>
                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 mt-1">Last 6 months overview</p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 flex items-center justify-center shadow-lg">
                    <i class="fas fa-chart-line text-white text-sm sm:text-base"></i>
                </div>
            </div>
            <div class="relative h-64 sm:h-80">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        
        <!-- Lead Source Performance Pie Chart -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6">
            <div class="flex items-center justify-between mb-4 sm:mb-6">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white">Lead Sources</h2>
                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 mt-1">Performance by source</p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shadow-lg">
                    <i class="fas fa-chart-pie text-white text-sm sm:text-base"></i>
                </div>
            </div>
            <div class="relative h-64 sm:h-80">
                <canvas id="leadSourceChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Data Tables Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
        <!-- Top Clients by Revenue -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6">
            <div class="flex items-center justify-between mb-4 sm:mb-6">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white">Top Clients</h2>
                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 mt-1">By revenue</p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 flex items-center justify-center shadow-lg">
                    <i class="fas fa-trophy text-white text-sm sm:text-base"></i>
                </div>
            </div>
            <div class="overflow-x-auto -mx-2 sm:mx-0">
                <div class="space-y-2 px-2 sm:px-0">
                    <?php if (empty($top_clients)): ?>
                    <div class="text-center py-6 sm:py-8 text-sm sm:text-base text-gray-600 dark:text-gray-300">No clients with revenue yet.</div>
                    <?php else: ?>
                    <?php foreach ($top_clients as $index => $client): ?>
                    <div class="flex items-center justify-between p-3 sm:p-4 rounded-lg sm:rounded-xl bg-white/50 dark:bg-gray-800/50 hover:bg-white/70 dark:hover:bg-gray-800/70 transition-all border border-gray-200/50 dark:border-gray-700/50">
                        <div class="flex items-center space-x-2 sm:space-x-4 min-w-0 flex-1">
                            <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-gradient-to-br from-purple-500/20 to-purple-600/20 flex items-center justify-center flex-shrink-0">
                                <span class="text-purple-600 dark:text-purple-400 font-bold text-xs sm:text-sm"><?php echo $index + 1; ?></span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white truncate"><?php echo escape($client['name']); ?></p>
                                <?php if ($client['company']): ?>
                                <p class="text-xs text-gray-600 dark:text-gray-300 truncate"><?php echo escape($client['company']); ?></p>
                                <?php endif; ?>
                                <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo $client['invoice_count']; ?> invoices</p>
                            </div>
                        </div>
                        <div class="text-right ml-2 flex-shrink-0">
                            <p class="text-base sm:text-lg font-bold text-gray-900 dark:text-white whitespace-nowrap"><?php echo formatCurrency($client['total_revenue']); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Recent Leads -->
        <div class="glass-card rounded-xl sm:rounded-2xl p-4 sm:p-6">
            <div class="flex items-center justify-between mb-4 sm:mb-6">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white">Recent Leads</h2>
                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 mt-1">Latest 5 leads</p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shadow-lg">
                    <i class="fas fa-user-friends text-white text-sm sm:text-base"></i>
                </div>
            </div>
            <div class="space-y-2">
                <?php if (empty($recent_leads)): ?>
                <div class="text-center py-6 sm:py-8 text-sm sm:text-base text-gray-600 dark:text-gray-300">No leads found.</div>
                <?php else: ?>
                <?php foreach ($recent_leads as $lead): ?>
                <div class="flex items-center justify-between p-3 sm:p-4 rounded-lg sm:rounded-xl bg-white/50 dark:bg-gray-800/50 hover:bg-white/70 dark:hover:bg-gray-800/70 transition-all border border-gray-200/50 dark:border-gray-700/50">
                    <div class="flex-1 min-w-0 pr-2">
                        <p class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white truncate"><?php echo escape($lead['name']); ?></p>
                        <div class="flex items-center flex-wrap gap-2 mt-1">
                            <span class="px-2 py-0.5 sm:py-1 text-xs font-semibold rounded-full bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200">
                                <?php echo ucfirst($lead['status']); ?>
                            </span>
                            <span class="text-xs text-gray-600 dark:text-gray-300">
                                <i class="fas fa-tag mr-1"></i><?php echo escape($lead['source']); ?>
                            </span>
                        </div>
                    </div>
                    <a href="pages/lead-details.php?id=<?php echo $lead['id']; ?>" class="ml-2 sm:ml-4 p-2 text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors">
                        <i class="fas fa-eye text-sm sm:text-base"></i>
                    </a>
                </div>
                <?php endforeach; ?>
                <div class="mt-3 sm:mt-4 text-center">
                    <a href="pages/view-leads.php" class="text-xs sm:text-sm text-primary dark:text-blue-400 hover:underline inline-flex items-center">
                        View All Leads <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if (isAdmin()): ?>
<script>
// Dashboard auto-refresh with AJAX
$(document).ready(function() {
    // Auto-refresh dashboard data every 30 seconds
    setInterval(function() {
        $.ajax({
            url: window.BASE_URL + '/index.php',
            type: 'GET',
            data: { ajax: 1 },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Update KPI cards
                    updateKPICards(response.kpis);
                }
            }
        });
    }, 30000); // 30 seconds
});

function updateKPICards(kpis) {
    // Update Leads
    $('.kpi-total-leads').text(parseInt(kpis.total_leads).toLocaleString('en-IN'));
    $('.kpi-new-leads-mtd').text(parseInt(kpis.new_leads_mtd).toLocaleString('en-IN'));
    $('.kpi-converted-leads').text(parseInt(kpis.converted_leads).toLocaleString('en-IN'));
    $('.kpi-active-leads').text(parseInt(kpis.active_leads).toLocaleString('en-IN'));
    
    // Update Revenue
    $('.kpi-revenue-mtd').text('₹' + parseFloat(kpis.revenue_mtd).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('.kpi-revenue-ytd').text('₹' + parseFloat(kpis.revenue_ytd).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('.kpi-paid-invoices').text(parseInt(kpis.paid_invoices_count).toLocaleString('en-IN'));
    $('.kpi-outstanding').text('₹' + parseFloat(kpis.outstanding_amount).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
}

// Get theme for charts
const isDarkMode = document.documentElement.classList.contains('dark');
const textColor = isDarkMode ? '#ffffff' : '#111827';
const gridColor = isDarkMode ? '#374151' : '#e5e7eb';

// Monthly Revenue Line Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($monthly_revenue, 'month')); ?>,
        datasets: [{
            label: 'Revenue',
            data: <?php echo json_encode(array_column($monthly_revenue, 'total')); ?>,
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            tension: 0.1,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: {
                    color: textColor,
                    font: {
                        size: window.innerWidth < 640 ? 10 : 12
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    color: textColor,
                    font: {
                        size: window.innerWidth < 640 ? 10 : 12
                    },
                    callback: function(value) {
                        return '₹' + value.toLocaleString('en-IN');
                    }
                },
                grid: {
                    color: gridColor
                }
            },
            x: {
                ticks: {
                    color: textColor,
                    font: {
                        size: window.innerWidth < 640 ? 10 : 12
                    }
                },
                grid: {
                    color: gridColor
                }
            }
        }
    }
});

// Lead Source Performance Pie Chart
const leadSourceCtx = document.getElementById('leadSourceChart').getContext('2d');
new Chart(leadSourceCtx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_column($lead_sources, 'source')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($lead_sources, 'count')); ?>,
            backgroundColor: [
                'rgba(59, 130, 246, 0.8)',
                'rgba(16, 185, 129, 0.8)',
                'rgba(251, 191, 36, 0.8)',
                'rgba(239, 68, 68, 0.8)',
                'rgba(139, 92, 246, 0.8)',
                'rgba(236, 72, 153, 0.8)',
                'rgba(20, 184, 166, 0.8)',
                'rgba(245, 158, 11, 0.8)'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: {
                    color: textColor,
                    font: {
                        size: window.innerWidth < 640 ? 10 : 12
                    },
                    boxWidth: window.innerWidth < 640 ? 12 : 15
                },
                position: window.innerWidth < 640 ? 'bottom' : 'right'
            }
        }
    }
});
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
