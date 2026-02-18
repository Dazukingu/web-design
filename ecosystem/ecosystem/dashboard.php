<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user = getCurrentUser();
$userID = getCurrentUserID();

// Redirect admins/officers to admin dashboard
if ($user['roleID'] == 2 || $user['roleID'] == 3) {
    header('Location: admindashboard.php');
    exit();
}

// Fetch user statistics
$energyStats = [
    'total_saved' => 0,
    'co2_reduced' => 0,
    'current_streak' => 0,
    'green_points' => 0,
    'active_days' => 0
];

// Get energy monitoring data
$monitorQuery = "SELECT SUM(current_usage) as total_usage, COUNT(DISTINCT DATE(timestamp)) as active_days 
                 FROM energymonitor WHERE userID = ? AND timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$stmt = $conn->prepare($monitorQuery);
$stmt->bind_param("i", $userID);
$stmt->execute();
$monitorResult = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get user dashboard data
$dashQuery = "SELECT energy_usage, carbon_saved FROM userdashboard WHERE userID = ? ORDER BY dashboardID DESC LIMIT 1";
$stmt = $conn->prepare($dashQuery);
$stmt->bind_param("i", $userID);
$stmt->execute();
$dashResult = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get rewards/points
$rewardQuery = "SELECT SUM(points_earned) as total_points FROM reward WHERE userID = ?";
$stmt = $conn->prepare($rewardQuery);
$stmt->bind_param("i", $userID);
$stmt->execute();
$rewardResult = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Calculate statistics - USE REAL DATA, NOT FAKE FALLBACKS
$energyStats['total_saved'] = round($monitorResult['total_usage'] ?? 0, 1);
$energyStats['co2_reduced'] = round(($monitorResult['total_usage'] ?? 0) * 0.5, 0); // 0.5 kg CO2 per kWh
$energyStats['active_days'] = $monitorResult['active_days'] ?? 0;
$energyStats['green_points'] = $rewardResult['total_points'] ?? 0;

// Calculate current streak (consecutive days with energy logs)
$streakQuery = "SELECT DATE(timestamp) as log_date 
                FROM energymonitor 
                WHERE userID = ? 
                ORDER BY timestamp DESC";
$stmt = $conn->prepare($streakQuery);
$stmt->bind_param("i", $userID);
$stmt->execute();
$streakResult = $stmt->get_result();

$currentStreak = 0;
$lastDate = null;
while ($row = $streakResult->fetch_assoc()) {
    $logDate = new DateTime($row['log_date']);
    
    if ($lastDate === null) {
        // First entry
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        $logDate->setTime(0, 0, 0);
        
        // Only count if logged today or yesterday
        $diff = $today->diff($logDate)->days;
        if ($diff <= 1) {
            $currentStreak = 1;
            $lastDate = $logDate;
        } else {
            break; // Streak broken
        }
    } else {
        // Check if consecutive day
        $diff = $lastDate->diff($logDate)->days;
        if ($diff === 1) {
            $currentStreak++;
            $lastDate = $logDate;
        } else {
            break; // Streak broken
        }
    }
}
$stmt->close();

$energyStats['current_streak'] = $currentStreak;

// Get recent achievements
$achievementQuery = "SELECT * FROM reward WHERE userID = ? ORDER BY date_earned DESC LIMIT 5";
$stmt = $conn->prepare($achievementQuery);
$stmt->bind_param("i", $userID);
$stmt->execute();
$achievements = $stmt->get_result();
$stmt->close();

// Get active challenges
$challengeQuery = "SELECT ec.*, uc.status, uc.date_joined 
                   FROM userchallenge uc 
                   JOIN energychallenge ec ON uc.challengeID = ec.challengeID 
                   WHERE uc.userID = ? ORDER BY uc.date_joined DESC";
$stmt = $conn->prepare($challengeQuery);
$stmt->bind_param("i", $userID);
$stmt->execute();
$challenges = $stmt->get_result();
$stmt->close();

