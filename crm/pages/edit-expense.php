<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Edit Expense";
$success = '';
$error = '';

$expense_id = $_GET['id'] ?? 0;

// Get expense
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ?");
$stmt->execute([$expense_id]);
$expense = $stmt->fetch();

if (!$expense) {
    header("Location: /CRM/pages/view-expenses.php");
    exit();
}

// Check permission: Employee can only edit their own expenses, Admin can edit any
if (!isAdmin() && $expense['user_id'] != $_SESSION['user_id']) {
    header("Location: /CRM/pages/view-expenses.php");
    exit();
}

// Get categories
$stmt = $pdo->query("SELECT id, category_name FROM expense_categories WHERE status = 1 ORDER BY category_name");
$categories = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = $_POST['category_id'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $description = $_POST['description'] ?? '';
    $expense_date = $_POST['expense_date'] ?? '';
    $invoice_file = $expense['invoice_file']; // Keep existing file
    
    // Validation
    if (empty($category_id) || empty($amount) || empty($expense_date)) {
        $error = 'Please fill in all required fields.';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = 'Amount must be a positive number.';
    } else {
        // Handle file upload if new file is provided
        if (isset($_FILES['invoice_file']) && $_FILES['invoice_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['invoice_file'];
            $allowed_types = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($file['type'], $allowed_types)) {
                $error = 'Invalid file type. Only PDF, JPG, and PNG files are allowed.';
            } elseif ($file['size'] > $max_size) {
                $error = 'File size exceeds 5MB limit.';
            } else {
                $upload_dir = defined('UPLOAD_DIR') ? UPLOAD_DIR . '/' : '../assets/uploads/invoices/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                // Delete old file if exists
                if ($invoice_file && file_exists($upload_dir . $invoice_file)) {
                    unlink($upload_dir . $invoice_file);
                }
                
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $file_name = time() . '_' . uniqid() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($file['tmp_name'], $file_path)) {
                    $invoice_file = $file_name;
                } else {
                    $error = 'Failed to upload file.';
                }
            }
        }
        
        // Admin can change status
        $status = isAdmin() ? ($_POST['status'] ?? $expense['status']) : $expense['status'];
        
        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("UPDATE expenses SET category_id = ?, amount = ?, description = ?, expense_date = ?, invoice_file = ?, status = ? WHERE id = ?");
                $stmt->execute([
                    $category_id,
                    $amount,
                    $description,
                    $expense_date,
                    $invoice_file,
                    $status,
                    $expense_id
                ]);
                $success = 'Expense updated successfully!';
                // Refresh expense data
                $stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ?");
                $stmt->execute([$expense_id]);
                $expense = $stmt->fetch();
            } catch (PDOException $e) {
                $error = 'Failed to update expense: ' . $e->getMessage();
            }
        }
    }
}

include '../includes/header.php';
?>

<div>
    <div class="max-w-3xl mx-auto">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Edit Expense</h2>
            
            <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo escape($success); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo escape($error); ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
                <div>
                    <label for="category_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Category <span class="text-red-500">*</span></label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php echo $expense['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                            <?php echo escape($category['category_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Amount (₹) <span class="text-red-500">*</span></label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0.01" required value="<?php echo escape($expense['amount']); ?>">
                </div>
                
                <div>
                    <label for="expense_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Expense Date <span class="text-red-500">*</span></label>
                    <input type="date" id="expense_date" name="expense_date" required value="<?php echo escape($expense['expense_date']); ?>">
                </div>
                
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                    <textarea id="description" name="description" rows="4"><?php echo escape($expense['description']); ?></textarea>
                </div>
                
                <?php if (isAdmin()): ?>
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                    <select id="status" name="status">
                        <option value="pending" <?php echo $expense['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $expense['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $expense['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <?php endif; ?>
                
                <div>
                    <label for="invoice_file" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Invoice File (PDF, JPG, PNG - Max 5MB)</label>
                    <?php if ($expense['invoice_file']): ?>
                    <div class="mb-2">
                        <a href="<?php echo defined('UPLOAD_URL') ? upload_url($expense['invoice_file']) : '/CRM/assets/uploads/invoices/' . escape($expense['invoice_file']); ?>" target="_blank" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300">
                            <i class="fas fa-file-pdf mr-1"></i> Current File
                        </a>
                    </div>
                    <?php endif; ?>
                    <input type="file" id="invoice_file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 dark:file:bg-blue-900 file:text-blue-700 dark:file:text-blue-300 hover:file:bg-blue-100 dark:hover:file:bg-blue-800">
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Leave empty to keep current file</p>
                </div>
                
                <div class="flex justify-end space-x-4">
                    <a href="../pages/view-expenses.php" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i> Update Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
