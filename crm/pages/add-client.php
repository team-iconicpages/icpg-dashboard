<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Add Client";
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $services = trim($_POST['services'] ?? '');
    $kyc_details = trim($_POST['kyc_details'] ?? '');
    
    if (empty($name)) {
        $error = 'Client name is required.';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO clients (name, company, email, phone, address, services, kyc_details) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $name,
                $company ?: null,
                $email ?: null,
                $phone ?: null,
                $address ?: null,
                $services ?: null,
                $kyc_details ?: null
            ]);
            $success = 'Client added successfully!';
            $_POST = [];
        } catch (PDOException $e) {
            $error = 'Failed to add client: ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div>
    <div class="max-w-3xl mx-auto">
        <div class="glass-card rounded-2xl p-4 sm:p-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Add New Client</h2>
            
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
                    <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Client Name <span class="text-red-500">*</span></label>
                    <input type="text" id="name" name="name" required value="<?php echo isset($_POST['name']) ? escape($_POST['name']) : ''; ?>">
                </div>
                
                <div>
                    <label for="company" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Company</label>
                    <input type="text" id="company" name="company" value="<?php echo isset($_POST['company']) ? escape($_POST['company']) : ''; ?>">
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? escape($_POST['email']) : ''; ?>">
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? escape($_POST['phone']) : ''; ?>">
                    </div>
                </div>
                
                <div>
                    <label for="address" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                    <textarea id="address" name="address" rows="3"><?php echo isset($_POST['address']) ? escape($_POST['address']) : ''; ?></textarea>
                </div>
                
                <div>
                    <label for="services" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Services/Packages</label>
                    <textarea id="services" name="services" rows="3" placeholder="Describe the services or packages purchased..."><?php echo isset($_POST['services']) ? escape($_POST['services']) : ''; ?></textarea>
                </div>
                
                <div>
                    <label for="kyc_details" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">KYC Details</label>
                    <textarea id="kyc_details" name="kyc_details" rows="4" placeholder="KYC information, documents, etc..."><?php echo isset($_POST['kyc_details']) ? escape($_POST['kyc_details']) : ''; ?></textarea>
                </div>
                
                <div class="flex flex-col sm:flex-row justify-end gap-3 sm:gap-4 sm:space-x-4">
                    <a href="../pages/view-clients.php" class="w-full sm:w-auto px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 text-center touch-manipulation">
                        Cancel
                    </a>
                    <button type="submit" class="w-full sm:w-auto px-4 py-3 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 touch-manipulation">
                        <i class="fas fa-save mr-2"></i> Add Client
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

