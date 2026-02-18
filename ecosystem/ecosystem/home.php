<?php
require_once 'config.php';

// Check if user is logged in for conditional display
$isLoggedIn = isLoggedIn();
$user = $isLoggedIn ? getCurrentUser() : null;

// Determine dashboard URL based on role
$dashboardUrl = 'dashboard.php'; // Default for students
$challengeUrl = 'challenges.php'; // Default for students
if ($isLoggedIn && isset($user['roleID'])) {
    if ($user['roleID'] == 2) {
        $dashboardUrl = 'admindashboard.php'; // For admins
        $challengeUrl = 'managechallenges.php'; // Admins manage challenges
    } else if ($user['roleID'] == 3) {
        $dashboardUrl = 'officerdashboard.php'; // For energy officers
        $challengeUrl = 'managechallenges.php'; // Officers manage challenges
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eco-Normies - Save Energy, Save the Planet</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap');
        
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
        
        .hero-section {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(22, 163, 74, 0.05) 100%);
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(34, 197, 94, 0.2) 0%, transparent 70%);
            top: -250px;
            right: -250px;
            animation: pulse 8s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.2); opacity: 0.8; }
        }
        
        .feature-card {
            background-color: var(--bg-main);
            border: 1px solid var(--border-color);
            border-radius: 1rem;
            padding: 2rem;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-green), var(--dark-green));
        }
        
        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px -10px rgba(34, 197, 94, 0.2);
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
        
        .cta-button {
            padding: 1rem 2rem;
            border-radius: 0.75rem;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .cta-button-primary {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%);
            color: white;
        }
        
        .cta-button-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(34, 197, 94, 0.4);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="bg-main border-b sticky top-0 z-50" style="background-color: var(--bg-main); border-color: var(--border-color)">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <a href="<?php echo $isLoggedIn ? $dashboardUrl : 'home.php'; ?>">
                        <img src="logo.png" alt="Eco-Normies" class="h-12 w-12 object-contain cursor-pointer" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22%2322c55e%22/%3E%3Cpath d=%22M30 50 L50 30 L70 50 L50 70 Z%22 fill=%22white%22/%3E%3C/svg%3E'">
                    </a>
                    <span class="text-xl font-bold" style="color: var(--text-primary)">Eco-Normies</span>
                </div>
                
                <div class="hidden md:flex items-center gap-8">
                    <a href="home.php" class="font-medium hover:text-green-500 transition" style="color: var(--primary-green)">Home</a>
                    <?php if ($isLoggedIn): ?>
                    <a href="<?php echo $dashboardUrl; ?>" class="font-medium hover:text-green-500 transition" style="color: var(--text-secondary)">Dashboard</a>
                    <a href="<?php echo $challengeUrl; ?>" class="font-medium hover:text-green-500 transition" style="color: var(--text-secondary)">Challenges</a>
                    <a href="leaderboard.php" class="font-medium hover:text-green-500 transition" style="color: var(--text-secondary)">Leaderboard</a>
                    <?php else: ?>
                    <a href="#how-it-works" class="font-medium hover:text-green-500 transition" style="color: var(--text-secondary)">How It Works</a>
                    <a href="#features" class="font-medium hover:text-green-500 transition" style="color: var(--text-secondary)">Features</a>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center gap-4">
                    <?php if ($isLoggedIn): ?>
                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <button class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-opacity-10 transition" style="background-color: var(--light-green);">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white font-bold" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                                <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                            </div>
                            <span class="font-medium hidden lg:block" style="color: var(--text-primary)">
                                <?php echo htmlspecialchars($user['first_name']); ?>
                            </span>
                            <i data-lucide="chevron-down" class="w-4 h-4" style="color: var(--text-secondary)"></i>
                        </button>
                        
                        <div class="dropdown-content">
                            <a href="<?php echo $dashboardUrl; ?>" class="dropdown-item">
                                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                                Dashboard
                            </a>
                            <a href="<?php echo $challengeUrl; ?>" class="dropdown-item">
                                <i data-lucide="target" class="w-4 h-4"></i>
                                Challenges
                            </a>
                            <a href="leaderboard.php" class="dropdown-item">
                                <i data-lucide="trophy" class="w-4 h-4"></i>
                                Leaderboard
                            </a>
                            <a href="energytracker.php" class="dropdown-item">
                                <i data-lucide="zap" class="w-4 h-4"></i>
                                Log Energy
                            </a>
                            <a href="settings.php" class="dropdown-item">
                                <i data-lucide="settings" class="w-4 h-4"></i>
                                Settings
                            </a>
                            <hr style="border-color: var(--border-color); margin: 0.5rem 0;">
                            <a href="logout.php" class="dropdown-item" style="color: #ef4444;">
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                                Logout
                            </a>
                        </div>
                    </div>
                    <?php else: ?>
                    <a href="login.php" class="px-6 py-2 rounded-lg font-semibold transition border-2" style="border-color: var(--primary-green); color: var(--primary-green);">
                        Login
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container mx-auto px-4 text-center relative z-10">
            <div class="mb-4 inline-block px-4 py-2 rounded-full text-sm font-semibold" style="background-color: var(--light-green); color: var(--dark-green);">
                APU Sustainability Initiative
            </div>
            
            <h1 class="text-5xl md:text-6xl font-black mb-6" style="color: var(--text-primary)">
                Save Energy, Save the<br>
                <span style="color: var(--primary-green)">Planet</span>
            </h1>
            
            <p class="text-xl mb-8 max-w-2xl mx-auto" style="color: var(--text-secondary)">
                Join Eco-Normies and make a real impact on campus energy consumption. Track your usage, compete in challenges, and earn rewards for sustainable habits.
            </p>
            
            <div class="flex gap-4 justify-center flex-wrap">
                <?php if ($isLoggedIn): ?>
                <a href="<?php echo $dashboardUrl; ?>" class="cta-button cta-button-primary">
                    Go to Dashboard
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
                <?php else: ?>
                <a href="signup.php" class="cta-button cta-button-primary">
                    Join Eco-Normies Today
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
                <a href="login.php" class="cta-button" style="border: 2px solid var(--border-color); color: var(--text-primary);">
                    Sign In
                </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="how-it-works" class="py-20">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold mb-4" style="color: var(--text-primary)">How It Works</h2>
                <p class="text-lg" style="color: var(--text-secondary)">
                    Simple tools to help you understand and reduce your energy footprint
                </p>
            </div>
            
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="feature-card">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mb-6" style="background: linear-gradient(135deg, rgba(34, 197, 94, 0.2) 0%, rgba(22, 163, 74, 0.1) 100%);">
                        <i data-lucide="zap" class="w-8 h-8" style="color: var(--primary-green)"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3" style="color: var(--text-primary)">Track Energy Usage</h3>
                    <p style="color: var(--text-secondary)">
                        Simple tools to help you understand and reduce your energy footprint
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mb-6" style="background: linear-gradient(135deg, rgba(34, 197, 94, 0.2) 0%, rgba(22, 163, 74, 0.1) 100%);">
                        <i data-lucide="target" class="w-8 h-8" style="color: var(--primary-green)"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3" style="color: var(--text-primary)">Set Goals</h3>
                    <p style="color: var(--text-secondary)">
                        Create personalized energy-saving goals and track your progress over time
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mb-6" style="background: linear-gradient(135deg, rgba(34, 197, 94, 0.2) 0%, rgba(22, 163, 74, 0.1) 100%);">
                        <i data-lucide="trophy" class="w-8 h-8" style="color: var(--primary-green)"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3" style="color: var(--text-primary)">Complete Challenges</h3>
                    <p style="color: var(--text-secondary)">
                        Join exciting challenges with friends and compete to save the most energy
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mb-6" style="background: linear-gradient(135deg, rgba(34, 197, 94, 0.2) 0%, rgba(22, 163, 74, 0.1) 100%);">
                        <i data-lucide="award" class="w-8 h-8" style="color: var(--primary-green)"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3" style="color: var(--text-primary)">Earn Rewards</h3>
                    <p style="color: var(--text-secondary)">
                        Unlock badges and achievements as you reach milestones in your sustainability journey
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mb-6" style="background: linear-gradient(135deg, rgba(34, 197, 94, 0.2) 0%, rgba(22, 163, 74, 0.1) 100%);">
                        <i data-lucide="bar-chart" class="w-8 h-8" style="color: var(--primary-green)"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3" style="color: var(--text-primary)">View Analytics</h3>
                    <p style="color: var(--text-secondary)">
                        Get detailed insights into your carbon footprint and energy consumption patterns
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mb-6" style="background: linear-gradient(135deg, rgba(34, 197, 94, 0.2) 0%, rgba(22, 163, 74, 0.1) 100%);">
                        <i data-lucide="users" class="w-8 h-8" style="color: var(--primary-green)"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3" style="color: var(--text-primary)">Community Impact</h3>
                    <p style="color: var(--text-secondary)">
                        See how your efforts contribute to the campus-wide sustainability initiative
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20" style="background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%);">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-4xl font-bold mb-4 text-white">Ready to Make a Difference?</h2>
            <p class="text-xl mb-8 text-white opacity-90">
                Join thousands of students and staff making our campus more sustainable
            </p>
            <?php if (!$isLoggedIn): ?>
            <a href="signup.php" class="cta-button" style="background-color: white; color: var(--primary-green);">
                Join Eco-Normies Today
                <i data-lucide="arrow-right" class="w-5 h-5"></i>
            </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-12" style="background-color: var(--bg-main); border-top: 1px solid var(--border-color);">
        <div class="container mx-auto px-4">
            <div class="grid md:grid-cols-3 gap-8">
                <div>
                    <h3 class="font-bold text-lg mb-4" style="color: var(--text-primary)">Eco-Normies</h3>
                    <p style="color: var(--text-secondary)">Saving energy, one campus at a time.</p>
                </div>
                
                <div>
                    <h3 class="font-bold text-lg mb-4" style="color: var(--text-primary)">Quick Links</h3>
                    <div class="space-y-2">
                        <a href="#" class="block hover:text-green-500 transition" style="color: var(--text-secondary)">About</a>
                        <a href="<?php echo $challengeUrl; ?>" class="block hover:text-green-500 transition" style="color: var(--text-secondary)">Challenges</a>
                        <a href="#" class="block hover:text-green-500 transition" style="color: var(--text-secondary)">Leaderboard</a>
                    </div>
                </div>
                
                <div>
                    <h3 class="font-bold text-lg mb-4" style="color: var(--text-primary)">Resource</h3>
                    <div class="space-y-2">
                        <a href="#" class="block hover:text-green-500 transition" style="color: var(--text-secondary)">Help Center</a>
                        <a href="#" class="block hover:text-green-500 transition" style="color: var(--text-secondary)">Contact</a>
                        <a href="#" class="block hover:text-green-500 transition" style="color: var(--text-secondary)">Privacy Policy</a>
                    </div>
                </div>
            </div>
            
            <div class="mt-12 pt-8 text-center" style="border-top: 1px solid var(--border-color);">
                <p style="color: var(--text-secondary)">© 2025 Eco-Normies. Built for APU Sustainability Initiative.</p>
            </div>
        </div>
    </footer>

    <script>
        lucide.createIcons();
        
        const savedTheme = localStorage.getItem('eco-normies-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
</body>
</html>
