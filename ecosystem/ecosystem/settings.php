<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user = getCurrentUser();
$userID = getCurrentUserID();

$success = '';
$error = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // 1. Update Profile Logic
    if ($_POST['action'] === 'update_profile') {
        $firstName = trim($_POST['first_name']);
        $lastName = trim($_POST['last_name']);
        $email = trim($_POST['email_address']);
        $phone = trim($_POST['phone_number']);
        $address = trim($_POST['address']);
        
        $stmt = $conn->prepare("UPDATE userprofile SET first_name = ?, last_name = ?, email_address = ?, phone_number = ?, address = ? WHERE userID = ?");
        $stmt->bind_param("sssssi", $firstName, $lastName, $email, $phone, $address, $userID);
        
        if ($stmt->execute()) {
            $success = "Profile updated successfully!";
            $user = getCurrentUser(); // Refresh user data to show new values immediately
        } else {
            $error = "Error updating profile.";
        }
        $stmt->close();
    }

    // 2. Update Password Logic
    if ($_POST['action'] === 'update_password') {
        $currentPwd = $_POST['current_password'];
        $newPwd = $_POST['new_password'];
        $confirmPwd = $_POST['confirm_password'];

        if (empty($currentPwd) || empty($newPwd) || empty($confirmPwd)) {
            $error = "All password fields are required.";
        } elseif ($newPwd !== $confirmPwd) {
            $error = "New passwords do not match.";
        } else {
            // Get current hash from database
            $stmt = $conn->prepare("SELECT password FROM login WHERE userID = ?");
            $stmt->bind_param("i", $userID);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                // Verify current password
                if (password_verify($currentPwd, $row['password'])) {
                    // Hash new password
                    $newHash = password_hash($newPwd, PASSWORD_DEFAULT);
                    
                    // Update database
                    $updateStmt = $conn->prepare("UPDATE login SET password = ? WHERE userID = ?");
                    $updateStmt->bind_param("si", $newHash, $userID);
                    
                    if ($updateStmt->execute()) {
                        $success = "Password updated successfully!";
                    } else {
                        $error = "Database error: Could not update password.";
                    }
                    $updateStmt->close();
                } else {
                    $error = "The current password you entered is incorrect.";
                }
            } else {
                $error = "User account not found.";
            }
            $stmt->close();
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Eco-Normies</title>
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
        
        .settings-card {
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
        
        .tab-btn {
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 500;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            background: transparent;
            color: var(--text-secondary);
        }
        
        .tab-btn.active {
            background-color: var(--primary-green);
            color: white;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="min-h-screen">
    <nav class="bg-main border-b border-custom sticky top-0 z-50" style="background-color: var(--bg-main); border-color: var(--border-color)">
        <div class="container mx-auto px-4 py-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <img src="logo.png" alt="Eco-Normies" class="h-12 w-12 object-contain" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22%2322c55e%22/%3E%3Cpath d=%22M30 50 L50 30 L70 50 L50 70 Z%22 fill=%22white%22/%3E%3C/svg%3E'">
                    <div>
                        <h1 class="text-xl font-bold" style="color: var(--text-primary)">Eco-Normies</h1>
                        <p class="text-xs" style="color: var(--text-secondary)">Saving energy, one campus at a time.</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-2">
                        <i data-lucide="sun" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                        <div class="theme-toggle" onclick="toggleTheme()" style="width: 60px; height: 30px; background-color: #e5e7eb; border: 2px solid #d1d5db; border-radius: 15px; position: relative; cursor: pointer; transition: all 0.3s;">
                            <div style="position: absolute; width: 24px; height: 24px; border-radius: 50%; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); top: 1px; left: 1px; transition: transform 0.3s;"></div>
                        </div>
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
        <?php if ($success): ?>
            <div class="mb-6 p-4 rounded-lg bg-green-100 text-green-700 border border-green-200 flex items-center gap-2">
                <i data-lucide="check-circle" class="w-5 h-5"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-lg bg-red-100 text-red-700 border border-red-200 flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-5 h-5"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="mb-8">
            <div class="flex items-center gap-3 mb-2">
                <img src="logo.png" alt="Logo" class="h-16 w-16 object-contain" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22%2322c55e%22/%3E%3Cpath d=%22M30 50 L50 30 L70 50 L50 70 Z%22 fill=%22white%22/%3E%3C/svg%3E'">
                <div>
                    <h1 class="text-3xl font-bold" style="color: var(--text-primary)">Settings</h1>
                    <p style="color: var(--text-secondary)">Manage your dashboard preferences and configurations.</p>
                </div>
            </div>
        </div>

        <div class="mb-6 flex gap-2 overflow-x-auto pb-2">
            <button class="tab-btn active" onclick="switchTab('profile')" data-tab="profile">
                <i data-lucide="user" class="w-4 h-4 inline mr-2"></i>
                Profile
            </button>
            <button class="tab-btn" onclick="switchTab('account')" data-tab="account">
                <i data-lucide="shield" class="w-4 h-4 inline mr-2"></i>
                Account
            </button>
            <button class="tab-btn" onclick="switchTab('notifications')" data-tab="notifications">
                <i data-lucide="bell" class="w-4 h-4 inline mr-2"></i>
                Notifications
            </button>
            <button class="tab-btn" onclick="switchTab('preferences')" data-tab="preferences">
                <i data-lucide="sliders" class="w-4 h-4 inline mr-2"></i>
                Preferences
            </button>
        </div>

        <div id="profile-tab" class="tab-content active">
            <div class="grid lg:grid-cols-2 gap-6">
                <div class="settings-card">
                    <h3 class="text-xl font-bold mb-6" style="color: var(--text-primary)">Profile Information</h3>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="flex flex-col items-center mb-6">
                            <div class="w-24 h-24 rounded-full flex items-center justify-center text-white text-3xl font-bold mb-3" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                                <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                            </div>
                            <button type="button" class="text-sm font-medium hover:underline" style="color: var(--primary-green)">
                                Change Photo
                            </button>
                        </div>
                        
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">First Name</label>
                                    <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" class="input-field">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Last Name</label>
                                    <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" class="input-field">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Email Address</label>
                                <input type="email" name="email_address" value="<?php echo htmlspecialchars($user['email_address']); ?>" class="input-field">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Phone Number</label>
                                <input type="tel" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number']); ?>" class="input-field">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Address</label>
                                <textarea name="address" rows="3" class="input-field"><?php echo htmlspecialchars($user['address']); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="flex gap-3 mt-6">
                            <button type="submit" class="flex-1 px-4 py-2 rounded-lg font-semibold transition" style="background-color: var(--primary-green); color: white;">
                                Save Changes
                            </button>
                            <button type="button" class="px-4 py-2 rounded-lg font-semibold transition" style="border: 2px solid var(--border-color); color: var(--text-secondary);">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>

                <div class="settings-card">
                    <h3 class="text-xl font-bold mb-6" style="color: var(--text-primary)">Account Statistics</h3>
                    
                    <div class="space-y-4">
                        <div class="p-4 rounded-lg" style="background-color: var(--bg-secondary);">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm" style="color: var(--text-secondary)">Total Energy Saved</span>
                                <i data-lucide="zap" class="w-5 h-5" style="color: var(--primary-green)"></i>
                            </div>
                            <p class="text-2xl font-bold" style="color: var(--text-primary)">324 kWh</p>
                        </div>
                        
                        <div class="p-4 rounded-lg" style="background-color: var(--bg-secondary);">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm" style="color: var(--text-secondary)">CO₂ Reduced</span>
                                <i data-lucide="leaf" class="w-5 h-5" style="color: var(--primary-green)"></i>
                            </div>
                            <p class="text-2xl font-bold" style="color: var(--text-primary)">156 kg</p>
                        </div>
                        
                        <div class="p-4 rounded-lg" style="background-color: var(--bg-secondary);">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm" style="color: var(--text-secondary)">Green Points</span>
                                <i data-lucide="award" class="w-5 h-5" style="color: var(--primary-green)"></i>
                            </div>
                            <p class="text-2xl font-bold" style="color: var(--text-primary)">1,248</p>
                        </div>
                        
                        <div class="p-4 rounded-lg" style="background-color: var(--bg-secondary);">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm" style="color: var(--text-secondary)">Member Since</span>
                                <i data-lucide="calendar" class="w-5 h-5" style="color: var(--primary-green)"></i>
                            </div>
                            <p class="text-2xl font-bold" style="color: var(--text-primary)">Jan 2026</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="account-tab" class="tab-content">
            <div class="settings-card max-w-2xl">
                <h3 class="text-xl font-bold mb-6" style="color: var(--text-primary)">Account Security</h3>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_password">
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Current Password</label>
                            <input type="password" name="current_password" required class="input-field" placeholder="Enter current password">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">New Password</label>
                            <input type="password" name="new_password" required class="input-field" placeholder="Enter new password">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Confirm New Password</label>
                            <input type="password" name="confirm_password" required class="input-field" placeholder="Confirm new password">
                        </div>
                        
                        <button type="submit" class="px-6 py-2 rounded-lg font-semibold transition" style="background-color: var(--primary-green); color: white;">
                            Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div id="notifications-tab" class="tab-content">
            <div class="settings-card max-w-2xl">
                <h3 class="text-xl font-bold mb-6" style="color: var(--text-primary)">Notification Preferences</h3>
                
                <div class="space-y-4">
                    <div class="flex items-center justify-between p-4 rounded-lg" style="background-color: var(--bg-secondary);">
                        <div>
                            <p class="font-semibold" style="color: var(--text-primary)">Energy Alerts</p>
                            <p class="text-sm" style="color: var(--text-secondary)">Get notified when your energy usage is high</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="notify-energy" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-green-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                        </label>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 rounded-lg" style="background-color: var(--bg-secondary);">
                        <div>
                            <p class="font-semibold" style="color: var(--text-primary)">Challenge Updates</p>
                            <p class="text-sm" style="color: var(--text-secondary)">Notifications about challenges you've joined</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="notify-challenge" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-green-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                        </label>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 rounded-lg" style="background-color: var(--bg-secondary);">
                        <div>
                            <p class="font-semibold" style="color: var(--text-primary)">Community Posts</p>
                            <p class="text-sm" style="color: var(--text-secondary)">Get notified about new community activity</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="notify-community" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-green-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                        </label>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 rounded-lg" style="background-color: var(--bg-secondary);">
                        <div>
                            <p class="font-semibold" style="color: var(--text-primary)">Achievement Unlocked</p>
                            <p class="text-sm" style="color: var(--text-secondary)">Celebrate your achievements</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="notify-achievement" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-green-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                        </label>
                    </div>
                    
                    <button id="save-notify-btn" onclick="saveNotificationPreferences()" class="px-6 py-2 rounded-lg font-semibold transition flex items-center justify-center gap-2" style="background-color: var(--primary-green); color: white; min-width: 150px;">
                        <span>Save Preferences</span>
                    </button>
                </div>
            </div>
        </div>

        <div id="preferences-tab" class="tab-content">
            <div class="settings-card max-w-2xl">
                <h3 class="text-xl font-bold mb-6" style="color: var(--text-primary)">Display Preferences</h3>
                
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Theme</label>
                        <select id="theme-select" class="input-field" onchange="previewTheme(this.value)">
                            <option value="light">Light Mode</option>
                            <option value="dark">Dark Mode</option>
                            <option value="auto">Auto (System)</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Language</label>
                        <select class="input-field">
                            <option>English</option>
                            <option>Bahasa Malaysia</option>
                            <option>中文</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Time Zone</label>
                        <select class="input-field">
                            <option>GMT+8 (Kuala Lumpur)</option>
                            <option>GMT+0 (London)</option>
                            <option>GMT-5 (New York)</option>
                        </select>
                    </div>
                    
                    <button id="save-display-btn" onclick="saveDisplayPreferences()" class="px-6 py-2 rounded-lg font-semibold transition flex items-center justify-center gap-2" style="background-color: var(--primary-green); color: white; min-width: 150px;">
                        <span>Save Preferences</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
        
        // --- 1. Visual Theme Logic ---

        function applyVisuals(themeName) {
            const html = document.documentElement;
            
            let effectiveTheme = themeName;
            if (themeName === 'auto') {
                const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                effectiveTheme = systemDark ? 'dark' : 'light';
            }

            html.setAttribute('data-theme', effectiveTheme);
            updateToggleVisuals(effectiveTheme === 'dark');
        }

        function previewTheme(selectedTheme) {
            applyVisuals(selectedTheme);
        }

        function updateToggleVisuals(isDark) {
            const toggleContainer = document.querySelector('.theme-toggle');
            if (!toggleContainer) return;
            
            const toggle = toggleContainer.querySelector('div');
            
            if (isDark) {
                toggleContainer.style.backgroundColor = '#22c55e';
                toggleContainer.style.borderColor = '#22c55e';
                toggle.style.transform = 'translateX(30px)';
            } else {
                toggleContainer.style.backgroundColor = '#e5e7eb';
                toggleContainer.style.borderColor = '#d1d5db';
                toggle.style.transform = 'translateX(0)';
            }
        }

        // --- 2. Saving Logic ---

        // Generic Button Animation Helper - FIXED
        function triggerButtonAnimation(btnId) {
            const btn = document.getElementById(btnId);
            
            // Check if already animating/saved to prevent spamming
            if (btn.getAttribute('data-state') === 'saved') return;
            
            // Lock the button
            btn.setAttribute('data-state', 'saved');
            const span = btn.querySelector('span');
            const originalText = span.innerText;
            
            // Change Text
            span.innerText = 'Saved!';
            
            // Create icon
            const icon = document.createElement('i');
            icon.setAttribute('data-lucide', 'check');
            icon.classList.add('w-4', 'h-4', 'inline', 'mr-2');
            
            // Add icon
            btn.prepend(icon);
            lucide.createIcons();

            // Revert after 2 seconds
            setTimeout(() => {
                span.innerText = originalText;
                
                // Properly remove the icon (first SVG child)
                const svg = btn.querySelector('svg');
                if(svg) svg.remove();
                
                // Unlock the button
                btn.removeAttribute('data-state');
            }, 2000);
        }

        // Save Display Preferences
        function saveDisplayPreferences() {
            const dropdown = document.getElementById('theme-select');
            const themeToSave = dropdown.value;
            localStorage.setItem('eco-normies-theme', themeToSave);
            triggerButtonAnimation('save-display-btn');
        }

        // Save Notification Preferences
        function saveNotificationPreferences() {
            localStorage.setItem('eco-notify-energy', document.getElementById('notify-energy').checked);
            localStorage.setItem('eco-notify-challenge', document.getElementById('notify-challenge').checked);
            localStorage.setItem('eco-notify-community', document.getElementById('notify-community').checked);
            localStorage.setItem('eco-notify-achievement', document.getElementById('notify-achievement').checked);
            
            triggerButtonAnimation('save-notify-btn');
        }

        // --- 3. Header Toggle Logic ---
        
        function toggleTheme() {
            const html = document.documentElement;
            const isCurrentlyDark = html.getAttribute('data-theme') === 'dark';
            const newTheme = isCurrentlyDark ? 'light' : 'dark';
            
            applyVisuals(newTheme);
            
            const dropdown = document.getElementById('theme-select');
            if(dropdown) dropdown.value = newTheme;

            localStorage.setItem('eco-normies-theme', newTheme);
        }

        // --- 4. Initialization ---

        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
            const dropdown = document.getElementById('theme-select');
            if (dropdown && dropdown.value === 'auto') {
                applyVisuals('auto');
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            // Load Theme
            const savedTheme = localStorage.getItem('eco-normies-theme') || 'light';
            const dropdown = document.getElementById('theme-select');
            if(dropdown) dropdown.value = savedTheme;
            applyVisuals(savedTheme);

            // Load Notifications
            // Helper to get boolean from string or default to true
            const loadNotify = (key) => localStorage.getItem(key) === null ? true : localStorage.getItem(key) === 'true';

            if(document.getElementById('notify-energy')) {
                document.getElementById('notify-energy').checked = loadNotify('eco-notify-energy');
                document.getElementById('notify-challenge').checked = loadNotify('eco-notify-challenge');
                document.getElementById('notify-community').checked = loadNotify('eco-notify-community');
                document.getElementById('notify-achievement').checked = loadNotify('eco-notify-achievement');
            }
            
            lucide.createIcons();
        });

        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.getElementById(tabName + '-tab').classList.add('active');
            document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
            lucide.createIcons();
        }
    </script>
</body>
</html>