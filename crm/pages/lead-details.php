<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Lead Details";
$success = '';
$error = '';

$lead_id = $_GET['id'] ?? 0;

// Get lead details
$stmt = $pdo->prepare("SELECT l.*, u.name as assigned_name FROM leads l LEFT JOIN users u ON l.assigned_to = u.id WHERE l.id = ?");
$stmt->execute([$lead_id]);
$lead = $stmt->fetch();

if (!$lead) {
    header("Location: " . BASE_URL . "/pages/view-leads.php");
    exit();
}

// Check permission (employees can only view their own leads)
if (!isAdmin() && $lead['assigned_to'] != $_SESSION['user_id']) {
    header("Location: " . BASE_URL . "/pages/view-leads.php");
    exit();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'] ?? '';
    if (in_array($new_status, ['new', 'contacted', 'followup', 'converted', 'lost'])) {
        try {
            $stmt = $pdo->prepare("UPDATE leads SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_status, $lead_id]);
            $success = 'Status updated successfully!';
            $lead['status'] = $new_status;
        } catch (PDOException $e) {
            $error = 'Failed to update status: ' . $e->getMessage();
        }
    }
}

// Handle add note
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_note'])) {
    $note = trim($_POST['note'] ?? '');
    if (!empty($note)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO lead_notes (lead_id, user_id, note) VALUES (?, ?, ?)");
            $stmt->execute([$lead_id, $_SESSION['user_id'], $note]);
            $success = 'Note added successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to add note: ' . $e->getMessage();
        }
    } else {
        $error = 'Note cannot be empty.';
    }
}

// Handle add follow-up
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_followup'])) {
    $type = $_POST['type'] ?? 'call';
    $notes = trim($_POST['followup_notes'] ?? '');
    $followup_date = $_POST['followup_date'] ?? '';
    $followup_time = $_POST['followup_time'] ?? '';
    
    if (!empty($followup_date) && !empty($followup_time)) {
        try {
            $followup_datetime = $followup_date . ' ' . $followup_time . ':00';
            $stmt = $pdo->prepare("INSERT INTO lead_followups (lead_id, user_id, type, notes, followup_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$lead_id, $_SESSION['user_id'], $type, $notes ?: null, $followup_datetime]);
            $success = 'Follow-up scheduled successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to add follow-up: ' . $e->getMessage();
        }
    } else {
        $error = 'Please provide date and time for follow-up.';
    }
}

// Handle complete follow-up
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_followup'])) {
    $followup_id = $_POST['followup_id'] ?? 0;
    try {
        $stmt = $pdo->prepare("UPDATE lead_followups SET completed = 1, completed_at = NOW() WHERE id = ? AND lead_id = ?");
        $stmt->execute([$followup_id, $lead_id]);
        $success = 'Follow-up marked as completed!';
    } catch (PDOException $e) {
        $error = 'Failed to complete follow-up: ' . $e->getMessage();
    }
}

// Handle quick convert to client (single click)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_convert'])) {
    // Check if already converted
    if ($lead['status'] === 'converted') {
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE lead_id = ?");
        $stmt->execute([$lead_id]);
        $existing_client = $stmt->fetch();
        if ($existing_client) {
            header("Location: " . BASE_URL . "/pages/client-details.php?id=" . $existing_client['id']);
            exit();
        }
    }
    
    try {
        $pdo->beginTransaction();
        
        // Create client with lead data
        $stmt = $pdo->prepare("INSERT INTO clients (lead_id, name, company, email, phone, address, services, kyc_details) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $lead_id,
            $lead['name'], // Required field
            null, // Company - can be added later
            $lead['email'] ?: null,
            $lead['phone'] ?: null,
            null, // Address - can be added later
            null, // Services - can be added later
            $lead['notes'] ?: null // Use lead notes as KYC details if available
        ]);
        
        $client_id = $pdo->lastInsertId();
        
        // Update lead status
        $stmt = $pdo->prepare("UPDATE leads SET status = 'converted', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$lead_id]);
        
        $pdo->commit();
        
        // Redirect to client details page
        header("Location: " . BASE_URL . "/pages/client-details.php?id=" . $client_id . "&converted=1");
        exit();
    } catch (PDOException $e) {
        // Only rollback if transaction is active
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = 'Failed to convert lead: ' . $e->getMessage();
    }
}

// Get lead notes
$stmt = $pdo->prepare("SELECT ln.*, u.name as user_name FROM lead_notes ln INNER JOIN users u ON ln.user_id = u.id WHERE ln.lead_id = ? ORDER BY ln.created_at DESC");
$stmt->execute([$lead_id]);
$notes = $stmt->fetchAll();

// Get follow-ups
$stmt = $pdo->prepare("SELECT lf.*, u.name as user_name FROM lead_followups lf INNER JOIN users u ON lf.user_id = u.id WHERE lf.lead_id = ? ORDER BY lf.followup_date ASC");
$stmt->execute([$lead_id]);
$followups = $stmt->fetchAll();

// Status colors
$status_colors = [
    'new' => 'bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200',
    'contacted' => 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200',
    'followup' => 'bg-purple-100 dark:bg-purple-900 text-purple-800 dark:text-purple-200',
    'converted' => 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200',
    'lost' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'
];

// Priority colors
$priority_colors = [
    'hot' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200',
    'warm' => 'bg-orange-100 dark:bg-orange-900 text-orange-800 dark:text-orange-200',
    'cold' => 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'
];

include '../includes/header.php';
?>

