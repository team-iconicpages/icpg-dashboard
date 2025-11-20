<?php
require_once '../includes/db.php';
requireAdmin();

$pageTitle = "Expense Categories";
$success = '';
$error = '';

// Handle add/edit category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = trim($_POST['category_name'] ?? '');
    $category_id = $_POST['category_id'] ?? 0;
    
    if (empty($category_name)) {
        $error = 'Category name is required.';
    } else {
        try {
            if ($category_id) {
                // Update existing category
                $stmt = $pdo->prepare("UPDATE expense_categories SET category_name = ? WHERE id = ?");
                $stmt->execute([$category_name, $category_id]);
                $success = 'Category updated successfully!';
            } else {
                // Add new category
                $stmt = $pdo->prepare("INSERT INTO expense_categories (category_name) VALUES (?)");
                $stmt->execute([$category_name]);
                $success = 'Category added successfully!';
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = 'Category name already exists.';
            } else {
                $error = 'Failed to save category: ' . $e->getMessage();
            }
        }
    }
}

// Handle delete category
if (isset($_GET['delete'])) {
    $category_id = $_GET['delete'];
    try {
        // Check if category is used
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE category_id = ?");
        $stmt->execute([$category_id]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            $error = 'Cannot delete category that is in use.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM expense_categories WHERE id = ?");
            $stmt->execute([$category_id]);
            $success = 'Category deleted successfully!';
        }
    } catch (PDOException $e) {
        $error = 'Failed to delete category: ' . $e->getMessage();
    }
}

// Handle toggle status
if (isset($_GET['toggle_status'])) {
    $category_id = $_GET['toggle_status'];
    $stmt = $pdo->prepare("UPDATE expense_categories SET status = 1 - status WHERE id = ?");
    $stmt->execute([$category_id]);
    header("Location: /CRM/pages/expense-categories.php");
    exit();
}

// Get category to edit
$edit_category = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM expense_categories WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_category = $stmt->fetch();
}

// Get all categories
$stmt = $pdo->query("SELECT * FROM expense_categories ORDER BY category_name");
$categories = $stmt->fetchAll();

include '../includes/header.php';
?>

<div>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Expense Categories</h2>
        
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
        
        <!-- Add/Edit Form -->
        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">
                <?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?>
            </h3>
            <form method="POST" action="" class="flex gap-4">
                <?php if ($edit_category): ?>
                <input type="hidden" name="category_id" value="<?php echo $edit_category['id']; ?>">
                <?php endif; ?>
                <input type="text" name="category_name" required value="<?php echo $edit_category ? escape($edit_category['category_name']) : ''; ?>" placeholder="Category Name" class="flex-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    <i class="fas fa-save mr-2"></i> <?php echo $edit_category ? 'Update' : 'Add'; ?>
                </button>
                <?php if ($edit_category): ?>
                <a href="../pages/expense-categories.php" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Cancel
                </a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Categories Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Category Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Created At</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($categories as $category): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white"><?php echo $category['id']; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($category['category_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $category['status'] ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'; ?>">
                                <?php echo $category['status'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400"><?php echo formatDate($category['created_at']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <a href="../pages/expense-categories.php?edit=<?php echo $category['id']; ?>" class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300 mr-3">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="../pages/expense-categories.php?toggle_status=<?php echo $category['id']; ?>" class="text-yellow-600 dark:text-yellow-400 hover:text-yellow-900 dark:hover:text-yellow-300 mr-3">
                                <i class="fas fa-toggle-<?php echo $category['status'] ? 'on' : 'off'; ?>"></i> <?php echo $category['status'] ? 'Deactivate' : 'Activate'; ?>
                            </a>
                            <a href="../pages/expense-categories.php?delete=<?php echo $category['id']; ?>" onclick="return confirm('Are you sure you want to delete this category?');" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
