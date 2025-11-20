<?php
require_once '../includes/db.php';
require_once '../includes/config.php';
requireLogin();

$pageTitle = "Task Details";
$success = '';
$error = '';

$task_id = $_GET['id'] ?? 0;

// Get task details
$stmt = $pdo->prepare("SELECT t.*, u.name as assigned_name, creator.name as created_by_name 
                       FROM tasks t 
                       INNER JOIN users u ON t.assigned_to = u.id
                       INNER JOIN users creator ON t.created_by = creator.id
                       WHERE t.id = ?");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task) {
    header("Location: " . BASE_URL . "/pages/view-tasks.php");
    exit();
}

// Check permission (employees can only view their own tasks)
if (!isAdmin() && $task['assigned_to'] != $_SESSION['user_id']) {
    header("Location: " . BASE_URL . "/pages/view-tasks.php");
    exit();
}

// Handle priority update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_priority'])) {
    $new_priority = $_POST['priority'] ?? '';
    if (in_array($new_priority, ['low', 'medium', 'high'])) {
        try {
            $stmt = $pdo->prepare("UPDATE tasks SET priority = ?, updated_at = NOW() WHERE id = ? AND assigned_to = ?");
            $stmt->execute([$new_priority, $task_id, $_SESSION['user_id']]);
            $success = 'Priority updated successfully!';
            $task['priority'] = $new_priority;
        } catch (PDOException $e) {
            $error = 'Failed to update priority: ' . $e->getMessage();
        }
    }
}

// Handle status update (employee marks as completed)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_completed'])) {
    try {
        $stmt = $pdo->prepare("UPDATE tasks SET status = 'completed', updated_at = NOW() WHERE id = ? AND assigned_to = ?");
        $stmt->execute([$task_id, $_SESSION['user_id']]);
        $success = 'Task marked as completed!';
        $task['status'] = 'completed';
    } catch (PDOException $e) {
        $error = 'Failed to update status: ' . $e->getMessage();
    }
}

// Handle approve/reject (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_task']) && isAdmin()) {
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['approved', 'rejected'])) {
        try {
            $stmt = $pdo->prepare("UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$action, $task_id]);
            $success = 'Task ' . $action . ' successfully!';
            $task['status'] = $action;
        } catch (PDOException $e) {
            $error = 'Failed to update status: ' . $e->getMessage();
        }
    }
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file'])) {
    if (isset($_FILES['task_file']) && $_FILES['task_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['task_file'];
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        $max_size = 10 * 1024 * 1024; // 10MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $error = 'Invalid file type.';
        } elseif ($file['size'] > $max_size) {
            $error = 'File size exceeds 10MB limit.';
        } else {
            $upload_dir = TASK_FILES_DIR;
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $file_name = time() . '_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . '/' . $file_name;
            
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO task_files (task_id, file_name, file_path, uploaded_by) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$task_id, $file['name'], $file_name, $_SESSION['user_id']]);
                    $success = 'File uploaded successfully!';
                } catch (PDOException $e) {
                    $error = 'Failed to save file record: ' . $e->getMessage();
                    @unlink($file_path);
                }
            } else {
                $error = 'Failed to upload file.';
            }
        }
    } else {
        $error = 'Please select a file to upload.';
    }
}

// Handle task update (employee only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task']) && !isAdmin() && $task['assigned_to'] == $_SESSION['user_id']) {
    // Check if timer is not running
    $stmt = $pdo->prepare("SELECT id FROM task_timer WHERE task_id = ? AND user_id = ? AND end_time IS NULL");
    $stmt->execute([$task_id, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        $error = 'Cannot edit task while timer is running. Please pause or stop the timer first.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start_date = $_POST['start_date'] ?? null;
        $due_date = $_POST['due_date'] ?? null;
        
        if (empty($title)) {
            $error = 'Task title is required.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE tasks SET title = ?, description = ?, start_date = ?, due_date = ?, updated_at = NOW() WHERE id = ? AND assigned_to = ?");
                $stmt->execute([$title, $description ?: null, $start_date ?: null, $due_date ?: null, $task_id, $_SESSION['user_id']]);
                $success = 'Task updated successfully!';
                // Reload task data
                $stmt = $pdo->prepare("SELECT t.*, u.name as assigned_name, creator.name as created_by_name 
                                       FROM tasks t 
                                       INNER JOIN users u ON t.assigned_to = u.id
                                       INNER JOIN users creator ON t.created_by = creator.id
                                       WHERE t.id = ?");
                $stmt->execute([$task_id]);
                $task = $stmt->fetch();
            } catch (PDOException $e) {
                $error = 'Failed to update task: ' . $e->getMessage();
            }
        }
    }
}

