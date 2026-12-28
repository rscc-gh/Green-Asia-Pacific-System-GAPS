-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 28, 2026 at 04:17 AM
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
-- Database: `gaps_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

CREATE TABLE `activities` (
  `activity_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(32) NOT NULL,
  `content` varchar(255) NOT NULL,
  `points` int(11) NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `status` varchar(8) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activities`
--

INSERT INTO `activities` (`activity_id`, `user_id`, `title`, `content`, `points`, `start_date`, `end_date`, `status`) VALUES
(1, 1, 'Clean Up Bingo 1', 'Clean up APU campus and try to complete a bingo list at the same time', 50, '2001-09-11 00:00:00', '2001-09-11 00:00:00', 'Inactive'),
(2, 1, 'Clean Up Bingo 2', 'Clean up APU campus and try to complete a bingo list at the same time', 100, '2007-01-01 00:00:00', '2007-01-01 00:00:00', 'Inactive'),
(3, 1, 'Clean Up Bingo 3', 'Clean up APU campus and try to complete a bingo list at the same time', 200, '2020-03-01 00:00:00', '2020-03-01 00:00:00', 'Inactive'),
(4, 1, 'Clean Up Bingo 4', 'Clean up APU campus and try to complete a bingo list at the same time', 250, '1984-12-25 00:00:00', '1984-12-25 00:00:00', 'Inactive'),
(5, 1, 'Recyclathon', 'Recycle 10 times', 15, '2026-11-26 11:13:11', '2027-01-10 00:00:00', 'Active'),
(6, 1, 'Beach Cleanup', 'Join the beach cleanup on 18/12/2026 to 20/12/2026 at AAA Beach from 8am to 12pm', 30, '2026-11-26 11:57:54', '2026-12-20 00:00:00', 'Inactive'),
(7, 3, 'Green Workshop', 'Join our sustainability workshop on 3 Jan from 10am to 12:30am', 10, '2027-01-03 10:00:00', '2027-01-03 12:30:00', 'Active'),
(8, 1, 'My Farm!', 'Plant your own vegetables', 10, '2026-11-26 11:57:54', '2026-12-20 00:00:00', 'Inactive'),
(9, 5, 'Sustainable Swap!', 'Swap reusable items with friends on 10th Jan at APU Campus', 30, '2027-01-10 00:00:00', '2027-01-10 00:00:00', 'Active'),
(10, 7, 'Eco Friendly Exhibition', 'Come bring your creative arts with a sustainable theme to APU on 29th Dec', 5, '2026-12-29 00:00:00', '2026-12-29 00:00:00', 'Active'),
(11, 7, 'APU Cleanup', 'Clean up APU from 4 Jan to 5 Jan', 20, '2027-01-04 00:00:00', '2027-01-05 00:00:00', 'Active'),
(12, 11, 'Bike Ride No Emissions', 'Ride your bike to APU Campus on 12 Jan', 50, '2027-01-12 00:00:00', '2027-01-12 00:00:00', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `activity_completion`
--

CREATE TABLE `activity_completion` (
  `user_id` int(11) NOT NULL,
  `activity_id` int(11) NOT NULL,
  `content` varchar(32) DEFAULT NULL,
  `image_path` varchar(128) DEFAULT NULL,
  `date_joined` datetime NOT NULL,
  `date_completed` datetime DEFAULT NULL,
  `status` varchar(8) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_completion`
--

