<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$userID = getCurrentUserID();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Energy Tracker - Eco-Normies</title>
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
            padding: 0.875rem 1rem;
            border: 2px solid var(--border-color);
            border-radius: 0.75rem;
            background-color: var(--bg-secondary);
            color: var(--text-primary);
            transition: all 0.3s;
        }
        
        .input-field:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
        }
        
        .device-btn {
            padding: 1rem;
            border-radius: 0.75rem;
            border: 2px solid var(--border-color);
            background-color: var(--bg-main);
            color: var(--text-primary);
            transition: all 0.3s;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }
        
        .device-btn:hover {
            border-color: var(--primary-green);
            background-color: var(--light-green);
        }
        
        .device-btn.selected {
            border-color: var(--primary-green);
            background-color: var(--light-green);
            color: var(--dark-green);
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
            content: '';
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
    <nav class="border-b sticky top-0 z-50" style="background-color: var(--bg-main); border-color: var(--border-color)">
        <div class="container mx-auto px-6 py-3">
            <div class="flex items-center justify-between">
                <!-- Left: Logo and Title -->
                <div class="flex items-center gap-4">
                    <a href="home.php" class="flex items-center gap-3">
                        <img src="logo.png" alt="Eco-Normies" class="h-12 w-12 object-contain" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22%2322c55e%22/%3E%3Cpath d=%22M30 50 L50 30 L70 50 L50 70 Z%22 fill=%22white%22/%3E%3C/svg%3E'">
                        <h1 class="text-lg font-bold" style="color: var(--text-primary)">Eco-Normies</h1>
                    </a>
                </div>
                
                <!-- Right: Theme Toggle + Back Button -->
                <div class="flex items-center gap-4">
                    <!-- Theme Toggle -->
                    <div class="flex items-center gap-2">
                        <i data-lucide="sun" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                        <div class="theme-toggle" onclick="toggleTheme()"></div>
                        <i data-lucide="moon" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                    </div>
                    
                    <a href="<?php echo ($user['roleID'] == 2) ? 'admindashboard.php' : (($user['roleID'] == 3) ? 'officerdashboard.php' : 'dashboard.php'); ?>" class="px-4 py-2 rounded-lg font-medium transition hover:opacity-80" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="arrow-left" class="w-4 h-4 inline mr-2"></i>
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <!-- Quick Log Card -->
            <div class="card mb-8">
                <h2 class="text-2xl font-bold mb-6" style="color: var(--text-primary)">Log Energy Usage</h2>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <button class="device-btn" onclick="selectDevice('AC', 1.5)">
                        <i data-lucide="wind" class="w-8 h-8" style="color: var(--primary-green)"></i>
                        <span class="font-semibold">Air Con</span>
                        <span class="text-sm" style="color: var(--text-secondary)">1.5 kWh</span>
                    </button>
                    
                    <button class="device-btn" onclick="selectDevice('Lights', 0.1)">
                        <i data-lucide="lightbulb" class="w-8 h-8" style="color: var(--primary-green)"></i>
                        <span class="font-semibold">Lights</span>
                        <span class="text-sm" style="color: var(--text-secondary)">0.1 kWh</span>
                    </button>
                    
                    <button class="device-btn" onclick="selectDevice('Computer', 0.5)">
                        <i data-lucide="monitor" class="w-8 h-8" style="color: var(--primary-green)"></i>
                        <span class="font-semibold">Computer</span>
                        <span class="text-sm" style="color: var(--text-secondary)">0.5 kWh</span>
                    </button>
                    
                    <button class="device-btn" onclick="selectDevice('Fan', 0.075)">
                        <i data-lucide="fan" class="w-8 h-8" style="color: var(--primary-green)"></i>
                        <span class="font-semibold">Fan</span>
                        <span class="text-sm" style="color: var(--text-secondary)">0.075 kWh</span>
                    </button>
                </div>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">
                            Usage Amount (kWh)
                        </label>
                        <input type="number" id="usageAmount" step="0.01" class="input-field" placeholder="Enter kWh used">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">
                            Duration (hours)
                        </label>
                        <input type="number" id="duration" step="0.5" class="input-field" placeholder="How many hours?" onchange="calculateUsage()">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">
                            Device/Note (Optional)
                        </label>
                        <input type="text" id="deviceNote" class="input-field" placeholder="e.g., Bedroom AC">
                    </div>
                    
                    <button onclick="logEnergy()" class="w-full px-6 py-3 rounded-lg font-semibold transition" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="plus" class="w-5 h-5 inline mr-2"></i>
                        Log Energy Usage
                    </button>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="card text-center">
                    <i data-lucide="zap" class="w-12 h-12 mx-auto mb-3" style="color: var(--primary-green)"></i>
                    <p class="text-3xl font-bold mb-2" style="color: var(--text-primary)" id="todayUsage">0</p>
                    <p class="text-sm" style="color: var(--text-secondary)">Today's Usage (kWh)</p>
                </div>
                
                <div class="card text-center">
                    <i data-lucide="calendar" class="w-12 h-12 mx-auto mb-3" style="color: var(--primary-green)"></i>
                    <p class="text-3xl font-bold mb-2" style="color: var(--text-primary)" id="weekUsage">0</p>
                    <p class="text-sm" style="color: var(--text-secondary)">This Week (kWh)</p>
                </div>
                
                <div class="card text-center">
                    <i data-lucide="trophy" class="w-12 h-12 mx-auto mb-3" style="color: var(--primary-green)"></i>
                    <p class="text-3xl font-bold mb-2" style="color: var(--text-primary)" id="pointsEarned">0</p>
                    <p class="text-sm" style="color: var(--text-secondary)">Points Earned</p>
                </div>
            </div>

            <!-- Recent Logs -->
            <div class="card">
                <h3 class="text-xl font-bold mb-4" style="color: var(--text-primary)">Recent Activity</h3>
                <div id="recentLogs" class="space-y-3">
                    <!-- Logs will be inserted here -->
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
        
        // Theme toggle function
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
        
        let selectedDeviceRate = 0;
        
        function selectDevice(device, rate) {
            selectedDeviceRate = rate;
            document.getElementById('deviceNote').value = device;
            
            // Visual feedback
            document.querySelectorAll('.device-btn').forEach(btn => {
                btn.classList.remove('selected');
            });
            event.target.closest('.device-btn').classList.add('selected');
        }
        
        function calculateUsage() {
            const duration = parseFloat(document.getElementById('duration').value) || 0;
            if (selectedDeviceRate > 0 && duration > 0) {
                document.getElementById('usageAmount').value = (selectedDeviceRate * duration).toFixed(2);
            }
        }
        
        function logEnergy() {
            const usage = parseFloat(document.getElementById('usageAmount').value);
            
            if (!usage || usage <= 0) {
                alert('Please enter a valid usage amount');
                return;
            }
            
            fetch('api/log_energy.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ usage: usage })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(`✅ Energy logged successfully! +${data.points_earned} points earned!`);
                    document.getElementById('usageAmount').value = '';
                    document.getElementById('duration').value = '';
                    document.getElementById('deviceNote').value = '';
                    selectedDeviceRate = 0;
                    document.querySelectorAll('.device-btn').forEach(btn => {
                        btn.classList.remove('selected');
                    });
                    loadStats();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error logging energy usage');
                console.error(error);
            });
        }
        
        function loadStats() {
            // Fetch real stats from the server
            fetch('api/get_energy_stats.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('todayUsage').textContent = data.today_usage || 0;
                        document.getElementById('weekUsage').textContent = data.week_usage || 0;
                        document.getElementById('pointsEarned').textContent = data.points_earned || 0;
                    }
                })
                .catch(error => {
                    console.error('Error loading stats:', error);
                });
        }
        
        // Load stats on page load
        loadStats();
    </script>
</body>
</html>