// Handle add note
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_note'])) {
    $note = trim($_POST['note'] ?? '');
    if (!empty($note)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO task_notes (task_id, user_id, note) VALUES (?, ?, ?)");
            $stmt->execute([$task_id, $_SESSION['user_id'], $note]);
            $success = 'Note added successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to add note: ' . $e->getMessage();
        }
    } else {
        $error = 'Note cannot be empty.';
    }
}

// Handle add subtask
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subtask'])) {
    $subtask_title = trim($_POST['subtask_title'] ?? '');
    if (!empty($subtask_title)) {
        try {
            // Check if subtasks table exists, if not create it
            $pdo->exec("CREATE TABLE IF NOT EXISTS subtasks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                task_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                status ENUM('pending', 'completed') DEFAULT 'pending',
                created_by INT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_task_id (task_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            
            $stmt = $pdo->prepare("INSERT INTO subtasks (task_id, title, status, created_by) VALUES (?, ?, 'pending', ?)");
            $stmt->execute([$task_id, $subtask_title, $_SESSION['user_id']]);
            $success = 'Subtask added successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to add subtask: ' . $e->getMessage();
        }
    } else {
        $error = 'Subtask title is required.';
    }
}

// Handle subtask status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_subtask_status'])) {
    $subtask_id = intval($_POST['subtask_id'] ?? 0);
    $subtask_status = $_POST['subtask_status'] ?? '';
    if ($subtask_id > 0 && in_array($subtask_status, ['pending', 'completed'])) {
        try {
            $stmt = $pdo->prepare("UPDATE subtasks SET status = ?, updated_at = NOW() WHERE id = ? AND task_id = ?");
            $stmt->execute([$subtask_status, $subtask_id, $task_id]);
            $success = 'Subtask updated successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to update subtask: ' . $e->getMessage();
        }
    }
}

// Get subtasks
try {
    $stmt = $pdo->prepare("SELECT s.*, u.name as created_by_name FROM subtasks s 
                           LEFT JOIN users u ON s.created_by = u.id 
                           WHERE s.task_id = ? ORDER BY s.created_at ASC");
    $stmt->execute([$task_id]);
    $subtasks = $stmt->fetchAll();
} catch (PDOException $e) {
    // Table might not exist yet
    $subtasks = [];
}

// Get active timer (if any)
$stmt = $pdo->prepare("SELECT * FROM task_timer WHERE task_id = ? AND user_id = ? AND end_time IS NULL ORDER BY start_time DESC LIMIT 1");
$stmt->execute([$task_id, $_SESSION['user_id']]);
$active_timer = $stmt->fetch();

// Get total time spent - sum all completed timer sessions (only positive values)
// For employees, only count their own timers. For admin, count all timers for the task.
// Count timers that have end_time set (stopped/paused timers) with positive total_seconds
if (!isAdmin()) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE 
                               WHEN total_seconds IS NOT NULL AND total_seconds > 0 
                               THEN total_seconds 
                               ELSE 0 
                           END), 0) as total 
                           FROM task_timer 
                           WHERE task_id = ? AND user_id = ? AND end_time IS NOT NULL");
    $stmt->execute([$task_id, $_SESSION['user_id']]);
} else {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE 
                               WHEN total_seconds IS NOT NULL AND total_seconds > 0 
                               THEN total_seconds 
                               ELSE 0 
                           END), 0) as total 
                           FROM task_timer 
                           WHERE task_id = ? AND end_time IS NOT NULL");
    $stmt->execute([$task_id]);
}
$total_time = max(0, intval($stmt->fetchColumn()));

// Add current active timer time if running
if ($active_timer && !empty($active_timer['start_time'])) {
    // Get existing time from this timer session (from previous pauses)
    $existing_seconds = max(0, intval($active_timer['total_seconds'] ?? 0));
    
    // Calculate elapsed time using PHP - simple and reliable
    $start_time_str = $active_timer['start_time'];
    $start_timestamp = strtotime($start_time_str);
    $current_timestamp = time();
    
    // Calculate elapsed seconds
    if ($start_timestamp !== false && $start_timestamp > 0 && $start_timestamp <= $current_timestamp) {
        $elapsed_seconds = $current_timestamp - $start_timestamp;
    } else {
        $elapsed_seconds = 0;
    }
    
    // Ensure elapsed_seconds is not negative
    $elapsed_seconds = max(0, intval($elapsed_seconds));
    
    // Add to total: existing seconds (from pauses) + elapsed seconds (current running time)
    $total_time += ($existing_seconds + $elapsed_seconds);
}

