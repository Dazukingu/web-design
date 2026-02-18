<?php
require_once 'config.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("SELECT l.*, up.* FROM login l 
                               JOIN userprofile up ON l.userID = up.userID 
                               WHERE l.username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['userID'] = $user['userID'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['roleID'] = $user['roleID'];
                
                // Redirect based on role
                // roleID 1 = Student/User, roleID 2 = Admin, roleID 3 = Energy Officer
                if ($user['roleID'] == 2) {
                    header('Location: admindashboard.php');
                } else if ($user['roleID'] == 3) {
                    header('Location: officerdashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit();
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Eco-Normies</title>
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
        
        .login-card {
            background-color: var(--bg-main);
            border-radius: 1.5rem;
            box-shadow: 0 20px 60px -10px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }
        
        .login-header {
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
        
        .login-btn {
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
        
        .login-btn:hover {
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
    </style>
</head>
<body>
    <div class="login-card w-full max-w-md m-4">
        <div class="login-header">
            <img src="logo.png" alt="Eco-Normies" class="h-16 w-16 mx-auto mb-3" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22white%22/%3E%3Cpath d=%22M30 50 L50 30 L70 50 L50 70 Z%22 fill=%22%2322c55e%22/%3E%3C/svg%3E'">
            <h1 class="text-2xl font-bold mb-1">Welcome Back</h1>
            <p class="text-sm opacity-90">Sign in to your Eco-Normies account</p>
        </div>
        
        <div class="p-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold" style="color: var(--text-primary)">Login</h2>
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
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">
                        Email or Username
                    </label>
                    <input type="text" name="username" class="input-field" placeholder="Enter your email or username" required>
                </div>
                
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium" style="color: var(--text-secondary)">
                            Password
                        </label>
                        <a href="#" class="text-sm font-medium hover:underline" style="color: var(--primary-green)">
                            Forgot password?
                        </a>
                    </div>
                    <input type="password" name="password" class="input-field" placeholder="Enter your password" required>
                </div>
                
                <button type="submit" class="login-btn">
                    Sign in
                </button>
                
                <div class="text-center mt-6">
                    <p class="text-sm" style="color: var(--text-secondary)">
                        Don't have an account? 
                        <a href="signup.php" class="font-semibold hover:underline" style="color: var(--primary-green)">
                            Sign up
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
                        OR CONTINUE WITH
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
        
        // Load saved theme on page load
        (function() {
            const savedTheme = localStorage.getItem('eco-normies-theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
</body>
</html>
