<?php
require_once 'config.php';
requireLogin();

// Check if user is admin (roleID = 2 or admin role)
$user = getCurrentUser();
$userID = getCurrentUserID();

// For now, allow access - you can add admin check later
// if ($user['roleID'] != 2) {
//     header('Location: dashboard.php');
//     exit();
// }

$conn = getDBConnection();
$success = '';
$error = '';


// Handle post creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_post'])) {
    $content = trim($_POST['post_content']);
    
    if (!empty($content)) {
        $stmt = $conn->prepare("INSERT INTO communitypost (userID, content, date_posted) VALUES (?, ?, NOW())");
        $stmt->bind_param("is", $userID, $content);
        
        if ($stmt->execute()) {
            $success = 'Post created successfully!';
        } else {
            $error = 'Failed to create post.';
        }
        $stmt->close();
    } else {
        $error = 'Post content cannot be empty.';
    }
}

// Handle post deletion
if (isset($_GET['delete_post']) && is_numeric($_GET['delete_post'])) {
    $postID = intval($_GET['delete_post']);
    $conn->query("DELETE FROM communitypost WHERE postID = $postID");
    $success = 'Post deleted successfully!';
}

// Handle quick user role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_update_role'])) {
    $targetUserID = intval($_POST['userID']);
    $newRoleID = intval($_POST['roleID']);
    
    $stmt = $conn->prepare("UPDATE userprofile SET roleID = ? WHERE userID = ?");
    $stmt->bind_param("ii", $newRoleID, $targetUserID);
    $stmt->execute();
    $stmt->close();
    
    $stmt = $conn->prepare("UPDATE login SET roleID = ? WHERE userID = ?");
    $stmt->bind_param("ii", $newRoleID, $targetUserID);
    $stmt->execute();
    $stmt->close();
    
    $success = 'User role updated successfully!';
}

// Get total users count
$usersCount = $conn->query("SELECT COUNT(*) as count FROM userprofile")->fetch_assoc()['count'];

