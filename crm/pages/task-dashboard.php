<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Task Dashboard";

// Admin Dashboard Stats
if (isAdmin()) {
    // Pending tasks
    $stmt = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'pending'");
    $pending_tasks = $stmt->fetchColumn();
    
    // Overdue tasks
    $stmt = $pdo->query("SELECT COUNT(*) FROM tasks WHERE due_date < CURDATE() AND status NOT IN ('completed', 'approved')");
    $overdue_tasks = $stmt->fetchColumn();
    
    // Total tasks
    $stmt = $pdo->query("SELECT COUNT(*) FROM tasks");
    $total_tasks = $stmt->fetchColumn();
    
    // Completed tasks
    $stmt = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('completed', 'approved')");
    $completed_tasks = $stmt->fetchColumn();
    
    // Employee productivity
    $stmt = $pdo->query("SELECT u.name, 
                                 COUNT(t.id) as total_tasks,
                                 SUM(CASE WHEN t.status IN ('completed', 'approved') THEN 1 ELSE 0 END) as completed,
                                 COALESCE(SUM(tt.total_seconds), 0) as total_seconds
                          FROM users u
                          LEFT JOIN tasks t ON u.id = t.assigned_to
                          LEFT JOIN task_timer tt ON t.id = tt.task_id
                          WHERE u.role = 'employee'
                          GROUP BY u.id, u.name
                          ORDER BY total_tasks DESC");
    $employee_productivity = $stmt->fetchAll();
    
    // Time spent per task
    $stmt = $pdo->query("SELECT t.id, t.title, 
                                 COALESCE(SUM(tt.total_seconds), 0) as total_seconds
                          FROM tasks t
                          LEFT JOIN task_timer tt ON t.id = tt.task_id
                          GROUP BY t.id, t.title
                          HAVING total_seconds > 0
                          ORDER BY total_seconds DESC
                          LIMIT 10");
    $top_tasks_time = $stmt->fetchAll();
} else {
    // Employee Dashboard Stats
    $user_id = $_SESSION['user_id'];
    
    // Today's tasks
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND DATE(created_at) = CURDATE()");
    $stmt->execute([$user_id]);
    $today_tasks = $stmt->fetchColumn();
    
    // Pending tasks
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'pending'");
    $stmt->execute([$user_id]);
    $pending_tasks = $stmt->fetchColumn();
    
    // Tasks nearing deadline (within 3 days)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY) AND status NOT IN ('completed', 'approved')");
    $stmt->execute([$user_id]);
    $nearing_deadline = $stmt->fetchColumn();
    
    // Total hours worked today (only positive values, including active timers)
    $stmt = $pdo->prepare("SELECT 
        COALESCE(SUM(CASE WHEN end_time IS NOT NULL AND total_seconds > 0 THEN total_seconds ELSE 0 END), 0) +
        COALESCE(SUM(CASE WHEN end_time IS NULL AND start_time <= NOW() THEN TIMESTAMPDIFF(SECOND, start_time, NOW()) ELSE 0 END), 0) as total
        FROM task_timer 
        WHERE user_id = ? AND DATE(start_time) = CURDATE()");
    $stmt->execute([$user_id]);
    $hours_today = max(0, $stmt->fetchColumn());
    
    // Total hours worked this week (only positive values, including active timers)
    $stmt = $pdo->prepare("SELECT 
        COALESCE(SUM(CASE WHEN end_time IS NOT NULL AND total_seconds > 0 THEN total_seconds ELSE 0 END), 0) +
        COALESCE(SUM(CASE WHEN end_time IS NULL AND start_time <= NOW() THEN TIMESTAMPDIFF(SECOND, start_time, NOW()) ELSE 0 END), 0) as total
        FROM task_timer 
        WHERE user_id = ? AND YEARWEEK(start_time, 1) = YEARWEEK(CURDATE(), 1)");
    $stmt->execute([$user_id]);
    $hours_week = max(0, $stmt->fetchColumn());
    
    // My tasks (including active timer time) - only positive values
    $stmt = $pdo->prepare("SELECT t.*, 
                                  COALESCE(SUM(CASE WHEN tt.end_time IS NOT NULL AND tt.total_seconds > 0 THEN tt.total_seconds ELSE 0 END), 0) as completed_seconds
                           FROM tasks t
                           LEFT JOIN task_timer tt ON t.id = tt.task_id AND tt.user_id = ? AND tt.end_time IS NOT NULL
                           WHERE t.assigned_to = ?
                           GROUP BY t.id
                           ORDER BY t.due_date ASC, t.priority DESC
                           LIMIT 10");
    $stmt->execute([$user_id, $user_id]);
    $my_tasks = $stmt->fetchAll();
    
    // Calculate total seconds for each task including active timer time
    // Also collect active timer data for JavaScript real-time update
    $active_timers_data = [];
    
    foreach ($my_tasks as &$task) {
        $completed_seconds = max(0, intval($task['completed_seconds'] ?? 0));
        $active_seconds = 0;
        
        // Get active timer for this task if exists
        $stmt_active = $pdo->prepare("SELECT * FROM task_timer WHERE task_id = ? AND user_id = ? AND end_time IS NULL ORDER BY start_time DESC LIMIT 1");
        $stmt_active->execute([$task['id'], $user_id]);
        $active_timer = $stmt_active->fetch();
        
        if ($active_timer) {
            // Get existing time from this timer session (from previous pauses)
            $existing_seconds = max(0, intval($active_timer['total_seconds'] ?? 0));
            
            // Calculate elapsed time using PHP
            $start_time_str = $active_timer['start_time'];
            $start_timestamp = strtotime($start_time_str);
            $current_timestamp = time();
            
            if ($start_timestamp !== false && $start_timestamp > 0 && $start_timestamp <= $current_timestamp) {
                $elapsed_seconds = $current_timestamp - $start_timestamp;
            } else {
                $elapsed_seconds = 0;
            }
            
            $elapsed_seconds = max(0, intval($elapsed_seconds));
            
            // Active seconds = existing (from pauses) + elapsed (current running)
            $active_seconds = $existing_seconds + $elapsed_seconds;
            
            // Store active timer data for JavaScript
            $active_timers_data[$task['id']] = [
                'start_time' => $active_timer['start_time'],
                'existing_seconds' => $existing_seconds,
                'completed_seconds' => $completed_seconds
            ];
        }
        
        // Total = completed + active
        $task['total_seconds'] = max(0, $completed_seconds + $active_seconds);
    }
    unset($task);
}

// Helper function to format time
function formatTime($seconds) {
    if ($seconds < 60) return $seconds . 's';
    if ($seconds < 3600) return floor($seconds / 60) . 'm';
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    return $hours . 'h ' . $minutes . 'm';
}

// Helper function to format hours
function formatHours($seconds) {
    $hours = round($seconds / 3600, 2);
    return number_format($hours, 2) . 'h';
}

include '../includes/header.php';
?>

<div>
    <?php if (isAdmin()): ?>
    <!-- Admin Dashboard -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-blue-500 rounded-md p-3">
                    <i class="fas fa-tasks text-white text-2xl"></i>
                </div>
                <div class="ml-5">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Tasks</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $total_tasks; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-yellow-500 rounded-md p-3">
                    <i class="fas fa-clock text-white text-2xl"></i>
                </div>
                <div class="ml-5">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Pending Tasks</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $pending_tasks; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-red-500 rounded-md p-3">
                    <i class="fas fa-exclamation-triangle text-white text-2xl"></i>
                </div>
                <div class="ml-5">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Overdue Tasks</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $overdue_tasks; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-green-500 rounded-md p-3">
                    <i class="fas fa-check-circle text-white text-2xl"></i>
                </div>
                <div class="ml-5">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Completed</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $completed_tasks; ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Employee Productivity -->
    <!-- <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Employee Productivity</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Employee</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Total Tasks</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Completed</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Time Spent</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Completion Rate</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($employee_productivity as $emp): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($emp['name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo $emp['total_tasks']; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 dark:text-green-400"><?php echo $emp['completed']; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo formatTime($emp['total_seconds']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php 
                            $rate = $emp['total_tasks'] > 0 ? round(($emp['completed'] / $emp['total_tasks']) * 100, 1) : 0;
                            echo $rate . '%';
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div> -->
    
    <!-- Top Tasks by Time -->
    <?php if (!empty($top_tasks_time)): ?>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Top Tasks by Time Spent</h3>
        <div class="space-y-2">
            <?php foreach ($top_tasks_time as $task): ?>
            <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded">
                <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($task['title']); ?></span>
                <span class="text-sm font-bold text-gray-900 dark:text-white"><?php echo formatTime($task['total_seconds']); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <?php else: ?>
    <!-- Employee Dashboard -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-blue-500 rounded-md p-3">
                    <i class="fas fa-calendar-day text-white text-2xl"></i>
                </div>
                <div class="ml-5">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Today's Tasks</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $today_tasks; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-yellow-500 rounded-md p-3">
                    <i class="fas fa-clock text-white text-2xl"></i>
                </div>
                <div class="ml-5">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Pending</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $pending_tasks; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-orange-500 rounded-md p-3">
                    <i class="fas fa-exclamation-circle text-white text-2xl"></i>
                </div>
                <div class="ml-5">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Nearing Deadline</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $nearing_deadline; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-green-500 rounded-md p-3">
                    <i class="fas fa-hourglass-half text-white text-2xl"></i>
                </div>
                <div class="ml-5">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Hours Today</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo formatHours($hours_today); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">This Week's Hours</h3>
            <p class="text-3xl font-bold text-blue-600 dark:text-blue-400"><?php echo formatHours($hours_week); ?></p>
        </div>
        
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Productivity Summary</h3>
            <div class="space-y-2">
                <div class="flex justify-between">
                    <span class="text-sm text-gray-600 dark:text-gray-400">Total Tasks</span>
                    <span class="text-sm font-bold text-gray-900 dark:text-white"><?php echo count($my_tasks); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm text-gray-600 dark:text-gray-400">Pending</span>
                    <span class="text-sm font-bold text-yellow-600 dark:text-yellow-400"><?php echo $pending_tasks; ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- My Tasks -->
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">My Tasks</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Task</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Due Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Time Spent</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php if (empty($my_tasks)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No tasks assigned.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($my_tasks as $task): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($task['title']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200">
                                <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <?php echo $task['due_date'] ? formatDate($task['due_date']) : 'No due date'; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                            <span class="task-time-<?php echo $task['id']; ?>" data-task-id="<?php echo $task['id']; ?>" data-completed-seconds="<?php echo max(0, intval($task['completed_seconds'] ?? 0)); ?>">
                                <?php echo formatTime($task['total_seconds']); ?>
                            </span>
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
    <?php endif; ?>
</div>

<?php if (!isAdmin()): ?>
<script>
// Active timers data for real-time updates
<?php if (isset($active_timers_data) && !empty($active_timers_data)): ?>
const activeTimers = <?php echo json_encode($active_timers_data); ?>;
<?php else: ?>
const activeTimers = {};
<?php endif; ?>

// Function to format time
function formatTimeForDisplay(seconds) {
    if (seconds < 60) return seconds + 's';
    if (seconds < 3600) return Math.floor(seconds / 60) + 'm';
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    return hours + 'h ' + minutes + 'm';
}

// Update timer displays (only for active timers)
function updateTimerDisplays() {
    Object.keys(activeTimers).forEach(taskId => {
        const timerData = activeTimers[taskId];
        const startTime = new Date(timerData.start_time).getTime();
        const now = Date.now();
        
        // Calculate elapsed seconds
        const elapsedSeconds = Math.max(0, Math.floor((now - startTime) / 1000));
        
        // Total = completed + existing + elapsed
        const totalSeconds = timerData.completed_seconds + timerData.existing_seconds + elapsedSeconds;
        
        // Update display
        const timeElement = document.querySelector('.task-time-' + taskId);
        if (timeElement) {
            timeElement.textContent = formatTimeForDisplay(totalSeconds);
        }
    });
}

// Listen for storage events (when timer is paused/stopped from another tab/window)
window.addEventListener('storage', function(e) {
    if (e.key && (e.key.startsWith('timer_stopped_') || e.key.startsWith('timer_paused_'))) {
        // Reload page to get updated timer data
        setTimeout(() => {
            location.reload();
        }, 500);
    }
});

// Also check localStorage periodically for timer changes
let lastCheckTime = Date.now();
setInterval(function() {
    // Check if any timer was stopped/paused (for same-tab detection)
    const stoppedTaskId = localStorage.getItem('timer_stopped_task_id');
    const pausedTaskId = localStorage.getItem('timer_paused_task_id');
    
    if (stoppedTaskId || pausedTaskId) {
        // Clear the flag and reload
        localStorage.removeItem('timer_stopped_task_id');
        localStorage.removeItem('timer_paused_task_id');
        setTimeout(() => {
            location.reload();
        }, 500);
    }
}, 1000); // Check every second

// Update every second if there are active timers
if (Object.keys(activeTimers).length > 0) {
    updateTimerDisplays(); // Initial update
    setInterval(updateTimerDisplays, 1000); // Update every second
}
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

