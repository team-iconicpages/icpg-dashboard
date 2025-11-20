<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "View Tasks";
$success = '';
$error = '';

// Handle priority update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_priority'])) {
    $task_id = intval($_POST['task_id'] ?? 0);
    $new_priority = $_POST['priority'] ?? '';
    
    if ($task_id > 0 && in_array($new_priority, ['low', 'medium', 'high'])) {
        try {
            if (isAdmin()) {
                // Admin can update any task
                $stmt = $pdo->prepare("UPDATE tasks SET priority = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$new_priority, $task_id]);
            } else {
                // Employee can only update their own tasks
                $stmt = $pdo->prepare("UPDATE tasks SET priority = ?, updated_at = NOW() WHERE id = ? AND assigned_to = ?");
                $stmt->execute([$new_priority, $task_id, $_SESSION['user_id']]);
            }
            $success = 'Priority updated successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to update priority: ' . $e->getMessage();
        }
    }
}

// Get filters
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';
$assigned_to = $_GET['assigned_to'] ?? '';

// Build query
$where = [];
$params = [];

if (!isAdmin()) {
    $where[] = "t.assigned_to = ?";
    $params[] = $_SESSION['user_id'];
} elseif (!empty($assigned_to)) {
    $where[] = "t.assigned_to = ?";
    $params[] = $assigned_to;
}

if (!empty($status)) {
    $where[] = "t.status = ?";
    $params[] = $status;
}

