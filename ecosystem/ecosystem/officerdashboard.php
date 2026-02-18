<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$userID = getCurrentUserID();

// Check if user is energy officer (roleID = 3) or admin (roleID = 2)
if ($user['roleID'] != 3 && $user['roleID'] != 2) {
    header('Location: dashboard.php');
    exit();
}

$conn = getDBConnection();
$success = '';
$error = '';

// Handle recommendation posting
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_recommendation'])) {
    $content = trim($_POST['rec_content']);
    
    if (!empty($content)) {
        $stmt = $conn->prepare("INSERT INTO notifications (userID, message, date_sent, status) VALUES (1, ?, NOW(), 'Unread')");
        $message = "Recommendation from " . $user['first_name'] . ": " . $content;
        $stmt->bind_param("s", $message);
        
        if ($stmt->execute()) {
            $success = 'Recommendation sent to facilities!';
        } else {
            $error = 'Failed to send recommendation.';
        }
        $stmt->close();
    }
}

// Handle tip/post to community
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_tip'])) {
    $content = trim($_POST['tip_content']);
    
    if (!empty($content)) {
        $stmt = $conn->prepare("INSERT INTO communitypost (userID, content, date_posted) VALUES (?, ?, NOW())");
        $stmt->bind_param("is", $userID, $content);
        
        if ($stmt->execute()) {
            $success = 'Tip posted to community!';
        }
        $stmt->close();
    }
}

// Get statistics
$totalConsumption = $conn->query("SELECT SUM(current_usage) as total FROM energymonitor")->fetch_assoc()['total'] ?? 0;
$totalCarbon = $conn->query("SELECT SUM(carbon_saved) as total FROM userdashboard")->fetch_assoc()['total'] ?? 0;
$activeUsers = $conn->query("SELECT COUNT(DISTINCT userID) as count FROM energymonitor WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['count'] ?? 0;
$buildingsCount = $conn->query("SELECT COUNT(*) as count FROM building")->fetch_assoc()['count'] ?? 0;

// Get buildings list
$buildings = $conn->query("SELECT * FROM building");

// Get graph data (last 7 days)
$graphQuery = "SELECT DATE(timestamp) as date, AVG(current_usage) as avg_usage 
               FROM energymonitor 
               WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)
               GROUP BY DATE(timestamp) 
               ORDER BY date ASC";
$graphData = $conn->query($graphQuery);

$graphLabels = [];
$graphValues = [];
while ($row = $graphData->fetch_assoc()) {
    $graphLabels[] = date('D', strtotime($row['date']));
    $graphValues[] = round($row['avg_usage'], 1);
}

// Get analytics data for modal
$analyticsQuery = "SELECT m.*, u.first_name, u.last_name 
                   FROM energymonitor m 
                   LEFT JOIN userprofile u ON m.userID = u.userID
                   ORDER BY m.timestamp DESC LIMIT 10";
$analyticsData = $conn->query($analyticsQuery);

// Get recent posts
$recentPosts = $conn->query("SELECT cp.*, up.first_name, up.last_name 
                             FROM communitypost cp 
                             JOIN userprofile up ON cp.userID = up.userID 
                             ORDER BY cp.date_posted DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Energy Officer Dashboard - Eco-Normies</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-secondary);
            color: var(--text-primary);
            transition: background 0.3s, color 0.3s;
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
        
        .stat-card {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%);
            border-radius: 1.5rem;
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
        }
        
        .stat-card::after {
            content: '';
            position: absolute;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -50px;
            right: -50px;
        }
        
        .card {
            background-color: var(--bg-main);
            border: 1px solid var(--border-color);
            border-radius: 1rem;
            padding: 1.5rem;
            transition: all 0.3s;
        }
        
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal-content {
            background-color: var(--bg-main);
            border: 1px solid var(--border-color);
            border-radius: 1.5rem;
            padding: 2rem;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }
        
        .btn-green {
            background: var(--primary-green);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-green:hover {
            background: var(--dark-green);
            transform: translateY(-2px);
        }
        
        .input-field {
            width: 100%;
            padding: 0.75rem;
            border-radius: 0.5rem;
            border: 2px solid var(--border-color);
            background-color: var(--bg-secondary);
            color: var(--text-primary);
            transition: all 0.3s;
        }
        
        .input-field:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
        }
    </style>