// Get energy statistics from energymonitor
$energyStats = $conn->query("SELECT 
    COUNT(*) as total_logs,
    COUNT(DISTINCT userID) as users_with_logs,
    SUM(current_usage) as total_consumption,
    AVG(current_usage) as avg_consumption,
    MIN(timestamp) as first_log,
    MAX(timestamp) as last_log
    FROM energymonitor")->fetch_assoc();

$totalConsumption = $energyStats['total_consumption'] ?? 0;
$totalLogs = $energyStats['total_logs'] ?? 0;
$usersWithLogs = $energyStats['users_with_logs'] ?? 0;

// Energy saved calculation
// Since users start at 0 kWh, "saved" energy only applies if they actively reduce
// For now, we show the inverse: lower consumption = better performance
// Total Saved will show 0 unless users have baseline data to compare against
$totalSaved = 0; // Users start at 0, no artificial baseline

// Get total points
$totalPoints = $conn->query("SELECT SUM(points_earned) as total FROM reward")->fetch_assoc()['total'] ?? 0;

// Get active challenges
$activeChallenges = $conn->query("SELECT COUNT(*) as count FROM energychallenge")->fetch_assoc()['count'];

// Get recent users
$recentUsers = $conn->query("SELECT * FROM userprofile ORDER BY userID DESC LIMIT 5");

// Get recent posts
$recentPosts = $conn->query("SELECT cp.*, up.first_name, up.last_name FROM communitypost cp 
                             LEFT JOIN userprofile up ON cp.userID = up.userID 
                             ORDER BY cp.date_posted DESC LIMIT 5");

// Get challenge stats
$challengeStats = $conn->query("SELECT ec.challenge_name, COUNT(uc.participationID) as participants 
                                FROM energychallenge ec 
                                LEFT JOIN userchallenge uc ON ec.challengeID = uc.challengeID 
                                GROUP BY ec.challengeID 
                                ORDER BY participants DESC 
                                LIMIT 5");

// Get all roles for quick management
$roles = $conn->query("SELECT * FROM role");
$rolesArray = [];
while ($role = $roles->fetch_assoc()) {
    $rolesArray[] = $role;
}

// Get buildings for report generation
$buildings = $conn->query("SELECT * FROM building");

// Get recent reports (if table exists)
$recentReports = null;
$reportTableCheck = $conn->query("SHOW TABLES LIKE 'report'");
if ($reportTableCheck && $reportTableCheck->num_rows > 0) {
    $recentReports = $conn->query("SELECT r.*, up.first_name, up.last_name, b.building_name 
                                   FROM report r
                                   LEFT JOIN userprofile up ON r.userID = up.userID
                                   LEFT JOIN building b ON r.buildingID = b.buildingID
                                   ORDER BY r.generated_date DESC
                                   LIMIT 5");
}

?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Eco-Normies</title>
    
    <!-- Initialize theme immediately to prevent flash -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    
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
        
        .admin-card {
            background-color: var(--bg-main);
            border: 1px solid var(--border-color);
            border-radius: 1rem;
            padding: 1.5rem;
            transition: all 0.3s;
        }
        
        .admin-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(34, 197, 94, 0.1);
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%);
            border-radius: 1rem;
            padding: 1.5rem;
            color: white;
            position: relative;
            overflow: hidden;
            border: none;
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.2);
        }
        
        [data-theme="light"] .stat-card {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.15);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -100px;
            right: -100px;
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
        
        .user-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            border-radius: 0.5rem;
            background-color: var(--bg-secondary);
            margin-bottom: 0.75rem;
            transition: all 0.2s;
        }
        
        .user-row:hover {
            background-color: var(--light-green);
            transform: translateX(4px);
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Navigation -->
    <nav class="border-b sticky top-0 z-50" style="background-color: var(--bg-main); border-color: var(--border-color);">
        <div class="container mx-auto px-6 py-3">
            <div class="flex items-center justify-between">
                <!-- Left: Logo and Brand -->
                <div class="flex items-center gap-3">
                    <a href="home.php" class="flex items-center gap-3">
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
                    <a href="admindashboard.php" class="px-5 py-2 rounded-lg font-semibold transition flex items-center gap-2" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                        Dashboard
                    </a>
                    <a href="managechallenges.php" class="px-5 py-2 rounded-lg font-medium transition flex items-center gap-2 hover:opacity-70" style="color: var(--text-secondary);">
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
                                <p class="text-xs" style="color: var(--text-secondary);"><?php echo htmlspecialchars($user['email_address'] ?? 'admin@eco.com'); ?></p>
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
                                <a href="admindashboard.php" class="flex items-center gap-3 px-4 py-2 hover:opacity-70 transition" style="color: var(--text-primary);">
                                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                                    <span>Dashboard</span>
                                </a>
                                <a href="managechallenges.php" class="flex items-center gap-3 px-4 py-2 hover:opacity-70 transition" style="color: var(--text-primary);">
                                    <i data-lucide="target" class="w-4 h-4"></i>
                                    <span>Challenges</span>
                                </a>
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
        <div class="mb-6 p-4 rounded-lg flex items-center gap-2" style="background-color: #d1fae5; color: #065f46;">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span><?php echo $success; ?></span>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="mb-6 p-4 rounded-lg flex items-center gap-2" style="background-color: #fee2e2; color: #991b1b;">
            <i data-lucide="alert-circle" class="w-5 h-5"></i>
            <span><?php echo $error; ?></span>
        </div>
        <?php endif; ?>
        
        <!-- Welcome Section -->
        <div class="mb-8">
            <h2 class="text-3xl font-bold mb-2" style="color: var(--text-primary)">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>! 👋</h2>
            <p style="color: var(--text-secondary)">Here's your system overview and management tools</p>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="rounded-2xl p-6 relative overflow-hidden transition-transform hover:scale-105" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-2">
                        <i data-lucide="users" class="w-8 h-8"></i>
                        <span class="text-sm text-white opacity-80">Total</span>
                    </div>
                    <p class="text-4xl font-bold text-white mb-2"><?php echo $usersCount; ?></p>
                    <p class="text-sm text-white opacity-90">Active Users</p>
                </div>
            </div>
            
            <div class="rounded-2xl p-6 relative overflow-hidden transition-transform hover:scale-105" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-2">
                        <i data-lucide="zap" class="w-8 h-8"></i>
                        <span class="text-sm text-white opacity-80">System Wide</span>
                    </div>
                    <p class="text-4xl font-bold text-white mb-2"><?php echo round($totalSaved, 1); ?> kWh</p>
                    <p class="text-sm text-white opacity-90">Energy Saved</p>
                </div>
            </div>
            
            <div class="rounded-2xl p-6 relative overflow-hidden transition-transform hover:scale-105" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-2">
                        <i data-lucide="activity" class="w-8 h-8"></i>
                        <span class="text-sm text-white opacity-80">Consumption</span>
                    </div>
                    <p class="text-4xl font-bold text-white mb-2"><?php echo round($totalConsumption, 1); ?> kWh</p>
                    <p class="text-sm text-white opacity-90">Total Used</p>
                </div>
            </div>
            
            <div class="rounded-2xl p-6 relative overflow-hidden transition-transform hover:scale-105" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-2">
                        <i data-lucide="database" class="w-8 h-8"></i>
                        <span class="text-sm text-white opacity-80">Monitoring</span>
                    </div>
                    <p class="text-4xl font-bold text-white mb-2"><?php echo number_format($totalLogs); ?></p>
                    <p class="text-sm text-white opacity-90">Log Entries</p>
                </div>
            </div>
        </div>
        
        <!-- Additional Stats Row -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <div class="admin-card">
                <div class="flex items-center gap-4">
                    <div class="p-3 rounded-lg" style="background-color: var(--light-green);">
                        <i data-lucide="award" class="w-6 h-6" style="color: var(--dark-green)"></i>
                    </div>
                    <div>
                        <p class="text-sm" style="color: var(--text-secondary)">Total Points</p>
                        <p class="text-2xl font-bold" style="color: var(--text-primary)"><?php echo number_format($totalPoints); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="admin-card">
                <div class="flex items-center gap-4">
                    <div class="p-3 rounded-lg" style="background-color: var(--light-green);">
                        <i data-lucide="target" class="w-6 h-6" style="color: var(--dark-green)"></i>
                    </div>
                    <div>
                        <p class="text-sm" style="color: var(--text-secondary)">Active Challenges</p>
                        <p class="text-2xl font-bold" style="color: var(--text-primary)"><?php echo $activeChallenges; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="admin-card">
                <div class="flex items-center gap-4">
                    <div class="p-3 rounded-lg" style="background-color: var(--light-green);">
                        <i data-lucide="trending-up" class="w-6 h-6" style="color: var(--dark-green)"></i>
                    </div>
                    <div>
                        <p class="text-sm" style="color: var(--text-secondary)">Avg Per Log</p>
                        <p class="text-2xl font-bold" style="color: var(--text-primary)"><?php echo $totalLogs > 0 ? round($totalConsumption / $totalLogs, 1) : 0; ?> kWh</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- User Management -->
            <div class="admin-card">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold" style="color: var(--text-primary)">
                        <i data-lucide="shield" class="w-5 h-5 inline mr-2" style="color: var(--primary-green)"></i>
                        User Management
                    </h3>
                    <a href="manageusers.php" class="px-4 py-2 rounded-lg font-medium transition text-sm" style="background-color: var(--light-green); color: var(--dark-green);">
                        Manage All
                    </a>
                </div>
                
                <div>
                    <?php while ($u = $recentUsers->fetch_assoc()): ?>
                    <div class="user-row">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                                <?php echo strtoupper(substr($u['first_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <p class="font-semibold" style="color: var(--text-primary)">
                                    <?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?>
                                </p>
                                <p class="text-sm" style="color: var(--text-secondary)">
                                    <?php echo htmlspecialchars($u['email_address']); ?>
                                </p>
                            </div>
                        </div>
                        <button onclick='openQuickManageModal(<?php echo json_encode($u); ?>)' class="px-3 py-1 rounded-lg text-sm font-medium transition" style="border: 2px solid var(--primary-green); color: var(--primary-green);">
                            Manage
                        </button>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Challenge Stats -->
            <div class="admin-card">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold" style="color: var(--text-primary)">
                        <i data-lucide="trending-up" class="w-5 h-5 inline mr-2" style="color: var(--primary-green)"></i>
                        Challenge Statistics
                    </h3>
                    <a href="managechallenges.php" class="px-4 py-2 rounded-lg font-medium transition text-sm" style="background-color: var(--light-green); color: var(--dark-green);">
                        Manage Challenges
                    </a>
                </div>
                
                <div class="space-y-4">
                    <?php while ($challenge = $challengeStats->fetch_assoc()): ?>
                    <div class="p-3 rounded-lg" style="background-color: var(--bg-secondary)">
                        <div class="flex items-center justify-between mb-2">
                            <p class="font-semibold" style="color: var(--text-primary)">
                                <?php echo htmlspecialchars($challenge['challenge_name']); ?>
                            </p>
                            <span class="text-sm font-bold" style="color: var(--primary-green)">
                                <?php echo $challenge['participants']; ?> users
                            </span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                            <div class="h-2 rounded-full" style="background: linear-gradient(90deg, var(--primary-green), var(--dark-green)); width: <?php echo min(100, ($challenge['participants'] / max(1, $usersCount)) * 100); ?>%"></div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <!-- Bottom Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Community Posts -->
            <div class="admin-card">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold" style="color: var(--text-primary)">
                        <i data-lucide="message-square" class="w-5 h-5 inline mr-2" style="color: var(--primary-green)"></i>
                        Recent Posts
                    </h3>
                </div>
                
                <!-- Create Post Form -->
                <form method="POST" class="mb-4">
                    <textarea name="post_content" rows="3" class="w-full p-3 rounded-lg border-2 transition" style="border-color: var(--border-color); background-color: var(--bg-secondary); color: var(--text-primary);" placeholder="Share an update with the community..." required></textarea>
                    <button type="submit" name="create_post" class="mt-2 px-4 py-2 rounded-lg font-medium transition" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="send" class="w-4 h-4 inline mr-2"></i>
                        Post
                    </button>
                </form>
                
                <div class="space-y-3">
                    <?php while ($post = $recentPosts->fetch_assoc()): ?>
                    <div class="p-3 rounded-lg border" style="background-color: var(--bg-secondary); border-color: var(--border-color)">
                        <div class="flex items-start justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full flex items-center justify-center text-white text-xs font-bold" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                                    <?php echo strtoupper(substr($post['first_name'], 0, 1)); ?>
                                </div>
                                <span class="text-sm font-semibold" style="color: var(--text-primary)">
                                    <?php echo htmlspecialchars($post['first_name']); ?>
                                </span>
                            </div>
                            <a href="?delete_post=<?php echo $post['postID']; ?>" 
                               onclick="return confirm('Delete this post?')"
                               class="text-red-600 hover:text-red-800 transition">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </a>
                        </div>
                        <p class="text-sm" style="color: var(--text-secondary)">
                            <?php echo htmlspecialchars(substr($post['content'], 0, 80)) . '...'; ?>
                        </p>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="admin-card">
                <h3 class="text-xl font-bold mb-6" style="color: var(--text-primary)">
                    <i data-lucide="zap" class="w-5 h-5 inline mr-2" style="color: var(--primary-green)"></i>
                    Quick Actions
                </h3>
                
                <div class="space-y-3">
                    <a href="managechallenges.php" class="block w-full p-4 rounded-lg text-left font-medium transition hover:translate-x-1" style="background-color: var(--light-green); color: var(--dark-green); text-decoration: none;">
                        <i data-lucide="plus-circle" class="w-5 h-5 inline mr-2"></i>
                        Create Challenge
                    </a>
                    <a href="manageusers.php" class="block w-full p-4 rounded-lg text-left font-medium transition hover:translate-x-1" style="background-color: var(--light-green); color: var(--dark-green); text-decoration: none;">
                        <i data-lucide="users" class="w-5 h-5 inline mr-2"></i>
                        Manage Users & Credentials
                    </a>
                    <a href="leaderboard.php" class="block w-full p-4 rounded-lg text-left font-medium transition hover:translate-x-1" style="background-color: var(--light-green); color: var(--dark-green); text-decoration: none;">
                        <i data-lucide="trophy" class="w-5 h-5 inline mr-2"></i>
                        View Leaderboard
                    </a>
                    <button onclick="openReportModal()" class="w-full p-4 rounded-lg text-left font-medium transition hover:translate-x-1" style="background-color: var(--light-green); color: var(--dark-green);">
                        <i data-lucide="file-text" class="w-5 h-5 inline mr-2"></i>
                        Generate Reports
                    </button>
                </div>
            </div>

            <!-- System Status -->
            <div class="admin-card">
                <h3 class="text-xl font-bold mb-6" style="color: var(--text-primary)">
                    <i data-lucide="activity" class="w-5 h-5 inline mr-2" style="color: var(--primary-green)"></i>
                    System Status
                </h3>
                
                <div class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm" style="color: var(--text-secondary)">Database</span>
                            <span class="text-sm font-bold" style="color: var(--primary-green)">Healthy</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                            <div class="bg-gradient-to-r from-green-500 to-green-600 h-2 rounded-full" style="width: 95%"></div>
                        </div>
                    </div>
                    
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm" style="color: var(--text-secondary)">Server Load</span>
                            <span class="text-sm font-bold" style="color: var(--primary-green)">Normal</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                            <div class="bg-gradient-to-r from-green-500 to-green-600 h-2 rounded-full" style="width: 60%"></div>
                        </div>
                    </div>
                    
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm" style="color: var(--text-secondary)">Active Sessions</span>
                            <span class="text-sm font-bold" style="color: var(--primary-green)"><?php echo $usersCount; ?></span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                            <div class="bg-gradient-to-r from-green-500 to-green-600 h-2 rounded-full" style="width: 78%"></div>
                        </div>
                    </div>
                    
                    <div class="mt-4 p-3 rounded-lg" style="background-color: var(--light-green)">
                        <p class="text-sm font-semibold" style="color: var(--dark-green)">
                            <i data-lucide="check-circle" class="w-4 h-4 inline mr-2"></i>
                            All systems operational
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Recent Reports -->
            <?php if ($recentReports && $recentReports->num_rows > 0): ?>
            <div class="admin-card">
                <h3 class="text-xl font-bold mb-6" style="color: var(--text-primary)">
                    <i data-lucide="file-text" class="w-5 h-5 inline mr-2" style="color: var(--primary-green)"></i>
                    Recent Reports
                </h3>
                
                <div class="space-y-3">
                    <?php while ($report = $recentReports->fetch_assoc()): ?>
                    <div class="p-3 rounded-lg border hover:shadow-md transition" style="background-color: var(--bg-secondary); border-color: var(--border-color)">
                        <div class="flex items-start justify-between mb-2">
                            <div class="flex-1">
                                <p class="font-semibold text-sm" style="color: var(--text-primary)">
                                    <i data-lucide="file" class="w-3 h-3 inline mr-1" style="color: var(--primary-green)"></i>
                                    <?php echo htmlspecialchars($report['report_type']); ?>
                                </p>
                                <p class="text-xs mt-1" style="color: var(--text-secondary)">
                                    <?php echo htmlspecialchars($report['building_name'] ?? 'All Buildings'); ?> • <?php echo htmlspecialchars($report['date_range']); ?>
                                </p>
                            </div>
                            <span class="text-xs px-2 py-1 rounded" style="background-color: var(--light-green); color: var(--dark-green);">
                                <?php echo date('M j', strtotime($report['generated_date'])); ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs" style="color: var(--text-secondary)">
                            <span>By: <?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?></span>
                            <span><?php echo date('g:i A', strtotime($report['generated_date'])); ?></span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                
                <button onclick="openReportModal()" class="w-full mt-4 px-4 py-2 rounded-lg font-medium transition" style="background-color: var(--light-green); color: var(--dark-green);">
                    <i data-lucide="plus" class="w-4 h-4 inline mr-2"></i>
                    Generate New Report
                </button>
            </div>
            <?php else: ?>
            <div class="admin-card">
                <h3 class="text-xl font-bold mb-4" style="color: var(--text-primary)">
                    <i data-lucide="file-text" class="w-5 h-5 inline mr-2" style="color: var(--primary-green)"></i>
                    Recent Reports
                </h3>
                <div class="text-center py-8">
                    <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3" style="color: var(--text-secondary)"></i>
                    <p class="text-sm" style="color: var(--text-secondary)">No reports generated yet</p>
                    <button onclick="openReportModal()" class="mt-4 px-4 py-2 rounded-lg font-medium transition" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="plus" class="w-4 h-4 inline mr-2"></i>
                        Generate Your First Report
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Report Generation Modal -->
    <div id="reportModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background-color: var(--bg-main); border-radius: 1rem; padding: 2rem; max-width: 600px; width: 90%;">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-2xl font-bold" style="color: var(--text-primary)">
                    <i data-lucide="file-text" class="w-6 h-6 inline mr-2" style="color: var(--primary-green)"></i>
                    Generate Report
                </h3>
                <button onclick="closeReportModal()" class="text-2xl" style="color: var(--text-secondary)">×</button>
            </div>
            
            <form id="reportForm" method="GET" action="generate_report.php" target="_blank">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Report Type</label>
                        <select name="report_type" class="w-full p-3 rounded-lg border-2" style="border-color: var(--border-color); background-color: var(--bg-secondary); color: var(--text-primary);" required>
                            <option value="Usage Analysis">Usage Analysis</option>
                            <option value="Cost Breakdown">Cost Breakdown</option>
                            <option value="Executive Summary">Executive Summary</option>
                            <option value="Carbon Footprint">Carbon Footprint</option>
                            <option value="Anomaly Report">Anomaly Report</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Date Range</label>
                        <select name="date_range" class="w-full p-3 rounded-lg border-2" style="border-color: var(--border-color); background-color: var(--bg-secondary); color: var(--text-primary);" required>
                            <option value="Today">Today</option>
                            <option value="Yesterday">Yesterday</option>
                            <option value="Last 7 Days">Last 7 Days</option>
                            <option value="Last 30 Days">Last 30 Days</option>
                            <option value="Last Month">Last Month</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Building</label>
                        <select name="building_id" class="w-full p-3 rounded-lg border-2" style="border-color: var(--border-color); background-color: var(--bg-secondary); color: var(--text-primary);" required>
                            <option value="0">All Buildings</option>
                            <?php 
                            if ($buildings && $buildings->num_rows > 0) {
                                mysqli_data_seek($buildings, 0);
                                while ($b = $buildings->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $b['buildingID']; ?>"><?php echo htmlspecialchars($b['building_name']); ?></option>
                            <?php 
                                endwhile;
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Include Sections</label>
                        <select name="sections" class="w-full p-3 rounded-lg border-2" style="border-color: var(--border-color); background-color: var(--bg-secondary); color: var(--text-primary);" required>
                            <option value="Full Report">Full Report</option>
                            <option value="Summary">Summary Only</option>
                            <option value="Charts Only">Charts Only</option>
                            <option value="Tables Only">Tables Only</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="w-full px-4 py-3 rounded-lg font-semibold" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="download" class="w-5 h-5 inline mr-2"></i>
                        Download PDF Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Quick User Management Modal -->
    <div id="quickManageModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background-color: var(--bg-main); border-radius: 1rem; padding: 2rem; max-width: 500px; width: 90%;">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold" style="color: var(--text-primary)">
                    <i data-lucide="user-cog" class="w-6 h-6 inline mr-2" style="color: var(--primary-green)"></i>
                    Quick Manage User
                </h3>
                <button onclick="closeQuickManageModal()" class="text-2xl" style="color: var(--text-secondary)">×</button>
            </div>
            
            <div class="mb-4 p-3 rounded-lg" style="background-color: var(--bg-secondary)">
                <p class="font-bold" style="color: var(--text-primary)" id="quickModalUserName"></p>
                <p class="text-sm" style="color: var(--text-secondary)" id="quickModalUserEmail"></p>
            </div>
            
            <form method="POST">
                <input type="hidden" name="userID" id="quickModalUserID">
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Change Role</label>
                    <select name="roleID" id="quickModalRoleID" class="w-full p-3 rounded-lg border-2" style="border-color: var(--border-color); background-color: var(--bg-secondary); color: var(--text-primary);">
                        <?php foreach ($rolesArray as $role): ?>
                        <option value="<?php echo $role['roleID']; ?>">
                            <?php echo htmlspecialchars($role['role_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-3">
                    <button type="submit" name="quick_update_role" class="flex-1 px-4 py-2 rounded-lg font-semibold" style="background-color: var(--primary-green); color: white;">
                        Update Role
                    </button>
                    <a href="manageusers.php" class="px-4 py-2 rounded-lg font-semibold text-center" style="border: 2px solid var(--primary-green); color: var(--primary-green); text-decoration: none;">
                        Full Management
                    </a>
                </div>
            </form>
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
        
        (function() {
            const savedTheme = localStorage.getItem('eco-normies-theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
        
        function openQuickManageModal(userData) {
            document.getElementById('quickModalUserName').textContent = userData.first_name + ' ' + userData.last_name;
            document.getElementById('quickModalUserEmail').textContent = userData.email_address;
            document.getElementById('quickModalUserID').value = userData.userID;
            document.getElementById('quickModalRoleID').value = userData.roleID;
            
            const modal = document.getElementById('quickManageModal');
            modal.style.display = 'flex';
            lucide.createIcons();
        }
        
        function closeQuickManageModal() {
            document.getElementById('quickManageModal').style.display = 'none';
        }
        
        function openReportModal() {
            document.getElementById('reportModal').style.display = 'flex';
            lucide.createIcons();
        }
        
        function closeReportModal() {
            document.getElementById('reportModal').style.display = 'none';
        }
        
        document.getElementById('reportModal').addEventListener('click', function(e) {
            if (e.target === this) closeReportModal();
        });
        
        function openReportModal() {
            document.getElementById('reportModal').style.display = 'flex';
            lucide.createIcons();
        }
        
        function closeReportModal() {
            document.getElementById('reportModal').style.display = 'none';
        }
        
        document.getElementById('quickManageModal').addEventListener('click', function(e) {
            if (e.target === this) closeQuickManageModal();
        });
        
        document.getElementById('reportModal').addEventListener('click', function(e) {
            if (e.target === this) closeReportModal();
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
