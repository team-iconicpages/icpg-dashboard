<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Task Reports";

// Get date range
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // First day of current month
$date_to = $_GET['date_to'] ?? date('Y-m-d'); // Today

if (isAdmin()) {
    // Employee Productivity Report
    $stmt = $pdo->prepare("SELECT u.name, 
                                 COUNT(t.id) as total_tasks,
                                 SUM(CASE WHEN t.status IN ('completed', 'approved') THEN 1 ELSE 0 END) as completed,
                                 SUM(CASE WHEN t.due_date < CURDATE() AND t.status NOT IN ('completed', 'approved') THEN 1 ELSE 0 END) as overdue,
                                 COALESCE(SUM(tt.total_seconds), 0) as total_seconds,
                                 AVG(CASE WHEN t.status IN ('completed', 'approved') AND t.due_date >= t.updated_at THEN 1 ELSE 0 END) * 100 as on_time_rate
                          FROM users u
                          LEFT JOIN tasks t ON u.id = t.assigned_to AND t.created_at >= ? AND t.created_at <= ?
                          LEFT JOIN task_timer tt ON t.id = tt.task_id
                          WHERE u.role = 'employee'
                          GROUP BY u.id, u.name
                          ORDER BY total_tasks DESC");
    $stmt->execute([$date_from, $date_to]);
    $employee_productivity = $stmt->fetchAll();
    
    // Task Completion Rate
    $stmt = $pdo->prepare("SELECT 
                           COUNT(*) as total,
                           SUM(CASE WHEN status IN ('completed', 'approved') THEN 1 ELSE 0 END) as completed,
                           SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                           SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                           SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                           FROM tasks 
                           WHERE created_at >= ? AND created_at <= ?");
    $stmt->execute([$date_from, $date_to]);
    $completion_stats = $stmt->fetch();
    
    // Monthly Time Log
    $monthly_time = [];
    for ($i = 5; $i >= 0; $i--) {
        $month_start = date('Y-m-01', strtotime("-$i months"));
        $month_end = date('Y-m-t', strtotime("-$i months"));
        $month_label = date('M Y', strtotime("-$i months"));
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_seconds), 0) as total 
                               FROM task_timer 
                               WHERE start_time >= ? AND start_time <= ?");
        $stmt->execute([$month_start, $month_end]);
        $month_data = $stmt->fetchColumn();
        
        $monthly_time[] = [
            'month' => $month_label,
            'total' => $month_data
        ];
    }
} else {
    // Employee Reports
    $user_id = $_SESSION['user_id'];
    
    // Daily Working Hours (Last 7 days)
    $daily_hours = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $date_label = date('M d', strtotime("-$i days"));
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_seconds), 0) as total 
                               FROM task_timer 
                               WHERE user_id = ? AND DATE(start_time) = ?");
        $stmt->execute([$user_id, $date]);
        $day_total = $stmt->fetchColumn();
        
        $daily_hours[] = [
            'date' => $date_label,
            'total' => $day_total
        ];
    }
    
    // Weekly Working Hours (Last 8 weeks)
    $weekly_hours = [];
    for ($i = 7; $i >= 0; $i--) {
        $week_start = date('Y-m-d', strtotime("monday this week -$i weeks"));
        $week_end = date('Y-m-d', strtotime("sunday this week -$i weeks"));
        $week_label = date('M d', strtotime("monday this week -$i weeks")) . ' - ' . date('M d', strtotime("sunday this week -$i weeks"));
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_seconds), 0) as total 
                               FROM task_timer 
                               WHERE user_id = ? AND DATE(start_time) >= ? AND DATE(start_time) <= ?");
        $stmt->execute([$user_id, $week_start, $week_end]);
        $week_total = $stmt->fetchColumn();
        
        $weekly_hours[] = [
            'week' => $week_label,
            'total' => $week_total
        ];
    }
    
    // Monthly Working Hours (Last 6 months)
    $monthly_hours = [];
    for ($i = 5; $i >= 0; $i--) {
        $month_start = date('Y-m-01', strtotime("-$i months"));
        $month_end = date('Y-m-t', strtotime("-$i months"));
        $month_label = date('M Y', strtotime("-$i months"));
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_seconds), 0) as total 
                               FROM task_timer 
                               WHERE user_id = ? AND DATE(start_time) >= ? AND DATE(start_time) <= ?");
        $stmt->execute([$user_id, $month_start, $month_end]);
        $month_total = $stmt->fetchColumn();
        
        $monthly_hours[] = [
            'month' => $month_label,
            'total' => $month_total
        ];
    }
    
    // Task-wise tracking (All tasks with time spent, including active timers)
    $stmt = $pdo->prepare("SELECT t.*, 
                                  COALESCE(SUM(CASE WHEN tt.end_time IS NOT NULL THEN tt.total_seconds ELSE 0 END), 0) as completed_seconds,
                                  COALESCE(SUM(CASE WHEN tt.end_time IS NULL THEN TIMESTAMPDIFF(SECOND, tt.start_time, NOW()) ELSE 0 END), 0) as active_seconds,
                                  COUNT(tt.id) as timer_count
                           FROM tasks t
                           LEFT JOIN task_timer tt ON t.id = tt.task_id
                           WHERE t.assigned_to = ? AND t.created_at >= ? AND t.created_at <= ?
                           GROUP BY t.id
                           ORDER BY (completed_seconds + active_seconds) DESC, t.created_at DESC");
    $stmt->execute([$user_id, $date_from, $date_to]);
    $task_wise_tracking = $stmt->fetchAll();
    
    // Calculate total seconds for each task
    foreach ($task_wise_tracking as &$task) {
        $task['total_seconds'] = $task['completed_seconds'] + $task['active_seconds'];
    }
    unset($task);
    
    // Completed Tasks Report (only completed timer sessions)
    $stmt = $pdo->prepare("SELECT t.*, 
                                  COALESCE(SUM(CASE WHEN tt.end_time IS NOT NULL THEN tt.total_seconds ELSE 0 END), 0) as total_seconds
                           FROM tasks t
                           LEFT JOIN task_timer tt ON t.id = tt.task_id AND tt.end_time IS NOT NULL
                           WHERE t.assigned_to = ? AND t.status IN ('completed', 'approved') AND t.updated_at >= ? AND t.updated_at <= ?
                           GROUP BY t.id
                           ORDER BY t.updated_at DESC");
    $stmt->execute([$user_id, $date_from, $date_to]);
    $completed_tasks = $stmt->fetchAll();
    
    // Today's summary
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_seconds), 0) as total 
                           FROM task_timer 
                           WHERE user_id = ? AND DATE(start_time) = ?");
    $stmt->execute([$user_id, $today]);
    $today_total = $stmt->fetchColumn();
    
    // This week's summary
    $week_start = date('Y-m-d', strtotime("monday this week"));
    $week_end = date('Y-m-d', strtotime("sunday this week"));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_seconds), 0) as total 
                           FROM task_timer 
                           WHERE user_id = ? AND DATE(start_time) >= ? AND DATE(start_time) <= ?");
    $stmt->execute([$user_id, $week_start, $week_end]);
    $week_total = $stmt->fetchColumn();
    
    // This month's summary
    $month_start = date('Y-m-01');
    $month_end = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_seconds), 0) as total 
                           FROM task_timer 
                           WHERE user_id = ? AND DATE(start_time) >= ? AND DATE(start_time) <= ?");
    $stmt->execute([$user_id, $month_start, $month_end]);
    $month_total = $stmt->fetchColumn();
}