// Ensure total_time is never negative
$total_time = max(0, $total_time);

// Get files
$stmt = $pdo->prepare("SELECT tf.*, u.name as uploaded_by_name FROM task_files tf INNER JOIN users u ON tf.uploaded_by = u.id WHERE tf.task_id = ? ORDER BY tf.uploaded_at DESC");
$stmt->execute([$task_id]);
$files = $stmt->fetchAll();

// Get notes
$stmt = $pdo->prepare("SELECT tn.*, u.name as user_name FROM task_notes tn INNER JOIN users u ON tn.user_id = u.id WHERE tn.task_id = ? ORDER BY tn.created_at DESC");
$stmt->execute([$task_id]);
$notes = $stmt->fetchAll();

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

<div>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <div class="flex justify-between items-start mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo escape($task['title']); ?></h2>
                <div class="mt-2 flex items-center space-x-4">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$task['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                    </span>
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $priority_colors[$task['priority']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                        <?php echo ucfirst($task['priority']); ?>
                    </span>
                </div>
            </div>
            <div class="flex space-x-2">
                <a href="../pages/view-tasks.php" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i> Back
                </a>
                <?php if (isAdmin() || $task['assigned_to'] == $_SESSION['user_id']): ?>
                <button onclick="deleteTask(<?php echo $task_id; ?>)" 
                        class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800">
                    <i class="fas fa-trash mr-2"></i> Delete Task
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($success): ?>
        <div class="bg-green-100 dark:bg-green-900 border border-green-400 dark:border-green-700 text-green-700 dark:text-green-300 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?php echo escape($success); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="bg-red-100 dark:bg-red-900 border border-red-400 dark:border-red-700 text-red-700 dark:text-red-300 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?php echo escape($error); ?></span>
        </div>
        <?php endif; ?>
        
        <!-- Task Information -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Task Details</h3>
                <dl class="space-y-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Assigned To</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo escape($task['assigned_name']); ?></dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Created By</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo escape($task['created_by_name']); ?></dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Start Date</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo $task['start_date'] ? formatDate($task['start_date']) : 'Not set'; ?></dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Due Date</dt>
                        <dd class="text-sm text-gray-900 dark:text-white">
                            <?php if ($task['due_date']): ?>
                                <?php 
                                $due_date = strtotime($task['due_date']);
                                $today = strtotime('today');
                                $is_overdue = $due_date < $today && !in_array($task['status'], ['completed', 'approved']);
                                ?>
                                <span class="<?php echo $is_overdue ? 'text-red-600 dark:text-red-400 font-semibold' : ''; ?>">
                                    <?php echo formatDate($task['due_date']); ?>
                                    <?php if ($is_overdue): ?>
                                    <span class="ml-2 text-xs">(Overdue)</span>
                                    <?php endif; ?>
                                </span>
                            <?php else: ?>
                                Not set
                            <?php endif; ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Time Spent</dt>
                        <dd class="text-sm font-bold text-gray-900 dark:text-white"><?php echo formatTime($total_time); ?></dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Priority</dt>
                        <dd class="text-sm text-gray-900 dark:text-white">
                            <?php if (!isAdmin() && $task['assigned_to'] == $_SESSION['user_id'] && !in_array($task['status'], ['completed', 'approved', 'rejected'])): ?>
                            <form method="POST" action="" class="inline-flex items-center space-x-2">
                                <select name="priority" onchange="this.form.submit()" class="text-sm rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white">
                                    <option value="low" <?php echo $task['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                    <option value="medium" <?php echo $task['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="high" <?php echo $task['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                                </select>
                                <input type="hidden" name="update_priority" value="1">
                            </form>
                            <?php else: ?>
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php 
                                echo $task['priority'] === 'low' ? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200' : 
                                    ($task['priority'] === 'medium' ? 'bg-orange-100 dark:bg-orange-900 text-orange-800 dark:text-orange-200' : 
                                    'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'); 
                            ?>">
                                <?php echo ucfirst($task['priority']); ?>
                            </span>
                            <?php endif; ?>
                        </dd>
                    </div>
                </dl>
            </div>
            <div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Description</h3>
                <p class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-700 p-4 rounded">
                    <?php echo $task['description'] ? nl2br(escape($task['description'])) : '<span class="text-gray-400">No description provided.</span>'; ?>
                </p>
            </div>
        </div>
        
        <!-- Timer Section (Employee only) -->
        <?php if (!isAdmin() && $task['assigned_to'] == $_SESSION['user_id']): ?>
        <div class="mb-6 bg-gray-50 dark:bg-gray-700 p-6 rounded-lg">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Time Tracker</h3>
            <div id="timer-section" class="flex items-center space-x-4">
                <?php if ($active_timer): ?>
                <div class="flex-1">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Timer started at: <?php echo date('h:i A', strtotime($active_timer['start_time'])); ?></p>
                    <?php 
                    // Calculate initial display time for active timer
                    $existing_secs = max(0, intval($active_timer['total_seconds'] ?? 0));
                    $start_ts = strtotime($active_timer['start_time']);
                    $current_ts = time();
                    $elapsed_secs = max(0, $current_ts - $start_ts);
                    $initial_total_secs = $existing_secs + $elapsed_secs;
                    $init_hours = floor($initial_total_secs / 3600);
                    $init_minutes = floor(($initial_total_secs % 3600) / 60);
                    $init_seconds = $initial_total_secs % 60;
                    $initial_display = sprintf('%02d:%02d:%02d', $init_hours, $init_minutes, $init_seconds);
                    ?>
                    <p id="timer-display" class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-2"><?php echo $initial_display; ?></p>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">Total: <?php echo formatTime($total_time); ?></p>
                </div>
                <div class="flex space-x-2">
                    <button id="pause-timer-btn" onclick="pauseTimer(<?php echo $task_id; ?>)" class="px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-md font-medium">
                        <i class="fas fa-pause mr-2"></i> Pause
                    </button>
                    <button id="stop-timer-btn" onclick="stopTimer(<?php echo $task_id; ?>)" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-md font-medium">
                        <i class="fas fa-stop mr-2"></i> Stop
                    </button>
                </div>
                <?php else: ?>
                <div class="flex-1">
                    <p class="text-sm text-gray-600 dark:text-gray-400">No active timer</p>
                    <p class="text-lg font-semibold text-gray-900 dark:text-white mt-2">Total: <?php echo formatTime($total_time); ?></p>
                </div>
                <?php if (!in_array($task['status'], ['completed', 'approved', 'rejected'])): ?>
                <button id="start-timer-btn" onclick="startTimer(<?php echo $task_id; ?>)" class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-md font-medium">
                    <i class="fas fa-play mr-2"></i> Start Timer
                </button>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Edit Task Section (Employee only, when timer is not running) -->
        <?php if (!isAdmin() && $task['assigned_to'] == $_SESSION['user_id'] && !$active_timer && !in_array($task['status'], ['completed', 'approved', 'rejected'])): ?>
        <div class="mb-6 bg-gray-50 dark:bg-gray-700 p-6 rounded-lg">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">Edit Task</h3>
                <button onclick="toggleEditForm()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md text-sm font-medium">
                    <i class="fas fa-edit mr-2"></i> Edit Task
                </button>
            </div>
            <div id="edit-task-form" class="hidden">
                <form method="POST" action="" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Task Title</label>
                        <input type="text" name="title" value="<?php echo escape($task['title']); ?>" required class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                        <textarea name="description" rows="4" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm"><?php echo escape($task['description']); ?></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Date</label>
                            <input type="date" name="start_date" value="<?php echo $task['start_date']; ?>" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Due Date</label>
                            <input type="date" name="due_date" value="<?php echo $task['due_date']; ?>" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                        </div>
                    </div>
                    <div class="flex space-x-2">
                        <button type="submit" name="update_task" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-md text-sm font-medium">
                            <i class="fas fa-save mr-2"></i> Save Changes
                        </button>
                        <button type="button" onclick="toggleEditForm()" class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white rounded-md text-sm font-medium">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Status Actions -->
        <div class="mb-6">
            <?php if (!isAdmin() && $task['assigned_to'] == $_SESSION['user_id'] && $task['status'] !== 'completed' && $task['status'] !== 'approved' && $task['status'] !== 'rejected'): ?>
            <form method="POST" action="" class="inline">
                <button type="submit" name="mark_completed" onclick="return confirm('Mark this task as completed?');" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                    <i class="fas fa-check mr-2"></i> Mark as Completed
                </button>
            </form>
            <?php endif; ?>
            
            <?php if (isAdmin() && $task['status'] === 'completed'): ?>
            <form method="POST" action="" class="inline space-x-2">
                <button type="submit" name="approve_task" value="approved" onclick="return confirm('Approve this task?');" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                    <i class="fas fa-check-circle mr-2"></i> Approve
                </button>
                <input type="hidden" name="action" value="approved">
            </form>
            <form method="POST" action="" class="inline">
                <button type="submit" name="approve_task" value="rejected" onclick="return confirm('Reject this task?');" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                    <i class="fas fa-times-circle mr-2"></i> Reject
                </button>
                <input type="hidden" name="action" value="rejected">
            </form>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Subtasks Section -->
    <?php if (!isAdmin() || $task['assigned_to'] == $_SESSION['user_id']): ?>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Subtasks</h3>
        <form method="POST" action="" class="mb-4">
            <div class="flex space-x-2">
                <input type="text" name="subtask_title" required placeholder="Add a subtask..." class="flex-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <button type="submit" name="add_subtask" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i> Add
                </button>
            </div>
        </form>
        <div class="space-y-2">
            <?php if (empty($subtasks)): ?>
            <p class="text-sm text-gray-500 dark:text-gray-400">No subtasks yet.</p>
            <?php else: ?>
            <?php foreach ($subtasks as $subtask): ?>
            <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                <div class="flex items-center space-x-3 flex-1">
                    <form method="POST" action="" class="inline">
                        <input type="hidden" name="subtask_id" value="<?php echo $subtask['id']; ?>">
                        <input type="hidden" name="subtask_status" value="<?php echo $subtask['status'] === 'completed' ? 'pending' : 'completed'; ?>">
                        <button type="submit" name="update_subtask_status" class="focus:outline-none">
                            <i class="fas fa-<?php echo $subtask['status'] === 'completed' ? 'check-square text-green-600' : 'square text-gray-400'; ?>"></i>
                        </button>
                    </form>
                    <span class="text-sm <?php echo $subtask['status'] === 'completed' ? 'line-through text-gray-500' : 'text-gray-900 dark:text-white'; ?>">
                        <?php echo escape($subtask['title']); ?>
                    </span>
                </div>
                <span class="text-xs text-gray-500 dark:text-gray-400">
                    <?php echo formatDate($subtask['created_at']); ?>
                </span>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Files Section -->
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Files</h3>
        <?php if (!isAdmin() || $task['assigned_to'] == $_SESSION['user_id']): ?>
        <form method="POST" action="" enctype="multipart/form-data" class="mb-4 bg-gray-50 dark:bg-gray-700 p-4 rounded">
            <div class="flex items-center space-x-4">
                <input type="file" name="task_file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="flex-1 text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 dark:file:bg-blue-900 file:text-blue-700 dark:file:text-blue-300 hover:file:bg-blue-100 dark:hover:file:bg-blue-800">
                <button type="submit" name="upload_file" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                    <i class="fas fa-upload mr-2"></i> Upload
                </button>
            </div>
        </form>
        <?php endif; ?>
        <div class="space-y-2">
            <?php if (empty($files)): ?>
            <p class="text-sm text-gray-500 dark:text-gray-400">No files uploaded yet.</p>
            <?php else: ?>
            <?php foreach ($files as $file): ?>
            <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded">
                <div>
                    <p class="text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($file['file_name']); ?></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Uploaded by <?php echo escape($file['uploaded_by_name']); ?> on <?php echo formatDate($file['uploaded_at']); ?>
                    </p>
                </div>
                <a href="<?php echo TASK_FILES_URL . '/' . escape($file['file_path']); ?>" target="_blank" class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300">
                    <i class="fas fa-download"></i> Download
                </a>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Notes Section -->
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Notes</h3>
        <form method="POST" action="" class="mb-4">
            <textarea name="note" rows="3" required class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 mb-2" placeholder="Add a note..."></textarea>
            <button type="submit" name="add_note" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i> Add Note
            </button>
        </form>
        <div class="space-y-4">
            <?php if (empty($notes)): ?>
            <p class="text-sm text-gray-500 dark:text-gray-400">No notes yet.</p>
            <?php else: ?>
            <?php foreach ($notes as $note): ?>
            <div class="border-l-4 border-blue-500 pl-4 py-2">
                <p class="text-sm text-gray-900 dark:text-white"><?php echo nl2br(escape($note['note'])); ?></p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    By <?php echo escape($note['user_name']); ?> on <?php echo formatDate($note['created_at']); ?>
                </p>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
let timerInterval = null;
let timerStartTime = null;
let existingSeconds = 0;

<?php if ($active_timer): ?>
// Initialize timer display with existing time from previous pauses
existingSeconds = <?php echo max(0, intval($active_timer['total_seconds'] ?? 0)); ?>;
timerStartTime = new Date('<?php echo $active_timer['start_time']; ?>').getTime();

// Update timer immediately on page load
updateTimerDisplay();
// Then update every second
timerInterval = setInterval(updateTimerDisplay, 1000);
<?php endif; ?>

function updateTimerDisplay() {
    if (!timerStartTime) return;
    
    const now = new Date().getTime();
    const elapsedSeconds = Math.max(0, Math.floor((now - timerStartTime) / 1000));
    
    // Add existing seconds from previous pauses (if timer was paused and resumed)
    const totalSeconds = existingSeconds + elapsedSeconds;
    
    // Calculate hours, minutes, seconds
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    
    // Format as HH:MM:SS
    const display = String(hours).padStart(2, '0') + ':' + 
                   String(minutes).padStart(2, '0') + ':' + 
                   String(seconds).padStart(2, '0');
    
    // Update the display element
    const timerDisplay = document.getElementById('timer-display');
    if (timerDisplay) {
        timerDisplay.textContent = display;
    }
}

function startTimer(taskId) {
    // Use absolute path based on BASE_URL
    const baseUrl = '<?php echo BASE_URL; ?>';
    const apiPath = baseUrl + '/pages/api/timer.php?action=start&task_id=' + taskId;
    
    console.log('Starting timer for task:', taskId);
    console.log('API Path:', apiPath);
    
    fetch(apiPath)
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                location.reload();
            } else {
                alert('Failed to start timer: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error details:', error);
            alert('Failed to start timer: ' + error.message + '. Please check console for details.');
        });
}

function pauseTimer(taskId) {
    if (!confirm('Pause the timer? You can resume it later.')) return;
    
    // Use absolute path based on BASE_URL
    const baseUrl = '<?php echo BASE_URL; ?>';
    const apiPath = baseUrl + '/pages/api/timer.php?action=pause&task_id=' + taskId;
    
    console.log('Pausing timer for task:', taskId);
    
    fetch(apiPath)
        .then(response => {
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                if (timerInterval) {
                    clearInterval(timerInterval);
                }
                // Notify other tabs/pages that timer was paused
                if (typeof(Storage) !== "undefined") {
                    localStorage.setItem('timer_paused_' + taskId, Date.now().toString());
                    localStorage.setItem('timer_paused_task_id', taskId.toString());
                    setTimeout(() => {
                        localStorage.removeItem('timer_paused_' + taskId);
                        localStorage.removeItem('timer_paused_task_id');
                    }, 1000);
                }
                location.reload();
            } else {
                alert('Failed to pause timer: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to pause timer: ' + error.message);
        });
}

function stopTimer(taskId) {
    if (!confirm('Stop the timer and save time?')) return;
    
    // Use absolute path based on BASE_URL
    const baseUrl = '<?php echo BASE_URL; ?>';
    const apiPath = baseUrl + '/pages/api/timer.php?action=stop&task_id=' + taskId;
    
    console.log('Stopping timer for task:', taskId);
    
    fetch(apiPath)
        .then(response => {
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                if (timerInterval) {
                    clearInterval(timerInterval);
                }
                // Notify other tabs/pages that timer was stopped
                if (typeof(Storage) !== "undefined") {
                    localStorage.setItem('timer_stopped_' + taskId, Date.now().toString());
                    localStorage.setItem('timer_stopped_task_id', taskId.toString());
                    setTimeout(() => {
                        localStorage.removeItem('timer_stopped_' + taskId);
                        localStorage.removeItem('timer_stopped_task_id');
                    }, 1000);
                }
                location.reload();
            } else {
                alert('Failed to stop timer: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to stop timer: ' + error.message);
        });
}

function toggleEditForm() {
    const form = document.getElementById('edit-task-form');
    if (form) {
        form.classList.toggle('hidden');
    }
}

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
                        window.location.href = '../pages/view-tasks.php';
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
                window.location.href = '../pages/view-tasks.php';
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

