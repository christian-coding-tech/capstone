-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 29, 2026 at 09:04 AM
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
-- Database: `aclc_campus`
--
-- Seed data retains user accounts and campus venues; activity tables start empty.
-- One demonstration facility schedule is included for the public room information panel.

-- --------------------------------------------------------

--
-- Table structure for table `admin_seen`
--

CREATE TABLE `admin_seen` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `tab_name` varchar(50) NOT NULL,
  `last_seen` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` enum('login','logout') NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `venue_id` int(11) NOT NULL,
  `event_name` varchar(100) NOT NULL,
  `target_course` varchar(100) DEFAULT NULL,
  `target_department` varchar(100) DEFAULT NULL,
  `attendees_seeded` tinyint(1) NOT NULL DEFAULT 0,
  `date_of_use` date NOT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `proposal_pdf` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `room` varchar(100) NOT NULL,
  `day` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `event_attendees`
--

CREATE TABLE `event_attendees` (
  `id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `qr_token` char(64) NOT NULL,
  `attendance_status` enum('registered','attended','absent','unavailable') NOT NULL DEFAULT 'registered',
  `invite_read` tinyint(1) NOT NULL DEFAULT 0,
  `invited_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `checked_in_at` datetime DEFAULT NULL,
  `checked_out_at` datetime DEFAULT NULL,
  `late_reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','teacher','student') NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `course` varchar(100) DEFAULT NULL,
  `section` varchar(100) DEFAULT NULL,
  `adviser` varchar(100) DEFAULT NULL,
  `id_photo` varchar(255) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('inactive','active','deactivated') DEFAULT 'active',
  `pending_email` varchar(100) DEFAULT NULL,
  `deactivation_reason` enum('graduated','transferred','deactivated') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `user_qr_codes`
--

CREATE TABLE `user_qr_codes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `qr_token` char(64) NOT NULL,
  `image_data` mediumtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_qr` (`user_id`),
  UNIQUE KEY `unique_user_qr_token` (`qr_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `event_scan_authorizations`
--

CREATE TABLE `event_scan_authorizations` (
  `reservation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `granted_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`reservation_id`,`user_id`),
  KEY `scan_authorization_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_id`, `password`, `full_name`, `role`, `email`, `course`, `department`, `created_at`, `status`, `pending_email`, `deactivation_reason`) VALUES
(1, 'ADMIN001', 'password', 'System Admin', 'admin', 'admin@aclc.edu', NULL, 'Administration', '2026-05-26 08:02:27', 'active', NULL, NULL),
(2, 'TCH001', 'password', 'Juan dela Cruz', 'teacher', 'teacher@aclc.edu', NULL, 'Information Technology', '2026-05-26 08:02:27', 'active', NULL, NULL),
(3, 'STU001', 'password', 'Maria Santos', 'student', 'student@aclc.edu', 'BSIT', 'Information Technology', '2026-05-26 08:02:27', 'active', NULL, NULL),
(4, 'STAFF001', '$2y$10$Fyc6bT3gNjbpd0qJ/E626OHb3btZgZVtkPpJ6Pi1ouuupDIlZeEjS', 'Mei', 'teacher', NULL, NULL, 'Administration', '2026-05-26 15:59:30', 'active', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `venues`
--

CREATE TABLE `venues` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venues`
--

INSERT INTO `venues` (`id`, `name`, `description`) VALUES
(1, 'Basketball Court', NULL),
(2, 'Library', NULL),
(3, 'Admin Lounge', NULL),
(4, 'Computer Lab 1', NULL),
(5, 'Computer Lab 2', NULL),
(6, 'Classroom', NULL),
(7, 'Function Hall', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_seen`
--
ALTER TABLE `admin_seen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_admin_tab` (`admin_id`,`tab_name`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `event_attendees`
--
ALTER TABLE `event_attendees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_event_attendee` (`reservation_id`,`user_id`),
  ADD UNIQUE KEY `unique_qr_token` (`qr_token`),
  ADD KEY `attendee_user` (`user_id`);

--
-- Indexes for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `password_reset_token_lookup` (`token`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `venue_id` (`venue_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `venues`
--
ALTER TABLE `venues`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_seen`
--
ALTER TABLE `admin_seen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `event_attendees`
--
ALTER TABLE `event_attendees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_logs`
--
ALTER TABLE `login_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `venues`
--
ALTER TABLE `venues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_seen`
--
ALTER TABLE `admin_seen`
  ADD CONSTRAINT `admin_seen_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `event_attendees`
--
ALTER TABLE `event_attendees`
  ADD CONSTRAINT `event_attendees_reservation_fk` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_attendees_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD CONSTRAINT `login_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`),
  ADD CONSTRAINT `reservations_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`);

