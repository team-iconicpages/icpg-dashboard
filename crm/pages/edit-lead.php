<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Edit Lead";
$success = '';
$error = '';

$lead_id = $_GET['id'] ?? 0;

// Get lead details
$stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
$stmt->execute([$lead_id]);
$lead = $stmt->fetch();

if (!$lead) {
    header("Location: " . BASE_URL . "/pages/view-leads.php");
    exit();
}

// Check permission
if (!isAdmin() && $lead['assigned_to'] != $_SESSION['user_id']) {
    header("Location: " . BASE_URL . "/pages/view-leads.php");
    exit();
}

// Get users for assignment
$users = [];
if (isAdmin()) {
    $stmt = $pdo->query("SELECT id, name FROM users ORDER BY name");
    $users = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $users = $stmt->fetchAll();
}

$lead_sources = ['Facebook', 'Google Ads', 'Website', 'Referral', 'LinkedIn', 'Cold Call', 'Email Campaign', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $source = $_POST['source'] ?? '';
    $priority = $_POST['priority'] ?? 'warm';
    $assigned_to = $_POST['assigned_to'] ?? $_SESSION['user_id'];
    $notes = trim($_POST['notes'] ?? '');
    $status = $_POST['status'] ?? $lead['status'];
    
    if (empty($name) || empty($source)) {
        $error = 'Name and Source are required fields.';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE leads SET name = ?, email = ?, phone = ?, source = ?, priority = ?, assigned_to = ?, notes = ?, status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([
                $name, $email ?: null, $phone ?: null, $source, $priority, $assigned_to, $notes ?: null, $status, $lead_id
            ]);
            $success = 'Lead updated successfully!';
            // Refresh lead data
            $stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
            $stmt->execute([$lead_id]);
            $lead = $stmt->fetch();
        } catch (PDOException $e) {
            $error = 'Failed to update lead: ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div>
    <div class="max-w-3xl mx-auto">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Edit Lead</h2>
            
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
            
            <form method="POST" action="" class="space-y-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Name <span class="text-red-500">*</span></label>
                    <input type="text" id="name" name="name" required value="<?php echo escape($lead['name']); ?>">
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo escape($lead['email'] ?? ''); ?>">
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo escape($lead['phone'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="source" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Lead Source <span class="text-red-500">*</span></label>
                        <select id="source" name="source" required>
                            <option value="">Select Source</option>
                            <?php foreach ($lead_sources as $ls): ?>
                            <option value="<?php echo escape($ls); ?>" <?php echo $lead['source'] == $ls ? 'selected' : ''; ?>>
                                <?php echo escape($ls); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="priority" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Priority</label>
                        <select id="priority" name="priority">
                            <option value="hot" <?php echo $lead['priority'] == 'hot' ? 'selected' : ''; ?>>Hot</option>
                            <option value="warm" <?php echo $lead['priority'] == 'warm' ? 'selected' : ''; ?>>Warm</option>
                            <option value="cold" <?php echo $lead['priority'] == 'cold' ? 'selected' : ''; ?>>Cold</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php if (isAdmin()): ?>
                    <div>
                        <label for="assigned_to" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Assign To</label>
                        <select id="assigned_to" name="assigned_to">
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo $lead['assigned_to'] == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo escape($user['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="assigned_to" value="<?php echo $lead['assigned_to']; ?>">
                    <?php endif; ?>
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                        <select id="status" name="status">
                            <option value="new" <?php echo $lead['status'] === 'new' ? 'selected' : ''; ?>>New</option>
                            <option value="contacted" <?php echo $lead['status'] === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                            <option value="followup" <?php echo $lead['status'] === 'followup' ? 'selected' : ''; ?>>Follow-up</option>
                            <option value="converted" <?php echo $lead['status'] === 'converted' ? 'selected' : ''; ?>>Converted</option>
                            <option value="lost" <?php echo $lead['status'] === 'lost' ? 'selected' : ''; ?>>Lost</option>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</label>
                    <textarea id="notes" name="notes" rows="4"><?php echo escape($lead['notes'] ?? ''); ?></textarea>
                </div>
                
                <div class="flex justify-end space-x-4">
                    <a href="../pages/lead-details.php?id=<?php echo $lead_id; ?>" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i> Update Lead
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

