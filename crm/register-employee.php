<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$error = '';
$success = '';

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email address already registered.';
        } else {
            try {
                // Hash password and create employee user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'employee')");
                $stmt->execute([$name, $email, $hashed_password]);
                $success = 'Employee account created successfully! You can now login.';
                // Clear form data
                $_POST = [];
            } catch (PDOException $e) {
                $error = 'Registration failed: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Employee - Agency CRM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1b3e98',
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .glass {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px 0 rgba(27, 62, 152, 0.1);
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full">
        <div class="glass-card rounded-2xl p-8 shadow-2xl">
            <!-- Logo/Header -->
            <div class="text-center mb-8">
                <?php
                // Logo paths
                $logo_light = 'assets/images/logo-dark.png';
                $logo_dark = 'assets/images/logo-dark.png';
                $has_logo = file_exists($logo_light) || file_exists($logo_dark);
                ?>
                <?php if ($has_logo): ?>
                <div class="mb-4 flex justify-center">
                    <?php if (file_exists($logo_light)): ?>
                    <img src="<?php echo $logo_light; ?>" alt="Agency CRM Logo" class="h-16 w-auto">
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-primary to-blue-600 mb-4 shadow-lg">
                    <i class="fas fa-user-tie text-white text-2xl"></i>
                </div>
                <?php endif; ?>
                
                <p class="mt-2 text-sm text-gray-600">
                    Create a new employee account
                </p>
            </div>
            
            <?php if ($error): ?>
            <div class="mb-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <span><?php echo escape($error); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <span><?php echo escape($success); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <form class="space-y-6" method="POST" action="">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-2 text-primary"></i>Full Name
                    </label>
                    <input id="name" name="name" type="text" required 
                           value="<?php echo isset($_POST['name']) ? escape($_POST['name']) : ''; ?>"
                           class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary focus:border-transparent transition-all"
                           placeholder="Enter your full name">
                </div>
                
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-2 text-primary"></i>Email Address
                    </label>
                    <input id="email" name="email" type="email" autocomplete="email" required
                           value="<?php echo isset($_POST['email']) ? escape($_POST['email']) : ''; ?>"
                           class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary focus:border-transparent transition-all"
                           placeholder="employee@example.com">
                </div>
                
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-2 text-primary"></i>Password
                    </label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required
                           class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary focus:border-transparent transition-all"
                           placeholder="Minimum 6 characters">
                    <p class="mt-1 text-xs text-gray-600">Password must be at least 6 characters long</p>
                </div>
                
                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-2 text-primary"></i>Confirm Password
                    </label>
                    <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required
                           class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary focus:border-transparent transition-all"
                           placeholder="Re-enter your password">
                </div>
                
                <div>
                    <button type="submit" class="w-full flex justify-center items-center py-3 px-4 border border-transparent rounded-xl text-sm font-medium text-white bg-gradient-to-r from-primary to-blue-600 hover:from-blue-700 hover:to-blue-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary shadow-lg hover:shadow-xl transition-all duration-300">
                        <i class="fas fa-user-plus mr-2"></i> Create Employee Account
                    </button>
                </div>
                
                <div class="text-center">
                    <p class="text-sm text-gray-600">
                        Already have an account? 
                        <a href="<?php echo BASE_URL; ?>/login.php" class="font-medium text-primary hover:text-blue-700 transition-colors">
                            Sign in
                        </a>
                    </p>
                </div>
            </form>
        </div>
        
        <!-- Back to Login -->
        <div class="mt-6 text-center">
            <a href="<?php echo BASE_URL; ?>/login.php" class="text-sm text-white/80 hover:text-white transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back to Login
            </a>
        </div>
    </div>
</body>
</html>

