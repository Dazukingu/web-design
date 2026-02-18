<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user = getCurrentUser();
$userID = getCurrentUserID();

// Get all challenges with user participation status
$challengeQuery = "
    SELECT 
        ec.*,
        uc.participationID,
        uc.status as user_status,
        uc.date_joined,
        COUNT(DISTINCT uc2.userID) as participant_count
    FROM energychallenge ec
    LEFT JOIN userchallenge uc ON ec.challengeID = uc.challengeID AND uc.userID = ?
    LEFT JOIN userchallenge uc2 ON ec.challengeID = uc2.challengeID
    GROUP BY ec.challengeID
    ORDER BY ec.challengeID DESC
";
$stmt = $conn->prepare($challengeQuery);
$stmt->bind_param("i", $userID);
$stmt->execute();
$challenges = $stmt->get_result();
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Energy Challenges - Eco-Normies</title>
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
        
        .challenge-card {
            background-color: var(--bg-main);
            border: 2px solid var(--border-color);
            border-radius: 1rem;
            padding: 1.5rem;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .challenge-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-green), var(--dark-green));
        }
        
        .challenge-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 30px -5px rgba(34, 197, 94, 0.2);
            border-color: var(--primary-green);
        }
        
        .challenge-card.active {
            border-color: var(--primary-green);
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.05) 0%, transparent 100%);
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
    <nav class="border-b sticky top-0 z-50" style="border-color: var(--border-color); background-color: var(--bg-main)">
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
        <div class="mb-8">
            <h2 class="text-3xl font-bold mb-2" style="color: var(--text-primary)">Join Energy Saving Challenges</h2>
            <p style="color: var(--text-secondary)">Compete with friends and earn rewards by participating in challenges</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php while ($challenge = $challenges->fetch_assoc()): ?>
            <div class="challenge-card <?php echo $challenge['user_status'] ? 'active' : ''; ?>">
                <div class="flex items-start justify-between mb-4">
                    <div class="w-12 h-12 rounded-full bg-gradient-to-br from-green-400 to-green-600 flex items-center justify-center">
                        <i data-lucide="target" class="w-6 h-6 text-white"></i>
                    </div>
                    <?php if ($challenge['user_status']): ?>
                    <span class="px-3 py-1 rounded-full text-xs font-bold" style="background-color: var(--light-green); color: var(--dark-green)">
                        <?php echo ucfirst($challenge['user_status']); ?>
                    </span>
                    <?php endif; ?>
                </div>
                
                <h3 class="text-xl font-bold mb-2" style="color: var(--text-primary)">
                    <?php echo htmlspecialchars($challenge['challenge_name']); ?>
                </h3>
                
                <p class="text-sm mb-4" style="color: var(--text-secondary)">
                    <?php echo htmlspecialchars($challenge['description']); ?>
                </p>
                
                <div class="flex items-center justify-between pt-4" style="border-top: 1px solid var(--border-color)">
                    <div class="flex items-center gap-2 text-sm" style="color: var(--text-secondary)">
                        <i data-lucide="users" class="w-4 h-4"></i>
                        <span><?php echo $challenge['participant_count']; ?> participants</span>
                    </div>
                    
                    <?php if ($challenge['user_status']): ?>
                    <button onclick="leaveChallenge(<?php echo $challenge['challengeID']; ?>)" 
                            class="px-4 py-2 rounded-lg text-sm font-semibold transition"
                            style="background-color: var(--bg-secondary); color: var(--text-secondary)">
                        Leave
                    </button>
                    <?php else: ?>
                    <button onclick="joinChallenge(<?php echo $challenge['challengeID']; ?>)" 
                            class="px-4 py-2 rounded-lg text-sm font-semibold transition"
                            style="background-color: var(--primary-green); color: white;">
                        Join Now
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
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
        
        function joinChallenge(challengeID) {
            fetch('api/join_challenge.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ challengeID: challengeID })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error joining challenge');
            });
        }
        
        function leaveChallenge(challengeID) {
            if (confirm('Are you sure you want to leave this challenge?')) {
                fetch('api/leave_challenge.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ challengeID: challengeID })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error leaving challenge');
                });
            }
        }
    </script>
</body>
</html>