// Helper functions
function formatTime($seconds) {
    if ($seconds < 60) return $seconds . 's';
    if ($seconds < 3600) return floor($seconds / 60) . 'm';
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    return $hours . 'h ' . $minutes . 'm';
}

function formatHours($seconds) {
    $hours = round($seconds / 3600, 2);
    return number_format($hours, 2);
}

include '../includes/header.php';
?>

<div>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Task Reports</h2>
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
                    <a href="../pages/task-reports.php" class="px-8 py-3.5 bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-redo text-base"></i>
                        <span>Clear Filters</span>
                    </a>
                </div>
            </form>
        </div>
        
        <?php if (isAdmin()): ?>
        <!-- Admin Reports -->
        
        <!-- Task Completion Rate -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Task Completion Rate</h3>
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Total Tasks</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $completion_stats['total']; ?></p>
                </div>
                <div class="bg-green-50 dark:bg-green-900 p-4 rounded-lg">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Completed</p>
                    <p class="text-2xl font-bold text-green-600 dark:text-green-400"><?php echo $completion_stats['completed']; ?></p>
                </div>
                <div class="bg-yellow-50 dark:bg-yellow-900 p-4 rounded-lg">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Pending</p>
                    <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400"><?php echo $completion_stats['pending']; ?></p>
                </div>
                <div class="bg-blue-50 dark:bg-blue-900 p-4 rounded-lg">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">In Progress</p>
                    <p class="text-2xl font-bold text-blue-600 dark:text-blue-400"><?php echo $completion_stats['in_progress']; ?></p>
                </div>
                <div class="bg-red-50 dark:bg-red-900 p-4 rounded-lg">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Rejected</p>
                    <p class="text-2xl font-bold text-red-600 dark:text-red-400"><?php echo $completion_stats['rejected']; ?></p>
                </div>
            </div>
            <?php if ($completion_stats['total'] > 0): ?>
            <div class="mt-4">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Completion Rate: <span class="font-bold text-gray-900 dark:text-white"><?php echo round(($completion_stats['completed'] / $completion_stats['total']) * 100, 1); ?>%</span>
                </p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Employee Productivity Report -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Employee Productivity Report</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Employee</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Total Tasks</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Completed</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Overdue</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Time Spent</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">On-Time Rate</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Efficiency</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <?php foreach ($employee_productivity as $emp): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($emp['name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo $emp['total_tasks']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 dark:text-green-400"><?php echo $emp['completed']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 dark:text-red-400"><?php echo $emp['overdue']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo formatTime($emp['total_seconds']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo round($emp['on_time_rate'], 1); ?>%</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                <?php 
                                $efficiency = $emp['total_tasks'] > 0 ? round(($emp['completed'] / $emp['total_tasks']) * 100, 1) : 0;
                                echo $efficiency . '%';
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Monthly Time Log Chart -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Monthly Time Log</h3>
            <div class="bg-white dark:bg-gray-800 p-4 rounded">
                <canvas id="monthlyTimeChart" height="100"></canvas>
            </div>
        </div>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#e5e7eb' : '#374151';
            const gridColor = isDark ? '#374151' : '#e5e7eb';
            
            const ctx = document.getElementById('monthlyTimeChart');
            if (ctx) {
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: <?php echo json_encode(array_column($monthly_time, 'month')); ?>,
                        datasets: [{
                            label: 'Hours',
                            data: <?php echo json_encode(array_map(function($m) { return round($m['total'] / 3600, 2); }, $monthly_time)); ?>,
                            backgroundColor: 'rgba(59, 130, 246, 0.5)',
                            borderColor: 'rgb(59, 130, 246)',
                            borderWidth: 1
                        }]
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
                                    color: textColor,
                                    callback: function(value) {
                                        return value + 'h';
                                    }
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
        
        <?php else: ?>
        <!-- Employee Reports -->
        
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="glass-card rounded-2xl p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Today</p>
                        <p class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo formatHours($today_total); ?>h</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shadow-lg">
                        <i class="fas fa-calendar-day text-white"></i>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">This Week</p>
                        <p class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo formatHours($week_total); ?>h</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-green-500 to-green-600 flex items-center justify-center shadow-lg">
                        <i class="fas fa-calendar-week text-white"></i>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">This Month</p>
                        <p class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo formatHours($month_total); ?>h</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 flex items-center justify-center shadow-lg">
                        <i class="fas fa-calendar-alt text-white"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Task-wise Tracking -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Task-wise Time Tracking</h3>
            <div class="glass-card rounded-2xl p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Task</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Priority</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Time Spent</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Timer Sessions</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            <?php if (empty($task_wise_tracking)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No tasks found in this period.</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($task_wise_tracking as $task): ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($task['title']); ?></div>
                                    <?php if ($task['description']): ?>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?php echo escape(substr($task['description'], 0, 50)) . (strlen($task['description']) > 50 ? '...' : ''); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php 
                                        echo $task['status'] === 'pending' ? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200' : 
                                            ($task['status'] === 'in_progress' ? 'bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200' : 
                                            ($task['status'] === 'completed' ? 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200' : 
                                            ($task['status'] === 'approved' ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : 
                                            'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'))); 
                                    ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php 
                                        echo $task['priority'] === 'low' ? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200' : 
                                            ($task['priority'] === 'medium' ? 'bg-orange-100 dark:bg-orange-900 text-orange-800 dark:text-orange-200' : 
                                            'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'); 
                                    ?>">
                                        <?php echo ucfirst($task['priority']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900 dark:text-white">
                                    <?php echo formatTime($task['total_seconds']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                    <?php echo $task['timer_count']; ?> sessions
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="../pages/task-details.php?id=<?php echo $task['id']; ?>" class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Daily Working Hours Chart -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Daily Working Hours (Last 7 Days)</h3>
            <div class="glass-card rounded-2xl p-6">
                <canvas id="dailyHoursChart" height="100"></canvas>
            </div>
        </div>
        
        <!-- Weekly Working Hours Chart -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Weekly Working Hours (Last 8 Weeks)</h3>
            <div class="glass-card rounded-2xl p-6">
                <canvas id="weeklyHoursChart" height="100"></canvas>
            </div>
        </div>
        
        <!-- Monthly Working Hours Chart -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Monthly Working Hours (Last 6 Months)</h3>
            <div class="glass-card rounded-2xl p-6">
                <canvas id="monthlyHoursChart" height="100"></canvas>
            </div>
        </div>
        
        <!-- Completed Tasks Report -->
        <div>
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Completed Tasks Report</h3>
            <div class="glass-card rounded-2xl p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Task</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Completed Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Time Spent</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            <?php if (empty($completed_tasks)): ?>
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No completed tasks in this period.</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($completed_tasks as $task): ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($task['title']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo formatDate($task['updated_at']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900 dark:text-white"><?php echo formatTime($task['total_seconds']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#e5e7eb' : '#374151';
            const gridColor = isDark ? '#374151' : '#e5e7eb';
            
            // Daily Hours Chart
            const dailyCtx = document.getElementById('dailyHoursChart');
            if (dailyCtx) {
                new Chart(dailyCtx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode(array_column($daily_hours, 'date')); ?>,
                        datasets: [{
                            label: 'Hours',
                            data: <?php echo json_encode(array_map(function($d) { return round($d['total'] / 3600, 2); }, $daily_hours)); ?>,
                            borderColor: 'rgb(59, 130, 246)',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            tension: 0.4,
                            fill: true
                        }]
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
                                    color: textColor,
                                    callback: function(value) {
                                        return value + 'h';
                                    }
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
            
            // Weekly Hours Chart
            const weeklyCtx = document.getElementById('weeklyHoursChart');
            if (weeklyCtx) {
                new Chart(weeklyCtx, {
                    type: 'bar',
                    data: {
                        labels: <?php echo json_encode(array_column($weekly_hours, 'week')); ?>,
                        datasets: [{
                            label: 'Hours',
                            data: <?php echo json_encode(array_map(function($w) { return round($w['total'] / 3600, 2); }, $weekly_hours)); ?>,
                            backgroundColor: 'rgba(16, 185, 129, 0.5)',
                            borderColor: 'rgb(16, 185, 129)',
                            borderWidth: 1
                        }]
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
                                    color: textColor,
                                    callback: function(value) {
                                        return value + 'h';
                                    }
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
            
            // Monthly Hours Chart
            const monthlyCtx = document.getElementById('monthlyHoursChart');
            if (monthlyCtx) {
                new Chart(monthlyCtx, {
                    type: 'bar',
                    data: {
                        labels: <?php echo json_encode(array_column($monthly_hours, 'month')); ?>,
                        datasets: [{
                            label: 'Hours',
                            data: <?php echo json_encode(array_map(function($m) { return round($m['total'] / 3600, 2); }, $monthly_hours)); ?>,
                            backgroundColor: 'rgba(139, 92, 246, 0.5)',
                            borderColor: 'rgb(139, 92, 246)',
                            borderWidth: 1
                        }]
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
                                    color: textColor,
                                    callback: function(value) {
                                        return value + 'h';
                                    }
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
        
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

