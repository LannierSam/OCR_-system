-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 28, 2025 at 01:13 PM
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
-- Database: `hcu_hostel`
--

-- --------------------------------------------------------

--
-- Table structure for table `allocations`
--

CREATE TABLE `allocations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `bed_id` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `academic_year` varchar(20) NOT NULL,
  `semester` int(11) NOT NULL,
  `rejection_reason` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `allocations`
--

INSERT INTO `allocations` (`id`, `user_id`, `room_id`, `bed_id`, `status`, `academic_year`, `semester`, `rejection_reason`, `created_at`, `updated_at`) VALUES
(1, 4, 19, 94, 'approved', '2024/2025', 2, '', '2025-05-17 21:17:35', '2025-05-17 21:17:52');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `is_pinned` tinyint(1) DEFAULT 0,
  `category` varchar(50) DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `target_role` enum('all','student','admin') DEFAULT 'all',
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `details` text NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'view_chat', 'Viewed chat with student ID: HCU2345', '::1', '2025-05-07 13:55:07'),
(2, 1, 'view_chat', 'Viewed chat with student ID: HCU2345', '::1', '2025-05-07 13:55:43'),
(3, 1, 'send_message', 'Sent message to student ID: 4', '::1', '2025-05-07 13:55:47'),
(4, 1, 'view_chat', 'Viewed chat with student ID: HCU2345', '::1', '2025-05-07 13:55:47'),
(5, 1, 'send_message', 'Sent message to student ID: 4', '::1', '2025-05-07 13:55:51'),
(6, 1, 'view_chat', 'Viewed chat with student ID: HCU2345', '::1', '2025-05-07 13:55:51'),
(7, 1, 'view_chat', 'Viewed chat with student ID: HCU2345', '::1', '2025-05-07 23:16:21'),
(8, 1, 'view_chat', 'Viewed chat with student ID: 20222343', '::1', '2025-05-16 10:16:24'),
(9, 1, 'reset_allocations', 'Reset all allocations for new registration period', '::1', '2025-05-17 16:05:06'),
(10, 1, 'view_chat', 'Viewed chat with student ID: 20222343', '::1', '2025-05-18 19:47:52'),
(11, 1, 'view_chat', 'Viewed chat with student ID: HCU2345', '::1', '2025-05-18 19:47:54');

-- --------------------------------------------------------

--
-- Table structure for table `beds`
--

CREATE TABLE `beds` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `bed_number` int(11) NOT NULL,
  `status` enum('available','occupied','maintenance') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `beds`
--

INSERT INTO `beds` (`id`, `room_id`, `bed_number`, `status`, `created_at`) VALUES
(93, 19, 1, 'available', '2025-05-17 20:19:51'),
(94, 19, 2, 'occupied', '2025-05-17 20:19:51'),
(95, 19, 3, 'available', '2025-05-17 20:19:51'),
(96, 19, 4, 'available', '2025-05-17 20:19:51'),
(97, 20, 5, 'available', '2025-05-20 10:01:05');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `sender_id`, `receiver_id`, `message`, `is_read`, `created_at`) VALUES
(1, 4, 1, 'hello sir', 1, '2025-05-07 13:54:55'),
(2, 1, 4, 'ok', 0, '2025-05-07 13:55:43'),
(3, 1, 4, 'ok', 0, '2025-05-07 13:55:47'),
(4, 8, 1, 'hello sir', 1, '2025-05-16 10:15:37'),
(5, 8, 1, 'hello sir', 1, '2025-05-16 10:15:44');

-- --------------------------------------------------------

--
-- Table structure for table `hostels`
--

CREATE TABLE `hostels` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `gender` enum('male','female','mixed') NOT NULL,
  `total_rooms` int(11) NOT NULL,
  `beds_per_room` int(11) NOT NULL,
  `price_per_semester` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `capacity` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hostels`
--

INSERT INTO `hostels` (`id`, `name`, `gender`, `total_rooms`, `beds_per_room`, `price_per_semester`, `created_at`, `capacity`, `status`) VALUES
(1, 'Male Hostel A', 'male', 50, 4, 2500.00, '2025-04-16 19:16:23', 0, 'active'),
(2, 'Bugery', 'female', 50, 4, 2500.00, '2025-04-16 19:16:23', 0, 'active'),
(3, 'Danso', 'male', 0, 0, 2500.00, '2025-04-16 22:31:24', 0, 'active'),
(4, 'Ampadu-Frimpong', 'mixed', 0, 0, 2500.00, '2025-04-17 14:29:12', 0, 'active'),
(6, 'Asiamah', 'female', 5, 4, 2500.00, '2025-04-25 18:07:09', 0, 'active'),
(7, 'Big Home', 'male', 20, 4, 2000.00, '2025-04-29 21:17:00', 0, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_requests`
--

CREATE TABLE `maintenance_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `issue_type` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `message`, `is_read`, `created_at`) VALUES
(5, 1, 'new_chat', 'New chat message from Believe come Teckk', 1, '2025-05-16 10:15:37'),
(6, 1, 'new_chat', 'New chat message from Believe come Teckk', 1, '2025-05-16 10:15:44'),
(8, 4, 'allocation_approved', 'Your room allocation has been approved.', 1, '2025-05-17 21:17:52');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `token`, `expires_at`, `created_at`) VALUES
(2, 'believebrat@gmail.com', '7239447c400bf7d4e8baf157166de302976e29575b1fa9df546372135c98a584', '2025-05-11 05:00:58', '2025-05-11 02:00:58');

