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
SET time_zone = "+08:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `aclc_campus`
--
-- Seed data includes sample accounts, campus activity, and venues.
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
  `profile_image` varchar(255) DEFAULT NULL,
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
(4, 'STAFF001', '$2y$10$Fyc6bT3gNjbpd0qJ/E626OHb3btZgZVtkPpJ6Pi1ouuupDIlZeEjS', 'Mei', 'teacher', NULL, NULL, 'Administration', '2026-05-26 15:59:30', 'active', NULL, NULL),
(5, 'TCH002', 'password', 'Ana Reyes', 'teacher', NULL, NULL, 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(6, 'TCH003', 'password', 'Miguel Santos', 'teacher', NULL, NULL, 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(7, 'TCH004', 'password', 'Liza Garcia', 'teacher', NULL, NULL, 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(8, 'TCH005', 'password', 'Carlo Mendoza', 'teacher', NULL, NULL, 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(9, 'TCH006', 'password', 'Rosa Bautista', 'teacher', NULL, NULL, 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(10, 'TCH007', 'password', 'Paolo Villanueva', 'teacher', NULL, NULL, 'Teacher Education', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(11, 'TCH008', 'password', 'Grace Aquino', 'teacher', NULL, NULL, 'Criminology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(12, 'TCH009', 'password', 'Daniel Cruz', 'teacher', NULL, NULL, 'Accounting', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(13, 'TCH010', 'password', 'Teresa Flores', 'teacher', NULL, NULL, 'Marketing Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(14, 'TCH011', 'password', 'Ramon Castillo', 'teacher', NULL, NULL, 'Human Resource Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(15, 'TCH012', 'password', 'Beatriz Torres', 'teacher', NULL, NULL, 'Computer Science', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(16, 'TCH013', 'password', 'Andres Rivera', 'teacher', NULL, NULL, 'Software Development', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(17, 'TCH014', 'password', 'Cecilia Lopez', 'teacher', NULL, NULL, 'Cybersecurity', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(18, 'TCH015', 'password', 'Jose Ramirez', 'teacher', NULL, NULL, 'Network Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(19, 'TCH016', 'password', 'Mariel Fernandez', 'teacher', NULL, NULL, 'Data Science', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(20, 'TCH017', 'password', 'Elena Diaz', 'teacher', NULL, NULL, 'Multimedia Arts', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(21, 'TCH018', 'password', 'Victor Herrera', 'teacher', NULL, NULL, 'Graphic Design', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(22, 'TCH019', 'password', 'Nina Gonzales', 'teacher', NULL, NULL, 'Entrepreneurship', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(23, 'TCH020', 'password', 'Eduardo Morales', 'teacher', NULL, NULL, 'Finance', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(24, 'TCH021', 'password', 'Isabel Perez', 'teacher', NULL, NULL, 'Economics', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(25, 'TCH022', 'password', 'Noel Santiago', 'teacher', NULL, NULL, 'Communication Studies', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(26, 'TCH023', 'password', 'Patricia Ramos', 'teacher', NULL, NULL, 'English Language Studies', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(27, 'TCH024', 'password', 'Roberto Aguilar', 'teacher', NULL, NULL, 'Mathematics', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(28, 'TCH025', 'password', 'Michelle Navarro', 'teacher', NULL, NULL, 'Natural Sciences', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(29, 'TCH026', 'password', 'Francisco Ortega', 'teacher', NULL, NULL, 'Social Sciences', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(30, 'TCH027', 'password', 'Katrina Salazar', 'teacher', NULL, NULL, 'Nursing', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(31, 'TCH028', 'password', 'Benjamin Valdez', 'teacher', NULL, NULL, 'Psychology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(32, 'TCH029', 'password', 'Joanna Medina', 'teacher', NULL, NULL, 'Engineering', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(33, 'TCH030', 'password', 'Adrian Mercado', 'teacher', NULL, NULL, 'Library and Information Science', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(34, 'STU002', 'password', 'Alyssa Fernandez', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(35, 'STU003', 'password', 'Carlo Dizon', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(36, 'STU004', 'password', 'Bea Villareal', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(37, 'STU005', 'password', 'Miguel Flores', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(38, 'STU006', 'password', 'Trisha Ramos', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(39, 'STU007', 'password', 'Paolo Enriquez', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(40, 'STU008', 'password', 'Hannah Garcia', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(41, 'STU009', 'password', 'Vince Bautista', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(42, 'STU010', 'password', 'Maureen Castillo', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(43, 'STU011', 'password', 'Jerome Mendoza', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(44, 'STU012', 'password', 'Ella Santiago', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(45, 'STU013', 'password', 'Christian Aguilar', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(46, 'STU014', 'password', 'Samantha Rivera', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(47, 'STU015', 'password', 'Kevin Torres', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(48, 'STU016', 'password', 'Nicole Herrera', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(49, 'STU017', 'password', 'Adrian Lopez', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(50, 'STU018', 'password', 'Camille Soriano', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(51, 'STU019', 'password', 'Nathan Cruz', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(52, 'STU020', 'password', 'Faith Navarro', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(53, 'STU021', 'password', 'Patrick Reyes', 'student', NULL, 'BSIT', 'Information Technology', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(54, 'STU022', 'password', 'Bianca Morales', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(55, 'STU023', 'password', 'Joshua Medina', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(56, 'STU024', 'password', 'Francesca Gomez', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(57, 'STU025', 'password', 'Angelo Salazar', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(58, 'STU026', 'password', 'Denise Mercado', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(59, 'STU027', 'password', 'Rafael Castillo', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(60, 'STU028', 'password', 'Alyana Valdez', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(61, 'STU029', 'password', 'Marco Villanueva', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(62, 'STU030', 'password', 'Kristine Bautista', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(63, 'STU031', 'password', 'Sean Aquino', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(64, 'STU032', 'password', 'Jessica Ferrer', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(65, 'STU033', 'password', 'Luis Cabrera', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(66, 'STU034', 'password', 'Rhea Dominguez', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(67, 'STU035', 'password', 'Gabriel Santos', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(68, 'STU036', 'password', 'Mikaela Ramos', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(69, 'STU037', 'password', 'Enzo Lim', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(70, 'STU038', 'password', 'Charlene Padilla', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(71, 'STU039', 'password', 'Tristan Flores', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(72, 'STU040', 'password', 'Angela Pineda', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(73, 'STU041', 'password', 'Paolo Garcia', 'student', NULL, 'BSBA', 'Business Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(74, 'STU042', 'password', 'Erika Mendoza', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(75, 'STU043', 'password', 'John Carlo Reyes', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(76, 'STU044', 'password', 'Jasmine Castillo', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(77, 'STU045', 'password', 'Kyle Bernardo', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(78, 'STU046', 'password', 'Patricia Dela Pena', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(79, 'STU047', 'password', 'Samuel Gonzales', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(80, 'STU048', 'password', 'Olivia Tan', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(81, 'STU049', 'password', 'Vincent Manalo', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(82, 'STU050', 'password', 'Celine Dizon', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(83, 'STU051', 'password', 'Mark Anthony Villanueva', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(84, 'STU052', 'password', 'Alessandra Cruz', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(85, 'STU053', 'password', 'Noah Enriquez', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(86, 'STU054', 'password', 'Clarisse Ortega', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(87, 'STU055', 'password', 'Emmanuel Salcedo', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(88, 'STU056', 'password', 'Joyce Valencia', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(89, 'STU057', 'password', 'Alexander Ramos', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(90, 'STU058', 'password', 'Shaina Cabrera', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(91, 'STU059', 'password', 'Franco Rivera', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(92, 'STU060', 'password', 'Leah Villareal', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(93, 'STU061', 'password', 'Dominic Perez', 'student', NULL, 'BSHM', 'Hospitality Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(94, 'STU062', 'password', 'Rica Fernandez', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(95, 'STU063', 'password', 'Gabriel Manalo', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(96, 'STU064', 'password', 'Andrea Cordero', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(97, 'STU065', 'password', 'Miguel Dela Cruz', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(98, 'STU066', 'password', 'Hazel Aquino', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(99, 'STU067', 'password', 'Patrick Mendoza', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(100, 'STU068', 'password', 'Dana Gutierrez', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(101, 'STU069', 'password', 'Christopher Lim', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(102, 'STU070', 'password', 'Angelica Torres', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(103, 'STU071', 'password', 'Benjamin Ortega', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(104, 'STU072', 'password', 'Denise Flores', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(105, 'STU073', 'password', 'Luis Santiago', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(106, 'STU074', 'password', 'Mary Grace Pangan', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(107, 'STU075', 'password', 'Angelo Rivera', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(108, 'STU076', 'password', 'Sofia Villareal', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(109, 'STU077', 'password', 'Rafael Bautista', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(110, 'STU078', 'password', 'Carla Dominguez', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(111, 'STU079', 'password', 'Jason Mercado', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(112, 'STU080', 'password', 'Trina Salazar', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(113, 'STU081', 'password', 'Jerome Valdez', 'student', NULL, 'BSTM', 'Tourism Management', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(114, 'STU082', 'password', 'Aira Castillo', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(115, 'STU083', 'password', 'Nathaniel Garcia', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(116, 'STU084', 'password', 'Cheska Lopez', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(117, 'STU085', 'password', 'Daniel Villanueva', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(118, 'STU086', 'password', 'Kristine Perez', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(119, 'STU087', 'password', 'Paolo Ramos', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(120, 'STU088', 'password', 'Bea Santos', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(121, 'STU089', 'password', 'Miguel Aquino', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(122, 'STU090', 'password', 'Loraine Mendoza', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(123, 'STU091', 'password', 'Joshua Rivera', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(124, 'STU092', 'password', 'Sarah Dizon', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(125, 'STU093', 'password', 'Carlo Navarro', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(126, 'STU094', 'password', 'Monica Reyes', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(127, 'STU095', 'password', 'Ethan Salcedo', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(128, 'STU096', 'password', 'Rina Mercado', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(129, 'STU097', 'password', 'Sean Bautista', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(130, 'STU098', 'password', 'Grace Cabrera', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(131, 'STU099', 'password', 'Adrian Santiago', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(132, 'STU100', 'password', 'Faye Torres', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL),
(133, 'STU101', 'password', 'Noah Padilla', 'student', NULL, 'BSOA', 'Office Administration', '2026-05-26 15:59:30', 'inactive', NULL, NULL);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=134;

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

-- Demonstration reservations and attendance use the active STU001 account.
INSERT INTO `reservations`
  (`id`, `teacher_id`, `venue_id`, `event_name`, `target_course`, `target_department`, `attendees_seeded`,
   `date_of_use`, `time_start`, `time_end`, `proposal_pdf`, `status`, `rejection_reason`,
   `created_at`, `is_read`, `approved_by`, `approved_at`)
VALUES
  (1, 2, 7, 'BSIT Welcome Assembly', 'BSIT', NULL, 1, '2026-12-10', '09:00:00', '11:00:00', NULL, 'approved', NULL, '2026-11-20 10:00:00', 1, 1, '2026-11-21 09:00:00'),
  (2, 2, 4, 'Web Development Workshop', 'BSIT', NULL, 1, '2026-12-17', '13:00:00', '16:00:00', NULL, 'approved', NULL, '2026-11-25 14:00:00', 1, 1, '2026-11-26 09:30:00'),
  (3, 2, 1, 'Campus Tech Showcase', 'BSIT', NULL, 1, '2027-01-15', '09:00:00', '12:00:00', NULL, 'approved', NULL, '2026-12-01 10:00:00', 1, 1, '2026-12-02 09:00:00'),
  (4, 2, 5, 'Intro to Data Analytics', 'BSIT', NULL, 0, '2027-01-22', '13:00:00', '15:00:00', NULL, 'pending', NULL, '2026-12-10 11:00:00', 0, NULL, NULL),
  (5, 2, 2, 'Student Research Showcase', 'BSIT', NULL, 1, '2027-02-20', '10:00:00', '14:00:00', NULL, 'approved', NULL, '2026-12-13 12:00:00', 1, 1, '2026-12-16 10:00:00'),
  (6, 2, 6, 'Late Night Study Jam', 'BSIT', NULL, 0, '2027-02-25', '17:00:00', '20:00:00', NULL, 'rejected', 'The requested venue is unavailable during this time.', '2026-12-18 15:00:00', 1, NULL, NULL);

INSERT INTO `event_attendees`
  (`id`, `reservation_id`, `user_id`, `qr_token`, `attendance_status`, `invite_read`, `invited_at`,
   `checked_in_at`, `checked_out_at`, `late_reason`, `created_at`)
VALUES
  (1, 1, 3, '6f22dac6d7def92bfdf6c067060fd5b69c954006ea881177a632de48cf5ce0b6', 'attended', 1, '2026-11-21 09:10:00', '2026-12-10 09:00:00', '2026-12-10 11:00:00', NULL, '2026-11-21 09:10:00'),
  (2, 2, 3, '5d5ec0076b2c286b2dfbbe29b70f92c3eff35adcd22346ee981c08e914a282f3', 'absent', 1, '2026-11-26 09:35:00', NULL, NULL, NULL, '2026-11-26 09:35:00'),
  (3, 3, 3, '784ce3b2b44a05942a4726362fd7d9f2af24ccc84b265d15803686a24c289cd5', 'registered', 0, '2026-12-02 09:05:00', NULL, NULL, NULL, '2026-12-02 09:05:00'),
  (4, 5, 3, '4ec292746aab12bc15ef32552cd9fdff15a26a199dbde8d093393b239fbc09c8', 'registered', 0, '2026-12-16 10:05:00', NULL, NULL, NULL, '2026-12-16 10:05:00');

INSERT INTO `student_proposals`
  (`id`, `student_id`, `reviewer_id`, `reviewer_type`, `venue_id`, `event_name`, `date_of_use`,
   `time_start`, `time_end`, `proposal_pdf`, `status`, `created_at`, `deadline_at`, `reviewed_at`,
   `resolved_at`, `reviewer_reason`, `escalation_reason`, `resolution_reason`, `escalated_at`, `reservation_id`)
VALUES
  (1, 3, 2, 'adviser', 3, 'Student Volunteer Orientation', '2027-01-30', '09:00:00', '11:00:00', NULL, 'pending_review', '2026-12-19 10:00:00', '2026-12-29 17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  (2, 3, 2, 'department_head', 4, 'Community Coding Clinic', '2027-02-06', '13:00:00', '16:00:00', NULL, 'submitted_admin', '2026-12-18 11:00:00', '2026-12-27 17:00:00', '2026-12-20 14:00:00', NULL, NULL, NULL, NULL, NULL, NULL),
  (3, 3, 2, 'subject_teacher', 7, 'Digital Literacy Outreach', '2027-02-13', '09:00:00', '12:00:00', NULL, 'escalated', '2026-12-01 09:00:00', '2026-12-10 17:00:00', NULL, NULL, NULL, 'No reviewer decision was recorded before the deadline.', NULL, '2026-12-11 09:00:00', NULL),
  (4, 3, 2, 'adviser', 2, 'Student Research Showcase', '2027-02-20', '10:00:00', '14:00:00', NULL, 'approved', '2026-12-09 15:00:00', '2026-12-16 17:00:00', '2026-12-10 11:00:00', '2026-12-16 10:00:00', NULL, NULL, 'Approved for the scheduled date and venue.', NULL, 5),
  (5, 3, 2, 'department_head', 6, 'Late Night Study Jam', '2027-02-25', '17:00:00', '20:00:00', NULL, 'rejected', '2026-12-14 13:00:00', '2026-12-18 17:00:00', '2026-12-15 09:00:00', '2026-12-18 15:00:00', NULL, NULL, 'The requested venue is unavailable during this time.', NULL, NULL);

INSERT INTO `feedback` (`id`, `name`, `email`, `message`, `created_at`) VALUES
  (1, 'Maria Santos', 'maria.santos@example.com', 'The campus navigation app made it easy to find the computer labs. Thank you!', '2026-12-05 10:15:00'),
  (2, 'Alyssa Fernandez', 'alyssa.fernandez@example.com', 'Please consider adding more seating near the library entrance.', '2026-12-18 14:30:00'),
  (3, 'Campus Visitor', NULL, 'I would like to see more details about upcoming student activities on the events page.', '2026-12-20 09:10:00');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