INSERT INTO `activity_completion` (`user_id`, `activity_id`, `content`, `image_path`, `date_joined`, `date_completed`, `status`) VALUES
(4, 1, '', 'a', '2001-09-11 00:00:00', '2001-09-11 00:00:00', 'Complete'),
(4, 2, '', 'h', '2007-01-01 00:00:00', '2007-01-01 00:00:00', 'Complete'),
(4, 3, '', 'b', '2020-03-01 00:00:00', '2020-03-01 00:00:00', 'Complete'),
(4, 4, '', 'c', '1984-12-25 00:00:00', '1984-12-25 00:00:00', 'Complete'),
(4, 5, 'abcdefg', 'assets/uploads/activity_proofs/12a4558fe9e8cd192e46ed241f8fd59e.png', '2026-12-17 15:43:38', '2026-12-17 15:44:12', 'Pending'),
(4, 7, 'Hello', 'uploads/activity_completions/b1797ea72baa83b402db49ab54a9cbda.png', '2026-12-17 15:43:44', '2026-12-27 16:38:20', 'Pending'),
(4, 10, '', 'join-4-10', '2026-12-27 16:36:31', NULL, 'Joined'),
(8, 1, '', 'f', '2001-09-11 00:00:00', '2001-09-11 00:00:00', 'Complete'),
(8, 2, '', 'd', '2007-01-01 00:00:00', '2007-01-01 00:00:00', 'Complete'),
(8, 3, '', 'e', '2020-03-01 00:00:00', '2020-03-01 00:00:00', 'Complete'),
(8, 11, '', 'join-8-11', '2026-12-25 18:26:31', NULL, 'Joined'),
(12, 3, '', 'g', '2020-03-01 00:00:00', '2020-03-01 00:00:00', 'Complete');

-- --------------------------------------------------------

--
-- Table structure for table `badges`
--

