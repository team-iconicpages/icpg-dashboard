<?php
/**
 * Setup script for Agency CRM - Expense Tracking Module
 * Run this script once after importing the database schema
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

echo "Agency CRM - Expense Tracking Module Setup\n";
echo "==========================================\n\n";

try {
    // Check if users already exist
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $user_count = $stmt->fetchColumn();
    
    if ($user_count > 0) {
        echo "Users already exist. Updating passwords...\n";
        
        // Update admin password
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = 'admin@agency.com'");
        $stmt->execute([$admin_password]);
        echo "✓ Admin password updated (admin@agency.com / admin123)\n";
        
        // Update employee password
        $employee_password = password_hash('employee123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = 'employee@agency.com'");
        $stmt->execute([$employee_password]);
        echo "✓ Employee password updated (employee@agency.com / employee123)\n";
    } else {
        echo "Creating default users...\n";
        
        // Create admin user
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Admin User', 'admin@agency.com', $admin_password, 'admin']);
        echo "✓ Admin user created (admin@agency.com / admin123)\n";
        
        // Create employee user
        $employee_password = password_hash('employee123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Employee User', 'employee@agency.com', $employee_password, 'employee']);
        echo "✓ Employee user created (employee@agency.com / employee123)\n";
    }
    
    // Check if categories exist
    $stmt = $pdo->query("SELECT COUNT(*) FROM expense_categories");
    $category_count = $stmt->fetchColumn();
    
    if ($category_count == 0) {
        echo "\nCreating default expense categories...\n";
        $categories = ['Fuel', 'Office Rent', 'Salaries', 'Tools/Subscriptions', 'Miscellaneous'];
        $stmt = $pdo->prepare("INSERT INTO expense_categories (category_name, status) VALUES (?, 1)");
        foreach ($categories as $category) {
            $stmt->execute([$category]);
            echo "✓ Category created: $category\n";
        }
    } else {
        echo "\nExpense categories already exist.\n";
    }
    
    // Create uploads directory if it doesn't exist
    $upload_dir = defined('UPLOAD_DIR') ? UPLOAD_DIR : __DIR__ . '/assets/uploads/invoices';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
        echo "\n✓ Uploads directory created: $upload_dir\n";
    } else {
        echo "\n✓ Uploads directory already exists: $upload_dir\n";
    }
    
    // Create .htaccess file in uploads directory
    $htaccess_file = $upload_dir . '/.htaccess';
    if (!file_exists($htaccess_file)) {
        file_put_contents($htaccess_file, "# Protect directory from direct access\nOptions -Indexes\n");
        echo "✓ .htaccess file created\n";
    }
    
    echo "\n==========================================\n";
    echo "Setup completed successfully!\n";
    echo "==========================================\n\n";
    echo "Default Login Credentials:\n";
    echo "Admin: admin@agency.com / admin123\n";
    echo "Employee: employee@agency.com / employee123\n\n";
    echo "Please change these passwords after first login for security.\n";
    echo "Access the application at: http://localhost/CRM/login.php\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Please make sure the database is created and the connection is configured correctly.\n";
    exit(1);
}
?>