-- --------------------------------------------------------

--
-- Table structure for table `payment_receipts`
--

CREATE TABLE `payment_receipts` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `receipt_number` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `semester` char(1) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_id` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `receipts`
--

CREATE TABLE `receipts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `receipt_number` varchar(50) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_id` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `academic_year` varchar(20) NOT NULL,
  `semester` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `receipts`
--

INSERT INTO `receipts` (`id`, `user_id`, `receipt_number`, `file_path`, `amount`, `payment_date`, `status`, `admin_id`, `verified_at`, `verified_by`, `admin_notes`, `rejection_reason`, `academic_year`, `semester`, `created_at`) VALUES
(1, 8, 'RGH234', 'receipt_68270ccf09246.jpg', 100.00, '2025-05-16', 'rejected', NULL, '2025-05-16 10:13:46', 1, NULL, 'not hostel payment reciept', '2024/2025', 2, '2025-05-16 10:00:47'),
(2, 4, 'rttte699', 'receipt_6828c746b576f.jpg', 2500.00, '2025-05-17', 'approved', NULL, '2025-05-17 17:28:52', 1, NULL, '', '2024/2025', 2, '2025-05-17 17:28:38');

-- --------------------------------------------------------

--
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `remember_tokens`
--

INSERT INTO `remember_tokens` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(1, 1, '1f74347b208c1d1145ca59e04e66dcc5fa56c62fd452ad9b69bce6e412f37577', '2025-06-10 03:27:17', '2025-05-11 01:27:17'),
(2, 8, '3e51fec65ce2df6cac172898a617b3f0becd921d228f8aee1a4087f9c955b60f', '2025-06-11 23:51:00', '2025-05-12 21:51:00'),
(3, 8, '2b76f8c32ebea254dafa61261dd17b308271293a0fce05c91c4204b8432d4de4', '2025-06-15 23:46:05', '2025-05-16 21:46:05');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `hostel_id` int(11) NOT NULL,
  `room_number` varchar(20) NOT NULL,
  `floor_number` int(11) NOT NULL,
  `status` enum('available','occupied','maintenance') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `capacity` int(11) NOT NULL DEFAULT 4,
  `description` text DEFAULT NULL,
  `gender` enum('male','female','any') DEFAULT 'any',
  `price` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `hostel_id`, `room_number`, `floor_number`, `status`, `created_at`, `capacity`, `description`, `gender`, `price`) VALUES
(19, 6, 'AS-1', 1, 'available', '2025-05-17 20:19:51', 4, NULL, 'any', 2500.00),
(20, 4, 'AS-2', 1, 'available', '2025-05-17 21:25:46', 4, NULL, 'any', 2500.00);

-- --------------------------------------------------------

--
-- Table structure for table `room_changes`
--

CREATE TABLE `room_changes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `current_room_id` int(11) NOT NULL,
  `requested_room_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `academic_year` varchar(10) DEFAULT NULL,
  `semester` enum('1','2') DEFAULT NULL,
  `registration_start` date DEFAULT NULL,
  `registration_end` date DEFAULT NULL,
  `registration_enabled` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `academic_year`, `semester`, `registration_start`, `registration_end`, `registration_enabled`, `created_at`, `updated_at`) VALUES
(1, '2024/2025', '2', '2025-04-29', '2025-05-21', 1, '2025-04-22 21:31:57', '2025-05-17 16:23:33');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `index_number` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `program` varchar(100) NOT NULL,
  `level` int(11) NOT NULL,
  `profile_picture` varchar(255) DEFAULT 'default.png',
  `role` enum('admin','student') DEFAULT 'student',
  `is_verified` tinyint(1) DEFAULT 0,
  `verification_token` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `gender` enum('male','female') NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `mobile_number` varchar(20) DEFAULT NULL,
  `parent_name` varchar(100) DEFAULT NULL,
  `parent_contact` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `index_number`, `email`, `password`, `program`, `level`, `profile_picture`, `role`, `is_verified`, `verification_token`, `created_at`, `gender`, `is_active`, `mobile_number`, `parent_name`, `parent_contact`) VALUES
(1, 'Hostel Manager', 'ADMIN001', 'aeo023a@hcuc.edu.gh', '$2y$10$DRpTMV1oBvFLDy/CSF.OxevvWyTsAfm3E9heoyln7vH4s2keV4Jyu', 'Administration', 0, '6801265c933f1.jpg', 'admin', 1, NULL, '2025-04-16 19:16:23', 'male', 1, NULL, NULL, NULL),
(2, 'John', 'HCU123456', 'john@hcuc.edu.gh', '$2y$10$DRpTMV1oBvFLDy/CSF.OxevvWyTsAfm3E9heoyln7vH4s2keV4Jyu', 'Computer Science', 100, '68002f51ce7df.jpeg', 'student', 1, NULL, '2025-04-16 19:16:23', 'male', 1, '0558092525', 'Maa', '0244123567'),
(3, 'Mike', 'HCU123457', 'mike@hcuc.edu.gh', '$2y$10$DRpTMV1oBvFLDy/CSF.OxevvWyTsAfm3E9heoyln7vH4s2keV4Jyu', 'Business Administration', 300, '680156b0ddcdf.jpg', 'student', 1, NULL, '2025-04-16 19:16:23', 'male', 1, NULL, NULL, NULL),
(4, 'Vera Mensah', 'HCU2345', 'vera@hcuc.edu.gh', '$2y$10$DRpTMV1oBvFLDy/CSF.OxevvWyTsAfm3E9heoyln7vH4s2keV4Jyu', 'Nursing', 300, '6801583794f4c.jpg', 'student', 1, NULL, '2025-04-17 19:34:34', 'female', 1, '0558092526', 'Maa', '0244123567'),
(5, 'Mercedes Ama', '20222897', 'mka023b@hcuc.edu.gh', '$2y$10$aeWp3RidtcllpFCNj3OAuOlb6o4nAj0Jo31Dee3TWya2aR4hfo4gm', 'Information Technology', 300, '6808b10ca8525.jpg', 'student', 1, NULL, '2025-04-18 09:34:32', 'female', 1, NULL, NULL, NULL),
(8, 'Believe Teckk', '20222343', 'believebrat@gmail.com', '$2y$10$U9xmb6YJgal3QhApbveh2.ozggEUx9Tx.ObtMhe/ZhlsmXVRIrDwy', 'HR', 100, '681fff92de471.jpg', 'student', 1, '2ddb75063d1ac5ba1abdbeb1dfa0e0f2d28bcd8d9b21471e6a3701bb8dba42a2', '2025-05-11 01:38:27', 'male', 1, '0558092525', 'Grace', '0244234434');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `allocations`
--
ALTER TABLE `allocations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_allocation` (`bed_id`,`academic_year`,`semester`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `beds`
--
ALTER TABLE `beds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_bed` (`room_id`,`bed_number`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `hostels`
--
ALTER TABLE `hostels`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `receipts`
--
ALTER TABLE `receipts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_room` (`hostel_id`,`room_number`);

--
-- Indexes for table `room_changes`
--
ALTER TABLE `room_changes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `current_room_id` (`current_room_id`),
  ADD KEY `requested_room_id` (`requested_room_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `index_number` (`index_number`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `allocations`
--
ALTER TABLE `allocations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `beds`
--
ALTER TABLE `beds`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `hostels`
--
ALTER TABLE `hostels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `receipts`
--
ALTER TABLE `receipts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `room_changes`
--
ALTER TABLE `room_changes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `allocations`
--
ALTER TABLE `allocations`
  ADD CONSTRAINT `allocations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `allocations_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  ADD CONSTRAINT `allocations_ibfk_3` FOREIGN KEY (`bed_id`) REFERENCES `beds` (`id`);

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `beds`
--
ALTER TABLE `beds`
  ADD CONSTRAINT `beds_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  ADD CONSTRAINT `maintenance_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `maintenance_requests_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  ADD CONSTRAINT `payment_receipts_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `payment_receipts_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `receipts`
--
ALTER TABLE `receipts`
  ADD CONSTRAINT `receipts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `rooms`
--
ALTER TABLE `rooms`
  ADD CONSTRAINT `rooms_ibfk_1` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`);

--
-- Constraints for table `room_changes`
--
ALTER TABLE `room_changes`
  ADD CONSTRAINT `room_changes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `room_changes_ibfk_2` FOREIGN KEY (`current_room_id`) REFERENCES `rooms` (`id`),
  ADD CONSTRAINT `room_changes_ibfk_3` FOREIGN KEY (`requested_room_id`) REFERENCES `rooms` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
