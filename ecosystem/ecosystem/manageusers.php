<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$currentAdminPassword = ''; // Will store admin's password for verification

// Check if user is admin
if ($user['roleID'] != 2) {
    header('Location: dashboard.php');
    exit();
}

$conn = getDBConnection();
$success = '';
$error = '';

// Handle new user creation (Admin/Officer only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $username = trim($_POST['new_username']);
    $password = trim($_POST['new_password']);
    $firstName = trim($_POST['new_first_name']);
    $lastName = trim($_POST['new_last_name']);
    $email = trim($_POST['new_email']);
    $roleID = intval($_POST['new_role']);
    
    // Validate role (only allow admin/officer creation)
    if ($roleID != 2 && $roleID != 3) {
        $error = "Can only create Admin or Energy Officer accounts!";
    } elseif (empty($username) || empty($password) || empty($firstName) || empty($lastName) || empty($email)) {
        $error = "All fields are required!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters!";
    } else {
        // Check if username exists
        $checkStmt = $conn->prepare("SELECT loginID FROM login WHERE username = ?");
        $checkStmt->bind_param("s", $username);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();
        
        if ($existing) {
            $error = "Username already exists!";
        } else {
            // Check if email exists
            $checkEmail = $conn->prepare("SELECT userID FROM userprofile WHERE email_address = ?");
            $checkEmail->bind_param("s", $email);
            $checkEmail->execute();
            $existingEmail = $checkEmail->get_result()->fetch_assoc();
            $checkEmail->close();
            
            if ($existingEmail) {
                $error = "Email already registered!";
            } else {
                // Create user profile
                $stmt = $conn->prepare("INSERT INTO userprofile (first_name, last_name, email_address, roleID) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("sssi", $firstName, $lastName, $email, $roleID);
                
                if ($stmt->execute()) {
                    $newUserID = $conn->insert_id;
                    $stmt->close();
                    
                    // Create login credentials
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $loginStmt = $conn->prepare("INSERT INTO login (userID, username, password, roleID) VALUES (?, ?, ?, ?)");
                    $loginStmt->bind_param("issi", $newUserID, $username, $hashedPassword, $roleID);
                    
                    if ($loginStmt->execute()) {
                        $roleName = ($roleID == 2) ? "Admin" : "Energy Officer";
                        $success = "$roleName account created successfully! Username: <strong>$username</strong>";
                    } else {
                        $error = "Failed to create login credentials.";
                    }
                    $loginStmt->close();
                } else {
                    $error = "Failed to create user profile.";
                    $stmt->close();
                }
            }
        }
    }
}

// Handle name update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_name'])) {
    $userID = intval($_POST['userID']);
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    
    if (!empty($firstName) && !empty($lastName)) {
        $stmt = $conn->prepare("UPDATE userprofile SET first_name = ?, last_name = ? WHERE userID = ?");
        $stmt->bind_param("ssi", $firstName, $lastName, $userID);
        
        if ($stmt->execute()) {
            $success = "Name updated successfully!";
        } else {
            $error = "Failed to update name.";
        }
        $stmt->close();
    } else {
        $error = "Both first name and last name are required.";
    }
}

// Handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $userID = intval($_POST['userID']);
    $newRoleID = intval($_POST['roleID']);
    
    $stmt = $conn->prepare("UPDATE userprofile SET roleID = ? WHERE userID = ?");
    $stmt->bind_param("ii", $newRoleID, $userID);
    $stmt->execute();
    $stmt->close();
    
    $stmt = $conn->prepare("UPDATE login SET roleID = ? WHERE userID = ?");
    $stmt->bind_param("ii", $newRoleID, $userID);
    $stmt->execute();
    $stmt->close();
    
    $success = "User role updated successfully!";
}

// Handle password reset with admin verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $userID = intval($_POST['userID']);
    $newPassword = trim($_POST['new_password']);
    $adminPassword = trim($_POST['admin_password']);
    
    // Verify admin password
    $adminID = getCurrentUserID();
    $stmt = $conn->prepare("SELECT password FROM login WHERE userID = ?");
    $stmt->bind_param("i", $adminID);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (password_verify($adminPassword, $result['password'])) {
        if (!empty($newPassword) && strlen($newPassword) >= 6) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE login SET password = ? WHERE userID = ?");
            $stmt->bind_param("si", $hashedPassword, $userID);
            
            if ($stmt->execute()) {
                $success = "Password reset successfully! New password: <strong>" . htmlspecialchars($newPassword) . "</strong>";
            } else {
                $error = "Failed to reset password.";
            }
            $stmt->close();
        } else {
            $error = "Password must be at least 6 characters long.";
        }
    } else {
        $error = "Invalid admin password!";
    }
}

