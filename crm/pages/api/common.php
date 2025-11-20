<?php
/**
 * Common API endpoints for AJAX operations
 */
require_once '../../includes/db.php';
requireLogin();

// Set CORS headers if needed
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'delete_expense':
            if (!isset($_POST['id'])) {
                echo json_encode(['success' => false, 'error' => 'ID is required']);
                exit();
            }
            
            $id = intval($_POST['id']);
            
            // Check permissions
            if (!isAdmin()) {
                $stmt = $pdo->prepare("SELECT user_id, status FROM expenses WHERE id = ?");
                $stmt->execute([$id]);
                $expense = $stmt->fetch();
                
                if (!$expense || $expense['user_id'] != $_SESSION['user_id'] || $expense['status'] != 'pending') {
                    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                    exit();
                }
            }
            
            // Get invoice file path before deleting
            $stmt = $pdo->prepare("SELECT invoice_file FROM expenses WHERE id = ?");
            $stmt->execute([$id]);
            $expense = $stmt->fetch();
            
            // Delete expense
            $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
            $stmt->execute([$id]);
            
            // Delete invoice file if exists
            if ($expense && $expense['invoice_file']) {
                $file_path = __DIR__ . '/../../assets/uploads/invoices/' . $expense['invoice_file'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Expense deleted successfully']);
            break;
            
        case 'delete_task':
            if (!isset($_POST['id'])) {
                echo json_encode(['success' => false, 'error' => 'ID is required']);
                exit();
            }
            
            $id = intval($_POST['id']);
            
            // Check if task exists
            $stmt = $pdo->prepare("SELECT assigned_to FROM tasks WHERE id = ?");
            $stmt->execute([$id]);
            $task = $stmt->fetch();
            
            if (!$task) {
                echo json_encode(['success' => false, 'error' => 'Task not found']);
                exit();
            }
            
            // Check permissions
            if (!isAdmin() && $task['assigned_to'] != $_SESSION['user_id']) {
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                exit();
            }
            
            // Check if timer is running
            $stmt = $pdo->prepare("SELECT id FROM task_timer WHERE task_id = ? AND end_time IS NULL");
            $stmt->execute([$id]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'error' => 'Cannot delete task while timer is running. Please stop the timer first.']);
                exit();
            }
            
            // Get task files before deleting
            $stmt = $pdo->prepare("SELECT file_path FROM task_files WHERE task_id = ?");
            $stmt->execute([$id]);
            $task_files = $stmt->fetchAll();
            
            // Delete task (CASCADE will handle task_timer, subtasks, task_files)
            $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
            $stmt->execute([$id]);
            
            // Delete task files from filesystem
            foreach ($task_files as $file) {
                if (isset($file['file_path'])) {
                    $file_path = __DIR__ . '/../../assets/uploads/tasks/' . $file['file_path'];
                    if (file_exists($file_path)) {
                        @unlink($file_path);
                    }
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Task deleted successfully']);
            break;
            
        case 'update_status':
            if (!isset($_POST['id']) || !isset($_POST['status']) || !isset($_POST['table'])) {
                echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
                exit();
            }
            
            $id = intval($_POST['id']);
            $status = $_POST['status'];
            $table = $_POST['table'];
            
            // Validate table name to prevent SQL injection
            $allowed_tables = ['expenses', 'tasks', 'leads'];
            if (!in_array($table, $allowed_tables)) {
                echo json_encode(['success' => false, 'error' => 'Invalid table']);
                exit();
            }
            
            // Check permissions
            if ($table === 'expenses' && !isAdmin()) {
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                exit();
            }
            
            $stmt = $pdo->prepare("UPDATE {$table} SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
            break;
            
        case 'update_priority':
            if (!isset($_POST['id']) || !isset($_POST['priority']) || !isset($_POST['table'])) {
                echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
                exit();
            }
            
            $id = intval($_POST['id']);
            $priority = $_POST['priority'];
            $table = $_POST['table'];
            
            // Validate
            $allowed_priorities = ['low', 'medium', 'high'];
            $allowed_tables = ['tasks', 'leads'];
            
            if (!in_array($priority, $allowed_priorities) || !in_array($table, $allowed_tables)) {
                echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
                exit();
            }
            
            // Check permissions
            if ($table === 'tasks' && !isAdmin()) {
                $stmt = $pdo->prepare("SELECT assigned_to FROM tasks WHERE id = ?");
                $stmt->execute([$id]);
                $task = $stmt->fetch();
                
                if (!$task || $task['assigned_to'] != $_SESSION['user_id']) {
                    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                    exit();
                }
            }
            
            $stmt = $pdo->prepare("UPDATE {$table} SET priority = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$priority, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Priority updated successfully']);
            break;
            
        case 'search':
            if (!isset($_GET['q']) || !isset($_GET['type'])) {
                echo json_encode(['success' => false, 'error' => 'Missing parameters']);
                exit();
            }
            
            $query = trim($_GET['q']);
            $type = $_GET['type'];
            
            if (strlen($query) < 2) {
                echo json_encode(['success' => true, 'results' => []]);
                exit();
            }
            
            $results = [];
            
            switch ($type) {
                case 'expenses':
                    if (isAdmin()) {
                        $stmt = $pdo->prepare("SELECT e.*, ec.category_name, u.name as user_name 
                                               FROM expenses e 
                                               INNER JOIN expense_categories ec ON e.category_id = ec.id 
                                               INNER JOIN users u ON e.user_id = u.id 
                                               WHERE e.description LIKE ? OR ec.category_name LIKE ?
                                               ORDER BY e.expense_date DESC 
                                               LIMIT 20");
                        $stmt->execute(["%{$query}%", "%{$query}%"]);
                    } else {
                        $stmt = $pdo->prepare("SELECT e.*, ec.category_name 
                                               FROM expenses e 
                                               INNER JOIN expense_categories ec ON e.category_id = ec.id 
                                               WHERE e.user_id = ? AND (e.description LIKE ? OR ec.category_name LIKE ?)
                                               ORDER BY e.expense_date DESC 
                                               LIMIT 20");
                        $stmt->execute([$_SESSION['user_id'], "%{$query}%", "%{$query}%"]);
                    }
                    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    break;
                    
                case 'tasks':
                    if (isAdmin()) {
                        $stmt = $pdo->prepare("SELECT t.*, u.name as assigned_name 
                                               FROM tasks t 
                                               INNER JOIN users u ON t.assigned_to = u.id 
                                               WHERE t.title LIKE ? OR t.description LIKE ?
                                               ORDER BY t.created_at DESC 
                                               LIMIT 20");
                        $stmt->execute(["%{$query}%", "%{$query}%"]);
                    } else {
                        $stmt = $pdo->prepare("SELECT t.*, u.name as assigned_name 
                                               FROM tasks t 
                                               INNER JOIN users u ON t.assigned_to = u.id 
                                               WHERE t.assigned_to = ? AND (t.title LIKE ? OR t.description LIKE ?)
                                               ORDER BY t.created_at DESC 
                                               LIMIT 20");
                        $stmt->execute([$_SESSION['user_id'], "%{$query}%", "%{$query}%"]);
                    }
                    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    break;
                    
                case 'leads':
                    if (!isAdmin()) {
                        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                        exit();
                    }
                    $stmt = $pdo->prepare("SELECT l.*, u.name as assigned_name 
                                           FROM leads l 
                                           LEFT JOIN users u ON l.assigned_to = u.id 
                                           WHERE l.name LIKE ? OR l.email LIKE ? OR l.phone LIKE ?
                                           ORDER BY l.created_at DESC 
                                           LIMIT 20");
                    $stmt->execute(["%{$query}%", "%{$query}%", "%{$query}%"]);
                    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    break;
            }
            
            echo json_encode(['success' => true, 'results' => $results]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}

