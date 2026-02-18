<?php
require_once 'config.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $roleID = 1; // Force student role for public signup
    
    // Validation
    if (empty($fullName) || empty($email) || empty($username) || empty($password)) {
        $error = 'All fields are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $conn = getDBConnection();
        
        // Check if username already exists
        $checkStmt = $conn->prepare("SELECT loginID FROM login WHERE username = ?");
        $checkStmt->bind_param("s", $username);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();
        
        if ($existing) {
            $error = 'Username already taken';
        } else {
            // Check if email already exists
            $checkStmt = $conn->prepare("SELECT userID FROM userprofile WHERE email_address = ?");
            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();
            $existing = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();
            
            if ($existing) {
                $error = 'Email already registered';
            } else {
                // Split full name into first and last name
                $nameParts = explode(' ', $fullName, 2);
                $firstName = $nameParts[0];
                $lastName = isset($nameParts[1]) ? $nameParts[1] : '';
                
                // Start transaction
                $conn->begin_transaction();
                
                try {
                    // Create user profile first
                    $stmt = $conn->prepare("INSERT INTO userprofile (first_name, last_name, email_address, roleID) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("sssi", $firstName, $lastName, $email, $roleID);
                    $stmt->execute();
                    $userID = $conn->insert_id;
                    $stmt->close();
                    
                    // Create login credentials
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO login (userID, roleID, username, password) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("iiss", $userID, $roleID, $username, $hashedPassword);
                    $stmt->execute();
                    $stmt->close();
                    
                    // Create userdashboard entry with ALL values at 0
                    // toolID = 1 is default (you may need to adjust based on your tool table)
                    $stmt = $conn->prepare("INSERT INTO userdashboard (userID, energy_usage, carbon_saved, toolID) VALUES (?, 0, 0, 1)");
                    $stmt->bind_param("i", $userID);
                    $stmt->execute();
                    $stmt->close();
                    
                    // Commit transaction
                    $conn->commit();
                    
                    // Auto login the user
                    $_SESSION['userID'] = $userID;
                    $_SESSION['username'] = $username;
                    $_SESSION['roleID'] = $roleID;
                    
                    header('Location: dashboard.php');
                    exit();
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    // Log the actual error for debugging
                    error_log("Registration error: " . $e->getMessage());
                    $error = 'Registration failed: ' . $e->getMessage();
                }
                
                $conn->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Eco-Normies</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap');
        
        :root {
            --primary-green: #22c55e;
            --dark-green: #16a34a;
            --light-green: #dcfce7;
            --bg-main: #ffffff;
            --bg-secondary: #f9fafb;
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --border-color: #e5e7eb;
        }
        
        [data-theme="dark"] {
            --primary-green: #22c55e;
            --dark-green: #4ade80;
            --light-green: #052e16;
            --bg-main: #1a1a1a;
            --bg-secondary: #0f0f0f;
            --text-primary: #f3f4f6;
            --text-secondary: #9ca3af;
            --border-color: #374151;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        [data-theme="dark"] body {
            background: linear-gradient(135deg, #1a1a1a 0%, #0f0f0f 100%);
        }
        
        .signup-card {
            background-color: var(--bg-main);
            border-radius: 1.5rem;
            box-shadow: 0 20px 60px -10px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }
        
        .signup-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%);
            padding: 2rem;
            text-align: center;
            color: white;
        }
        
        .input-field {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid var(--border-color);
            border-radius: 0.75rem;
            background-color: var(--bg-secondary);
            color: var(--text-primary);
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        
        .input-field:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
        }
        
        .signup-btn {
            width: 100%;
            padding: 0.875rem;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%);
            color: white;
            border-radius: 0.75rem;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .signup-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(34, 197, 94, 0.4);
        }
        
        
                .theme-toggle {
            width: 60px;
            height: 30px;
            background-color: #e5e7eb;
            border: 2px solid #d1d5db;
            border-radius: 15px;
            position: relative;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .theme-toggle::before {
            content: "";
            position: absolute;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background-color: white;
            top: 1px;
            left: 1px;
            transition: left 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        [data-theme="dark"] .theme-toggle {
            background-color: #22c55e;
            border-color: #22c55e;
        }
        
        [data-theme="dark"] .theme-toggle::before {
            left: 33px;
        }
        
        .error-message {
            background-color: #fee2e2;
            color: #991b1b;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }
        
        [data-theme="dark"] .error-message {
            background-color: #7f1d1d;
            color: #fca5a5;
        }
        
        .success-message {
            background-color: #d1fae5;
            color: #065f46;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }
        
        [data-theme="dark"] .success-message {
            background-color: #064e3b;
            color: #6ee7b7;
        }
    </style>
</head>
<body>
    <div class="signup-card w-full max-w-md m-4">
        <div class="signup-header">
            <img src="logo.png" alt="Eco-Normies" class="h-16 w-16 mx-auto mb-3" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22white%22/%3E%3Cpath d=%22M30 50 L50 30 L70 50 L50 70 Z%22 fill=%22%2322c55e%22/%3E%3C/svg%3E'">
            <h1 class="text-2xl font-bold mb-1">Create an Account</h1>
            <p class="text-sm opacity-90">Join the sustainability challenge today</p>
        </div>
        
        <div class="p-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold" style="color: var(--text-primary)">Sign Up</h2>
                <div class="flex items-center gap-2">
                    <i data-lucide="sun" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                    <div class="theme-toggle" onclick="toggleTheme()"></div>
                    <i data-lucide="moon" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                </div>
            </div>
            
            <?php if ($error): ?>
            <div class="error-message">
                <i data-lucide="alert-circle" class="w-4 h-4 inline mr-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="success-message">
                <i data-lucide="check-circle" class="w-4 h-4 inline mr-2"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">
                        Full Name
                    </label>
                    <input type="text" name="full_name" class="input-field" placeholder="Enter your full name" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">
                        Email
                    </label>
                    <input type="email" name="email" class="input-field" placeholder="Enter your APU email" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">
                        Username
                    </label>
                    <input type="text" name="username" class="input-field" placeholder="Choose a username" required>
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">
                        Password
                    </label>
                    <input type="password" name="password" class="input-field" placeholder="Create a strong password" required>
                </div>
                
                <button type="submit" class="signup-btn">
                    Create Account
                </button>
                
                <div class="text-center mt-6">
                    <p class="text-sm" style="color: var(--text-secondary)">
                        Already have an account? 
                        <a href="login.php" class="font-semibold hover:underline" style="color: var(--primary-green)">
                            Sign in
                        </a>
                    </p>
                </div>
            </form>
            
            <div class="relative my-6">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t" style="border-color: var(--border-color)"></div>
                </div>
                <div class="relative flex justify-center text-sm">
                    <span class="px-2" style="background-color: var(--bg-main); color: var(--text-secondary)">
                        OR SIGN UP WITH
                    </span>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-3">
                <button class="flex items-center justify-center gap-2 p-2.5 rounded-lg border-2 transition hover:bg-opacity-50" style="border-color: var(--border-color); color: var(--text-primary)">
                    <i data-lucide="mail" class="w-5 h-5"></i>
                    <span class="font-medium text-sm">Google</span>
                </button>
                <button class="flex items-center justify-center gap-2 p-2.5 rounded-lg border-2 transition hover:bg-opacity-50" style="border-color: var(--border-color); color: var(--text-primary)">
                    <i data-lucide="facebook" class="w-5 h-5"></i>
                    <span class="font-medium text-sm">Facebook</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
        
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('eco-normies-theme', newTheme);
        }
        
        const savedTheme = localStorage.getItem('eco-normies-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
</body>
</html>
