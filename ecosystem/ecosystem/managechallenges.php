<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

// Check if user is admin or officer
if ($user['roleID'] != 2 && $user['roleID'] != 3) {
    header('Location: dashboard.php');
    exit();
}

$conn = getDBConnection();
$success = '';
$error = '';

// Handle challenge creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_challenge'])) {
    $challengeName = trim($_POST['challenge_name']);
    $description = trim($_POST['description']);
    
    if (!empty($challengeName) && !empty($description)) {
        $stmt = $conn->prepare("INSERT INTO energychallenge (challenge_name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $challengeName, $description);
        
        if ($stmt->execute()) {
            $success = "Challenge created successfully!";
        } else {
            $error = "Failed to create challenge.";
        }
        $stmt->close();
    } else {
        $error = "All fields are required.";
    }
}

// Handle challenge deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $challengeID = intval($_GET['delete']);
    $conn->query("DELETE FROM userchallenge WHERE challengeID = $challengeID");
    $conn->query("DELETE FROM energychallenge WHERE challengeID = $challengeID");
    $success = "Challenge deleted successfully!";
}

// Get all challenges
$challenges = $conn->query("SELECT ec.*, COUNT(uc.participationID) as participants 
                           FROM energychallenge ec 
                           LEFT JOIN userchallenge uc ON ec.challengeID = uc.challengeID 
                           GROUP BY ec.challengeID 
                           ORDER BY ec.challengeID DESC");
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Challenges - Eco-Normies</title>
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
            background-color: var(--bg-secondary);
            color: var(--text-primary);
        }
        
        .card {
            background-color: var(--bg-main);
            border: 1px solid var(--border-color);
            border-radius: 1rem;
            padding: 1.5rem;
        }
        
        .input-field {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--border-color);
            border-radius: 0.5rem;
            background-color: var(--bg-secondary);
            color: var(--text-primary);
            transition: all 0.3s;
        }
        
        .input-field:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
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
    </style>