// Handle username change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_username'])) {
    $userID = intval($_POST['userID']);
    $newUsername = trim($_POST['new_username']);
    
    if (!empty($newUsername)) {
        $checkStmt = $conn->prepare("SELECT loginID FROM login WHERE username = ? AND userID != ?");
        $checkStmt->bind_param("si", $newUsername, $userID);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();
        
        if ($existing) {
            $error = "Username already taken!";
        } else {
            $stmt = $conn->prepare("UPDATE login SET username = ? WHERE userID = ?");
            $stmt->bind_param("si", $newUsername, $userID);
            
            if ($stmt->execute()) {
                $success = "Username changed successfully!";
            } else {
                $error = "Failed to change username.";
            }
            $stmt->close();
        }
    } else {
        $error = "Username cannot be empty.";
    }
}

// Handle user deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $userID = intval($_GET['delete']);
    
    if ($userID != getCurrentUserID()) {
        $conn->query("SET FOREIGN_KEY_CHECKS = 0");
        $conn->query("DELETE FROM userchallenge WHERE userID = $userID");
        $conn->query("DELETE FROM communitypost WHERE userID = $userID");
        $conn->query("DELETE FROM energymonitor WHERE userID = $userID");
        $conn->query("DELETE FROM notifications WHERE userID = $userID");
        $conn->query("DELETE FROM login WHERE userID = $userID");
        $conn->query("DELETE FROM reward WHERE userID = $userID");
        $conn->query("DELETE FROM userprofile WHERE userID = $userID");
        $conn->query("SET FOREIGN_KEY_CHECKS = 1");
        
        $success = "User deleted successfully!";
    } else {
        $error = "You cannot delete your own account!";
    }
}

