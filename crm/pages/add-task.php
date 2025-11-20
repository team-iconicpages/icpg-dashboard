<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Add Task";
$success = '';
$error = '';

// Get employees for assignment (admin only)
$employees = [];
if (isAdmin()) {
    $stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'employee' ORDER BY name");
    $employees = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assigned_to = $_POST['assigned_to'] ?? '';
    $priority = $_POST['priority'] ?? 'medium';
    $start_date = $_POST['start_date'] ?? '';
    $due_date = $_POST['due_date'] ?? '';
    
    // For employees, assign to themselves
    if (!isAdmin()) {
        $assigned_to = $_SESSION['user_id'];
    }
    
    // Validation
    if (empty($title) || (isAdmin() && empty($assigned_to))) {
        $error = 'Title' . (isAdmin() ? ' and Assigned To' : '') . ' are required fields.';
    } elseif (!empty($start_date) && !empty($due_date) && strtotime($start_date) > strtotime($due_date)) {
        $error = 'Due date must be after start date.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO tasks (title, description, assigned_to, priority, start_date, due_date, created_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([
                $title,
                $description ?: null,
                $assigned_to,
                $priority,
                $start_date ?: null,
                $due_date ?: null,
                $_SESSION['user_id']
            ]);
            $success = 'Task created successfully!';
            $_POST = [];
        } catch (PDOException $e) {
            $error = 'Failed to create task: ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div>
    <div class="max-w-3xl mx-auto">
        <div class="glass-card rounded-2xl p-4 sm:p-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Create New Task</h2>
            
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
            
            <!-- UPDATED UI FORM -->
            <form method="POST" action="" class="space-y-8">

                <!-- Task Title -->
                <div class="space-y-2">
                    <label for="title" class="text-sm font-medium text-gray-200/80">Task Title <span class="text-red-500">*</span></label>
                    <input type="text" id="title" name="title" required
                        value="<?php echo isset($_POST['title']) ? escape($_POST['title']) : ''; ?>"
                        class="w-full bg-white/10 dark:bg-gray-700/40 backdrop-blur-lg border border-white/20 dark:border-gray-600/40 text-white rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:outline-none placeholder-gray-300 shadow-inner">
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <label for="description" class="text-sm font-medium text-gray-200/80">Description</label>
                    <textarea id="description" name="description" rows="4"
                        class="w-full bg-white/10 dark:bg-gray-700/40 backdrop-blur-lg border border-white/20 dark:border-gray-600/40 text-white rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:outline-none placeholder-gray-300 shadow-inner"><?php echo isset($_POST['description']) ? escape($_POST['description']) : ''; ?></textarea>
                </div>

                <!-- Assign & Priority -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <?php if (isAdmin()): ?>
                    <div class="space-y-2">
                        <label for="assigned_to" class="text-sm font-medium text-gray-200/80">Assign To <span class="text-red-500">*</span></label>
                        <select id="assigned_to" name="assigned_to" required
                            class="w-full bg-white/10 dark:bg-gray-700/40 backdrop-blur-lg border border-white/20 dark:border-gray-600/40 text-white rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-inner">
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $employee): ?>
                            <option value="<?php echo $employee['id']; ?>" 
                                <?php echo (isset($_POST['assigned_to']) && $_POST['assigned_to'] == $employee['id']) ? 'selected' : ''; ?>>
                                <?php echo escape($employee['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-gray-200/80">Assigned To</label>
                        <input type="text"
                            value="<?php echo escape($_SESSION['name']); ?>" disabled
                            class="w-full bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200 rounded-xl px-4 py-3 shadow-inner opacity-90 cursor-not-allowed">
                        <input type="hidden" name="assigned_to" value="<?php echo $_SESSION['user_id']; ?>">
                    </div>
                    <?php endif; ?>

                    <div class="space-y-2">
                        <label for="priority" class="text-sm font-medium text-gray-200/80">Priority</label>
                        <select id="priority" name="priority"
                            class="w-full bg-white/10 dark:bg-gray-700/40 backdrop-blur-lg border border-white/20 dark:border-gray-600/40 text-white rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-inner">
                            <option value="low" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'low') ? 'selected' : ''; ?>>Low</option>
                            <option value="medium" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'medium') ? 'selected' : 'selected'; ?>>Medium</option>
                            <option value="high" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'high') ? 'selected' : ''; ?>>High</option>
                        </select>
                    </div>
                </div>

                <!-- Dates -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label for="start_date" class="text-sm font-medium text-gray-200/80">Start Date</label>
                        <input type="date" id="start_date" name="start_date"
                            value="<?php echo isset($_POST['start_date']) ? escape($_POST['start_date']) : date('Y-m-d'); ?>"
                            class="w-full bg-white/10 dark:bg-gray-700/40 backdrop-blur-lg border border-white/20 dark:border-gray-600/40 text-white rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-inner">
                    </div>

                    <div class="space-y-2">
                        <label for="due_date" class="text-sm font-medium text-gray-200/80">Due Date</label>
                        <input type="date" id="due_date" name="due_date"
                            value="<?php echo isset($_POST['due_date']) ? escape($_POST['due_date']) : ''; ?>"
                            class="w-full bg-white/10 dark:bg-gray-700/40 backdrop-blur-lg border border-white/20 dark:border-gray-600/40 text-white rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-inner">
                    </div>
                </div>

                <!-- Buttons -->
                <div class="flex justify-end gap-4 pt-4">
                    <a href="../pages/view-tasks.php"
                        class="px-5 py-2.5 rounded-xl bg-white/10 dark:bg-gray-700/40 border border-white/20 dark:border-gray-600/40 text-gray-200 hover:bg-white/20 dark:hover:bg-gray-600 transition backdrop-blur-lg">
                        Cancel
                    </a>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/30 transition">
                        <i class="fas fa-save mr-2"></i> Create Task
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