// Get community posts
$postQuery = "SELECT cp.*, up.first_name, up.last_name 
              FROM communitypost cp 
              JOIN userprofile up ON cp.userID = up.userID 
              ORDER BY cp.date_posted DESC LIMIT 10";
$posts = $conn->query($postQuery);

// Get leaderboard
$leaderboardQuery = "SELECT up.userID, up.first_name, up.last_name, 
                     COALESCE(SUM(r.points_earned), 0) as total_points
                     FROM userprofile up
                     LEFT JOIN reward r ON up.userID = r.userID
                     GROUP BY up.userID
                     ORDER BY total_points DESC
                     LIMIT 10";
$leaderboard = $conn->query($leaderboardQuery);

// Get notifications
$notifQuery = "SELECT * FROM notifications WHERE userID = ? ORDER BY date_sent DESC LIMIT 5";
$stmt = $conn->prepare($notifQuery);
$stmt->bind_param("i", $userID);
$stmt->execute();
$notifications = $stmt->get_result();
$stmt->close();

// Get educational content
$contentQuery = "SELECT * FROM educationalcontent ORDER BY date_published DESC LIMIT 6";
$educationalContent = $conn->query($contentQuery);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eco-Normies Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap');
        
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
            transition: background-color 0.3s, color 0.3s;
        }
        
        .mono-font { font-family: 'Space Mono', monospace; }
        
        .bg-main { background-color: var(--bg-main); }
        .bg-secondary { background-color: var(--bg-secondary); }
        .text-primary { color: var(--text-primary); }
        .text-secondary { color: var(--text-secondary); }
        .border-custom { border-color: var(--border-color); }
        
        .card {
            background-color: var(--bg-main);
            border: 1px solid var(--border-color);
            border-radius: 1rem;
            padding: 1.5rem;
            transition: all 0.3s;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(34, 197, 94, 0.1);
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%);
            color: white;
            border-radius: 1.25rem;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
        
        .progress-ring {
            transition: stroke-dashoffset 0.5s;
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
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
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #ef4444;
            color: white;
            border-radius: 9999px;
            width: 18px;
            height: 18px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .challenge-card {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(22, 163, 74, 0.05) 100%);
            border: 2px solid var(--primary-green);
            border-radius: 1rem;
            padding: 1.25rem;
            transition: all 0.3s;
        }
        
        .challenge-card:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 20px -4px rgba(34, 197, 94, 0.3);
        }
        
        .energy-wave {
            animation: wave 3s ease-in-out infinite;
        }
        
        @keyframes wave {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .scroll-container {
            scrollbar-width: thin;
            scrollbar-color: var(--primary-green) var(--bg-secondary);
        }
        
        .scroll-container::-webkit-scrollbar {
            width: 6px;
        }
        
        .scroll-container::-webkit-scrollbar-track {
            background: var(--bg-secondary);
        }
        
        .scroll-container::-webkit-scrollbar-thumb {
            background-color: var(--primary-green);
            border-radius: 3px;
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .nav-link {
            color: var(--text-secondary);
            padding: 0.75rem 1.25rem;
            border-radius: 0.75rem;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }
        
        .nav-link:hover {
            background-color: var(--light-green);
            color: var(--primary-green);
        }
        
        .nav-link.active {
            background-color: var(--primary-green);
            color: white;
        }
        
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background-color: var(--bg-main);
            border-radius: 1rem;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .dropdown {
            position: relative;
        }
        
        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 0.5rem;
            background-color: var(--bg-main);
            border: 1px solid var(--border-color);
            border-radius: 0.75rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            min-width: 200px;
            z-index: 1000;
            animation: fadeInDropdown 0.2s ease-out;
        }
        
        @keyframes fadeInDropdown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Keep dropdown open when hovering over it or the trigger button */
        .dropdown:hover .dropdown-content,
        .dropdown-content:hover {
            display: block;
        }
        
        /* Add padding zone so dropdown doesn't close when moving mouse */
        .dropdown::after {
            content: '';
            position: absolute;
            right: 0;
            top: 100%;
            width: 100%;
            height: 0.5rem;
        }
        
        .dropdown-item {
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-primary);
            transition: all 0.2s;
            text-decoration: none;
        }
        
        .dropdown-item:hover {
            background-color: var(--light-green);
            color: var(--primary-green);
        }
        
        .dropdown-item:first-child {
            border-radius: 0.75rem 0.75rem 0 0;
        }
        
        .dropdown-item:last-child {
            border-radius: 0 0 0.75rem 0.75rem;
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Navigation Header -->
    <nav class="bg-main border-b border-custom sticky top-0 z-50">
        <div class="container mx-auto px-4 py-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <a href="home.php">
                        <img src="logo.png" alt="Eco-Normies" class="h-12 w-12 object-contain cursor-pointer" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22%2322c55e%22/%3E%3Cpath d=%22M30 50 L50 30 L70 50 L50 70 Z%22 fill=%22white%22/%3E%3C/svg%3E'">
                    </a>
                    <div>
                        <h1 class="text-xl font-bold text-primary">Eco-Normies</h1>
                        <p class="text-xs text-secondary">Saving energy, one campus at a time.</p>
                    </div>
                </div>
                
                <!-- Desktop Navigation -->
                <div class="hidden md:flex items-center gap-6">
                    <a href="home.php" class="nav-link">
                        <i data-lucide="home" class="w-5 h-5"></i>
                        <span>Home</span>
                    </a>
                    <a href="dashboard.php" class="nav-link active">
                        <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="challenges.php" class="nav-link">
                        <i data-lucide="target" class="w-5 h-5"></i>
                        <span>Challenges</span>
                    </a>
                </div>
                
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-2">
                        <i data-lucide="sun" class="w-4 h-4 text-secondary"></i>
                        <div class="theme-toggle" onclick="toggleTheme()"></div>
                        <i data-lucide="moon" class="w-4 h-4 text-secondary"></i>
                    </div>
                    
                    <button class="relative p-2 hover:bg-secondary rounded-lg transition" onclick="toggleNotifications()">
                        <i data-lucide="bell" class="w-5 h-5 text-secondary"></i>
                        <span class="notification-badge">3</span>
                    </button>
                    
                    <!-- User Dropdown -->
                    <div class="relative dropdown">
                        <button class="flex items-center gap-3 hover:opacity-80 transition">
                            <div class="text-right hidden md:block">
                                <p class="text-sm font-semibold text-primary"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                                <p class="text-xs text-secondary"><?php echo htmlspecialchars($user['email_address']); ?></p>
                            </div>
                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-green-400 to-green-600 flex items-center justify-center text-white font-bold">
                                <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                            </div>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-secondary"></i>
                        </button>
                        
                        <div class="dropdown-content">
                            <a href="dashboard.php" class="dropdown-item">
                                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                                Dashboard
                            </a>
                            <a href="challenges.php" class="dropdown-item">
                                <i data-lucide="target" class="w-4 h-4"></i>
                                Challenges
                            </a>
                            <a href="settings.php" class="dropdown-item">
                                <i data-lucide="settings" class="w-4 h-4"></i>
                                Settings
                            </a>
                            <div style="border-top: 1px solid var(--border-color); margin: 0.5rem 0;"></div>
                            <a href="logout.php" class="dropdown-item" style="color: #ef4444;">
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                                Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-6">
        <!-- Welcome Section -->
        <div class="mb-8 fade-in">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div>
                    <h2 class="text-3xl font-bold text-primary mb-2">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>! 👋</h2>
                    <p class="text-secondary">Here's your energy-saving progress</p>
                </div>
                <button onclick="refreshDashboardStats()" class="px-4 py-2 rounded-lg font-medium transition border-2 flex items-center gap-2" style="border-color: var(--primary-green); color: var(--primary-green);">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    Refresh Stats
                </button>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stat-card fade-in">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-2">
                        <i data-lucide="zap" class="w-8 h-8"></i>
                        <span class="text-sm opacity-80">12% from last week</span>
                    </div>
                    <p class="text-3xl font-bold mono-font mb-1"><span data-stat="energy-saved"><?php echo number_format($energyStats['total_saved']); ?></span> kWh</p>
                    <p class="text-sm opacity-90">Energy saved</p>
                </div>
            </div>
            
            <div class="stat-card fade-in" style="animation-delay: 0.1s;">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-2">
                        <i data-lucide="leaf" class="w-8 h-8"></i>
                        <span class="text-sm opacity-80">This month</span>
                    </div>
                    <p class="text-3xl font-bold mono-font mb-1"><span data-stat="co2-reduced"><?php echo number_format($energyStats['co2_reduced']); ?></span> kg</p>
                    <p class="text-sm opacity-90">CO₂ Reduced</p>
                </div>
            </div>
            
            <div class="stat-card fade-in" style="animation-delay: 0.2s;">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-2">
                        <i data-lucide="flame" class="w-8 h-8"></i>
                        <span class="text-sm opacity-80">Keep it up!</span>
                    </div>
                    <p class="text-3xl font-bold mono-font mb-1"><span data-stat="streak"><?php echo $energyStats['current_streak']; ?></span> days</p>
                    <p class="text-sm opacity-90">Current streak</p>
                </div>
            </div>
            
            <div class="stat-card fade-in" style="animation-delay: 0.3s;">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-2">
                        <i data-lucide="award" class="w-8 h-8"></i>
                        <span class="text-sm opacity-80">Rank #212</span>
                    </div>
                    <p class="text-3xl font-bold mono-font mb-1"><span data-stat="points"><?php echo number_format($energyStats['green_points']); ?></span></p>
                    <p class="text-sm opacity-90">Green Points</p>
                </div>
            </div>
        </div>

        <!-- Main Dashboard Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Real-Time Energy Monitor -->
            <div class="lg:col-span-2 card fade-in">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-primary flex items-center gap-2">
                        <i data-lucide="activity" class="w-6 h-6 text-green-500"></i>
                        Real-Time Energy Monitor
                    </h3>
                    <button onclick="showMoreMonitor()" class="text-sm text-green-500 hover:text-green-600 font-semibold flex items-center gap-1">
                        More <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="p-4 rounded-xl bg-gradient-to-br from-blue-50 to-blue-100 dark:from-blue-900/20 dark:to-blue-800/20">
                        <div class="flex items-center gap-3 mb-2">
                            <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center">
                                <i data-lucide="power" class="w-5 h-5 text-white"></i>
                            </div>
                            <div>
                                <p class="text-sm text-secondary">Overall Energy Consumed</p>
                                <p class="text-2xl font-bold text-primary">6.7kW</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-4 rounded-xl bg-gradient-to-br from-red-50 to-red-100 dark:from-red-900/20 dark:to-red-800/20">
                        <div class="flex items-center gap-3 mb-2">
                            <div class="w-10 h-10 rounded-full bg-red-500 flex items-center justify-center">
                                <i data-lucide="alert-circle" class="w-5 h-5 text-white"></i>
                            </div>
                            <div>
                                <p class="text-sm text-secondary">Overall Energy Wasted</p>
                                <p class="text-2xl font-bold text-primary">2.8kW</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-4 rounded-xl bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-800/20">
                        <div class="flex items-center gap-3 mb-2">
                            <div class="w-10 h-10 rounded-full bg-green-500 flex items-center justify-center">
                                <i data-lucide="trending-down" class="w-5 h-5 text-white"></i>
                            </div>
                            <div>
                                <p class="text-sm text-secondary">Total Carbon Footprint</p>
                                <p class="text-2xl font-bold text-primary">51.6kg</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-4 rounded-xl bg-green-50 dark:bg-green-900/10 border border-green-200 dark:border-green-800">
                    <div class="flex items-start gap-3">
                        <i data-lucide="lightbulb" class="w-5 h-5 text-green-600 mt-0.5"></i>
                        <div>
                            <p class="font-semibold text-green-900 dark:text-green-100 mb-1">Energy Tip</p>
                            <p class="text-sm text-green-700 dark:text-green-300">Your usage is 15% below campus average! Great job on keeping your energy consumption low.</p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-6">
                    <canvas id="energyChart" height="80"></canvas>
                </div>
            </div>

            <!-- Monthly Progress -->
            <div class="card fade-in">
                <h3 class="text-xl font-bold text-primary mb-6 flex items-center gap-2">
                    <i data-lucide="trending-up" class="w-6 h-6 text-green-500"></i>
                    Monthly Progress
                </h3>
                
                <div class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-secondary">Energy Reduction</span>
                            <span class="text-sm font-bold text-primary">324/400 kWh</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5">
                            <div class="bg-gradient-to-r from-green-500 to-green-600 h-2.5 rounded-full" style="width: 81%"></div>
                        </div>
                    </div>
                    
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-secondary">Active Days</span>
                            <span class="text-sm font-bold text-primary"><?php echo $energyStats['active_days']; ?>/25 days</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5 overflow-hidden">
                            <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-2.5 rounded-full" style="width: <?php echo min(100, ($energyStats['active_days']/25)*100); ?>%"></div>
                        </div>
                    </div>
                    
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-secondary">Challenges</span>
                            <span class="text-sm font-bold text-primary">5/8 Completed</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5">
                            <div class="bg-gradient-to-r from-purple-500 to-purple-600 h-2.5 rounded-full" style="width: 62.5%"></div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-6 p-4 rounded-xl bg-gradient-to-br from-purple-50 to-pink-50 dark:from-purple-900/20 dark:to-pink-900/20">
                    <h4 class="font-bold text-primary mb-3">Recent Achievements</h4>
                    <div class="space-y-3">
                        <?php 
                        $achCount = 0;
                        while ($ach = $achievements->fetch_assoc()): 
                            if ($achCount >= 2) break;
                            $achCount++;
                        ?>
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-yellow-400 to-orange-500 flex items-center justify-center">
                                <i data-lucide="trophy" class="w-5 h-5 text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-sm text-primary"><?php echo htmlspecialchars($ach['achievement_title']); ?></p>
                                <p class="text-xs text-secondary">Saved <?php echo $ach['points_earned']; ?> points</p>
                            </div>
                        </div>
                        <?php endwhile; ?>
                        
                        <?php if ($achCount === 0): ?>
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-yellow-400 to-orange-500 flex items-center justify-center">
                                <i data-lucide="trophy" class="w-5 h-5 text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-sm text-primary">Energy Saver</p>
                                <p class="text-xs text-secondary">Saved 300 kWh</p>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-green-400 to-green-600 flex items-center justify-center">
                                <i data-lucide="flame" class="w-5 h-5 text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-sm text-primary">20 Days Streak!</p>
                                <p class="text-xs text-secondary">Login for 20 days in a row</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Energy Saving Challenges -->
        <div class="card mb-8 fade-in">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-primary flex items-center gap-2">
                    <i data-lucide="target" class="w-6 h-6 text-green-500"></i>
                    Energy Saving Challenges
                </h3>
                <button onclick="showAllChallenges()" class="text-sm text-green-500 hover:text-green-600 font-semibold flex items-center gap-1">
                    View All <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php 
                $chalCount = 0;
                while ($chal = $challenges->fetch_assoc()): 
                    if ($chalCount >= 2) break;
                    $chalCount++;
                ?>
                <div class="challenge-card">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <h4 class="font-bold text-primary mb-1"><?php echo htmlspecialchars($chal['challenge_name']); ?></h4>
                            <p class="text-sm text-secondary"><?php echo htmlspecialchars($chal['description']); ?></p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300">
                            <?php echo ucfirst($chal['status']); ?>
                        </span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-secondary">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                        <span>Joined <?php echo date('M d, Y', strtotime($chal['date_joined'])); ?></span>
                    </div>
                </div>
                <?php endwhile; ?>
                
                <?php if ($chalCount === 0): ?>
                <div class="challenge-card">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <h4 class="font-bold text-primary mb-1">Constant Streak!</h4>
                            <p class="text-sm text-secondary">Login for 30 days in a row</p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300">
                            Active
                        </span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-secondary">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                        <span>15/30 days completed</span>
                    </div>
                </div>
                
                <div class="challenge-card">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <h4 class="font-bold text-primary mb-1">Superb Saver!</h4>
                            <p class="text-sm text-secondary">Save a total of 1 MW of energy</p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300">
                            Active
                        </span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-secondary">
                        <i data-lucide="zap" class="w-4 h-4"></i>
                        <span>324/1000 kWh saved</span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Community & Leaderboard -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Community Feed -->
            <div class="card fade-in">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-primary flex items-center gap-2">
                        <i data-lucide="users" class="w-6 h-6 text-green-500"></i>
                        Community
                    </h3>
                    <button onclick="openPostModal()" class="px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded-lg text-sm font-semibold flex items-center gap-2 transition">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Post
                    </button>
                </div>
                
                <div class="space-y-4 max-h-96 overflow-y-auto scroll-container">
                    <?php while ($post = $posts->fetch_assoc()): ?>
                    <div class="p-4 rounded-xl border border-custom bg-secondary">
                        <div class="flex items-start gap-3 mb-3">
                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-400 to-purple-500 flex items-center justify-center text-white font-bold">
                                <?php echo strtoupper(substr($post['first_name'], 0, 1)); ?>
                            </div>
                            <div class="flex-1">
                                <p class="font-semibold text-sm text-primary"><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></p>
                                <p class="text-xs text-secondary"><?php echo date('M d, Y', strtotime($post['date_posted'])); ?></p>
                            </div>
                        </div>
                        <p class="text-sm text-secondary"><?php echo htmlspecialchars($post['content']); ?></p>
                    </div>
                    <?php endwhile; ?>
                    
                    <?php if ($posts->num_rows === 0): ?>
                    <div class="text-center py-8">
                        <i data-lucide="message-circle" class="w-12 h-12 text-secondary mx-auto mb-3"></i>
                        <p class="text-secondary">No posts yet. Be the first to share!</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Leaderboard -->
            <div class="card fade-in">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-primary flex items-center gap-2">
                        <i data-lucide="trophy" class="w-6 h-6 text-green-500"></i>
                        Leaderboard
                    </h3>
                    <button class="text-sm text-green-500 hover:text-green-600 font-semibold">
                        View All
                    </button>
                </div>
                
                <div class="space-y-3">
                    <?php 
                    $rank = 1;
                    while ($leader = $leaderboard->fetch_assoc()): 
                    $isCurrentUser = $leader['userID'] == $userID;
                    ?>
                    <div class="flex items-center gap-3 p-3 rounded-xl <?php echo $isCurrentUser ? 'bg-green-50 dark:bg-green-900/20 border-2 border-green-500' : 'bg-secondary'; ?>">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm <?php 
                            if ($rank == 1) echo 'bg-gradient-to-br from-yellow-400 to-orange-500 text-white';
                            elseif ($rank == 2) echo 'bg-gradient-to-br from-gray-300 to-gray-400 text-white';
                            elseif ($rank == 3) echo 'bg-gradient-to-br from-amber-600 to-amber-700 text-white';
                            else echo 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300';
                        ?>">
                            #<?php echo $rank; ?>
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-sm text-primary">
                                <?php echo htmlspecialchars($leader['first_name'] . ' ' . $leader['last_name']); ?>
                                <?php if ($isCurrentUser) echo '<span class="text-green-600">(You)</span>'; ?>
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-primary"><?php echo number_format($leader['total_points']); ?></p>
                            <p class="text-xs text-secondary">points</p>
                        </div>
                    </div>
                    <?php 
                    $rank++;
                    endwhile; 
                    ?>
                </div>
            </div>
        </div>

        <!-- Educational Content -->
        <div class="card fade-in">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-primary flex items-center gap-2">
                    <i data-lucide="book-open" class="w-6 h-6 text-green-500"></i>
                    Educational Content
                </h3>
                <button onclick="showAllContent()" class="text-sm text-green-500 hover:text-green-600 font-semibold flex items-center gap-1">
                    View All <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php while ($content = $educationalContent->fetch_assoc()): ?>
                <div class="p-4 rounded-xl border border-custom bg-secondary hover:border-green-500 transition cursor-pointer">
                    <div class="flex items-start gap-3 mb-3">
                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-green-400 to-blue-500 flex items-center justify-center">
                            <i data-lucide="file-text" class="w-5 h-5 text-white"></i>
                        </div>
                        <div class="flex-1">
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                <?php echo htmlspecialchars($content['category']); ?>
                            </span>
                        </div>
                    </div>
                    <h4 class="font-bold text-primary mb-2"><?php echo htmlspecialchars($content['title']); ?></h4>
                    <div class="flex items-center gap-2 text-xs text-secondary">
                        <span><?php echo htmlspecialchars($content['author']); ?></span>
                        <span>•</span>
                        <span><?php echo date('M d, Y', strtotime($content['date_published'])); ?></span>
                    </div>
                </div>
                <?php endwhile; ?>
                
                <?php if ($educationalContent->num_rows === 0): ?>
                <div class="col-span-full text-center py-8">
                    <i data-lucide="book" class="w-12 h-12 text-secondary mx-auto mb-3"></i>
                    <p class="text-secondary">No content available yet.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Notifications Panel -->
    <div id="notificationsPanel" class="hidden fixed top-16 right-4 w-80 bg-main border border-custom rounded-xl shadow-xl p-4 z-50 max-h-96 overflow-y-auto scroll-container">
        <div class="flex items-center justify-between mb-4">
            <h4 class="font-bold text-primary">Notifications</h4>
            <button onclick="toggleNotifications()" class="text-secondary hover:text-primary">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        
        <div class="space-y-3">
            <?php 
            $notifications->data_seek(0);
            while ($notif = $notifications->fetch_assoc()): 
            ?>
            <div class="p-3 rounded-lg bg-secondary border border-custom">
                <p class="text-sm text-primary mb-1"><?php echo htmlspecialchars($notif['message']); ?></p>
                <p class="text-xs text-secondary"><?php echo date('M d, Y', strtotime($notif['date_sent'])); ?></p>
            </div>
            <?php endwhile; ?>
            
            <?php if ($notifications->num_rows === 0): ?>
            <div class="text-center py-4">
                <i data-lucide="bell-off" class="w-8 h-8 text-secondary mx-auto mb-2"></i>
                <p class="text-sm text-secondary">No new notifications</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Post Modal -->
    <div id="postModal" class="modal">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-xl font-bold text-primary">Create Post</h3>
                <button onclick="closePostModal()" class="text-secondary hover:text-primary">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <form id="postForm" onsubmit="submitPost(event)">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-secondary mb-2">What's on your mind?</label>
                    <textarea id="postContent" rows="4" class="w-full p-3 rounded-lg border border-custom bg-secondary text-primary focus:outline-none focus:ring-2 focus:ring-green-500" required></textarea>
                </div>
                
                <div class="flex gap-3">
                    <button type="submit" class="flex-1 px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded-lg font-semibold transition">
                        Post
                    </button>
                    <button type="button" onclick="closePostModal()" class="px-4 py-2 border border-custom text-secondary hover:text-primary rounded-lg font-semibold transition">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();
        
        // Theme Toggle
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('eco-normies-theme', newTheme);
        }
        
        // Load saved theme
        const savedTheme = localStorage.getItem('eco-normies-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
        
        // Notifications Toggle
        function toggleNotifications() {
            const panel = document.getElementById('notificationsPanel');
            panel.classList.toggle('hidden');
        }
        
        // Close notifications when clicking outside
        document.addEventListener('click', function(event) {
            const panel = document.getElementById('notificationsPanel');
            const bellButton = event.target.closest('[onclick="toggleNotifications()"]');
            
            if (!panel.contains(event.target) && !bellButton && !panel.classList.contains('hidden')) {
                panel.classList.add('hidden');
            }
        });
        
        // Post Modal
        function openPostModal() {
            document.getElementById('postModal').classList.add('show');
        }
        
        function closePostModal() {
            document.getElementById('postModal').classList.remove('show');
            document.getElementById('postForm').reset();
        }
        
        function submitPost(event) {
            event.preventDefault();
            const content = document.getElementById('postContent').value;
            
            fetch('api/create_post.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ content: content })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closePostModal();
                    location.reload();
                } else {
                    alert('Error creating post: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error);
            });
        }
        
        // Energy Chart
        const ctx = document.getElementById('energyChart').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(34, 197, 94, 0.3)');
        gradient.addColorStop(1, 'rgba(34, 197, 94, 0)');
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Energy Usage (kWh)',
                    data: [65, 59, 80, 81, 56, 55, 40],
                    fill: true,
                    backgroundColor: gradient,
                    borderColor: '#22c55e',
                    borderWidth: 3,
                    tension: 0.4,
                    pointBackgroundColor: '#22c55e',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        borderRadius: 8,
                        titleColor: '#fff',
                        bodyColor: '#fff'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            color: getComputedStyle(document.documentElement).getPropertyValue('--text-secondary')
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: getComputedStyle(document.documentElement).getPropertyValue('--text-secondary')
                        }
                    }
                }
            }
        });
        
        // Placeholder functions
        function showMoreMonitor() {
            alert('View detailed energy monitoring');
        }
        
        function showAllChallenges() {
            alert('View all challenges');
        }
        
        function showAllContent() {
            alert('View all educational content');
        }
        
        // Real-time dashboard updates
        function refreshDashboardStats() {
            console.log('Refreshing dashboard stats...');
            
            fetch('api/dashboard_stats.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const stats = data.data;
                        console.log('Stats received:', stats);
                        
                        // Update stat cards if elements exist
                        const energySavedEl = document.querySelector('[data-stat="energy-saved"]');
                        const co2ReducedEl = document.querySelector('[data-stat="co2-reduced"]');
                        const streakEl = document.querySelector('[data-stat="streak"]');
                        const pointsEl = document.querySelector('[data-stat="points"]');
                        
                        if (energySavedEl) {
                            energySavedEl.textContent = stats.energy_saved;
                            console.log('Updated energy saved to:', stats.energy_saved);
                        }
                        if (co2ReducedEl) {
                            co2ReducedEl.textContent = stats.co2_reduced;
                            console.log('Updated CO2 to:', stats.co2_reduced);
                        }
                        if (streakEl) {
                            streakEl.textContent = stats.current_streak;
                            console.log('Updated streak to:', stats.current_streak);
                        }
                        if (pointsEl) {
                            pointsEl.textContent = stats.green_points.toLocaleString();
                            console.log('Updated points to:', stats.green_points);
                        }
                        
                        // Show success feedback
                        //alert('✅ Stats refreshed successfully!');
                    } else {
                        console.error('API returned error:', data.message);
                        alert('❌ Error refreshing stats: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error refreshing stats:', error);
                    alert('❌ Network error refreshing stats');
                });
        }
        
        // Refresh stats every 60 seconds
        setInterval(refreshDashboardStats, 60000);
        
        // Initial load after 2 seconds
        setTimeout(refreshDashboardStats, 2000);
    </script>
</body>
</html>
