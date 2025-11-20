<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Lead & Client Reports";

// Get date range
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // First day of current month
$date_to = $_GET['date_to'] ?? date('Y-m-d'); // Today

// Lead source performance
$stmt = $pdo->prepare("SELECT source, COUNT(*) as total, 
                       SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted,
                       SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost
                       FROM leads 
                       WHERE created_at >= ? AND created_at <= ?
                       GROUP BY source 
                       ORDER BY total DESC");
$stmt->execute([$date_from, $date_to]);
$source_performance = $stmt->fetchAll();

// Employee-wise conversion
$stmt = $pdo->prepare("SELECT u.name, 
                       COUNT(l.id) as total_leads,
                       SUM(CASE WHEN l.status = 'converted' THEN 1 ELSE 0 END) as converted,
                       ROUND(SUM(CASE WHEN l.status = 'converted' THEN 1 ELSE 0 END) * 100.0 / COUNT(l.id), 2) as conversion_rate
                       FROM users u
                       LEFT JOIN leads l ON u.id = l.assigned_to AND l.created_at >= ? AND l.created_at <= ?
                       WHERE u.role = 'employee'
                       GROUP BY u.id, u.name
                       HAVING total_leads > 0
                       ORDER BY conversion_rate DESC");
$stmt->execute([$date_from, $date_to]);
$employee_conversion = $stmt->fetchAll();

// Monthly conversion funnel
$monthly_funnel = [];
for ($i = 5; $i >= 0; $i--) {
    $month_start = date('Y-m-01', strtotime("-$i months"));
    $month_end = date('Y-m-t', strtotime("-$i months"));
    $month_label = date('M Y', strtotime("-$i months"));
    
    $stmt = $pdo->prepare("SELECT 
                           COUNT(*) as total,
                           SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_leads,
                           SUM(CASE WHEN status = 'contacted' THEN 1 ELSE 0 END) as contacted,
                           SUM(CASE WHEN status = 'followup' THEN 1 ELSE 0 END) as followup,
                           SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted,
                           SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost
                           FROM leads 
                           WHERE created_at >= ? AND created_at <= ?");
    $stmt->execute([$month_start, $month_end]);
    $month_data = $stmt->fetch();
    
    $monthly_funnel[] = [
        'month' => $month_label,
        'total' => $month_data['total'],
        'new' => $month_data['new_leads'],
        'contacted' => $month_data['contacted'],
        'followup' => $month_data['followup'],
        'converted' => $month_data['converted'],
        'lost' => $month_data['lost']
    ];
}

// Priority distribution
$stmt = $pdo->prepare("SELECT priority, COUNT(*) as total FROM leads WHERE created_at >= ? AND created_at <= ? GROUP BY priority");
$stmt->execute([$date_from, $date_to]);
$priority_dist = $stmt->fetchAll();

// Client service categories (from services field)
$stmt = $pdo->query("SELECT services FROM clients WHERE services IS NOT NULL AND services != ''");
$all_services = $stmt->fetchAll(PDO::FETCH_COLUMN);
$service_categories = [];
foreach ($all_services as $services) {
    // Simple extraction - in production, you might want more sophisticated parsing
    $services_array = explode(',', $services);
    foreach ($services_array as $service) {
        $service = trim($service);
        if (!empty($service)) {
            $service_categories[$service] = ($service_categories[$service] ?? 0) + 1;
        }
    }
}
arsort($service_categories);

include '../includes/header.php';
?>

<div>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Lead & Client Reports</h2>
        </div>
        
        <!-- Mobile Filter Button -->
        <div class="md:hidden mb-6">
            <button onclick="toggleFilters()" class="filter-toggle-btn">
                <i class="fas fa-filter text-lg"></i>
                <span class="font-semibold">Date Range</span>
                <i class="fas fa-chevron-down ml-auto transition-transform duration-300" id="filterChevron"></i>
            </button>
        </div>
        
        <!-- Date Range Filter -->
        <div id="filtersPanel" class="filter-panel filter-card mb-6">
            <div class="mb-6 pb-4 border-b-2 border-gray-200 dark:border-gray-700">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fas fa-calendar-alt text-blue-600 dark:text-blue-400"></i>
                    <span>Date Range</span>
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Select date range for reports</p>
            </div>
            <form method="GET" action="" class="space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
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
                    <a href="../pages/lead-reports.php" class="px-8 py-3.5 bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-redo text-base"></i>
                        <span>Clear Filters</span>
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Lead Source Performance -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Lead Source Performance</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Source</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Total Leads</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Converted</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Lost</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Conversion Rate</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <?php if (empty($source_performance)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No data available.</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($source_performance as $source): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($source['source']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo $source['total']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 dark:text-green-400"><?php echo $source['converted']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 dark:text-red-400"><?php echo $source['lost']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                <?php 
                                $rate = $source['total'] > 0 ? round(($source['converted'] / $source['total']) * 100, 2) : 0;
                                echo $rate . '%';
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Employee Conversion Report -->
        <?php if (isAdmin() && !empty($employee_conversion)): ?>
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Employee-wise Conversion Report</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Employee</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Total Leads</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Converted</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Conversion Rate</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <?php foreach ($employee_conversion as $emp): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($emp['name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo $emp['total_leads']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 dark:text-green-400"><?php echo $emp['converted']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo $emp['conversion_rate']; ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Monthly Conversion Funnel Chart -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Monthly Conversion Funnel</h3>
            <div class="bg-white dark:bg-gray-800 p-4 rounded">
                <canvas id="funnelChart" height="100"></canvas>
            </div>
        </div>
        
        <!-- Priority Distribution -->
        <?php if (!empty($priority_dist)): ?>
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Lead Priority Distribution</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach ($priority_dist as $priority): ?>
                <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                    <h4 class="text-sm font-medium text-gray-600 dark:text-gray-300"><?php echo ucfirst($priority['priority']); ?></h4>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $priority['total']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Service Categories -->
        <?php if (!empty($service_categories)): ?>
        <div>
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Client Service Categories</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach (array_slice($service_categories, 0, 9, true) as $service => $count): ?>
                <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                    <h4 class="text-sm font-medium text-gray-600 dark:text-gray-300"><?php echo escape($service); ?></h4>
                    <p class="text-xl font-bold text-gray-900 dark:text-white"><?php echo $count; ?> clients</p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const isDark = document.documentElement.classList.contains('dark');
    const textColor = isDark ? '#e5e7eb' : '#374151';
    const gridColor = isDark ? '#374151' : '#e5e7eb';
    
    const funnelCtx = document.getElementById('funnelChart');
    if (funnelCtx) {
        new Chart(funnelCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($monthly_funnel, 'month')); ?>,
                datasets: [
                    {
                        label: 'New',
                        data: <?php echo json_encode(array_column($monthly_funnel, 'new')); ?>,
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Contacted',
                        data: <?php echo json_encode(array_column($monthly_funnel, 'contacted')); ?>,
                        borderColor: 'rgb(234, 179, 8)',
                        backgroundColor: 'rgba(234, 179, 8, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Follow-up',
                        data: <?php echo json_encode(array_column($monthly_funnel, 'followup')); ?>,
                        borderColor: 'rgb(168, 85, 247)',
                        backgroundColor: 'rgba(168, 85, 247, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Converted',
                        data: <?php echo json_encode(array_column($monthly_funnel, 'converted')); ?>,
                        borderColor: 'rgb(34, 197, 94)',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Lost',
                        data: <?php echo json_encode(array_column($monthly_funnel, 'lost')); ?>,
                        borderColor: 'rgb(239, 68, 68)',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        labels: {
                            color: textColor
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: textColor
                        },
                        grid: {
                            color: gridColor
                        }
                    },
                    x: {
                        ticks: {
                            color: textColor
                        },
                        grid: {
                            color: gridColor
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>