</head>
<body class="min-h-screen">
    <nav class="border-b sticky top-0 z-50" style="background-color: var(--bg-main); border-color: var(--border-color);">
        <div class="container mx-auto px-6 py-3">
            <div class="flex items-center justify-between">
                <!-- Left: Logo and Title -->
                <div class="flex items-center gap-3">
                    <a href="<?php echo ($user['roleID'] == 2) ? 'admindashboard.php' : 'officerdashboard.php'; ?>" class="flex items-center gap-3">
                        <img src="logo.png" alt="Eco-Normies" class="h-10 w-10 object-contain rounded-lg" style="background: white; padding: 4px;" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22%2322c55e%22/%3E%3Cpath d=%22M30 50 L50 30 L70 50 L50 70 Z%22 fill=%22white%22/%3E%3C/svg%3E'">
                        <div>
                            <h1 class="text-lg font-bold" style="color: var(--text-primary);">Eco-Normies</h1>
                            <p class="text-xs" style="color: var(--text-secondary);">Saving energy, one campus at a time.</p>
                        </div>
                    </a>
                </div>
                
                <!-- Center: Navigation Links -->
                <div class="flex items-center gap-2">
                    <a href="home.php" class="px-5 py-2 rounded-lg font-medium transition flex items-center gap-2 hover:opacity-70" style="color: var(--text-secondary);">
                        <i data-lucide="home" class="w-4 h-4"></i>
                        Home
                    </a>
                    <a href="<?php echo ($user['roleID'] == 2) ? 'admindashboard.php' : 'officerdashboard.php'; ?>" class="px-5 py-2 rounded-lg font-medium transition flex items-center gap-2 hover:opacity-70" style="color: var(--text-secondary);">
                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                        Dashboard
                    </a>
                    <a href="managechallenges.php" class="px-5 py-2 rounded-lg font-semibold transition flex items-center gap-2" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="trophy" class="w-4 h-4"></i>
                        Challenges
                    </a>
                </div>
                
                <!-- Right: Theme Toggle, Profile -->
                <div class="flex items-center gap-4">
                    <!-- Theme Toggle -->
                    <div class="flex items-center gap-2">
                        <i data-lucide="sun" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                        <div class="theme-toggle" onclick="toggleTheme()"></div>
                        <i data-lucide="moon" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                    </div>
                    
                    <!-- Profile Dropdown -->
                    <div class="relative">
                        <button onclick="toggleProfileDropdown()" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:opacity-90 transition" style="background-color: transparent;">
                            <div class="text-right">
                                <p class="text-sm font-medium" style="color: var(--text-primary);"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                                <p class="text-xs" style="color: var(--text-secondary);"><?php echo htmlspecialchars($user['email_address'] ?? ''); ?></p>
                            </div>
                            <div class="w-9 h-9 rounded-full flex items-center justify-center text-white font-bold" style="background-color: var(--primary-green);">
                                <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                            </div>
                            <i data-lucide="chevron-down" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                        </button>
                        
                        <!-- Dropdown Menu -->
                        <div id="profileDropdown" class="absolute right-0 mt-2 w-64 rounded-lg shadow-lg hidden" style="background-color: var(--bg-main); border: 1px solid var(--border-color); z-index: 1000;">
                            <div class="p-4 border-b" style="border-color: var(--border-color);">
                                <p class="font-semibold" style="color: var(--text-primary);"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                                <p class="text-sm" style="color: var(--text-secondary);"><?php echo htmlspecialchars($user['email_address']); ?></p>
                                <p class="text-xs mt-1 px-2 py-1 rounded inline-block" style="background-color: rgba(34, 197, 94, 0.2); color: var(--primary-green);">
                                    <?php 
                                    if ($user['roleID'] == 2) echo 'Administrator';
                                    elseif ($user['roleID'] == 3) echo 'Energy Officer';
                                    else echo 'User';
                                    ?>
                                </p>
                            </div>
                            
                            <div class="py-2">
                                <a href="<?php echo ($user['roleID'] == 2) ? 'admindashboard.php' : 'officerdashboard.php'; ?>" class="flex items-center gap-3 px-4 py-2 hover:opacity-70 transition" style="color: var(--text-primary);">
                                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                                    <span>Dashboard</span>
                                </a>
                                <a href="managechallenges.php" class="flex items-center gap-3 px-4 py-2 hover:opacity-70 transition" style="color: var(--text-primary);">
                                    <i data-lucide="trophy" class="w-4 h-4"></i>
                                    <span>Challenges</span>
                                </a>
                                <?php if ($user['roleID'] == 2): ?>
                                <a href="manageusers.php" class="flex items-center gap-3 px-4 py-2 hover:opacity-70 transition" style="color: var(--text-primary);">
                                    <i data-lucide="users" class="w-4 h-4"></i>
                                    <span>Manage Users</span>
                                </a>
                                <?php endif; ?>
                                <a href="settings.php" class="flex items-center gap-3 px-4 py-2 hover:opacity-70 transition" style="color: var(--text-primary);">
                                    <i data-lucide="settings" class="w-4 h-4"></i>
                                    <span>Settings</span>
                                </a>
                            </div>
                            
                            <div class="border-t py-2" style="border-color: var(--border-color);">
                                <a href="logout.php" class="flex items-center gap-3 px-4 py-2 hover:opacity-70 transition" style="color: #ef4444;">
                                    <i data-lucide="log-out" class="w-4 h-4"></i>
                                    <span>Logout</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <?php if ($success): ?>
        <div class="mb-6 p-4 rounded-lg" style="background-color: #d1fae5; color: #065f46;">
            <i data-lucide="check-circle" class="w-5 h-5 inline mr-2"></i>
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="mb-6 p-4 rounded-lg" style="background-color: #fee2e2; color: #991b1b;">
            <i data-lucide="alert-circle" class="w-5 h-5 inline mr-2"></i>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <div class="grid lg:grid-cols-2 gap-6">
            <!-- Create Challenge Form -->
            <div class="card">
                <h2 class="text-2xl font-bold mb-6" style="color: var(--text-primary)">
                    <i data-lucide="plus-circle" class="w-6 h-6 inline mr-2" style="color: var(--primary-green)"></i>
                    Create New Challenge
                </h2>
                
                <form method="POST" action="">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">
                                Challenge Name
                            </label>
                            <input type="text" name="challenge_name" class="input-field" placeholder="e.g., 30-Day Energy Saver" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">
                                Description
                            </label>
                            <textarea name="description" rows="4" class="input-field" placeholder="Describe the challenge goals and requirements..." required></textarea>
                        </div>
                        
                        <button type="submit" name="create_challenge" class="w-full px-6 py-3 rounded-lg font-semibold transition" style="background-color: var(--primary-green); color: white;">
                            <i data-lucide="plus" class="w-5 h-5 inline mr-2"></i>
                            Create Challenge
                        </button>
                    </div>
                </form>
            </div>

            <!-- Existing Challenges -->
            <div class="card">
                <h2 class="text-2xl font-bold mb-6" style="color: var(--text-primary)">
                    <i data-lucide="list" class="w-6 h-6 inline mr-2" style="color: var(--primary-green)"></i>
                    All Challenges (<?php echo $challenges->num_rows; ?>)
                </h2>
                
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php while ($challenge = $challenges->fetch_assoc()): ?>
                    <div class="p-4 rounded-lg border" style="background-color: var(--bg-secondary); border-color: var(--border-color)">
                        <div class="flex items-start justify-between mb-2">
                            <h3 class="font-bold" style="color: var(--text-primary)">
                                <?php echo htmlspecialchars($challenge['challenge_name']); ?>
                            </h3>
                            <span class="px-2 py-1 rounded-full text-xs font-semibold" style="background-color: var(--light-green); color: var(--dark-green);">
                                <?php echo $challenge['participants']; ?> users
                            </span>
                        </div>
                        <p class="text-sm mb-3" style="color: var(--text-secondary)">
                            <?php echo htmlspecialchars($challenge['description']); ?>
                        </p>
                        <div class="flex gap-2">
                            <a href="?delete=<?php echo $challenge['challengeID']; ?>" 
                               onclick="return confirm('Are you sure you want to delete this challenge?')"
                               class="px-3 py-1 rounded-lg text-sm font-medium transition" 
                               style="background-color: #fee2e2; color: #991b1b;">
                                <i data-lucide="trash-2" class="w-4 h-4 inline"></i>
                                Delete
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
        
        // Theme management - synced across all pages
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('eco-normies-theme', newTheme);
        }
        
        // Profile dropdown
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            dropdown.classList.toggle('hidden');
            lucide.createIcons();
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('profileDropdown');
            const profileButton = event.target.closest('button[onclick="toggleProfileDropdown()"]');
            
            if (!profileButton && !dropdown.contains(event.target)) {
                dropdown.classList.add('hidden');
            }
        });
        
        // Load saved theme on page load
        (function() {
            const savedTheme = localStorage.getItem('eco-normies-theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
</body>
</html>
<?php $conn->close(); ?>