// Get all users
$users = $conn->query("SELECT up.*, r.role_name, l.username,
                       (SELECT COUNT(*) FROM energymonitor WHERE userID = up.userID) as logs,
                       (SELECT SUM(points_earned) FROM reward WHERE userID = up.userID) as points
                       FROM userprofile up 
                       LEFT JOIN role r ON up.roleID = r.roleID 
                       LEFT JOIN login l ON up.userID = l.userID
                       ORDER BY up.userID DESC");

// Get all roles
$roles = $conn->query("SELECT * FROM role");
$rolesArray = [];
while ($role = $roles->fetch_assoc()) {
    $rolesArray[] = $role;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Eco-Normies</title>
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
        
        .user-row {
            background-color: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 0.75rem;
            padding: 1rem;
            margin-bottom: 0.75rem;
            transition: all 0.2s;
        }
        
        .user-row:hover {
            border-color: var(--primary-green);
            transform: translateX(4px);
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background-color: var(--bg-main);
            border-radius: 1rem;
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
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
    </style>
</head>
<body class="min-h-screen">
    <nav class="bg-main border-b sticky top-0 z-50" style="background-color: var(--bg-main); border-color: var(--border-color)">
        <div class="container mx-auto px-4 py-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <a href="admindashboard.php">
                        <img src="logo.png" alt="Eco-Normies" class="h-12 w-12 object-contain cursor-pointer" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22%2322c55e%22/%3E%3Cpath d=%22M30 50 L50 30 L70 50 L50 70 Z%22 fill=%22white%22/%3E%3C/svg%3E'">
                    </a>
                    <h1 class="text-xl font-bold" style="color: var(--text-primary)">Manage Users & Credentials</h1>
                </div>
                
                <a href="admindashboard.php" class="px-4 py-2 rounded-lg font-medium transition hover:opacity-80" style="background-color: var(--primary-green); color: white;">
                    <i data-lucide="arrow-left" class="w-4 h-4 inline mr-2"></i>
                    Back to Admin
                </a>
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

        <div class="card">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold" style="color: var(--text-primary)">
                    <i data-lucide="users" class="w-6 h-6 inline mr-2" style="color: var(--primary-green)"></i>
                    All Users (<?php echo $users->num_rows; ?>)
                </h2>
                <button onclick="openAddUserModal()" class="px-4 py-2 rounded-lg font-medium transition" style="background-color: var(--primary-green); color: white;">
                    <i data-lucide="user-plus" class="w-4 h-4 inline mr-2"></i>
                    Add Admin/Officer
                </button>
            </div>
            
            <div class="overflow-x-auto">
                <?php while ($u = $users->fetch_assoc()): ?>
                <div class="user-row">
                    <div class="flex items-start justify-between flex-wrap gap-4">
                        <div class="flex items-center gap-3 flex-1">
                            <div class="w-12 h-12 rounded-full flex items-center justify-center text-white text-xl font-bold" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                                <?php echo strtoupper(substr($u['first_name'], 0, 1)); ?>
                            </div>
                            <div class="flex-1">
                                <p class="font-bold" style="color: var(--text-primary)">
                                    <?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?>
                                    <?php if ($u['userID'] == getCurrentUserID()): ?>
                                        <span class="text-xs px-2 py-1 rounded-full ml-2" style="background-color: var(--light-green); color: var(--dark-green);">You</span>
                                    <?php endif; ?>
                                </p>
                                <p class="text-sm" style="color: var(--text-secondary)">
                                    <?php echo htmlspecialchars($u['email_address']); ?>
                                </p>
                                <div class="flex flex-wrap gap-3 mt-1 text-xs" style="color: var(--text-secondary)">
                                    <span><i data-lucide="user" class="w-3 h-3 inline"></i> <code class="px-1 rounded" style="background-color: var(--bg-main);"><?php echo htmlspecialchars($u['username']); ?></code></span>
                                    <span><i data-lucide="activity" class="w-3 h-3 inline"></i> <?php echo $u['logs']; ?> logs</span>
                                    <span><i data-lucide="award" class="w-3 h-3 inline"></i> <?php echo $u['points'] ?? 0; ?> pts</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-3 py-1 rounded-full text-sm font-semibold" style="background-color: var(--light-green); color: var(--dark-green);">
                                <?php echo htmlspecialchars($u['role_name'] ?? 'User'); ?>
                            </span>
                            
                            <button onclick='openManageModal(<?php echo json_encode($u); ?>)' 
                                    class="px-3 py-2 rounded-lg text-sm font-medium transition" 
                                    style="border: 2px solid var(--primary-green); color: var(--primary-green);">
                                <i data-lucide="settings" class="w-4 h-4 inline mr-1"></i>
                                Manage
                            </button>
                            
                            <?php if ($u['userID'] != getCurrentUserID()): ?>
                            <a href="?delete=<?php echo $u['userID']; ?>" 
                               onclick="return confirm('Delete <?php echo htmlspecialchars($u['first_name']); ?>? This cannot be undone.')"
                               class="px-3 py-2 rounded-lg text-sm font-medium transition" 
                               style="background-color: #fee2e2; color: #991b1b;">
                                <i data-lucide="trash-2" class="w-4 h-4 inline"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-2xl font-bold flex items-center gap-2" style="color: var(--text-primary)">
                    <i data-lucide="user-plus" class="w-7 h-7" style="color: var(--primary-green)"></i>
                    Add New Admin/Officer
                </h3>
                <button onclick="closeAddUserModal()" class="text-3xl hover:opacity-70" style="color: var(--text-secondary)">×</button>
            </div>
            
            <form method="POST" action="">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Role *</label>
                        <select name="new_role" class="input-field" required>
                            <option value="">Select Role</option>
                            <option value="2">Admin</option>
                            <option value="3">Energy Officer</option>
                        </select>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">First Name *</label>
                            <input type="text" name="new_first_name" class="input-field" placeholder="John" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Last Name *</label>
                            <input type="text" name="new_last_name" class="input-field" placeholder="Doe" required>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Email Address *</label>
                        <input type="email" name="new_email" class="input-field" placeholder="john.doe@example.com" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Username *</label>
                        <input type="text" name="new_username" class="input-field" placeholder="johndoe" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Password * (min 6 characters)</label>
                        <div class="relative">
                            <input type="password" name="new_password" id="newUserPassword" class="input-field pr-10" placeholder="Enter password" required minlength="6">
                            <button type="button" onclick="toggleNewPassword()" class="absolute right-3 top-1/2 -translate-y-1/2">
                                <i data-lucide="eye" id="newUserEyeIcon" class="w-5 h-5" style="color: var(--text-secondary)"></i>
                            </button>
                        </div>
                        <button type="button" onclick="generateNewPassword()" class="mt-2 text-sm flex items-center gap-1" style="color: var(--primary-green)">
                            <i data-lucide="shuffle" class="w-3 h-3"></i>
                            Generate Random Password
                        </button>
                    </div>
                    
                    <div class="p-3 rounded-lg" style="background-color: #fef3c7; border: 1px solid #fbbf24;">
                        <p class="text-sm" style="color: #92400e;">
                            <strong>Note:</strong> Only Admin and Energy Officer roles can be created here. Regular students should sign up through the public signup page.
                        </p>
                    </div>
                    
                    <button type="submit" name="create_user" class="w-full px-4 py-3 rounded-lg font-semibold transition" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="user-plus" class="w-5 h-5 inline mr-2"></i>
                        Create User
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Management Modal -->
    <div id="manageModal" class="modal">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-2xl font-bold flex items-center gap-2" style="color: var(--text-primary)">
                    <i data-lucide="user-cog" class="w-7 h-7" style="color: var(--primary-green)"></i>
                    Manage User
                </h3>
                <button onclick="closeManageModal()" class="text-3xl hover:opacity-70" style="color: var(--text-secondary)">×</button>
            </div>
            
            <div class="mb-6 p-4 rounded-lg" style="background-color: var(--bg-secondary)">
                <div class="flex items-center gap-3">
                    <div class="w-14 h-14 rounded-full flex items-center justify-center text-white text-xl font-bold" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                        <span id="modalUserInitial"></span>
                    </div>
                    <div>
                        <p class="font-bold text-lg" style="color: var(--text-primary)" id="modalUserFullName"></p>
                        <p class="text-sm" style="color: var(--text-secondary)" id="modalUserEmail"></p>
                    </div>
                </div>
            </div>
            
            <div class="flex gap-2 mb-6 border-b overflow-x-auto" style="border-color: var(--border-color)">
                <button onclick="switchTab('name')" id="tabName" class="px-4 py-2 font-medium whitespace-nowrap" style="border-bottom: 2px solid var(--primary-green); color: var(--primary-green);">
                    <i data-lucide="user-check" class="w-4 h-4 inline"></i> Name
                </button>
                <button onclick="switchTab('role')" id="tabRole" class="px-4 py-2 font-medium whitespace-nowrap" style="color: var(--text-secondary);">
                    <i data-lucide="shield" class="w-4 h-4 inline"></i> Role
                </button>
                <button onclick="switchTab('username')" id="tabUsername" class="px-4 py-2 font-medium whitespace-nowrap" style="color: var(--text-secondary);">
                    <i data-lucide="user" class="w-4 h-4 inline"></i> Username
                </button>
                <button onclick="switchTab('password')" id="tabPassword" class="px-4 py-2 font-medium whitespace-nowrap" style="color: var(--text-secondary);">
                    <i data-lucide="key" class="w-4 h-4 inline"></i> Password
                </button>
            </div>
            
            <!-- Name Tab -->
            <div id="nameTab" class="tab-content">
                <form method="POST">
                    <input type="hidden" name="userID" id="nameUserID">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">First Name</label>
                        <input type="text" name="first_name" id="firstName" class="input-field" placeholder="First name" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Last Name</label>
                        <input type="text" name="last_name" id="lastName" class="input-field" placeholder="Last name" required>
                    </div>
                    <button type="submit" name="update_name" class="w-full px-4 py-3 rounded-lg font-semibold" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="check" class="w-5 h-5 inline mr-2"></i>Update Name
                    </button>
                </form>
            </div>
            
            <!-- Role Tab -->
            <div id="roleTab" class="tab-content" style="display: none;">
                <form method="POST">
                    <input type="hidden" name="userID" id="roleUserID">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Select New Role</label>
                        <select name="roleID" id="modalRoleID" class="input-field">
                            <?php foreach ($rolesArray as $role): ?>
                            <option value="<?php echo $role['roleID']; ?>">
                                <?php echo htmlspecialchars($role['role_name']); ?> - <?php echo htmlspecialchars($role['description']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="update_role" class="w-full px-4 py-3 rounded-lg font-semibold" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="check" class="w-5 h-5 inline mr-2"></i>Update Role
                    </button>
                </form>
            </div>
            
            <!-- Username Tab -->
            <div id="usernameTab" class="tab-content" style="display: none;">
                <form method="POST">
                    <input type="hidden" name="userID" id="usernameUserID">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Current Username</label>
                        <div class="p-3 rounded-lg font-mono" style="background-color: var(--bg-secondary); color: var(--text-primary);">
                            <code id="currentUsername"></code>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">New Username</label>
                        <input type="text" name="new_username" class="input-field" placeholder="Enter new username" required>
                    </div>
                    <button type="submit" name="change_username" class="w-full px-4 py-3 rounded-lg font-semibold" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="check" class="w-5 h-5 inline mr-2"></i>Change Username
                    </button>
                </form>
            </div>
            
            <!-- Password Tab -->
            <div id="passwordTab" class="tab-content" style="display: none;">
                <form method="POST">
                    <input type="hidden" name="userID" id="passwordUserID">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">Admin Password (Required for Verification)</label>
                        <input type="password" name="admin_password" class="input-field" placeholder="Enter your admin password" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary)">New Password (min 6 characters)</label>
                        <div class="relative">
                            <input type="password" name="new_password" id="newPasswordInput" class="input-field pr-10" placeholder="Enter new password" required minlength="6">
                            <button type="button" onclick="togglePassword()" class="absolute right-3 top-1/2 -translate-y-1/2">
                                <i data-lucide="eye" id="eyeIcon" class="w-5 h-5" style="color: var(--text-secondary)"></i>
                            </button>
                        </div>
                        <button type="button" onclick="generateRandomPassword()" class="mt-3 px-4 py-2 rounded-lg text-sm font-medium flex items-center gap-2" style="border: 2px solid var(--border-color); color: var(--text-primary)">
                            <i data-lucide="shuffle" class="w-4 h-4"></i>Generate Random Password
                        </button>
                    </div>
                    <button type="submit" name="reset_password" class="w-full px-4 py-3 rounded-lg font-semibold" style="background-color: var(--primary-green); color: white;">
                        <i data-lucide="key" class="w-5 h-5 inline mr-2"></i>Reset Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
        
        (function() {
            const savedTheme = localStorage.getItem('eco-normies-theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
        
        function switchTab(tab) {
            document.querySelectorAll('.tab-content').forEach(t => t.style.display = 'none');
            document.querySelectorAll('#manageModal button[id^="tab"]').forEach(b => {
                b.style.borderBottom = 'none';
                b.style.color = 'var(--text-secondary)';
            });
            
            document.getElementById(tab + 'Tab').style.display = 'block';
            const button = document.getElementById('tab' + tab.charAt(0).toUpperCase() + tab.slice(1));
            button.style.borderBottom = '2px solid var(--primary-green)';
            button.style.color = 'var(--primary-green)';
            
            lucide.createIcons();
        }
        
        function openManageModal(userData) {
            document.getElementById('modalUserInitial').textContent = userData.first_name.charAt(0).toUpperCase();
            document.getElementById('modalUserFullName').textContent = userData.first_name + ' ' + userData.last_name;
            document.getElementById('modalUserEmail').textContent = userData.email_address;
            
            document.getElementById('nameUserID').value = userData.userID;
            document.getElementById('firstName').value = userData.first_name;
            document.getElementById('lastName').value = userData.last_name;
            
            document.getElementById('roleUserID').value = userData.userID;
            document.getElementById('usernameUserID').value = userData.userID;
            document.getElementById('passwordUserID').value = userData.userID;
            document.getElementById('modalRoleID').value = userData.roleID;
            document.getElementById('currentUsername').textContent = userData.username;
            document.getElementById('newPasswordInput').value = '';
            
            document.getElementById('manageModal').classList.add('active');
            switchTab('name');
        }
        
        function closeManageModal() {
            document.getElementById('manageModal').classList.remove('active');
        }
        
        // Add User Modal functions
        function openAddUserModal() {
            document.getElementById('addUserModal').classList.add('active');
            lucide.createIcons();
        }
        
        function closeAddUserModal() {
            document.getElementById('addUserModal').classList.remove('active');
        }
        
        function toggleNewPassword() {
            const input = document.getElementById('newUserPassword');
            const icon = document.getElementById('newUserEyeIcon');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.setAttribute('data-lucide', 'eye-off');
            } else {
                input.type = 'password';
                icon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }
        
        function generateNewPassword() {
            const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*";
            let password = "";
            for (let i = 0; i < 12; i++) {
                password += charset.charAt(Math.floor(Math.random() * charset.length));
            }
            document.getElementById('newUserPassword').value = password;
            document.getElementById('newUserPassword').type = 'text';
            document.getElementById('newUserEyeIcon').setAttribute('data-lucide', 'eye-off');
            lucide.createIcons();
        }
        
        document.getElementById('addUserModal').addEventListener('click', function(e) {
            if (e.target === this) closeAddUserModal();
        });
        
        function togglePassword() {
            const input = document.getElementById('newPasswordInput');
            const icon = document.getElementById('eyeIcon');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.setAttribute('data-lucide', 'eye-off');
            } else {
                input.type = 'password';
                icon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }
        
        function generateRandomPassword() {
            const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*";
            let password = "";
            for (let i = 0; i < 12; i++) {
                password += charset.charAt(Math.floor(Math.random() * charset.length));
            }
            document.getElementById('newPasswordInput').value = password;
            document.getElementById('newPasswordInput').type = 'text';
            document.getElementById('eyeIcon').setAttribute('data-lucide', 'eye-off');
            lucide.createIcons();
        }
        
        document.getElementById('manageModal').addEventListener('click', function(e) {
            if (e.target === this) closeManageModal();
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