CREATE TABLE `badges` (
  `badge_id` int(11) NOT NULL,
  `badge_name` varchar(32) NOT NULL,
  `image_path` varchar(128) NOT NULL,
  `events_required` int(11) NOT NULL,
  `goals_required` int(11) NOT NULL,
  `streak_required` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `badges`
--

INSERT INTO `badges` (`badge_id`, `badge_name`, `image_path`, `events_required`, `goals_required`, `streak_required`) VALUES
(1, 'Activity Starter', 'uploads/badges/events_1.png', 1, 0, 0),
(2, 'Activity Novice', 'uploads/badges/events_5.png', 5, 0, 0),
(3, 'Activity Veteran', 'uploads/badges/events_10.png', 10, 0, 0),
(4, 'Activity Master', 'uploads/badges/events_25.png', 25, 0, 0),
(5, 'Basic Achiever', 'uploads/badges/goals_1.png', 0, 1, 0),
(6, 'Goal Scorer', 'uploads/badges/goals_10.png', 0, 10, 0),
(7, 'Proficient Worker', 'uploads/badges/goals_25.png', 0, 25, 0),
(8, 'Overachiever', 'uploads/badges/goals_50.png', 0, 50, 0),
(9, 'Day 1', 'uploads/badges/streak_1.png', 0, 0, 1),
(10, 'Dedicated', 'uploads/badges/streak_7.png', 0, 0, 7),
(11, 'Weekly Visitor', 'uploads/badges/streak_30.png', 0, 0, 30),
(12, 'Green Hero', 'uploads/badges/streak_100.png', 0, 0, 100);

-- --------------------------------------------------------

--
-- Table structure for table `claimed_rewards`
--

CREATE TABLE `claimed_rewards` (
  `ledger_id` int(11) NOT NULL,
  `redeem_code` varchar(8) NOT NULL,
  `status` varchar(8) NOT NULL,
  `used_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `claimed_rewards`
--

INSERT INTO `claimed_rewards` (`ledger_id`, `redeem_code`, `status`, `used_date`) VALUES
(11, '78VFHUYM', 'Active', NULL),
(12, 'ZJG905ZT', 'Used', '2026-12-18'),
(13, 'KRBGCHZ9', 'Active', NULL),
(14, 'TFPF1UEQ', 'Used', '2026-12-27'),
(15, 'S58QN410', 'Active', NULL),
(16, '825NOY7W', 'Active', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `comment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `content` varchar(255) NOT NULL,
  `date_created` datetime NOT NULL,
  `status` varchar(8) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`comment_id`, `user_id`, `post_id`, `content`, `date_created`, `status`) VALUES
(1, 3, 2, 'First', '2026-11-26 18:08:48', 'Active'),
(2, 4, 4, 'What he wrote down', '2026-11-26 18:08:48', 'Active'),
(3, 8, 6, 'He\'s nervous', '2026-11-26 18:08:48', 'Active'),
(4, 3, 8, 'His palms are sweaty', '2026-11-26 18:08:48', 'Flagged'),
(5, 11, 2, 'Knees weak', '2026-11-26 18:08:48', 'Active'),
(6, 12, 4, 'Arms are heavy', '2026-11-26 18:08:48', 'Active'),
(7, 3, 6, 'But on the surface he looks calm and ready', '2026-11-26 18:08:48', 'Active'),
(8, 7, 7, 'To drop bombs but he keeps on forgettin', '2026-11-26 18:08:48', 'Active'),
(9, 4, 1, 'The whole crowd goes so loud', '2026-11-26 18:08:48', 'Active'),
(10, 4, 3, 'He opens his mouth but the words wont come out', '2026-11-26 18:08:48', 'Active'),
(11, 4, 7, 'He\'s chokin, how, everybody\'s jokin now', '2026-11-26 18:08:48', 'Active'),
(12, 4, 6, 'The clock\'s run out. Time\'s up. Over blaow.', '2026-11-26 18:08:48', 'Active'),
(13, 4, 6, 'Hello', '2026-12-27 16:37:18', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `login_streak`
--

CREATE TABLE `login_streak` (
  `user_id` int(11) NOT NULL,
  `current_streak` int(11) NOT NULL,
  `longest_streak` int(11) NOT NULL,
  `last_login` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_streak`
--

INSERT INTO `login_streak` (`user_id`, `current_streak`, `longest_streak`, `last_login`) VALUES
(1, 1, 1, '2026-12-28'),
(3, 1, 2, '2026-12-27'),
(4, 3, 3, '2026-12-27'),
(8, 1, 1, '2026-12-27'),
(12, 1, 1, '2026-12-25');

-- --------------------------------------------------------

--
-- Table structure for table `member_badges`
--

CREATE TABLE `member_badges` (
  `user_id` int(11) NOT NULL,
  `badge_id` int(11) NOT NULL,
  `date_earned` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member_badges`
--

INSERT INTO `member_badges` (`user_id`, `badge_id`, `date_earned`) VALUES
(4, 1, '2026-12-02'),
(4, 2, '2026-12-02'),
(4, 5, '2026-12-02'),
(4, 9, '2026-12-19'),
(4, 11, '2026-12-02'),
(4, 12, '2026-12-02');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(32) NOT NULL,
  `content` varchar(255) NOT NULL,
  `date_sent` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `content`, `date_sent`) VALUES
(1, 1, 'Scheduled Maintenance', 'Happening on 10/1/2027 so please be aware', '2026-12-03 16:00:01'),
(2, 5, 'APU Closure', 'Campus will be closed for all green activities and events from 5/1/2027 to 2/2/2027. Sorry for inconvenience. Do prepare accordingly.', '2026-12-03 16:00:01'),
(3, 1, 'New Partners!', 'A very big announcement that we are all excited for. Ryanalysis Sdn Bhd will be joining GAPS with exclusive rewards and events! Don\'t miss it and await their arrival on 31/2/2027', '2026-12-03 16:00:01'),
(4, 1, 'Announcement', 'test notif', '2026-12-28 11:04:41');

-- --------------------------------------------------------

--
-- Table structure for table `notification_reads`
--

CREATE TABLE `notification_reads` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `points_ledger`
--

CREATE TABLE `points_ledger` (
  `ledger_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `activity_id` int(11) DEFAULT NULL,
  `reward_id` int(11) DEFAULT NULL,
  `points` int(11) NOT NULL,
  `date_created` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `points_ledger`
--

INSERT INTO `points_ledger` (`ledger_id`, `user_id`, `activity_id`, `reward_id`, `points`, `date_created`) VALUES
(1, 4, 1, NULL, 50, '2001-09-11 00:00:00'),
(2, 4, 2, NULL, 100, '2007-01-01 00:00:00'),
(3, 4, 3, NULL, 200, '2020-03-01 00:00:00'),
(4, 4, 4, NULL, 250, '1984-12-25 00:00:00'),
(5, 8, 1, NULL, 50, '2001-09-11 00:00:00'),
(6, 8, 2, NULL, 100, '2007-01-01 00:00:00'),
(7, 8, 3, NULL, 200, '2020-03-01 00:00:00'),
(8, 12, 3, NULL, 200, '2020-03-01 00:00:00'),
(11, 8, NULL, 6, -150, '2026-12-18 15:05:21'),
(12, 8, NULL, 1, -100, '2026-12-18 15:08:37'),
(13, 8, NULL, 1, -100, '2026-12-18 15:08:40'),
(14, 4, NULL, 1, -100, '2026-12-27 16:29:20'),
(15, 4, NULL, 3, -350, '2026-12-27 16:36:47'),
(16, 4, NULL, 4, -100, '2026-12-27 16:36:58');

-- --------------------------------------------------------

--
-- Table structure for table `posts`
--

CREATE TABLE `posts` (
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `image_path` varchar(128) NOT NULL,
  `content` varchar(255) DEFAULT NULL,
  `date_created` datetime NOT NULL,
  `status` varchar(8) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `posts`
--

INSERT INTO `posts` (`post_id`, `user_id`, `image_path`, `content`, `date_created`, `status`) VALUES
(1, 3, 'B6IC42XPUV47BE66H6MWARVMMI.avif', '', '2026-11-26 11:02:41', 'Active'),
(2, 4, 'beach-cleanup-effort-stockcake.jpg', '', '2026-11-26 11:02:41', 'Active'),
(3, 8, 'beach-cleanup-mission-stockcake.jpg', '', '2026-11-26 11:02:41', 'Active'),
(4, 3, 'beach-cleanup-volunteers-1776923434liU.jpg', '', '2026-11-26 11:02:41', 'Active'),
(5, 7, 'community-garden-volunteers-stockcake.jpg', '', '2026-11-26 11:02:41', 'Active'),
(6, 7, 'community-gardening-activity-stockcake.jpg', '', '2026-11-26 11:02:41', 'Active'),
(7, 11, 'dc375dbe49dde00839e5e3b821d67055.jpg', '', '2026-11-26 11:02:41', 'Flagged'),
(8, 4, 'o57HUhrb6EQCvk43BYfuFa.jpg', '', '2026-11-26 11:02:41', 'Active'),
(9, 12, 'river-cleanup-crew-stockcake.jpg', '', '2026-11-26 11:02:41', 'Active'),
(11, 4, 'post_6b30ce544b7a8.png', 'Content', '2026-12-27 16:37:40', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `reward_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(32) NOT NULL,
  `discount` int(11) NOT NULL,
  `rebate` int(11) NOT NULL,
  `terms` varchar(255) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `image_path` varchar(128) NOT NULL,
  `point_cost` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `status` varchar(8) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rewards`
--

INSERT INTO `rewards` (`reward_id`, `user_id`, `title`, `discount`, `rebate`, `terms`, `expiry_date`, `image_path`, `point_cost`, `quantity`, `status`) VALUES
(1, 3, 'Free Coffee', 0, 0, NULL, NULL, 'uploads/vouchers/free_coffee.png', 100, 1, 'Active'),
(2, 3, '10% Discount', 10, 0, 'Minimum purchase of RM50', NULL, 'uploads/vouchers/discount_10off.png', 200, 3, 'Active'),
(3, 7, 'RM50 Rebate on Travel', 0, 50, NULL, '2026-12-30', 'uploads/vouchers/travel_rm50off.png', 350, 0, 'Active'),
(4, 11, 'RM10 Off', 0, 10, 'Minimum purchase of RM35', '2027-01-25', 'uploads/vouchers/shopping_rm10off.png', 100, 7, 'Active'),
(5, 11, 'Free Gift', 0, 0, 'Minimum purchase of RM100', NULL, 'uploads/vouchers/free_gift.png', 200, 3, 'Active'),
(6, 3, 'Free Drink', 0, 0, 'Must purchase Set A or Set B', '2027-01-01', 'uploads/vouchers/free_drink.png', 150, 3, 'Active'),
(7, 3, 'Free Dessert', 0, 0, NULL, NULL, 'uploads/vouchers/free_dessert.png', 350, 10, 'Active'),
(8, 7, 'Food 20% Off', 20, 0, 'Available at any XYZ Airport restuarant. Must be flying first class', '2026-12-19', 'uploads/vouchers/food_20off.png', 500, 2, 'Inactive');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(32) NOT NULL,
  `password` varchar(32) NOT NULL,
  `full_name` varchar(64) NOT NULL,
  `email` varchar(32) NOT NULL,
  `mob_num` varchar(16) DEFAULT NULL,
  `user_role` varchar(16) NOT NULL,
  `status` varchar(8) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `full_name`, `email`, `mob_num`, `user_role`, `status`) VALUES
(1, 'admin1', 'admin1', 'The Son', 'theson@hmail.com', NULL, 'admin', 'Active'),
(2, 'mod1', 'mod1', 'Tike Myson', 'tikemyson@hmail.com', '222222222222', 'moderator', 'Active'),
(3, 'business1', 'business1', 'ABC Foods', 'abcfoods@hmail.com', '333333333333', 'business', 'Active'),
(4, 'member1', 'member1', 'Mat Ponahan', 'matponahan@hmail.com', NULL, 'member', 'Active'),
(5, 'admin2', 'admin2', 'Swiftlor Tay', 'swiftlortay@hmail.com', '555555555555', 'admin', 'Active'),
(6, 'mod2', 'mod2', 'Hom Tolland', 'homtolland@hmail.com', NULL, 'moderator', 'Active'),
(7, 'business2', 'business2', 'XYZ Travels', 'xyztravels@hmail.com', NULL, 'business', 'Active'),
(8, 'member2', 'member2', 'Bichael Muble', 'bichaelmuble@hmail.com', '888888888888', 'member', 'Active'),
(9, 'admin3', 'admin3', 'Hensen Juang', 'hensenjuang@hmail.com', '999999999999', 'admin', 'Active'),
(10, 'mod3', 'mod3', 'Chonny Rieng', 'chonnyrieng@hmail.com', '101010101010', 'moderator', 'Active'),
(11, 'business3', 'business3', 'DEF Retail', 'defretail@hmail.com', '110110110110', 'business', 'Active'),
(12, 'member3', 'member3', 'Elbert Ainstein', 'elbertainstein@hmail.com', '120120120120', 'member', 'Active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`activity_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `activity_completion`
--
ALTER TABLE `activity_completion`
  ADD PRIMARY KEY (`user_id`,`activity_id`),
  ADD UNIQUE KEY `image_path` (`image_path`),
  ADD KEY `activity_id` (`activity_id`);

--
-- Indexes for table `badges`
--
ALTER TABLE `badges`
  ADD PRIMARY KEY (`badge_id`),
  ADD UNIQUE KEY `badge_name` (`badge_name`),
  ADD UNIQUE KEY `image_path` (`image_path`);

--
-- Indexes for table `claimed_rewards`
--
ALTER TABLE `claimed_rewards`
  ADD PRIMARY KEY (`ledger_id`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`comment_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `post_id` (`post_id`);

--
-- Indexes for table `login_streak`
--
ALTER TABLE `login_streak`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `member_badges`
--
ALTER TABLE `member_badges`
  ADD PRIMARY KEY (`user_id`,`badge_id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`badge_id`),
  ADD KEY `badge_id` (`badge_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notification_reads`
--
ALTER TABLE `notification_reads`
  ADD PRIMARY KEY (`notification_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `points_ledger`
--
ALTER TABLE `points_ledger`
  ADD PRIMARY KEY (`ledger_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `activity_id` (`activity_id`),
  ADD KEY `reward_id` (`reward_id`);

--
-- Indexes for table `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`post_id`),
  ADD UNIQUE KEY `image_path` (`image_path`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `rewards`
--
ALTER TABLE `rewards`
  ADD PRIMARY KEY (`reward_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `image_path` (`image_path`) USING BTREE;

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `activity_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `badges`
--
ALTER TABLE `badges`
  MODIFY `badge_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `comment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `points_ledger`
--
ALTER TABLE `points_ledger`
  MODIFY `ledger_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `posts`
--
ALTER TABLE `posts`
  MODIFY `post_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `rewards`
--
ALTER TABLE `rewards`
  MODIFY `reward_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
