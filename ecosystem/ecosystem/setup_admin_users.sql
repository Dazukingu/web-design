-- Role-Based Access Control Setup
-- This sets up roles and creates admin users

-- First, ensure roles exist
INSERT INTO role (roleID, role_name, description) VALUES
(1, 'Student', 'Regular student user'),
(2, 'Admin', 'System administrator with full access'),
(3, 'Energy Officer', 'Energy management officer')
ON DUPLICATE KEY UPDATE role_name=VALUES(role_name), description=VALUES(description);

-- Create Admin User
-- Username: admin, Password: admin123
SET FOREIGN_KEY_CHECKS = 0;

-- Insert admin profile
INSERT INTO userprofile (userID, first_name, last_name, email_address, phone_number, address, profile_image, rewardID, roleID) 
VALUES (100, 'Admin', 'User', 'admin@econormies.com', '0123456789', 'Admin Office', 1, 100, 2);

-- Insert admin reward
INSERT INTO reward (userID, achievement_title, points_earned, date_earned) 
VALUES (100, 'Admin Access', 1000, CURDATE());

-- Insert admin login
INSERT INTO login (userID, roleID, username, password) 
VALUES (100, 2, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- Password is: password123

SET FOREIGN_KEY_CHECKS = 1;

-- Create Energy Officer User  
-- Username: officer, Password: officer123
SET FOREIGN_KEY_CHECKS = 0;

INSERT INTO userprofile (userID, first_name, last_name, email_address, phone_number, address, profile_image, rewardID, roleID) 
VALUES (101, 'Energy', 'Officer', 'officer@econormies.com', '0123456790', 'Energy Office', 1, 101, 3);

INSERT INTO reward (userID, achievement_title, points_earned, date_earned) 
VALUES (101, 'Officer Access', 500, CURDATE());

INSERT INTO login (userID, roleID, username, password) 
VALUES (101, 3, 'officer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- Password is: password123

SET FOREIGN_KEY_CHECKS = 1;

-- Verify the setup
SELECT 'Admin user created successfully' as status;
SELECT l.username, r.role_name, up.first_name, up.last_name 
FROM login l 
JOIN role r ON l.roleID = r.roleID 
JOIN userprofile up ON l.userID = up.userID 
WHERE l.userID IN (100, 101);