ALTER TABLE `user_qr_codes`
  ADD CONSTRAINT `user_qr_codes_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `event_scan_authorizations`
  ADD CONSTRAINT `scan_authorization_event_fk` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `scan_authorization_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `scan_authorization_granter_fk` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

CREATE TABLE `student_proposals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `reviewer_id` int(11) NOT NULL,
  `reviewer_type` enum('adviser','department_head','subject_teacher') NOT NULL,
  `venue_id` int(11) NOT NULL,
  `event_name` varchar(100) NOT NULL,
  `date_of_use` date NOT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `proposal_pdf` varchar(255) DEFAULT NULL,
  `status` enum('pending_review','submitted_admin','escalated','approved','rejected') NOT NULL DEFAULT 'pending_review',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deadline_at` datetime NOT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `reviewer_reason` text DEFAULT NULL,
  `escalation_reason` text DEFAULT NULL,
  `resolution_reason` text DEFAULT NULL,
  `escalated_at` datetime DEFAULT NULL,
  `reservation_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_proposals_student` (`student_id`,`created_at`),
  KEY `student_proposals_reviewer` (`reviewer_id`,`status`,`deadline_at`),
  KEY `student_proposals_admin` (`status`,`created_at`),
  CONSTRAINT `student_proposals_student_fk` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_proposals_reviewer_fk` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`),
  CONSTRAINT `student_proposals_venue_fk` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`),
  CONSTRAINT `student_proposals_reservation_fk` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `proposal_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `notification_type` varchar(40) NOT NULL,
  `message` text NOT NULL,
  `reminder_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `proposal_notification_daily` (`user_id`,`proposal_id`,`notification_type`,`reminder_date`),
  KEY `proposal_notifications_user` (`user_id`,`read_at`,`created_at`),
  CONSTRAINT `proposal_notifications_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `proposal_notifications_proposal_fk` FOREIGN KEY (`proposal_id`) REFERENCES `student_proposals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `facility_schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `facility_name` varchar(150) NOT NULL,
  `title` varchar(150) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `details` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `facility_schedule_lookup` (`facility_name`,`day_of_week`,`time_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `facility_schedule_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `schedule_id` int(11) DEFAULT NULL,
  `facility_name` varchar(150) NOT NULL,
  `action` enum('created','updated','deleted','imported') NOT NULL,
  `old_values` longtext DEFAULT NULL,
  `new_values` longtext DEFAULT NULL,
  `reason` varchar(1000) NOT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `facility_schedule_history_date` (`changed_at`),
  KEY `facility_schedule_history_facility` (`facility_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `event_calendar_links` (
  `reservation_id` int(11) NOT NULL,
  `calendar_url` varchar(2048) NOT NULL,
  `link_label` varchar(120) DEFAULT NULL,
  `updated_by` int(11) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`reservation_id`),
  CONSTRAINT `event_calendar_links_reservation_fk`
    FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `app_releases` (
  `version_code` int(10) unsigned NOT NULL,
  `version_name` varchar(32) NOT NULL,
  `apk_path` varchar(255) NOT NULL DEFAULT 'downloads/ACLC-Navigation.apk',
  `release_notes` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `released_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`version_code`),
  KEY `app_releases_active_version` (`is_active`,`version_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `app_releases`
  (`version_code`, `version_name`, `apk_path`, `release_notes`, `is_active`)
VALUES
  (3, '1.2', 'downloads/ACLC-Navigation.apk',
   'Opens the campus website directly in the app.', 1);

INSERT INTO `facility_schedules` (`facility_name`, `title`, `day_of_week`, `time_start`, `time_end`, `details`)
VALUES ('Room 101', 'Demonstration schedule', 'Monday', '09:00:00', '11:00:00',
        'Sample schedule for demonstration. Admins can edit or replace this entry.');

INSERT INTO `facility_schedule_history`
  (`schedule_id`, `facility_name`, `action`, `old_values`, `new_values`, `reason`, `changed_by`)
VALUES (1, 'Room 101', 'created', NULL,
        '{"facility_name":"Room 101","title":"Demonstration schedule","day_of_week":"Monday","time_start":"09:00:00","time_end":"11:00:00","details":"Sample schedule for demonstration. Admins can edit or replace this entry."}',
        'Initial demonstration schedule', NULL);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