<div>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <div class="flex justify-between items-start mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo escape($lead['name']); ?></h2>
                <div class="mt-2 flex items-center space-x-4">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$lead['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                        <?php echo ucfirst($lead['status']); ?>
                    </span>
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $priority_colors[$lead['priority']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                        <?php echo ucfirst($lead['priority']); ?>
                    </span>
                </div>
            </div>
            <div class="flex space-x-2">
                <a href="../pages/view-leads.php" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i> Back
                </a>
                <?php if ($lead['status'] !== 'converted' && $lead['status'] !== 'lost'): ?>
                <a href="../pages/edit-lead.php?id=<?php echo $lead['id']; ?>" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                    <i class="fas fa-edit mr-2"></i> Edit
                </a>
                <?php endif; ?>
                <?php if ($lead['status'] !== 'converted'): ?>
                <form method="POST" action="" class="inline" onsubmit="return confirm('Are you sure you want to convert this lead to a client? This will create a new client record.');">
                    <input type="hidden" name="quick_convert" value="1">
                    <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                        <i class="fas fa-user-check mr-2"></i> Convert to Client
                    </button>
                </form>
                <?php else: ?>
                <?php
                // Check if client exists for this lead
                $stmt = $pdo->prepare("SELECT id FROM clients WHERE lead_id = ?");
                $stmt->execute([$lead_id]);
                $client = $stmt->fetch();
                if ($client):
                ?>
                <a href="../pages/client-details.php?id=<?php echo $client['id']; ?>" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                    <i class="fas fa-user mr-2"></i> View Client
                </a>
                <?php endif; ?>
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
        
        <!-- Lead Information -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Contact Information</h3>
                <dl class="space-y-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Email</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo $lead['email'] ? escape($lead['email']) : '<span class="text-gray-400">Not provided</span>'; ?></dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Phone</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo $lead['phone'] ? escape($lead['phone']) : '<span class="text-gray-400">Not provided</span>'; ?></dd>
                    </div>
                </dl>
            </div>
            <div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Lead Details</h3>
                <dl class="space-y-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Source</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo escape($lead['source']); ?></dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Assigned To</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo escape($lead['assigned_name'] ?? 'Unassigned'); ?></dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Created</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo formatDate($lead['created_at']); ?></dd>
                    </div>
                </dl>
            </div>
        </div>
        
        <?php if ($lead['notes']): ?>
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Notes</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-700 p-4 rounded"><?php echo nl2br(escape($lead['notes'])); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Update Status -->
        <div class="mb-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Update Status</h3>
            <form method="POST" action="" class="flex items-center space-x-4">
                <select name="status" class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="new" <?php echo $lead['status'] === 'new' ? 'selected' : ''; ?>>New</option>
                    <option value="contacted" <?php echo $lead['status'] === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                    <option value="followup" <?php echo $lead['status'] === 'followup' ? 'selected' : ''; ?>>Follow-up</option>
                    <option value="converted" <?php echo $lead['status'] === 'converted' ? 'selected' : ''; ?>>Converted</option>
                    <option value="lost" <?php echo $lead['status'] === 'lost' ? 'selected' : ''; ?>>Lost</option>
                </select>
                <button type="submit" name="update_status" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                    Update Status
                </button>
            </form>
        </div>
    </div>
    
    <!-- Notes Section -->
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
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
    
    <!-- Follow-ups Section -->
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Follow-ups</h3>
        <form method="POST" action="" class="mb-4 bg-gray-50 dark:bg-gray-700 p-4 rounded">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Type</label>
                    <select name="type" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                        <option value="call">Call</option>
                        <option value="email">Email</option>
                        <option value="meeting">Meeting</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Date</label>
                    <input type="date" name="followup_date" required class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Time</label>
                    <input type="time" name="followup_time" required class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                </div>
                <div class="flex items-end">
                    <button type="submit" name="add_followup" class="w-full px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                        Schedule
                    </button>
                </div>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Notes</label>
                <textarea name="followup_notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm" placeholder="Follow-up notes..."></textarea>
            </div>
        </form>
        <div class="space-y-3">
            <?php if (empty($followups)): ?>
            <p class="text-sm text-gray-500 dark:text-gray-400">No follow-ups scheduled.</p>
            <?php else: ?>
            <?php foreach ($followups as $followup): ?>
            <div class="border-l-4 <?php echo $followup['completed'] ? 'border-green-500' : (strtotime($followup['followup_date']) < time() ? 'border-red-500' : 'border-blue-500'); ?> pl-4 py-2 bg-gray-50 dark:bg-gray-700 rounded">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">
                            <?php echo ucfirst($followup['type']); ?> - <?php echo date('M d, Y h:i A', strtotime($followup['followup_date'])); ?>
                        </p>
                        <?php if ($followup['notes']): ?>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mt-1"><?php echo nl2br(escape($followup['notes'])); ?></p>
                        <?php endif; ?>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            By <?php echo escape($followup['user_name']); ?>
                            <?php if ($followup['completed']): ?>
                            - Completed on <?php echo formatDate($followup['completed_at']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php if (!$followup['completed']): ?>
                    <form method="POST" action="" class="inline">
                        <input type="hidden" name="followup_id" value="<?php echo $followup['id']; ?>">
                        <button type="submit" name="complete_followup" class="text-green-600 dark:text-green-400 hover:text-green-900 dark:hover:text-green-300 text-sm">
                            <i class="fas fa-check mr-1"></i> Mark Complete
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