if (!empty($priority)) {
    $where[] = "t.priority = ?";
    $params[] = $priority;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get users for filter (admin only)
$users = [];
if (isAdmin()) {
    $stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'employee' ORDER BY name");
    $users = $stmt->fetchAll();
}

// Get tasks with total time (including active timers) - only positive values
// For employees, only show their own timers. For admin, show all timers.
$timer_join_condition = !isAdmin() ? " AND tt.user_id = ?" : "";
$sql = "SELECT t.*, 
               u.name as assigned_name,
               creator.name as created_by_name,
               COALESCE(SUM(CASE WHEN tt.end_time IS NOT NULL AND tt.total_seconds IS NOT NULL AND tt.total_seconds > 0 THEN tt.total_seconds ELSE 0 END), 0) as completed_seconds
        FROM tasks t 
        INNER JOIN users u ON t.assigned_to = u.id
        INNER JOIN users creator ON t.created_by = creator.id
        LEFT JOIN task_timer tt ON t.id = tt.task_id AND tt.end_time IS NOT NULL AND tt.total_seconds IS NOT NULL AND tt.total_seconds > 0$timer_join_condition
        $where_sql
        GROUP BY t.id
        ORDER BY t.created_at DESC";
$stmt = $pdo->prepare($sql);
// If employee, add user_id for timer join condition
if (!isAdmin()) {
    array_unshift($params, $_SESSION['user_id']);
}
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// Calculate total seconds for each task (completed + active) - ensure non-negative
foreach ($tasks as &$task) {
    $completed_seconds = max(0, intval($task['completed_seconds'] ?? 0));
    
    // Get active timer for this task
    $active_seconds = 0;
    if (!isAdmin()) {
        // For employees, only show their own active timers
        $stmt = $pdo->prepare("SELECT * FROM task_timer WHERE task_id = ? AND user_id = ? AND end_time IS NULL ORDER BY start_time DESC LIMIT 1");
        $stmt->execute([$task['id'], $_SESSION['user_id']]);
    } else {
        // For admin, show any active timer for this task (first one found)
        $stmt = $pdo->prepare("SELECT * FROM task_timer WHERE task_id = ? AND end_time IS NULL ORDER BY start_time DESC LIMIT 1");
        $stmt->execute([$task['id']]);
    }
    $active_timer = $stmt->fetch();
    
    if ($active_timer) {
        $start_time = strtotime($active_timer['start_time']);
        $current_time = time();
        
        if ($start_time > 0 && $start_time <= $current_time) {
            $elapsed_seconds = $current_time - $start_time;
            
            // Get any existing time from this timer session (from previous pauses)
            $existing_seconds = max(0, intval($active_timer['total_seconds'] ?? 0));
            
            if ($elapsed_seconds > 0) {
                $active_seconds = $existing_seconds + $elapsed_seconds;
            } else {
                $active_seconds = $existing_seconds;
            }
        } else {
            // If start_time is invalid, just add existing seconds if any
            $active_seconds = max(0, intval($active_timer['total_seconds'] ?? 0));
        }
    }
    
    // Total seconds = completed + active
    $task['total_seconds'] = max(0, $completed_seconds + $active_seconds);
}
unset($task);

// Status colors
$status_colors = [
    'pending' => 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200',
    'in_progress' => 'bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200',
    'completed' => 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200',
    'approved' => 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200',
    'rejected' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'
];

// Priority colors
$priority_colors = [
    'low' => 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200',
    'medium' => 'bg-orange-100 dark:bg-orange-900 text-orange-800 dark:text-orange-200',
    'high' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'
];

// Helper function to format time
function formatTime($seconds) {
    $seconds = max(0, intval($seconds)); // Ensure non-negative
    if ($seconds < 60) return $seconds . 's';
    if ($seconds < 3600) return floor($seconds / 60) . 'm';
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    return $hours . 'h ' . $minutes . 'm';
}

include '../includes/header.php';
?>

<style>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* iOS-style card animations */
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

.task-card {
    animation: slideInUp 0.3s ease-out;
    animation-fill-mode: both;
}

.task-card:nth-child(1) { animation-delay: 0.05s; }
.task-card:nth-child(2) { animation-delay: 0.1s; }
.task-card:nth-child(3) { animation-delay: 0.15s; }
.task-card:nth-child(4) { animation-delay: 0.2s; }
.task-card:nth-child(5) { animation-delay: 0.25s; }

/* Swipe container */
.swipe-container {
    position: relative;
    overflow: hidden;
    touch-action: pan-y;
}

.swipe-content {
    position: relative;
    z-index: 1;
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    will-change: transform;
}

.swipe-actions {
    position: absolute;
    right: 0;
    top: 0;
    bottom: 0;
    display: flex;
    align-items: center;
    padding-right: 1rem;
    z-index: 0;
}

.swipe-delete {
    background: linear-gradient(to left, #ef4444, #dc2626);
    color: white;
    padding: 0 1.5rem;
    height: 100%;
    display: flex;
    align-items: center;
    font-weight: 600;
    font-size: 0.875rem;
}

.swipe-delete i {
    margin-right: 0.5rem;
}

/* Collapsible details */
.card-details {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease-out, opacity 0.3s ease-out;
    opacity: 0;
}

.card-details.expanded {
    max-height: 500px;
    opacity: 1;
}

/* Kanban-style priority pills */
.priority-pill {
    display: inline-flex;
    align-items: center;
    padding: 0.375rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    transition: all 0.2s ease;
}

.priority-pill:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
}

.priority-low {
    background: linear-gradient(135deg, #e5e7eb, #d1d5db);
    color: #374151;
    border: 1px solid #d1d5db;
}

.dark .priority-low {
    background: linear-gradient(135deg, #374151, #4b5563);
    color: #e5e7eb;
    border: 1px solid #4b5563;
}

.priority-medium {
    background: linear-gradient(135deg, #fed7aa, #fdba74);
    color: #9a3412;
    border: 1px solid #fdba74;
}

.dark .priority-medium {
    background: linear-gradient(135deg, #7c2d12, #9a3412);
    color: #fed7aa;
    border: 1px solid #9a3412;
}

.priority-high {
    background: linear-gradient(135deg, #fca5a5, #ef4444);
    color: #7f1d1d;
    border: 1px solid #ef4444;
}

.dark .priority-high {
    background: linear-gradient(135deg, #7f1d1d, #991b1b);
    color: #fca5a5;
    border: 1px solid #991b1b;
}

/* iOS-style floating effect */
.task-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
}

.dark .task-card:hover {
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.3);
}

/* Touch feedback */
.task-card:active {
    transform: scale(0.98);
}
</style>

<div class="space-y-4">
    <?php if ($success): ?>
    <div class="glass-card rounded-xl p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800">
        <div class="flex items-center">
            <i class="fas fa-check-circle text-green-600 dark:text-green-400 mr-3"></i>
            <span class="text-sm sm:text-base text-green-700 dark:text-green-300"><?php echo escape($success); ?></span>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="glass-card rounded-xl p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800">
        <div class="flex items-center">
            <i class="fas fa-exclamation-circle text-red-600 dark:text-red-400 mr-3"></i>
            <span class="text-sm sm:text-base text-red-700 dark:text-red-300"><?php echo escape($error); ?></span>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Header Card -->
    <div class="bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 dark:from-blue-800 dark:via-blue-900 dark:to-indigo-900 shadow-2xl rounded-3xl p-8 md:p-10 relative overflow-hidden mb-6">
        <div class="absolute inset-0 bg-gradient-to-r from-white/10 to-transparent"></div>
        <div class="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full -mr-32 -mt-32"></div>
        <div class="absolute bottom-0 left-0 w-48 h-48 bg-white/5 rounded-full -ml-24 -mb-24"></div>
        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="flex items-center gap-4">
                <div class="bg-white/20 backdrop-blur-sm p-4 rounded-2xl">
                    <i class="fas fa-tasks text-white text-3xl"></i>
                </div>
                <div>
                    <h2 class="text-3xl md:text-4xl font-bold text-white mb-2 drop-shadow-lg">My Tasks</h2>
                    <p class="text-blue-100 text-sm md:text-base"><?php echo count($tasks); ?> task<?php echo count($tasks) != 1 ? 's' : ''; ?> total</p>
                </div>
            </div>
            <a href="../pages/add-task.php" class="bg-white hover:bg-gray-50 text-blue-600 px-6 py-3.5 rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                <i class="fas fa-plus-circle text-lg"></i>
                <span>Create Task</span>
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
                    <span>Filter Tasks</span>
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Refine your search to find specific tasks</p>
            </div>
            <form method="GET" action="" class="space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-flag mr-1"></i> Status
                        </label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="in_progress" <?php echo $status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-fire mr-1"></i> Priority
                        </label>
                        <select name="priority">
                            <option value="">All Priorities</option>
                            <option value="low" <?php echo $priority === 'low' ? 'selected' : ''; ?>>Low</option>
                            <option value="medium" <?php echo $priority === 'medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="high" <?php echo $priority === 'high' ? 'selected' : ''; ?>>High</option>
                        </select>
                    </div>
                    <?php if (isAdmin()): ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-user mr-1"></i> Assigned To
                        </label>
                        <select name="assigned_to">
                            <option value="">All Employees</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo $assigned_to == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo escape($user['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="flex flex-wrap gap-4 pt-6 border-t-2 border-gray-200 dark:border-gray-700">
                    <button type="submit" class="px-8 py-3.5 bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 hover:from-blue-700 hover:via-blue-800 hover:to-indigo-800 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-filter text-base"></i>
                        <span>Apply Filters</span>
                    </button>
                    <a href="../pages/view-tasks.php" class="px-8 py-3.5 bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-redo text-base"></i>
                        <span>Clear Filters</span>
                    </a>
                    <?php if (!empty($status) || !empty($priority) || !empty($assigned_to)): ?>
                    <div class="ml-auto flex items-center gap-2 px-4 py-2 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
                        <i class="fas fa-info-circle text-blue-600 dark:text-blue-400"></i>
                        <span class="text-sm font-semibold text-blue-700 dark:text-blue-300">Filters Active</span>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Mobile App Style Tasks Cards -->
        <div class="space-y-3">
            <?php if (empty($tasks)): ?>
            <div class="text-center py-12">
                <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                    <i class="fas fa-tasks text-3xl text-gray-400"></i>
                </div>
                <p class="text-gray-500 dark:text-gray-400 text-base">No tasks found.</p>
                <a href="../pages/add-task.php" class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-xl text-sm font-medium">
                    <i class="fas fa-plus-circle mr-2"></i> Create Your First Task
                </a>
            </div>
            <?php else: ?>
            <?php foreach ($tasks as $index => $task): ?>
            <!-- Swipe Container -->
            <div class="swipe-container task-card glass-card rounded-2xl overflow-hidden transition-all duration-300 touch-manipulation" data-task-id="<?php echo $task['id']; ?>" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                <!-- Swipe Actions (Delete) -->
                <?php if (isAdmin() || $task['assigned_to'] == $_SESSION['user_id']): ?>
                <div class="swipe-actions">
                    <button onclick="deleteTask(<?php echo $task['id']; ?>)" class="swipe-delete touch-manipulation">
                        <i class="fas fa-trash"></i>
                        Delete
                    </button>
                </div>
                <?php endif; ?>
                
                <!-- Swipe Content -->
                <div class="swipe-content bg-white dark:bg-gray-800">
                    <div class="p-4 sm:p-5">
                        <!-- Task Header -->
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div class="flex-1 min-w-0" onclick="toggleCardDetails(<?php echo $task['id']; ?>)">
                                <div class="flex items-center gap-2 mb-2">
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center flex-shrink-0 shadow-lg">
                                        <i class="fas fa-tasks text-white text-sm"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white leading-tight">
                                            <?php echo escape($task['title']); ?>
                                        </h3>
                                    </div>
                                    <button class="ml-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors" onclick="event.stopPropagation(); toggleCardDetails(<?php echo $task['id']; ?>);">
                                        <i class="fas fa-chevron-down text-sm transform transition-transform duration-300" id="chevron-<?php echo $task['id']; ?>"></i>
                                    </button>
                                </div>
                                <?php if ($task['description']): ?>
                                <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 ml-12" id="desc-<?php echo $task['id']; ?>">
                                    <?php echo escape($task['description']); ?>
                                </p>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Kanban-style Priority Pill -->
                            <div class="flex-shrink-0" onclick="event.stopPropagation();">
                                <?php if (!in_array($task['status'], ['completed', 'approved', 'rejected']) && (isAdmin() || $task['assigned_to'] == $_SESSION['user_id'])): ?>
                                <form method="POST" action="" class="inline" onchange="event.stopPropagation(); this.submit();">
                                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                    <input type="hidden" name="update_priority" value="1">
                                    <select name="priority" class="priority-pill priority-<?php echo $task['priority']; ?> text-xs font-bold cursor-pointer appearance-none focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="low" <?php echo $task['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                        <option value="medium" <?php echo $task['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                        <option value="high" <?php echo $task['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                                    </select>
                                </form>
                                <?php else: ?>
                                <span class="priority-pill priority-<?php echo $task['priority']; ?> text-xs font-bold">
                                    <?php echo ucfirst($task['priority']); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Task Meta Info (Always Visible) -->
                        <div class="flex flex-wrap items-center gap-2 sm:gap-3 mb-3 ml-12">
                            <!-- Status Badge -->
                            <span class="px-3 py-1.5 text-xs font-bold rounded-lg shadow-sm <?php echo $status_colors[$task['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                                <i class="fas fa-circle text-[6px] mr-1.5"></i>
                                <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                            </span>
                            
                            <!-- Assigned To (Admin only) -->
                            <?php if (isAdmin()): ?>
                            <div class="flex items-center px-3 py-1.5 bg-gray-100 dark:bg-gray-700 rounded-lg text-xs text-gray-700 dark:text-gray-300">
                                <i class="fas fa-user mr-1.5"></i>
                                <span class="truncate max-w-[100px]"><?php echo escape($task['assigned_name']); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Time Spent -->
                            <div class="flex items-center px-3 py-1.5 bg-gray-100 dark:bg-gray-700 rounded-lg text-xs text-gray-700 dark:text-gray-300">
                                <i class="fas fa-clock mr-1.5"></i>
                                <span><?php echo formatTime($task['total_seconds']); ?></span>
                            </div>
                        </div>
                        
                        <!-- Collapsible Details -->
                        <div class="card-details ml-12" id="details-<?php echo $task['id']; ?>">
                            <div class="pt-3 space-y-3 border-t border-gray-200/50 dark:border-gray-700/50">
                                <?php if ($task['description']): ?>
                                <div>
                                    <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Description</h4>
                                    <p class="text-sm text-gray-700 dark:text-gray-300"><?php echo escape($task['description']); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <div class="grid grid-cols-2 gap-3">
                                    <?php if ($task['start_date']): ?>
                                    <div>
                                        <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Start Date</h4>
                                        <p class="text-sm text-gray-700 dark:text-gray-300"><?php echo formatDate($task['start_date']); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($task['created_by_name']): ?>
                                    <div>
                                        <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Created By</h4>
                                        <p class="text-sm text-gray-700 dark:text-gray-300"><?php echo escape($task['created_by_name']); ?></p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Due Date & Actions -->
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pt-3 border-t border-gray-200/50 dark:border-gray-700/50 ml-12">
                            <div class="flex items-center">
                                <?php if ($task['due_date']): ?>
                                    <?php 
                                    $due_date = strtotime($task['due_date']);
                                    $today = strtotime('today');
                                    $is_overdue = $due_date < $today && !in_array($task['status'], ['completed', 'approved']);
                                    ?>
                                    <div class="flex items-center px-3 py-1.5 rounded-lg text-xs <?php echo $is_overdue ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 font-semibold' : 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400'; ?>">
                                        <i class="fas fa-calendar-alt mr-1.5"></i>
                                        <span><?php echo formatDate($task['due_date']); ?></span>
                                        <?php if ($is_overdue): ?>
                                        <i class="fas fa-exclamation-triangle ml-1.5"></i>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="px-3 py-1.5 bg-gray-100 dark:bg-gray-700 rounded-lg text-xs text-gray-500 dark:text-gray-400">
                                        <i class="fas fa-calendar-alt mr-1.5"></i>
                                        No due date
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="flex items-center gap-2" onclick="event.stopPropagation();">
                                <a href="../pages/task-details.php?id=<?php echo $task['id']; ?>" 
                                   class="w-11 h-11 rounded-xl bg-blue-100 dark:bg-blue-900/50 flex items-center justify-center text-blue-600 dark:text-blue-400 hover:bg-blue-200 dark:hover:bg-blue-800 active:scale-95 transition-all shadow-sm touch-manipulation">
                                    <i class="fas fa-eye text-sm"></i>
                                </a>
                                <?php if (isAdmin() || $task['assigned_to'] == $_SESSION['user_id']): ?>
                                <button onclick="event.stopPropagation(); deleteTask(<?php echo $task['id']; ?>);" 
                                        class="w-11 h-11 rounded-xl bg-red-100 dark:bg-red-900/50 flex items-center justify-center text-red-600 dark:text-red-400 hover:bg-red-200 dark:hover:bg-red-800 active:scale-95 transition-all shadow-sm touch-manipulation">
                                    <i class="fas fa-trash text-sm"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Floating Action Button (FAB) - iOS Style -->
<a href="../pages/add-task.php" class="fixed bottom-24 right-4 sm:bottom-6 sm:right-6 z-50 w-14 h-14 rounded-full bg-gradient-to-br from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white flex items-center justify-center font-medium shadow-2xl hover:shadow-3xl active:scale-95 transition-all touch-manipulation group">
    <i class="fas fa-plus text-xl group-hover:rotate-90 transition-transform duration-300"></i>
    <span class="absolute -top-12 right-0 bg-gray-900 dark:bg-gray-800 text-white text-xs px-3 py-1.5 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none whitespace-nowrap shadow-lg">
        Create Task
    </span>
</a>

<script>
function toggleFilters() {
    const filtersPanel = document.getElementById('filtersPanel');
    filtersPanel.classList.toggle('hidden');
}

function toggleCardDetails(taskId) {
    const details = document.getElementById('details-' + taskId);
    const chevron = document.getElementById('chevron-' + taskId);
    const desc = document.getElementById('desc-' + taskId);
    
    if (details && chevron) {
        details.classList.toggle('expanded');
        chevron.classList.toggle('rotate-180');
        
        // Hide description preview when expanded
        if (desc && details.classList.contains('expanded')) {
            desc.classList.add('hidden');
        } else if (desc) {
            desc.classList.remove('hidden');
        }
    }
}

// Swipe-to-delete functionality
let swipeStartX = 0;
let swipeCurrentX = 0;
let swipeThreshold = 100;
let currentSwipeElement = null;
let isSwiping = false;

document.addEventListener('touchstart', function(e) {
    const swipeContainer = e.target.closest('.swipe-container');
    if (!swipeContainer) return;
    
    const swipeActions = swipeContainer.querySelector('.swipe-actions');
    if (!swipeActions || swipeActions.children.length === 0) return;
    
    // Don't start swipe if clicking on buttons or links
    if (e.target.closest('button') || e.target.closest('a') || e.target.closest('select')) return;
    
    const touch = e.touches[0];
    swipeStartX = touch.clientX;
    currentSwipeElement = swipeContainer;
    isSwiping = false;
}, { passive: true });

document.addEventListener('touchmove', function(e) {
    if (!currentSwipeElement) return;
    
    const touch = e.touches[0];
    swipeCurrentX = touch.clientX;
    const deltaX = swipeCurrentX - swipeStartX;
    
    if (Math.abs(deltaX) > 10) {
        isSwiping = true;
        e.preventDefault();
        
        if (deltaX < 0) {
            // Swiping left (reveal delete)
            const swipeContent = currentSwipeElement.querySelector('.swipe-content');
            const translateX = Math.max(deltaX, -swipeThreshold);
            swipeContent.style.transform = `translateX(${translateX}px)`;
        }
    }
}, { passive: false });

document.addEventListener('touchend', function(e) {
    if (!currentSwipeElement || !isSwiping) {
        currentSwipeElement = null;
        return;
    }
    
    const swipeContent = currentSwipeElement.querySelector('.swipe-content');
    const deltaX = swipeCurrentX - swipeStartX;
    
    if (deltaX < -swipeThreshold / 2) {
        // Swipe left enough - reveal delete
        swipeContent.style.transform = `translateX(-${swipeThreshold}px)`;
    } else {
        // Not enough - snap back
        swipeContent.style.transform = 'translateX(0)';
    }
    
    currentSwipeElement = null;
    isSwiping = false;
}, { passive: true });

// Reset swipe on click outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.swipe-container')) {
        document.querySelectorAll('.swipe-content').forEach(content => {
            content.style.transform = 'translateX(0)';
        });
    }
});

// Reset swipe on scroll
let scrollTimeout;
window.addEventListener('scroll', function() {
    document.querySelectorAll('.swipe-content').forEach(content => {
        content.style.transform = 'translateX(0)';
    });
    
    clearTimeout(scrollTimeout);
    scrollTimeout = setTimeout(function() {
        currentSwipeElement = null;
    }, 100);
}, { passive: true });

function deleteTask(taskId) {
    if (!confirm('Are you sure you want to delete this task? This action cannot be undone and will delete all related timers, subtasks, and files.')) {
        return;
    }
    
    // Use relative path
    const apiPath = 'api/common.php';
    
    // Use jQuery AJAX (more reliable)
    if (typeof $ !== 'undefined') {
        $.ajax({
            url: apiPath,
            type: 'POST',
            data: {
                action: 'delete_task',
                id: taskId
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    if (typeof AjaxHelper !== 'undefined' && typeof AjaxHelper.showAlert === 'function') {
                        AjaxHelper.showAlert(response.message || 'Task deleted successfully!', 'success');
                    } else {
                        alert(response.message || 'Task deleted successfully!');
                    }
                    setTimeout(function() {
                        window.location.href = 'view-tasks.php';
                    }, 1000);
                } else {
                    alert('Failed to delete task: ' + (response.error || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                console.error('Response:', xhr.responseText);
                const errorMsg = xhr.responseJSON?.error || xhr.responseText || error || 'Network error';
                alert('Failed to delete task: ' + errorMsg);
            }
        });
    } else {
        // Fallback to fetch
        const formData = new URLSearchParams();
        formData.append('action', 'delete_task');
        formData.append('id', taskId);
        
        fetch(apiPath, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: formData.toString(),
            credentials: 'same-origin'
        })
        .then(response => {
            if (!response.ok) {
                return response.text().then(text => {
                    throw new Error('HTTP ' + response.status + ': ' + text);
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                alert(data.message || 'Task deleted successfully!');
                window.location.href = 'view-tasks.php';
            } else {
                alert('Failed to delete task: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            console.error('API Path:', apiPath);
            alert('Failed to delete task: ' + error.message);
        });
    }
}
</script>

<?php include '../includes/footer.php'; ?>

