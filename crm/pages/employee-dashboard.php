<?php
require_once '../includes/db.php';
require_once '../includes/config.php';
requireLogin();

if (isAdmin()) {
    header("Location: " . BASE_URL . "/index.php");
    exit();
}

$pageTitle = "Employee Dashboard";

// Get today's date
$today = date('Y-m-d');
$user_id = $_SESSION['user_id'];

// Ensure attendance_logs table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        date DATE NOT NULL,
        clock_in DATETIME,
        break_start DATETIME,
        break_end DATETIME,
        clock_out DATETIME,
        total_hours DECIMAL(5,2),
        late_mark TINYINT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_date (user_id, date),
        INDEX idx_user_id (user_id),
        INDEX idx_date (date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (PDOException $e) {
    // Table creation failed, log error but continue
    error_log("Failed to create attendance_logs table: " . $e->getMessage());
}

// Get today's attendance
$stmt = $pdo->prepare("SELECT * FROM attendance_logs WHERE user_id = ? AND date = ?");
$stmt->execute([$user_id, $today]);
$attendance = $stmt->fetch();

// Get today's task timers
$stmt = $pdo->prepare("SELECT tt.*, t.title as task_title, t.priority, t.status 
                       FROM task_timer tt 
                       INNER JOIN tasks t ON tt.task_id = t.id 
                       WHERE tt.user_id = ? AND DATE(tt.start_time) = ? 
                       ORDER BY tt.start_time DESC");
$stmt->execute([$user_id, $today]);
$today_timers = $stmt->fetchAll();

// Get active task timer
$stmt = $pdo->prepare("SELECT tt.*, t.title as task_title, t.priority, t.status 
                       FROM task_timer tt 
                       INNER JOIN tasks t ON tt.task_id = t.id 
                       WHERE tt.user_id = ? AND tt.end_time IS NULL 
                       ORDER BY tt.start_time DESC LIMIT 1");
$stmt->execute([$user_id]);
$active_task_timer = $stmt->fetch();

// Get assigned tasks
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE assigned_to = ? AND status NOT IN ('completed', 'approved', 'rejected') ORDER BY priority DESC, due_date ASC");
$stmt->execute([$user_id]);
$assigned_tasks = $stmt->fetchAll();

// Get today's total hours (only positive values, including active timers)
$stmt = $pdo->prepare("SELECT 
    COALESCE(SUM(CASE WHEN end_time IS NOT NULL AND total_seconds > 0 THEN total_seconds ELSE 0 END), 0) +
    COALESCE(SUM(CASE WHEN end_time IS NULL AND start_time <= NOW() THEN TIMESTAMPDIFF(SECOND, start_time, NOW()) ELSE 0 END), 0) as total
    FROM task_timer 
    WHERE user_id = ? AND DATE(start_time) = ?");
$stmt->execute([$user_id, $today]);
$today_total_seconds = max(0, $stmt->fetchColumn());

// Get weekly hours (last 7 days) - only positive values
$weekly_hours = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $date_label = date('D', strtotime("-$i days"));
    
    $stmt = $pdo->prepare("SELECT 
        COALESCE(SUM(CASE WHEN end_time IS NOT NULL AND total_seconds > 0 THEN total_seconds ELSE 0 END), 0) +
        COALESCE(SUM(CASE WHEN end_time IS NULL AND start_time <= NOW() THEN TIMESTAMPDIFF(SECOND, start_time, NOW()) ELSE 0 END), 0) as total
        FROM task_timer 
        WHERE user_id = ? AND DATE(start_time) = ?");
    $stmt->execute([$user_id, $date]);
    $day_total = max(0, $stmt->fetchColumn());
    
    $weekly_hours[] = [
        'day' => $date_label,
        'hours' => round($day_total / 3600, 2)
    ];
}

// Get attendance stats
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_days,
    SUM(CASE WHEN clock_in IS NOT NULL THEN 1 ELSE 0 END) as present_days,
    SUM(CASE WHEN late_mark = 1 THEN 1 ELSE 0 END) as late_count
    FROM attendance_logs 
    WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$stmt->execute([$user_id]);
$attendance_stats = $stmt->fetch();

$attendance_percentage = $attendance_stats['total_days'] > 0 
    ? round(($attendance_stats['present_days'] / $attendance_stats['total_days']) * 100, 1) 
    : 0;

// Helper function
function formatTime($seconds) {
    $seconds = max(0, intval($seconds)); // Ensure non-negative
    if ($seconds < 60) return $seconds . 's';
    if ($seconds < 3600) return floor($seconds / 60) . 'm';
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    return $hours . 'h ' . $minutes . 'm';
}

function formatHours($seconds) {
    $seconds = max(0, intval($seconds)); // Ensure non-negative
    return round($seconds / 3600, 2);
}

include '../includes/header.php';
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

:root {
    --primary-blue: #1b3e98;
    --glass-light: rgba(255, 255, 255, 0.12);
    --glass-dark: rgba(255, 255, 255, 0.08);
}

* {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

.glass-panel {
    background: rgba(255, 255, 255, 0.12);
    backdrop-filter: blur(20px) saturate(180%);
    -webkit-backdrop-filter: blur(20px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 24px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}

.dark .glass-panel {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.glass-button {
    background: linear-gradient(to right, #1b3e98, rgba(27, 62, 152, 0.7));
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}

.glass-button:hover {
    transform: scale(1.03);
    box-shadow: 0 12px 24px rgba(27, 62, 152, 0.3);
}

.neon-glow {
    text-shadow: 0 0 20px rgba(27, 62, 152, 0.5);
    color: #1b3e98;
}

.dark .neon-glow {
    color: #60a5fa;
    text-shadow: 0 0 20px rgba(96, 165, 250, 0.5);
}

.floating-header {
    position: sticky;
    top: 0;
    z-index: 100;
    background: rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(0, 0, 0, 0.1);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.dark .floating-header {
    background: rgba(0, 0, 0, 0.6);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.progress-ring {
    transform: rotate(-90deg);
}

.progress-ring-circle {
    transition: stroke-dashoffset 0.35s;
    transform: rotate(-90deg);
    transform-origin: 50% 50%;
}

.kanban-card {
    transition: all 0.3s ease;
}

.kanban-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
}

.timeline-item {
    animation: slideInRight 0.5s ease-out;
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.pulse-glow {
    animation: pulseGlow 2s ease-in-out infinite;
}

@keyframes pulseGlow {
    0%, 100% {
        box-shadow: 0 0 20px rgba(27, 62, 152, 0.3);
    }
    50% {
        box-shadow: 0 0 30px rgba(27, 62, 152, 0.6);
    }
}
</style>

<!-- Main Content (header.php already provides sidebar and top header) -->
        <!-- A. Daily Time Overview (Hero Card) -->
        <div class="glass-panel p-6 md:p-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Left: Stats -->
                <div class="space-y-4">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Daily Time Overview</h2>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div class="glass-panel p-4 rounded-xl">
                            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Clocked In</p>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white">
                                <?php echo $attendance && $attendance['clock_in'] ? date('H:i', strtotime($attendance['clock_in'])) : '--:--'; ?>
                            </p>
                        </div>
                        
                        <div class="glass-panel p-4 rounded-xl">
                            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Total Hours</p>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white">
                                <?php echo formatHours($today_total_seconds); ?>h
                            </p>
                        </div>
                        
                        <div class="glass-panel p-4 rounded-xl">
                            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Break Time</p>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white">
                                <?php echo $attendance && $attendance['break_start'] ? formatTime(strtotime($attendance['break_end'] ?? 'now') - strtotime($attendance['break_start'])) : '0m'; ?>
                            </p>
                        </div>
                        
                        <div class="glass-panel p-4 rounded-xl">
                            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Status</p>
                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold <?php 
                                echo $attendance && $attendance['clock_in'] && !$attendance['clock_out'] 
                                    ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' 
                                    : 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; 
                            ?>">
                                <?php 
                                if ($attendance && $attendance['clock_in'] && !$attendance['clock_out']) {
                                    echo $attendance['break_start'] && !$attendance['break_end'] ? 'On Break' : 'Clocked In';
                                } else {
                                    echo 'Clocked Out';
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Progress Ring -->
                    <div class="relative w-32 h-32 mx-auto mt-6">
                        <svg class="progress-ring w-32 h-32">
                            <circle class="progress-ring-circle" stroke="#1b3e98" stroke-width="8" fill="transparent" r="56" cx="64" cy="64" 
                                    stroke-dasharray="<?php echo 2 * M_PI * 56; ?>" 
                                    stroke-dashoffset="<?php echo 2 * M_PI * 56 * (1 - min(($today_total_seconds / 28800), 1)); ?>"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-2xl font-bold text-[#1b3e98] dark:text-blue-400">
                                <?php echo round(($today_total_seconds / 28800) * 100); ?>%
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Right: Timer + Actions -->
                <div class="flex flex-col justify-center items-center space-y-6">
                    <div class="text-center">
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Work Timer</p>
                        <div id="work-timer" class="text-6xl font-mono font-bold neon-glow mb-4">
                            <?php 
                            if ($attendance && $attendance['clock_in'] && !$attendance['clock_out']) {
                                $start = strtotime($attendance['clock_in']);
                                $break_time = 0;
                                if ($attendance['break_start']) {
                                    $break_time = strtotime($attendance['break_end'] ?? 'now') - strtotime($attendance['break_start']);
                                }
                                $elapsed = time() - $start - $break_time;
                                $hours = floor($elapsed / 3600);
                                $minutes = floor(($elapsed % 3600) / 60);
                                $seconds = $elapsed % 60;
                                echo sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
                            } else {
                                echo '00:00:00';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap gap-3 justify-center">
                        <?php if (!$attendance || !$attendance['clock_in']): ?>
                        <button onclick="startDay()" class="glass-button text-white px-6 py-3 rounded-xl font-semibold pulse-glow">
                            <i class="fas fa-play mr-2"></i> Start Day
                        </button>
                        <?php else: ?>
                            <?php if (!$attendance['break_start'] || $attendance['break_end']): ?>
                            <button onclick="startBreak()" class="glass-button text-white px-6 py-3 rounded-xl font-semibold">
                                <i class="fas fa-coffee mr-2"></i> Start Break
                            </button>
                            <?php else: ?>
                            <button onclick="endBreak()" class="glass-button text-white px-6 py-3 rounded-xl font-semibold bg-yellow-500">
                                <i class="fas fa-coffee mr-2"></i> End Break
                            </button>
                            <?php endif; ?>
                            
                            <?php if (!$attendance['clock_out']): ?>
                            <button onclick="endDay()" class="glass-button text-white px-6 py-3 rounded-xl font-semibold bg-red-500">
                                <i class="fas fa-stop mr-2"></i> End Day
                            </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grid: 5 Sections -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- B. Task Timer Panel -->
            <div class="glass-panel p-6 md:p-8">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Task Timer</h3>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Select Task</label>
                        <select id="task-select" class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white p-3">
                            <option value="">-- Select Task --</option>
                            <?php foreach ($assigned_tasks as $task): ?>
                            <option value="<?php echo $task['id']; ?>" data-priority="<?php echo $task['priority']; ?>" 
                                    <?php echo $active_task_timer && $active_task_timer['task_id'] == $task['id'] ? 'selected' : ''; ?>>
                                <?php echo escape($task['title']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($active_task_timer): ?>
                    <div class="glass-panel p-4 rounded-xl">
                        <div class="text-center mb-4">
                            <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Task Timer</p>
                            <div id="task-timer" class="text-4xl font-mono font-bold text-[#1b3e98] dark:text-blue-400">
                                00:00:00
                            </div>
                        </div>
                        
                        <div class="flex items-center justify-center space-x-2 mb-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?php 
                                echo $active_task_timer['priority'] === 'high' ? 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200' :
                                    ($active_task_timer['priority'] === 'medium' ? 'bg-orange-100 dark:bg-orange-900 text-orange-800 dark:text-orange-200' :
                                    'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200');
                            ?>">
                                <?php echo ucfirst($active_task_timer['priority']); ?>
                            </span>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200">
                                <?php echo ucfirst(str_replace('_', ' ', $active_task_timer['status'])); ?>
                            </span>
                        </div>
                        
                        <div class="flex space-x-2">
                            <button onclick="pauseTaskTimer()" class="flex-1 glass-button text-white px-4 py-2 rounded-xl font-semibold bg-yellow-500">
                                <i class="fas fa-pause mr-2"></i> Pause
                            </button>
                            <button onclick="stopTaskTimer()" class="flex-1 glass-button text-white px-4 py-2 rounded-xl font-semibold bg-red-500">
                                <i class="fas fa-stop mr-2"></i> Stop
                            </button>
                        </div>
                    </div>
                    <?php else: ?>
                    <button onclick="startTaskTimer()" class="w-full glass-button text-white px-4 py-3 rounded-xl font-semibold">
                        <i class="fas fa-play mr-2"></i> Start Timer
                    </button>
                    <?php endif; ?>
                    
                    <!-- Today's Task Log -->
                    <div class="mt-6">
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Today's Log</h4>
                        <div class="space-y-2 max-h-48 overflow-y-auto">
                            <?php if (empty($today_timers)): ?>
                            <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">No tasks logged today</p>
                            <?php else: ?>
                            <?php foreach (array_slice($today_timers, 0, 5) as $timer): ?>
                            <div class="flex items-center justify-between p-3 bg-white/10 dark:bg-white/5 rounded-lg">
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($timer['task_title']); ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        <?php echo date('H:i', strtotime($timer['start_time'])); ?> - 
                                        <?php echo $timer['end_time'] ? date('H:i', strtotime($timer['end_time'])) : 'Running'; ?>
                                    </p>
                                </div>
                                <div class="text-sm font-semibold text-gray-900 dark:text-white">
                                    <?php echo $timer['end_time'] ? formatTime($timer['total_seconds']) : '--'; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- C. Assigned Tasks Board (Mini Kanban) -->
            <div class="glass-panel p-6 md:p-8">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">My Tasks</h3>
                
                <div class="grid grid-cols-3 gap-4">
                    <!-- To-Do -->
                    <div>
                        <h4 class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-3">To-Do</h4>
                        <div class="space-y-3">
                            <?php 
                            $todo_tasks = array_filter($assigned_tasks, fn($t) => $t['status'] === 'pending');
                            foreach (array_slice($todo_tasks, 0, 3) as $task): 
                            ?>
                            <div class="kanban-card glass-panel p-3 rounded-xl cursor-pointer" onclick="openTaskModal(<?php echo $task['id']; ?>)">
                                <p class="text-sm font-medium text-gray-900 dark:text-white mb-2"><?php echo escape($task['title']); ?></p>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="px-2 py-1 rounded text-xs font-semibold <?php 
                                        echo $task['priority'] === 'high' ? 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200' :
                                            ($task['priority'] === 'medium' ? 'bg-orange-100 dark:bg-orange-900 text-orange-800 dark:text-orange-200' :
                                            'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200');
                                    ?>">
                                        <?php echo ucfirst($task['priority']); ?>
                                    </span>
                                    <?php if ($task['due_date']): ?>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        <i class="fas fa-calendar mr-1"></i><?php echo date('M d', strtotime($task['due_date'])); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <button onclick="event.stopPropagation(); startTaskFromKanban(<?php echo $task['id']; ?>)" 
                                        class="w-full text-xs glass-button text-white px-3 py-1.5 rounded-lg font-semibold">
                                    Start Timer
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- In Progress -->
                    <div>
                        <h4 class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-3">In Progress</h4>
                        <div class="space-y-3">
                            <?php 
                            $in_progress_tasks = array_filter($assigned_tasks, fn($t) => $t['status'] === 'in_progress');
                            foreach (array_slice($in_progress_tasks, 0, 3) as $task): 
                            ?>
                            <div class="kanban-card glass-panel p-3 rounded-xl cursor-pointer" onclick="openTaskModal(<?php echo $task['id']; ?>)">
                                <p class="text-sm font-medium text-gray-900 dark:text-white mb-2"><?php echo escape($task['title']); ?></p>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="px-2 py-1 rounded text-xs font-semibold <?php 
                                        echo $task['priority'] === 'high' ? 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200' :
                                            ($task['priority'] === 'medium' ? 'bg-orange-100 dark:bg-orange-900 text-orange-800 dark:text-orange-200' :
                                            'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200');
                                    ?>">
                                        <?php echo ucfirst($task['priority']); ?>
                                    </span>
                                    <?php if ($task['due_date']): ?>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        <i class="fas fa-calendar mr-1"></i><?php echo date('M d', strtotime($task['due_date'])); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 mb-2">
                                    <div class="bg-[#1b3e98] h-2 rounded-full" style="width: 50%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Completed -->
                    <div>
                        <h4 class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-3">Completed</h4>
                        <div class="space-y-3">
                            <?php 
                            $stmt = $pdo->prepare("SELECT * FROM tasks WHERE assigned_to = ? AND status = 'completed' ORDER BY updated_at DESC LIMIT 3");
                            $stmt->execute([$user_id]);
                            $completed_tasks = $stmt->fetchAll();
                            foreach ($completed_tasks as $task): 
                            ?>
                            <div class="kanban-card glass-panel p-3 rounded-xl opacity-75">
                                <p class="text-sm font-medium text-gray-900 dark:text-white mb-2 line-through"><?php echo escape($task['title']); ?></p>
                                <span class="px-2 py-1 rounded text-xs font-semibold bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200">
                                    Completed
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- D. Daily Activity Timeline -->
            <div class="glass-panel p-6 md:p-8">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Activity Timeline</h3>
                
                <div class="space-y-4">
                    <?php if ($attendance): ?>
                    <div class="timeline-item flex items-start space-x-4">
                        <div class="w-10 h-10 rounded-full bg-green-500 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-sign-in-alt text-white"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-gray-900 dark:text-white">Clock In</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('H:i A', strtotime($attendance['clock_in'])); ?></p>
                        </div>
                    </div>
                    
                    <?php if ($attendance['break_start']): ?>
                    <div class="timeline-item flex items-start space-x-4">
                        <div class="w-10 h-10 rounded-full bg-yellow-500 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-coffee text-white"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-gray-900 dark:text-white">Break Start</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('H:i A', strtotime($attendance['break_start'])); ?></p>
                        </div>
                    </div>
                    
                    <?php if ($attendance['break_end']): ?>
                    <div class="timeline-item flex items-start space-x-4">
                        <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-coffee text-white"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-gray-900 dark:text-white">Break End</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('H:i A', strtotime($attendance['break_end'])); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php foreach (array_slice($today_timers, 0, 5) as $timer): ?>
                    <div class="timeline-item flex items-start space-x-4">
                        <div class="w-10 h-10 rounded-full bg-[#1b3e98] flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-tasks text-white"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($timer['task_title']); ?></p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                <?php echo date('H:i A', strtotime($timer['start_time'])); ?> - 
                                <?php echo $timer['end_time'] ? date('H:i A', strtotime($timer['end_time'])) : 'Running'; ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if ($attendance && $attendance['clock_out']): ?>
                    <div class="timeline-item flex items-start space-x-4">
                        <div class="w-10 h-10 rounded-full bg-red-500 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-sign-out-alt text-white"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-gray-900 dark:text-white">Clock Out</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('H:i A', strtotime($attendance['clock_out'])); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php else: ?>
                    <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-8">No activity today</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- E. Weekly Summary Chart -->
            <div class="glass-panel p-6 md:p-8">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Weekly Summary</h3>
                <div class="relative" style="height: 300px;">
                    <canvas id="weeklyChart"></canvas>
                </div>
            </div>

            <!-- F. Attendance Health Card -->
            <div class="glass-panel p-6 md:p-8 lg:col-span-2">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Attendance Health</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div class="text-center">
                        <div class="relative w-32 h-32 mx-auto mb-4">
                            <svg class="progress-ring w-32 h-32">
                                <circle stroke="#e5e7eb" stroke-width="8" fill="transparent" r="56" cx="64" cy="64"/>
                                <circle class="progress-ring-circle" stroke="#1b3e98" stroke-width="8" fill="transparent" r="56" cx="64" cy="64" 
                                        stroke-dasharray="<?php echo 2 * M_PI * 56; ?>" 
                                        stroke-dashoffset="<?php echo 2 * M_PI * 56 * (1 - ($attendance_percentage / 100)); ?>"/>
                            </svg>
                            <div class="absolute inset-0 flex items-center justify-center">
                                <span class="text-3xl font-bold text-[#1b3e98] dark:text-blue-400"><?php echo $attendance_percentage; ?>%</span>
                            </div>
                        </div>
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Attendance</p>
                    </div>
                    
                    <div class="glass-panel p-4 rounded-xl text-center">
                        <p class="text-3xl font-bold text-gray-900 dark:text-white mb-1"><?php echo $attendance_stats['present_days']; ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Days Present</p>
                    </div>
                    
                    <div class="glass-panel p-4 rounded-xl text-center">
                        <p class="text-3xl font-bold text-gray-900 dark:text-white mb-1"><?php echo $attendance_stats['total_days'] - $attendance_stats['present_days']; ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Days Absent</p>
                    </div>
                    
                    <div class="glass-panel p-4 rounded-xl text-center">
                        <p class="text-3xl font-bold text-gray-900 dark:text-white mb-1"><?php echo $attendance_stats['late_count']; ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Late Marks</p>
                    </div>
                </div>
            </div>
        </div>

<script>
// Live Clock
function updateClock() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' });
    document.getElementById('live-clock').textContent = timeString;
}
setInterval(updateClock, 1000);

// Work Timer
<?php if ($attendance && $attendance['clock_in'] && !$attendance['clock_out']): ?>
let workTimerStart = <?php echo strtotime($attendance['clock_in']); ?>;
let breakTime = <?php echo ($attendance['break_start'] && $attendance['break_end']) ? (strtotime($attendance['break_end']) - strtotime($attendance['break_start'])) : 0; ?>;
let isOnBreak = <?php echo ($attendance['break_start'] && !$attendance['break_end']) ? 'true' : 'false'; ?>;

function updateWorkTimer() {
    if (!isOnBreak) {
        const now = Math.floor(Date.now() / 1000);
        const elapsed = now - workTimerStart - breakTime;
        const hours = Math.floor(elapsed / 3600);
        const minutes = Math.floor((elapsed % 3600) / 60);
        const seconds = elapsed % 60;
        document.getElementById('work-timer').textContent = 
            String(hours).padStart(2, '0') + ':' + 
            String(minutes).padStart(2, '0') + ':' + 
            String(seconds).padStart(2, '0');
    }
}
setInterval(updateWorkTimer, 1000);
<?php endif; ?>

// Task Timer
<?php if ($active_task_timer): ?>
let taskTimerStart = <?php echo strtotime($active_task_timer['start_time']); ?>;

function updateTaskTimer() {
    const now = Math.floor(Date.now() / 1000);
    const elapsed = now - taskTimerStart;
    const hours = Math.floor(elapsed / 3600);
    const minutes = Math.floor((elapsed % 3600) / 60);
    const seconds = elapsed % 60;
    document.getElementById('task-timer').textContent = 
        String(hours).padStart(2, '0') + ':' + 
        String(minutes).padStart(2, '0') + ':' + 
        String(seconds).padStart(2, '0');
}
setInterval(updateTaskTimer, 1000);
<?php endif; ?>

// Weekly Chart - Wait for DOM and Chart.js to be ready
document.addEventListener('DOMContentLoaded', function() {
    const weeklyChartCanvas = document.getElementById('weeklyChart');
    if (!weeklyChartCanvas) {
        console.error('Weekly chart canvas not found');
        return;
    }
    
    const weeklyCtx = weeklyChartCanvas.getContext('2d');
    if (!weeklyCtx) {
        console.error('Could not get 2d context');
        return;
    }
    
    // Wait for Chart.js to be loaded
    if (typeof Chart === 'undefined') {
        console.error('Chart.js is not loaded');
        return;
    }
    
    const weeklyLabels = <?php echo json_encode(array_column($weekly_hours, 'day')); ?>;
    const weeklyData = <?php echo json_encode(array_column($weekly_hours, 'hours')); ?>;
    
    // Get today's day index (0 = Sunday, 6 = Saturday)
    const today = new Date().getDay();
    // Adjust for our week starting from 6 days ago (array index 0)
    const todayIndex = today === 0 ? 6 : today - 1; // Map Sunday (0) to index 6, Monday (1) to 0, etc.
    
    // Create backgroundColor array
    const backgroundColor = weeklyLabels.map((day, index) => {
        // Find if this day matches today (approximate match)
        const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        const currentDayName = dayNames[new Date().getDay()];
        return (day === currentDayName) ? '#1b3e98' : 'rgba(27, 62, 152, 0.3)';
    });
    
    try {
        new Chart(weeklyCtx, {
            type: 'bar',
            data: {
                labels: weeklyLabels,
                datasets: [{
                    label: 'Hours Worked',
                    data: weeklyData,
                    backgroundColor: backgroundColor,
                    borderColor: '#1b3e98',
                    borderWidth: 1,
                    borderRadius: 8,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        top: 10,
                        bottom: 10
                    }
                },
                plugins: {
                    legend: { 
                        display: false 
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y.toFixed(2) + 'h';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { 
                            stepSize: 1,
                            callback: function(value) {
                                return value + 'h';
                            }
                        },
                        grid: { 
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    x: {
                        grid: { 
                            display: false 
                        }
                    }
                }
            }
        });
    } catch (error) {
        console.error('Error creating weekly chart:', error);
    }
});

// Functions
function startDay() {
    if (confirm('Start your work day?')) {
        window.location.href = '<?php echo BASE_URL; ?>/pages/api/attendance.php?action=clock_in';
    }
}

function startBreak() {
    if (confirm('Start break?')) {
        window.location.href = '<?php echo BASE_URL; ?>/pages/api/attendance.php?action=break_start';
    }
}

function endBreak() {
    if (confirm('End break?')) {
        window.location.href = '<?php echo BASE_URL; ?>/pages/api/attendance.php?action=break_end';
    }
}

function endDay() {
    if (confirm('End your work day?')) {
        window.location.href = '<?php echo BASE_URL; ?>/pages/api/attendance.php?action=clock_out';
    }
}

function startTaskTimer() {
    const taskId = document.getElementById('task-select').value;
    if (!taskId) {
        alert('Please select a task');
        return;
    }
    window.location.href = '<?php echo BASE_URL; ?>/pages/api/timer.php?action=start&task_id=' + taskId;
}

function pauseTaskTimer() {
    const taskId = <?php echo $active_task_timer ? $active_task_timer['task_id'] : 'null'; ?>;
    if (taskId) {
        window.location.href = '<?php echo BASE_URL; ?>/pages/api/timer.php?action=pause&task_id=' + taskId;
    }
}

function stopTaskTimer() {
    const taskId = <?php echo $active_task_timer ? $active_task_timer['task_id'] : 'null'; ?>;
    if (taskId && confirm('Stop this task timer?')) {
        window.location.href = '<?php echo BASE_URL; ?>/pages/api/timer.php?action=stop&task_id=' + taskId;
    }
}

function startTaskFromKanban(taskId) {
    document.getElementById('task-select').value = taskId;
    startTaskTimer();
}

function openTaskModal(taskId) {
    window.location.href = 'task-details.php?id=' + taskId;
}

function toggleDarkMode() {
    document.documentElement.classList.toggle('dark');
    localStorage.setItem('darkMode', document.documentElement.classList.contains('dark'));
}

// Load dark mode preference
if (localStorage.getItem('darkMode') === 'true') {
    document.documentElement.classList.add('dark');
}
</script>

<?php include '../includes/footer.php'; ?>

