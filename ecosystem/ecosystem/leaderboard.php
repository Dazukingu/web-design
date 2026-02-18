<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user = getCurrentUser();
$userID = getCurrentUserID();

// Get leaderboard with rankings
$leaderboardQuery = "
    SELECT 
        up.userID, 
        up.first_name, 
        up.last_name,
        up.email_address,
        COALESCE(SUM(r.points_earned), 0) as total_points,
        COUNT(DISTINCT uc.challengeID) as challenges_completed,
        COUNT(DISTINCT em.monitorID) as logs_count
    FROM userprofile up
    LEFT JOIN reward r ON up.userID = r.userID
    LEFT JOIN userchallenge uc ON up.userID = uc.userID AND uc.status = 'completed'
    LEFT JOIN energymonitor em ON up.userID = em.userID
    GROUP BY up.userID
    ORDER BY total_points DESC
    LIMIT 50
";
$leaderboard = $conn->query($leaderboardQuery);

// Get current user's rank - simplified to avoid SQL syntax issues
$userTotalPoints = $conn->query("SELECT COALESCE(SUM(points_earned), 0) as total FROM reward WHERE userID = $userID")->fetch_assoc()['total'];
$userRankQuery = "SELECT COUNT(*) + 1 as user_rank FROM (SELECT userID, SUM(points_earned) as total FROM reward GROUP BY userID) as rankings WHERE total > $userTotalPoints";
$userRank = $conn->query($userRankQuery)->fetch_assoc();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard - Eco-Normies</title>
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
        
        .rank-card {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-radius: 0.75rem;
            background-color: var(--bg-secondary);
            border: 2px solid var(--border-color);
            transition: all 0.3s;
        }
        
        .rank-card:hover {
            transform: translateX(4px);
            border-color: var(--primary-green);
        }
        
        .rank-card.current-user {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(22, 163, 74, 0.05) 100%);
            border-color: var(--primary-green);
        }
        
        .rank-badge {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.25rem;
        }
        
        .rank-1 {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: white;
        }
        
        .rank-2 {
            background: linear-gradient(135deg, #9ca3af 0%, #6b7280 100%);
            color: white;
        }
        
        .rank-3 {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: white;
        }
        
        .rank-other {
            background-color: var(--bg-main);
            color: var(--text-secondary);
            border: 2px solid var(--border-color);
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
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
                <!-- Left: Logo and Brand -->
                <div class="flex items-center gap-4">
                    <a href="home.php" class="flex items-center gap-3">
                        <img src="logo.png" alt="Eco-Normies" class="h-12 w-12 object-contain" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22%2322c55e%22/%3E%3Cpath d=%22M30 50 L50 30 L70 50 L50 70 Z%22 fill=%22white%22/%3E%3C/svg%3E'">
                        <h1 class="text-xl font-bold" style="color: var(--text-primary);">Eco-Normies</h1>
                    </a>
                </div>
                
                <!-- Center: Navigation Links -->
                <div class="flex items-center gap-8">
                    <a href="home.php" class="hover:opacity-70 transition" style="color: var(--text-secondary);">Home</a>
                    <a href="<?php echo ($user['roleID'] == 2) ? 'admindashboard.php' : (($user['roleID'] == 3) ? 'officerdashboard.php' : 'dashboard.php'); ?>" class="hover:opacity-70 transition" style="color: var(--text-secondary);">Dashboard</a>
                    <a href="managechallenges.php" class="hover:opacity-70 transition" style="color: var(--text-secondary);">Challenges</a>
                    <a href="leaderboard.php" class="font-semibold" style="color: var(--primary-green);">Leaderboard</a>
                </div>
                
                <!-- Right: Theme Toggle + Profile Dropdown -->
                <div class="flex items-center gap-4">
                    <!-- Theme Toggle -->
                    <div class="flex items-center gap-2">
                        <i data-lucide="sun" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                        <div class="theme-toggle" onclick="toggleTheme()"></div>
                        <i data-lucide="moon" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                    </div>
                    
                    <!-- Profile Dropdown -->
                    <div class="relative">
                        <button onclick="toggleProfileDropdown()" class="flex items-center gap-3 hover:opacity-80 transition">
                            <span class="font-medium" style="color: var(--text-primary);"><?php echo htmlspecialchars($user['first_name']); ?></span>
                            <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold text-lg" style="background-color: var(--primary-green);">
                                <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                            </div>
                            <i data-lucide="chevron-down" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                        </button>
                        
                        <!-- Dropdown Menu -->
                        <div id="profileDropdown" class="absolute right-0 mt-2 w-64 rounded-lg shadow-xl hidden" style="background-color: var(--bg-main); border: 1px solid var(--border-color); z-index: 1000;">
                            <div class="p-4 border-b" style="border-color: var(--border-color);">
                                <p class="font-semibold" style="color: var(--text-primary);"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                                <p class="text-sm" style="color: var(--text-secondary);"><?php echo htmlspecialchars($user['email_address']); ?></p>
                                <p class="text-xs mt-1 px-2 py-1 rounded inline-block" style="background-color: rgba(34, 197, 94, 0.2); color: var(--primary-green);">
                                    <?php 
                                    if ($user['roleID'] == 2) echo 'Administrator';
                                    elseif ($user['roleID'] == 3) echo 'Energy Officer';
                                    else echo 'Student';
                                    ?>
                                </p>
                            </div>
                            
                            <div class="py-2">
                                <a href="<?php echo ($user['roleID'] == 2) ? 'admindashboard.php' : (($user['roleID'] == 3) ? 'officerdashboard.php' : 'dashboard.php'); ?>" class="flex items-center gap-3 px-4 py-3 hover:opacity-70 transition" style="color: var(--text-primary);">
                                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                                    <span>Dashboard</span>
                                </a>
                                <a href="managechallenges.php" class="flex items-center gap-3 px-4 py-3 hover:opacity-70 transition" style="color: var(--text-primary);">
                                    <i data-lucide="target" class="w-5 h-5"></i>
                                    <span>Challenges</span>
                                </a>
                                <a href="leaderboard.php" class="flex items-center gap-3 px-4 py-3 hover:opacity-70 transition" style="color: var(--text-primary);">
                                    <i data-lucide="trophy" class="w-5 h-5"></i>
                                    <span>Leaderboard</span>
                                </a>
                                <a href="settings.php" class="flex items-center gap-3 px-4 py-3 hover:opacity-70 transition" style="color: var(--text-primary);">
                                    <i data-lucide="settings" class="w-5 h-5"></i>
                                    <span>Settings</span>
                                </a>
                            </div>
                            
                            <div class="border-t py-2" style="border-color: var(--border-color);">
                                <a href="logout.php" class="flex items-center gap-3 px-4 py-3 hover:opacity-70 transition" style="color: #ef4444;">
                                    <i data-lucide="log-out" class="w-5 h-5"></i>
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
        <!-- Your Rank Card -->
        <div class="card mb-8">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-full flex items-center justify-center text-white text-2xl font-bold" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                        <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <p class="text-sm" style="color: var(--text-secondary)">Your Current Rank</p>
                        <p class="text-3xl font-bold" style="color: var(--text-primary)">#<?php echo $userRank['user_rank'] ?? 'N/A'; ?></p>
                    </div>
                </div>
                
                <div class="flex gap-6">
                    <div class="text-center">
                        <p class="text-2xl font-bold" style="color: var(--primary-green)">
                            <?php 
                            $conn2 = getDBConnection();
                            $stmt = $conn2->prepare("SELECT COALESCE(SUM(points_earned), 0) as total FROM reward WHERE userID = ?");
                            $stmt->bind_param("i", $userID);
                            $stmt->execute();
                            echo $stmt->get_result()->fetch_assoc()['total'];
                            $stmt->close();
                            $conn2->close();
                            ?>
                        </p>
                        <p class="text-sm" style="color: var(--text-secondary)">Points</p>
                    </div>
                    
                    <div class="text-center">
                        <p class="text-2xl font-bold" style="color: var(--primary-green)">
                            <?php 
                            $conn3 = getDBConnection();
                            $stmt = $conn3->prepare("SELECT COUNT(*) as count FROM userchallenge WHERE userID = ? AND status = 'completed'");
                            $stmt->bind_param("i", $userID);
                            $stmt->execute();
                            echo $stmt->get_result()->fetch_assoc()['count'];
                            $stmt->close();
                            $conn3->close();
                            ?>
                        </p>
                        <p class="text-sm" style="color: var(--text-secondary)">Challenges</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Leaderboard -->
        <div class="card">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold" style="color: var(--text-primary)">
                    <i data-lucide="trophy" class="w-6 h-6 inline mr-2" style="color: var(--primary-green)"></i>
                    Top Energy Savers
                </h2>
                
                <button onclick="location.reload()" class="px-4 py-2 rounded-lg font-medium transition border-2" style="border-color: var(--border-color); color: var(--text-secondary);">
                    <i data-lucide="refresh-cw" class="w-4 h-4 inline mr-2"></i>
                    Refresh
                </button>
            </div>
            
            <div class="space-y-3">
                <?php 
                $rank = 1;
                while ($leader = $leaderboard->fetch_assoc()): 
                $isCurrentUser = $leader['userID'] == $userID;
                $rankClass = '';
                if ($rank == 1) $rankClass = 'rank-1';
                elseif ($rank == 2) $rankClass = 'rank-2';
                elseif ($rank == 3) $rankClass = 'rank-3';
                else $rankClass = 'rank-other';
                ?>
                <div class="rank-card <?php echo $isCurrentUser ? 'current-user' : ''; ?>">
                    <div class="rank-badge <?php echo $rankClass; ?>">
                        <?php if ($rank <= 3): ?>
                            <i data-lucide="crown" class="w-6 h-6"></i>
                        <?php else: ?>
                            #<?php echo $rank; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="avatar">
                        <?php echo strtoupper(substr($leader['first_name'], 0, 1)); ?>
                    </div>
                    
                    <div class="flex-1">
                        <p class="font-bold" style="color: var(--text-primary)">
                            <?php echo htmlspecialchars($leader['first_name'] . ' ' . $leader['last_name']); ?>
                            <?php if ($isCurrentUser): ?>
                                <span class="text-sm font-semibold" style="color: var(--primary-green)">(You)</span>
                            <?php endif; ?>
                        </p>
                        <div class="flex gap-4 text-xs mt-1" style="color: var(--text-secondary)">
                            <span><i data-lucide="target" class="w-3 h-3 inline"></i> <?php echo $leader['challenges_completed']; ?> challenges</span>
                            <span><i data-lucide="activity" class="w-3 h-3 inline"></i> <?php echo $leader['logs_count']; ?> logs</span>
                        </div>
                    </div>
                    
                    <div class="text-right">
                        <p class="text-xl font-bold" style="color: var(--text-primary)"><?php echo number_format($leader['total_points']); ?></p>
                        <p class="text-xs" style="color: var(--text-secondary)">points</p>
                    </div>
                </div>
                <?php 
                $rank++;
                endwhile; 
                ?>
                
                <?php if ($leaderboard->num_rows == 0): ?>
                <div class="text-center py-12">
                    <i data-lucide="users" class="w-16 h-16 mx-auto mb-4" style="color: var(--text-secondary)"></i>
                    <p style="color: var(--text-secondary)">No users in leaderboard yet. Be the first!</p>
                </div>
                <?php endif; ?>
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
        
        // Profile Dropdown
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
