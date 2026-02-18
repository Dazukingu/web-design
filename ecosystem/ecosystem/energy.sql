-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 11, 2026 at 10:34 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `energy`
--

-- --------------------------------------------------------

--
-- Table structure for table `admindashboard`
--

CREATE TABLE `admindashboard` (
  `adminID` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `building`
--

CREATE TABLE `building` (
  `buildingID` int(11) NOT NULL,
  `building_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `building`
--

INSERT INTO `building` (`buildingID`, `building_name`) VALUES
(1, 'Block A'),
(2, 'Block B'),
(3, 'Block C'),
(4, 'Block D'),
(5, 'Block E');

-- --------------------------------------------------------

--
-- Table structure for table `communitypost`
--

CREATE TABLE `communitypost` (
  `postID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `content` varchar(500) NOT NULL,
  `date_posted` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `communitypost`
--

INSERT INTO `communitypost` (`postID`, `userID`, `content`, `date_posted`) VALUES
(1, 1, 'Just completed my first energy challenge! Saved 50 kWh this week!', '2025-01-07'),
(2, 1, 'Tip: Unplugging your phone charger when not in use can save up to 5% on your energy bill!', '2025-01-06');

-- --------------------------------------------------------

--
-- Table structure for table `dashboard_tool`
--

CREATE TABLE `dashboard_tool` (
  `dashboard_toolID` int(11) NOT NULL,
  `dashboardID` int(11) NOT NULL,
  `toolID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `educationalcontent`
--

CREATE TABLE `educationalcontent` (
  `contentID` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `author` varchar(100) NOT NULL,
  `date_published` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `educationalcontent`
--

INSERT INTO `educationalcontent` (`contentID`, `title`, `category`, `author`, `date_published`) VALUES
(1, 'Understanding Your Carbon Footprint', 'Environment', 'Dr. Sarah Green', '2025-01-01'),
(2, 'Top 10 Energy Saving Tips for Students', 'Tips & Tricks', 'Energy Team', '2025-01-02'),
(3, 'The Science Behind Solar Panels', 'Technology', 'Prof. John Solar', '2025-01-03'),
(4, 'How LED Lights Save Energy', 'Technology', 'Lighting Expert', '2025-01-04'),
(5, 'Campus Sustainability Report 2024', 'Reports', 'APU Green Team', '2025-01-05'),
(6, 'Quick Wins for Energy Conservation', 'Tips & Tricks', 'Energy Team', '2025-01-06'),
(7, 'Climate Change and You', 'Environment', 'Dr. Climate', '2025-01-07'),
(8, 'Smart Home Energy Management', 'Technology', 'Tech Guru', '2025-01-08'),
(9, 'Renewable Energy 101', 'Education', 'Prof. Renewable', '2025-01-09'),
(10, 'Water Conservation Tips', 'Environment', 'Water Expert', '2025-01-10');

-- --------------------------------------------------------

--
-- Table structure for table `energychallenge`
--

CREATE TABLE `energychallenge` (
  `challengeID` int(11) NOT NULL,
  `challenge_name` varchar(100) NOT NULL,
  `description` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `energychallenge`
--

INSERT INTO `energychallenge` (`challengeID`, `challenge_name`, `description`) VALUES
(1, '30-Day Energy Saver', 'Reduce your energy consumption by 20% over 30 days'),
(2, 'Lights Out Challenge', 'Turn off all lights when leaving a room for 7 days straight'),
(3, 'Unplug Everything', 'Unplug devices when not in use for 2 weeks'),
(4, 'AC Temperature Challenge', 'Set AC to 24°C or higher for one month'),
(5, 'Green Commute Week', 'Walk, bike, or use public transport for one week'),
(6, 'Zero Waste Day', 'Produce zero electronic waste for 24 hours'),
(7, 'Energy Audit Master', 'Complete a full energy audit of your space'),
(8, 'Solar Champion', 'Use only renewable energy sources for a day'),
(9, 'Phantom Power Slayer', 'Eliminate all phantom power draws for a week'),
(10, 'Early Bird Special', 'Wake up with sunrise, sleep after sunset for 3 days');

-- --------------------------------------------------------

--
-- Table structure for table `energymonitor`
--

CREATE TABLE `energymonitor` (
  `monitorID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `current_usage` float NOT NULL,
  `timestamp` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `energymonitor`
--

INSERT INTO `energymonitor` (`monitorID`, `userID`, `current_usage`, `timestamp`) VALUES
(1, 1, 45.5, '2026-01-01 21:06:12'),
(2, 1, 52.3, '2026-01-02 21:06:12'),
(3, 1, 48.7, '2026-01-03 21:06:12'),
(4, 1, 51.2, '2026-01-04 21:06:12'),
(5, 1, 46.8, '2026-01-05 21:06:12'),
(6, 1, 49.5, '2026-01-06 21:06:12'),
(7, 1, 47.3, '2026-01-07 21:06:12'),
(8, 1, 42.3, '2025-12-08 21:11:26'),
(9, 1, 48.5, '2025-12-09 21:11:26'),
(10, 1, 51.2, '2025-12-10 21:11:26'),
(11, 1, 45.8, '2025-12-11 21:11:26'),
(12, 1, 49.1, '2025-12-12 21:11:26'),
(13, 1, 52.7, '2025-12-13 21:11:26'),
(14, 1, 47.4, '2025-12-14 21:11:26'),
(15, 1, 43.9, '2025-12-15 21:11:26'),
(16, 1, 50.2, '2025-12-16 21:11:26'),
(17, 1, 46.8, '2025-12-17 21:11:26'),
(18, 1, 44.5, '2025-12-18 21:11:26'),
(19, 1, 48.9, '2025-12-19 21:11:26'),
(20, 1, 51.3, '2025-12-20 21:11:26'),
(21, 1, 47.6, '2025-12-21 21:11:26'),
(22, 1, 45.1, '2025-12-22 21:11:26'),
(23, 1, 49.4, '2025-12-23 21:11:26'),
(24, 1, 52.8, '2025-12-24 21:11:26'),
(25, 1, 46.2, '2025-12-25 21:11:26'),
(26, 1, 43.7, '2025-12-26 21:11:26'),
(27, 1, 50.5, '2025-12-27 21:11:26'),
(28, 1, 48.1, '2025-12-28 21:11:26'),
(29, 1, 44.9, '2025-12-29 21:11:26'),
(30, 1, 51.6, '2025-12-30 21:11:26'),
(31, 1, 46.3, '2025-12-31 21:11:26'),
(32, 2, 42.3, '2025-12-08 21:30:26'),
(33, 2, 48.5, '2025-12-09 21:30:26'),
(34, 2, 51.2, '2025-12-10 21:30:26'),
(35, 2, 45.8, '2025-12-11 21:30:26'),
(36, 2, 49.1, '2025-12-12 21:30:26'),
(37, 2, 52.7, '2025-12-13 21:30:26'),
(38, 2, 47.4, '2025-12-14 21:30:26'),
(39, 2, 43.9, '2025-12-15 21:30:26'),
(40, 2, 50.2, '2025-12-16 21:30:26'),
(41, 2, 46.8, '2025-12-17 21:30:26'),
(42, 2, 44.5, '2025-12-18 21:30:26'),
(43, 2, 48.9, '2025-12-19 21:30:26'),
(44, 2, 51.3, '2025-12-20 21:30:26'),
(45, 2, 47.6, '2025-12-21 21:30:26'),
(46, 2, 45.1, '2025-12-22 21:30:26'),
(47, 2, 49.4, '2025-12-23 21:30:26'),
(48, 2, 52.8, '2025-12-24 21:30:26'),
(49, 2, 46.2, '2025-12-25 21:30:26'),
(50, 2, 43.7, '2025-12-26 21:30:26'),
(51, 2, 50.5, '2025-12-27 21:30:26'),
(52, 2, 48.1, '2025-12-28 21:30:26'),
(53, 2, 44.9, '2025-12-29 21:30:26'),
(54, 2, 51.6, '2025-12-30 21:30:26'),
(55, 2, 46.3, '2025-12-31 21:30:26'),
(56, 2, 45.5, '2026-01-01 21:30:26'),
(57, 2, 52.3, '2026-01-02 21:30:26'),
(58, 2, 48.7, '2026-01-03 21:30:26'),
(59, 2, 51.2, '2026-01-04 21:30:26'),
(60, 2, 46.8, '2026-01-05 21:30:26'),
(61, 2, 49.5, '2026-01-06 21:30:26'),
(62, 2, 47.3, '2026-01-07 21:30:26'),
(63, 2, 0.75, '2026-01-07 14:32:56'),
(64, 2, 42.3, '2025-12-08 21:33:32'),
(65, 2, 48.5, '2025-12-09 21:33:32'),
(66, 2, 51.2, '2025-12-10 21:33:32'),
(67, 2, 45.8, '2025-12-11 21:33:32'),
(68, 2, 49.1, '2025-12-12 21:33:32'),
(69, 2, 52.7, '2025-12-13 21:33:32'),
(70, 2, 47.4, '2025-12-14 21:33:32'),
(71, 2, 43.9, '2025-12-15 21:33:32'),
(72, 2, 50.2, '2025-12-16 21:33:32'),
(73, 2, 46.8, '2025-12-17 21:33:32'),
(74, 2, 44.5, '2025-12-18 21:33:32'),
(75, 2, 48.9, '2025-12-19 21:33:32'),
(76, 2, 51.3, '2025-12-20 21:33:32'),
(77, 2, 47.6, '2025-12-21 21:33:32'),
(78, 2, 45.1, '2025-12-22 21:33:32'),
(79, 2, 49.4, '2025-12-23 21:33:32'),
(80, 2, 52.8, '2025-12-24 21:33:32'),
(81, 2, 46.2, '2025-12-25 21:33:32'),
(82, 2, 43.7, '2025-12-26 21:33:32'),
(83, 2, 50.5, '2025-12-27 21:33:32'),
(84, 2, 48.1, '2025-12-28 21:33:32'),
(85, 2, 44.9, '2025-12-29 21:33:32'),
(86, 2, 51.6, '2025-12-30 21:33:32'),
(87, 2, 46.3, '2025-12-31 21:33:32'),
(88, 2, 45.5, '2026-01-01 21:33:32'),
(89, 2, 52.3, '2026-01-02 21:33:32'),
(90, 2, 48.7, '2026-01-03 21:33:32'),
(91, 2, 51.2, '2026-01-04 21:33:32'),
(92, 2, 46.8, '2026-01-05 21:33:32'),
(93, 2, 49.5, '2026-01-06 21:33:32'),
(94, 2, 47.3, '2026-01-07 21:33:32');

-- --------------------------------------------------------

--
-- Table structure for table `energytool`
--

CREATE TABLE `energytool` (
  `toolID` int(11) NOT NULL,
  `tool_name` varchar(100) NOT NULL,
  `tool_description` varchar(255) NOT NULL,
  `usage_count` int(11) NOT NULL,
  `userID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `energytool`
--

INSERT INTO `energytool` (`toolID`, `tool_name`, `tool_description`, `usage_count`, `userID`) VALUES
(1, 'Dashboard Tool', 'Main dashboard monitoring tool', 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `login`
--

CREATE TABLE `login` (
  `loginID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `roleID` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login`
--

INSERT INTO `login` (`loginID`, `userID`, `roleID`, `username`, `password`) VALUES
(1, 1, 1, 'testuser', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(2, 2, 1, 'kimheng', '$2y$10$nhFRYmxWhD/A0b0WR2qeJue8HezMF7wfuRuePQDvaCCtGfnjqBJ8C'),
(7, 10, 3, 'Officer', '$2y$10$Z6r2vrBLoRwAzo8vPGYwsuk8JKYweokxR/oZ8Adex1ntiJH83pRtG'),
(8, 11, 2, 'administrator', '$2y$10$0KB7Ihu6uLBmp1nF7FgSvufrEHQ31b5OiLeimtokX/7nOst0thdGW'),
(11, 14, 1, 'tester', '$2y$10$KUc0AAygAIswYF1S7blvLeo8rHtB/LvOPxNf7ojjulEjdlZYMlIE2');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notificationID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `date_sent` date NOT NULL,
  `status` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notificationID`, `userID`, `message`, `date_sent`, `status`) VALUES
(1, 1, 'You earned a new badge: Energy Saver!', '2025-01-07', 'unread'),
(2, 1, 'Your energy usage is 15% below campus average!', '2025-01-07', 'unread'),
(3, 1, 'New challenge available: AC Temperature Challenge', '2025-01-06', 'read'),
(4, 1, 'Recommendation from Herng: hi', '2026-01-10', 'Unread'),
(5, 1, 'Recommendation from Herng: hi', '2026-01-10', 'Unread'),
(6, 1, 'Recommendation from Herng: rwuhuhuhge', '2026-01-10', 'Unread'),
(7, 1, 'Recommendation from Herng: urhure', '2026-01-11', 'Unread');

-- --------------------------------------------------------

--
-- Table structure for table `report`
--

CREATE TABLE `report` (
  `reportID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `report_type` varchar(100) NOT NULL,
  `date_range` varchar(50) NOT NULL,
  `buildingID` int(11) DEFAULT NULL,
  `sections` varchar(100) NOT NULL,
  `generated_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `report`
--

INSERT INTO `report` (`reportID`, `userID`, `report_type`, `date_range`, `buildingID`, `sections`, `generated_date`) VALUES
(9, 10, 'Usage Analysis', 'Today', 1, 'Full Report', '2026-01-10 23:17:39');

-- --------------------------------------------------------

--
-- Table structure for table `reward`
--

CREATE TABLE `reward` (
  `rewardID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `achievement_title` varchar(100) NOT NULL,
  `points_earned` int(11) NOT NULL,
  `date_earned` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reward`
--

INSERT INTO `reward` (`rewardID`, `userID`, `achievement_title`, `points_earned`, `date_earned`) VALUES
(1, 1, 'Welcome Bonus', 100, '2026-01-07'),
(2, 2, 'Welcome Bonus', 100, '2026-01-07'),
(3, 1, 'First Login Streak', 50, '2025-12-18'),
(4, 1, 'Energy Logger', 10, '2025-12-23'),
(5, 1, 'Challenge Starter', 25, '2025-12-28'),
(6, 1, 'Eco Warrior', 100, '2026-01-02'),
(7, 1, 'Daily Logger', 5, '2026-01-04'),
(8, 1, 'Green Champion', 75, '2026-01-06'),
(9, 1, 'Energy Saver Pro', 150, '2026-01-07'),
(10, 1, 'First Login Streak', 50, '2025-12-18'),
(11, 1, 'Energy Logger', 10, '2025-12-23'),
(12, 1, 'Challenge Starter', 25, '2025-12-28'),
(13, 1, 'Eco Warrior', 100, '2026-01-02'),
(14, 1, 'Daily Logger', 5, '2026-01-04'),
(15, 1, 'Green Champion', 75, '2026-01-06'),
(16, 1, 'Energy Saver Pro', 150, '2026-01-07'),
(17, 2, 'First Login Streak', 50, '2025-12-18'),
(18, 2, 'Energy Logger', 10, '2025-12-23'),
(19, 2, 'Challenge Starter', 25, '2025-12-28'),
(20, 2, 'Eco Warrior', 100, '2026-01-02'),
(21, 2, 'Daily Logger', 5, '2026-01-04'),
(22, 2, 'Green Champion', 75, '2026-01-06'),
(23, 2, 'Energy Saver Pro', 150, '2026-01-07'),
(24, 2, 'Energy Logged', 1, '2026-01-07'),
(25, 2, 'First Login Streak', 50, '2025-12-18'),
(26, 2, 'Energy Logger', 10, '2025-12-23'),
(27, 2, 'Challenge Starter', 25, '2025-12-28'),
(28, 2, 'Eco Warrior', 100, '2026-01-02'),
(29, 2, 'Daily Logger', 5, '2026-01-04'),
(30, 2, 'Green Champion', 75, '2026-01-06'),
(31, 2, 'Energy Saver Pro', 150, '2026-01-07'),
(34, 8, 'Welcome Bonus', 100, '2026-01-08'),
(36, 10, 'Welcome Bonus', 100, '2026-01-10'),
(37, 11, 'Welcome Bonus', 100, '2026-01-10'),
(38, 12, 'Welcome Bonus', 100, '2026-01-10'),
(40, 14, 'Welcome Bonus', 100, '2026-01-10');

-- --------------------------------------------------------

--
-- Table structure for table `role`
--

CREATE TABLE `role` (
  `roleID` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `description` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role`
--

INSERT INTO `role` (`roleID`, `role_name`, `description`) VALUES
(1, 'User', 'Student user'),
(2, 'Admin', 'Full access to manage users and system settings'),
(3, 'Energy Officer', 'Monitoring and reporting role for regional data');

-- --------------------------------------------------------

--
-- Table structure for table `userchallenge`
--

CREATE TABLE `userchallenge` (
  `participationID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `challengeID` int(11) NOT NULL,
  `date_joined` date NOT NULL,
  `status` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `userchallenge`
--

INSERT INTO `userchallenge` (`participationID`, `userID`, `challengeID`, `date_joined`, `status`) VALUES
(1, 1, 1, '2025-01-01', 'active'),
(2, 1, 2, '2025-01-03', 'active'),
(3, 1, 3, '2024-12-28', 'completed'),
(5, 2, 9, '2026-01-07', 'active'),
(7, 2, 8, '2026-01-07', 'active'),
(8, 2, 5, '2026-01-07', 'active'),
(9, 2, 6, '2026-01-07', 'active'),
(10, 2, 7, '2026-01-07', 'active'),
(11, 2, 4, '2026-01-07', 'active'),
(12, 2, 3, '2026-01-07', 'active'),
(13, 2, 1, '2026-01-07', 'active'),
(14, 2, 2, '2026-01-07', 'active'),
(16, 2, 10, '2026-01-07', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `usercontent`
--

CREATE TABLE `usercontent` (
  `user_contentID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `contentID` int(11) NOT NULL,
  `date_accessed` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `userdashboard`
--

CREATE TABLE `userdashboard` (
  `dashboardID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `energy_usage` float NOT NULL,
  `carbon_saved` float NOT NULL,
  `toolID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `userpreferences`
--

CREATE TABLE `userpreferences` (
  `preferenceID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `theme` varchar(20) DEFAULT 'light',
  `timezone` varchar(50) DEFAULT 'GMT+8 (Kuala Lumpur)',
  `notifications_enabled` tinyint(1) DEFAULT 1,
  `date_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `userpreferences`
--

INSERT INTO `userpreferences` (`preferenceID`, `userID`, `theme`, `timezone`, `notifications_enabled`, `date_updated`) VALUES
(1, 2, 'light', 'GMT+8 (Kuala Lumpur)', 1, '2026-01-11 09:30:43');

-- --------------------------------------------------------

--
-- Table structure for table `userprofile`
--

CREATE TABLE `userprofile` (
  `userID` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email_address` varchar(100) NOT NULL,
  `phone_number` varchar(15) NOT NULL,
  `address` varchar(255) NOT NULL,
  `profile_image` int(11) NOT NULL,
  `rewardID` int(11) NOT NULL,
  `roleID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `userprofile`
--

INSERT INTO `userprofile` (`userID`, `first_name`, `last_name`, `email_address`, `phone_number`, `address`, `profile_image`, `rewardID`, `roleID`) VALUES
(1, 'Test', 'User', 'test@example.com', '1234567890', '123 Main St', 1, 1, 1),
(2, 'kim', 'heng', 'kimkimpvpgt@gmail.com', '', '', 1, 1, 1),
(10, 'Herng', 'Xuan', 'academiccooperate@gmail.com', '', '', 1, 10, 3),
(11, 'Wiliam', '', 'sherlockhouns@gmail.com', '', '', 1, 11, 2),
(14, 'tester', '', 'JeffreyHopkins2007822@outlook.com', '', '', 1, 14, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admindashboard`
--
ALTER TABLE `admindashboard`
  ADD PRIMARY KEY (`adminID`);

--
-- Indexes for table `building`
--
ALTER TABLE `building`
  ADD PRIMARY KEY (`buildingID`);

--
-- Indexes for table `communitypost`
--
ALTER TABLE `communitypost`
  ADD PRIMARY KEY (`postID`),
  ADD KEY `fk_community_user` (`userID`);

--
-- Indexes for table `dashboard_tool`
--
ALTER TABLE `dashboard_tool`
  ADD PRIMARY KEY (`dashboard_toolID`),
  ADD KEY `fk_dash_dashTool` (`dashboardID`),
  ADD KEY `toolID` (`toolID`);

--
-- Indexes for table `educationalcontent`
--
ALTER TABLE `educationalcontent`
  ADD PRIMARY KEY (`contentID`);

--
-- Indexes for table `energychallenge`
--
ALTER TABLE `energychallenge`
  ADD PRIMARY KEY (`challengeID`);

--
-- Indexes for table `energymonitor`
--
ALTER TABLE `energymonitor`
  ADD PRIMARY KEY (`monitorID`),
  ADD KEY `fk_user_monitor` (`userID`);

--
-- Indexes for table `energytool`
--
ALTER TABLE `energytool`
  ADD PRIMARY KEY (`toolID`),
  ADD KEY `fk_user_energyTool` (`userID`);

--
-- Indexes for table `login`
--
ALTER TABLE `login`
  ADD PRIMARY KEY (`loginID`),
  ADD KEY `fk_user_login` (`userID`),
  ADD KEY `fk_user_login2` (`roleID`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notificationID`),
  ADD KEY `fk_notifications_user` (`userID`);

--
-- Indexes for table `report`
--
ALTER TABLE `report`
  ADD PRIMARY KEY (`reportID`),
  ADD KEY `userID` (`userID`),
  ADD KEY `buildingID` (`buildingID`);

--
-- Indexes for table `reward`
--
ALTER TABLE `reward`
  ADD PRIMARY KEY (`rewardID`);

--
-- Indexes for table `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`roleID`);

--
-- Indexes for table `userchallenge`
--
ALTER TABLE `userchallenge`
  ADD PRIMARY KEY (`participationID`),
  ADD KEY `fk_userChallenge_user` (`userID`),
  ADD KEY `fk_userChallenge_energyChallenge` (`challengeID`);

--
-- Indexes for table `usercontent`
--
ALTER TABLE `usercontent`
  ADD PRIMARY KEY (`user_contentID`),
  ADD KEY `fk_userContent_user` (`userID`),
  ADD KEY `fk_userContent_content` (`contentID`);

--
-- Indexes for table `userdashboard`
--
ALTER TABLE `userdashboard`
  ADD PRIMARY KEY (`dashboardID`),
  ADD KEY `fk_user_userDashboard` (`userID`),
  ADD KEY `fk_userDashboard_tool` (`toolID`);

--
-- Indexes for table `userpreferences`
--
ALTER TABLE `userpreferences`
  ADD PRIMARY KEY (`preferenceID`),
  ADD UNIQUE KEY `unique_user` (`userID`),
  ADD KEY `fk_user_preferences` (`userID`);

--
-- Indexes for table `userprofile`
--
ALTER TABLE `userprofile`
  ADD PRIMARY KEY (`userID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admindashboard`
--
ALTER TABLE `admindashboard`
  MODIFY `adminID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `building`
--
ALTER TABLE `building`
  MODIFY `buildingID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `communitypost`
--
ALTER TABLE `communitypost`
  MODIFY `postID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `dashboard_tool`
--
ALTER TABLE `dashboard_tool`
  MODIFY `dashboard_toolID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `educationalcontent`
--
ALTER TABLE `educationalcontent`
  MODIFY `contentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `energychallenge`
--
ALTER TABLE `energychallenge`
  MODIFY `challengeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `energymonitor`
--
ALTER TABLE `energymonitor`
  MODIFY `monitorID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=95;

--
-- AUTO_INCREMENT for table `energytool`
--
ALTER TABLE `energytool`
  MODIFY `toolID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `login`
--
ALTER TABLE `login`
  MODIFY `loginID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notificationID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `report`
--
ALTER TABLE `report`
  MODIFY `reportID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `reward`
--
ALTER TABLE `reward`
  MODIFY `rewardID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `role`
--
ALTER TABLE `role`
  MODIFY `roleID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `userchallenge`
--
ALTER TABLE `userchallenge`
  MODIFY `participationID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `usercontent`
--
ALTER TABLE `usercontent`
  MODIFY `user_contentID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `userdashboard`
--
ALTER TABLE `userdashboard`
  MODIFY `dashboardID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `userpreferences`
--
ALTER TABLE `userpreferences`
  MODIFY `preferenceID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `userprofile`
--
ALTER TABLE `userprofile`
  MODIFY `userID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `report`
--
ALTER TABLE `report`
  ADD CONSTRAINT `report_ibfk_1` FOREIGN KEY (`userID`) REFERENCES `userprofile` (`userID`) ON DELETE CASCADE,
  ADD CONSTRAINT `report_ibfk_2` FOREIGN KEY (`buildingID`) REFERENCES `building` (`buildingID`) ON DELETE SET NULL;

--
-- Constraints for table `userpreferences`
--
ALTER TABLE `userpreferences`
  ADD CONSTRAINT `fk_user_preferences` FOREIGN KEY (`userID`) REFERENCES `userprofile` (`userID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