</head>
<body>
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
                    <a href="officerdashboard.php" class="px-5 py-2 rounded-lg font-semibold transition flex items-center gap-2" style="background-color: var(--primary-green); color: white;">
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
                                <p class="text-xs" style="color: var(--text-secondary);"><?php echo htmlspecialchars($user['email_address']); ?></p>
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
                                    Energy Officer
                                </p>
                            </div>
                            
                            <div class="py-2">
                                <a href="officerdashboard.php" class="flex items-center gap-3 px-4 py-2 hover:opacity-70 transition" style="color: var(--text-primary);">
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

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-6 py-8">
        <!-- Welcome Section -->
        <div class="mb-8">
            <h2 class="text-4xl font-bold mb-2">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>! 👋</h2>
            <p class="text-secondary">Monitor and manage campus energy consumption</p>
        </div>

        <?php if ($success): ?>
        <div class="mb-6 p-4 rounded-lg bg-green-500/20 border border-green-500 text-green-500">
            ✅ <?php echo $success; ?>
        </div>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stat-card">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-3">
                        <i data-lucide="zap" class="w-8 h-8"></i>
                        <span class="text-sm opacity-80">Total</span>
                    </div>
                    <p class="text-4xl font-bold mb-2"><?php echo round($totalConsumption, 1); ?> <span class="text-xl">kWh</span></p>
                    <p class="text-sm opacity-90">Energy Consumption</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-3">
                        <i data-lucide="leaf" class="w-8 h-8"></i>
                        <span class="text-sm opacity-80">Saved</span>
                    </div>
                    <p class="text-4xl font-bold mb-2"><?php echo round($totalCarbon, 1); ?> <span class="text-xl">kg</span></p>
                    <p class="text-sm opacity-90">CO₂ Reduced</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-3">
                        <i data-lucide="users" class="w-8 h-8"></i>
                        <span class="text-sm opacity-80">Active</span>
                    </div>
                    <p class="text-4xl font-bold mb-2"><?php echo $activeUsers; ?></p>
                    <p class="text-sm opacity-90">Users This Week</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-3">
                        <i data-lucide="building" class="w-8 h-8"></i>
                        <span class="text-sm opacity-80">Total</span>
                    </div>
                    <p class="text-4xl font-bold mb-2"><?php echo $buildingsCount; ?></p>
                    <p class="text-sm opacity-90">Buildings Monitored</p>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column (2/3 width) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Campus Energy Analytics -->
                <div class="card cursor-pointer hover:shadow-xl transition" onclick="openAnalyticsModal()">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xl font-bold" style="color: var(--text-primary);"">Campus Energy Analytics</h3>
                        <button class="px-4 py-2 bg-green-500/20 text-green-500 rounded-lg font-medium hover:bg-green-500/30 transition">
                            Detailed View
                        </button>
                    </div>
                    <div style="height: 300px;">
                        <canvas id="mainChart"></canvas>
                    </div>
                </div>

                <!-- Forms Row -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Recommendations -->
                    <div class="card">
                        <h3 class="text-lg font-bold" style="color: var(--text-primary);" mb-4">Recommendations to Facilities</h3>
                        <form method="POST">
                            <textarea name="rec_content" rows="4" class="input-field mb-4" placeholder="Provide energy-saving recommendations..."></textarea>
                            <button type="submit" name="post_recommendation" class="btn-green w-full">
                                <i data-lucide="send" class="w-4 h-4 inline mr-2"></i>
                                Send Recommendation
                            </button>
                        </form>
                    </div>

                    <!-- Community Tips -->
                    <div class="card">
                        <h3 class="text-lg font-bold" style="color: var(--text-primary);" mb-4">Tips & Posts to Community</h3>
                        <form method="POST">
                            <textarea name="tip_content" rows="4" class="input-field mb-4" placeholder="Share energy-saving tips..."></textarea>
                            <button type="submit" name="post_tip" class="btn-green w-full">
                                <i data-lucide="message-circle" class="w-4 h-4 inline mr-2"></i>
                                Post to Community
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Column (1/3 width) -->
            <div class="space-y-6">
                <!-- Generate Report -->
                <div class="card">
                    <h3 class="text-lg font-bold" style="color: var(--text-primary);" mb-3">Generate Report</h3>
                    <p class="text-sm text-secondary mb-4">Create comprehensive energy reports for analysis</p>
                    <button onclick="openReportModal()" class="btn-green w-full">
                        <i data-lucide="file-text" class="w-4 h-4 inline mr-2"></i>
                        Generate Report
                    </button>
                    <div class="mt-4 pt-4 border-t border-gray-700">
                        <div class="flex justify-between text-sm mb-2">
                            <span class="text-secondary">Reports Generated</span>
                            <span class="font-semibold">24</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-secondary">Last Report</span>
                            <span class="font-semibold">2 days ago</span>
                        </div>
                    </div>
                </div>

                <!-- Recent Community Posts -->
                <div class="card">
                    <h3 class="text-lg font-bold" style="color: var(--text-primary);" mb-4" style="color: var(--text-primary);">Recent Community Posts</h3>
                    <div class="space-y-3">
                        <?php while ($post = $recentPosts->fetch_assoc()): ?>
                        <div class="p-3 rounded-lg" style="background-color: var(--bg-secondary); border: 1px solid var(--border-color);">
                            <p class="text-sm font-semibold mb-1" style="color: var(--text-primary);"><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></p>
                            <p class="text-xs" style="color: var(--text-secondary);"><?php echo htmlspecialchars(substr($post['content'], 0, 60)) . '...'; ?></p>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Analytics Modal -->
    <div id="analyticsModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 1200px; width: 90%;">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold" style="color: var(--text-primary);">Campus Energy Analytics</h2>
                <button onclick="closeAnalyticsModal()" class="px-4 py-2 rounded-lg transition" style="background-color: var(--bg-secondary); color: var(--text-primary); border: 2px solid var(--border-color);">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Filters -->
            <div class="grid grid-cols-3 gap-4 mb-6">
                <div>
                    <label class="block text-sm mb-2 text-secondary">Timeframe</label>
                    <select class="input-field">
                        <option>Last 7 Days</option>
                        <option>Last 30 Days</option>
                        <option>Last Month</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm mb-2 text-secondary">Building</label>
                    <select class="input-field">
                        <option>All Buildings</option>
                        <?php 
                        mysqli_data_seek($buildings, 0);
                        while ($b = $buildings->fetch_assoc()): 
                        ?>
                        <option><?php echo htmlspecialchars($b['building_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm mb-2 text-secondary">Energy Type</label>
                    <select class="input-field">
                        <option>All Types</option>
                        <option>Electricity</option>
                        <option>Water</option>
                    </select>
                </div>
            </div>

            <!-- Charts -->
            <div class="grid grid-cols-2 gap-6 mb-6">
                <div class="card">
                    <h3 class="text-lg font-bold" style="color: var(--text-primary);" mb-4">Energy Consumption</h3>
                    <div style="height: 250px;">
                        <canvas id="modalChart"></canvas>
                    </div>
                </div>
                <div class="card">
                    <h3 class="text-lg font-bold" style="color: var(--text-primary);" mb-4">Detected Anomalies</h3>
                    <div class="space-y-2">
                        <div class="p-3 bg-yellow-500/20 border border-yellow-500 rounded-lg">
                            <p class="text-sm font-semibold text-yellow-500">⚠️ High Usage Detected</p>
                            <p class="text-xs text-secondary">Building A - 15% above average</p>
                        </div>
                        <div class="p-3 bg-yellow-500/20 border border-yellow-500 rounded-lg">
                            <p class="text-sm font-semibold text-yellow-500">⚠️ Unusual Pattern</p>
                            <p class="text-xs text-secondary">Building C - Off-hours consumption</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Comparison Table -->
            <div class="card">
                <h3 class="text-lg font-bold" style="color: var(--text-primary);" mb-4">Comparison Table</h3>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-700">
                                <th class="text-left py-3 px-4 text-sm font-semibold">User/Building</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold">Usage (kWh)</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold">Timestamp</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($analyticsData, 0);
                            while ($row = $analyticsData->fetch_assoc()): 
                            ?>
                            <tr class="border-b border-gray-800 hover:bg-gray-800/50">
                                <td class="py-3 px-4 text-sm"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                <td class="py-3 px-4 text-sm"><?php echo round($row['current_usage'], 2); ?></td>
                                <td class="py-3 px-4 text-sm text-secondary"><?php echo date('M j, Y g:i A', strtotime($row['timestamp'])); ?></td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-1 bg-green-500/20 text-green-500 rounded text-xs font-semibold">Normal</span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Modal -->
    <div id="reportModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 600px;">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold">Generate Report</h2>
                <button onclick="closeReportModal()" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 rounded-lg transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="GET" action="generate_report.php" target="_blank">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-2 text-secondary">Report Type</label>
                        <select name="report_type" class="input-field" required>
                            <option value="Usage Analysis">Usage Analysis</option>
                            <option value="Cost Breakdown">Cost Breakdown</option>
                            <option value="Executive Summary">Executive Summary</option>
                            <option value="Carbon Footprint">Carbon Footprint</option>
                            <option value="Anomaly Report">Anomaly Report</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 text-secondary">Date Range</label>
                        <select name="date_range" class="input-field" required>
                            <option value="Today">Today</option>
                            <option value="Yesterday">Yesterday</option>
                            <option value="Last 7 Days" selected>Last 7 Days</option>
                            <option value="Last 30 Days">Last 30 Days</option>
                            <option value="Last Month">Last Month</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 text-secondary">Building</label>
                        <select name="building_id" class="input-field">
                            <option value="0">All Buildings</option>
                            <?php 
                            mysqli_data_seek($buildings, 0);
                            while ($b = $buildings->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $b['buildingID']; ?>"><?php echo htmlspecialchars($b['building_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 text-secondary">Include Sections</label>
                        <select name="sections" class="input-field" required>
                            <option value="Full Report">Full Report</option>
                            <option value="Summary Only">Summary Only</option>
                            <option value="Charts Only">Charts Only</option>
                            <option value="Tables Only">Tables Only</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-green w-full">
                        <i data-lucide="download" class="w-5 h-5 inline mr-2"></i>
                        Download PDF Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Theme Toggle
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

        // Load saved theme
        const savedTheme = localStorage.getItem('eco-normies-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);

        // Modal Functions
        function openAnalyticsModal() {
            document.getElementById('analyticsModal').classList.add('active');
            lucide.createIcons();
        }

        function closeAnalyticsModal() {
            document.getElementById('analyticsModal').classList.remove('active');
        }

        function openReportModal() {
            document.getElementById('reportModal').classList.add('active');
            lucide.createIcons();
        }

        function closeReportModal() {
            document.getElementById('reportModal').classList.remove('active');
        }

        // Close modals on outside click
        document.getElementById('analyticsModal').addEventListener('click', function(e) {
            if (e.target === this) closeAnalyticsModal();
        });

        document.getElementById('reportModal').addEventListener('click', function(e) {
            if (e.target === this) closeReportModal();
        });

        // Chart Configuration
        const chartLabels = <?php echo json_encode($graphLabels); ?>;
        const chartData = <?php echo json_encode($graphValues); ?>;

        const chartConfig = {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    data: chartData,
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34, 197, 94, 0.1)',
                    borderWidth: 3,
                    pointBackgroundColor: '#22c55e',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1f2937',
                        titleColor: '#fff',
                        bodyColor: '#9ca3af',
                        borderColor: '#374151',
                        borderWidth: 1,
                        padding: 12,
                        displayColors: false
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#9ca3af' }
                    },
                    y: {
                        grid: { color: '#374151' },
                        ticks: { color: '#9ca3af' }
                    }
                }
            }
        };

        // Initialize Charts
        new Chart(document.getElementById('mainChart'), chartConfig);
        new Chart(document.getElementById('modalChart'), chartConfig);
    </script>
</body>
</html>
