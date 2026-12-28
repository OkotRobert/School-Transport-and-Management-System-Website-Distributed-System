-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 28, 2026 at 01:33 PM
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
-- Database: `school_transport_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `log_id` bigint(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(30) NOT NULL,
  `table_affected` varchar(60) NOT NULL,
  `record_id` varchar(40) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `action_time` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`log_id`, `user_id`, `action`, `table_affected`, `record_id`, `details`, `action_time`) VALUES
(1, 4, 'LOGOUT', 'users', '4', NULL, '2026-12-27 10:20:45'),
(2, 4, 'LOGIN', 'users', '4', NULL, '2026-12-27 10:20:56'),
(3, 4, 'LOGOUT', 'users', '4', NULL, '2026-12-27 10:26:59'),
(4, 4, 'LOGIN', 'users', '4', NULL, '2026-12-27 10:28:59'),
(5, 4, 'CREATE', 'routes', '4', 'Nelson Mandela route', '2026-12-27 10:44:11'),
(6, 4, 'CREATE', 'routes', '5', 'Queen`s Avenue', '2026-12-27 10:50:34'),
(7, 4, 'LOGOUT', 'users', '4', NULL, '2026-12-27 11:06:45'),
(8, 4, 'LOGIN', 'users', '4', NULL, '2026-12-27 11:06:53');

-- --------------------------------------------------------

--
-- Table structure for table `boarding_records`
--

CREATE TABLE `boarding_records` (
  `boarding_id` bigint(20) NOT NULL,
  `trip_id` bigint(20) NOT NULL,
  `student_id` int(11) NOT NULL,
  `stop_id` int(11) DEFAULT NULL,
  `boarded` tinyint(1) NOT NULL DEFAULT 0,
  `alighted` tinyint(1) NOT NULL DEFAULT 0,
  `board_time` time DEFAULT NULL,
  `remarks` varchar(150) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `class_id` int(11) NOT NULL,
  `class_name` varchar(30) NOT NULL,
  `stream` varchar(20) DEFAULT NULL,
  `school_level` enum('Nursery','Primary','Secondary') NOT NULL,
  `class_teacher_id` int(11) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`class_id`, `class_name`, `stream`, `school_level`, `class_teacher_id`, `capacity`, `created_at`, `updated_at`) VALUES
(1, 'Baby Class', 'Red', 'Nursery', 2, 25, '2026-10-08 17:17:51', NULL),
(2, 'Primary 4', 'Blue', 'Primary', 2, 40, '2026-10-08 17:17:51', NULL),
(3, 'Senior 2', 'A', 'Secondary', 2, 45, '2026-10-08 17:17:51', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `drivers`
--

CREATE TABLE `drivers` (
  `driver_id` int(11) NOT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `licence_no` varchar(40) NOT NULL,
  `licence_class` varchar(20) DEFAULT NULL,
  `licence_expiry` date DEFAULT NULL,
  `role` enum('Driver','Attendant','Relief Driver') NOT NULL DEFAULT 'Driver',
  `phone` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `drivers`
--

INSERT INTO `drivers` (`driver_id`, `staff_id`, `licence_no`, `licence_class`, `licence_expiry`, `role`, `phone`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 3, 'DL-UG-998877', 'DL/DH', '2029-05-14', 'Driver', '0772000333', 1, '2026-10-08 17:17:51', NULL),
(2, 4, 'ATT-UG-112233', NULL, NULL, 'Attendant', '0772000444', 1, '2026-10-08 17:17:51', NULL),
(3, 5, 'UG-84920145', 'CLASS B', '2028-05-14', 'Driver', '0775438052', 1, '2026-11-25 10:42:02', NULL),
(4, 6, 'UG-57102938', 'CLASS B,A1', '2030-01-10', 'Driver', '0772814948', 1, '2026-11-25 10:45:54', NULL),
(5, 7, 'UG-39201844', 'CALSS D1', '2029-02-18', 'Driver', '0773428165', 1, '2026-11-25 10:48:58', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `fee_payments`
--

CREATE TABLE `fee_payments` (
  `payment_id` int(11) NOT NULL,
  `transport_id` int(11) NOT NULL,
  `amount_paid` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `method` enum('Cash','Mobile Money','Bank Deposit','Cheque') NOT NULL DEFAULT 'Cash',
  `reference_no` varchar(60) DEFAULT NULL,
  `notes` varchar(200) DEFAULT NULL,
  `received_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `fuel_records`
--

CREATE TABLE `fuel_records` (
  `fuel_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `fuel_date` date NOT NULL,
  `litres` decimal(8,2) NOT NULL,
  `unit_price` decimal(8,2) DEFAULT NULL,
  `total_cost` decimal(12,2) DEFAULT NULL,
  `mileage` int(11) DEFAULT NULL,
  `station` varchar(80) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `routes`
--

CREATE TABLE `routes` (
  `route_id` int(11) NOT NULL,
  `route_name` varchar(80) NOT NULL,
  `start_point` varchar(100) NOT NULL,
  `end_point` varchar(100) NOT NULL,
  `distance_km` decimal(6,2) DEFAULT NULL,
  `morning_departure` time DEFAULT NULL,
  `evening_departure` time DEFAULT NULL,
  `termly_fee` decimal(10,2) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `routes`
--

INSERT INTO `routes` (`route_id`, `route_name`, `start_point`, `end_point`, `distance_km`, `morning_departure`, `evening_departure`, `termly_fee`, `created_at`, `updated_at`) VALUES
(1, 'Gulu University - Layibi Line', 'Gulu University Main Gate', 'Layibi Customs Corner', 6.80, '06:30:00', '17:00:00', 180000.00, '2026-10-14 17:46:38', NULL),
(2, 'Pece - Laroo Loop', 'Pece Stadium Junction', 'Laroo Market Cross', 5.20, '06:45:00', '17:15:00', 150000.00, '2026-10-14 17:46:38', NULL),
(3, 'Bardege - Senior Quarters Route', 'Bardege Trading Centre', 'Senior Quarters Avenue', 4.50, '07:00:00', '17:30:00', 140000.00, '2026-10-14 17:46:38', NULL),
(4, 'Nelson Mandela route', 'Nelson Mandela road', 'Nelson Mandela road', 7.00, '06:50:00', '13:00:00', 190000.00, '2026-12-27 10:44:11', NULL),
(5, 'Queen`s Avenue', 'Queens road', 'Queens road', 5.00, '07:00:00', '12:00:00', 120000.00, '2026-12-27 10:50:34', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `route_stops`
--

CREATE TABLE `route_stops` (
  `stop_id` int(11) NOT NULL,
  `route_id` int(11) NOT NULL,
  `stop_name` varchar(100) NOT NULL,
  `sequence_no` tinyint(4) NOT NULL,
  `pickup_time` time DEFAULT NULL,
  `dropoff_time` time DEFAULT NULL,
  `landmark` varchar(120) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `route_stops`
--

INSERT INTO `route_stops` (`stop_id`, `route_id`, `stop_name`, `sequence_no`, `pickup_time`, `dropoff_time`, `landmark`, `created_at`, `updated_at`) VALUES
(1, 1, 'University Corner Stage', 1, '06:35:00', '17:05:00', 'Opposite Airtel Mast near main junction', '2026-10-14 17:46:38', NULL),
(2, 1, 'Main Market Stage', 2, '06:45:00', '17:15:00', 'Outside the main market vendor loading gate', '2026-10-14 17:46:38', NULL),
(3, 1, 'Layibi Junction Stop', 3, '06:55:00', '17:25:00', 'Under the large mango tree near TotalEnergies', '2026-10-14 17:46:38', NULL),
(4, 2, 'Pece Primary Stage', 1, '06:50:00', '17:20:00', 'Near the Pece Primary School main entrance', '2026-10-14 17:46:38', '2026-12-26 15:00:58'),
(5, 2, 'Laroo Boarding Corner', 2, '07:05:00', '17:35:00', 'Directly opposite the Laroo community well', '2026-10-14 17:46:38', '2026-12-26 15:00:58'),
(6, 1, 'Corner Kitgum', 5, '06:40:00', '15:30:00', 'opposite El Shaddi Primary school', '2026-12-27 09:39:24', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` int(11) NOT NULL,
  `staff_no` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `staff_type` enum('Teaching','Non-Teaching','Administration') NOT NULL,
  `status` enum('Active','On Leave','Suspended','Exited') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staff_id`, `staff_no`, `first_name`, `last_name`, `gender`, `phone`, `email`, `staff_type`, `status`, `created_at`, `updated_at`) VALUES
(1, 'STF-101', 'Robert', 'Okot', 'Male', '0772000111', 'robert.okot@school.ac.ug', 'Administration', 'Active', '2026-10-08 17:17:51', NULL),
(2, 'STF-202', 'Patrick', 'Okot', 'Male', '0772000222', 'patrick.okot@school.ac.ug', 'Teaching', 'Active', '2026-10-08 17:17:51', NULL),
(3, 'STF-303', 'Jackson', 'Abandu', 'Male', '0772000333', 'j.abandu@school.ac.ug', 'Non-Teaching', 'Active', '2026-10-08 17:17:51', NULL),
(4, 'STF-304', 'Grace', 'Auma', 'Female', '0772000444', 'g.auma@school.ac.ug', 'Non-Teaching', 'Active', '2026-10-08 17:17:51', NULL),
(5, 'STF-305', 'Felix', 'Onencan', 'Male', '0775438052', 'onencanfelix@gmail.com', 'Non-Teaching', 'Active', '2026-11-25 10:42:02', NULL),
(6, 'STF-306', 'Edwin', 'Ayella', 'Male', '0772814948', 'ayellaedwin@gmail.com', 'Non-Teaching', 'Active', '2026-11-25 10:45:54', NULL),
(7, 'STF-307', 'Angel', 'Lamaro', 'Female', '0773428165', 'lamaroangel@gmail.com', 'Non-Teaching', 'Active', '2026-11-25 10:48:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
  `admission_no` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `school_level` enum('Nursery','Primary','Secondary') NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `status` enum('Active','Transferred','Graduated','Withdrawn') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `admission_no`, `first_name`, `last_name`, `date_of_birth`, `gender`, `school_level`, `class_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 'ADM/2026/001', 'Ocan', 'David', '2016-04-12', 'Male', 'Primary', 2, 'Active', '2026-10-14 17:46:38', NULL),
(2, 'ADM/2026/002', 'Amono', 'Stacy', '2019-08-23', 'Female', 'Nursery', 1, 'Active', '2026-10-14 17:46:38', NULL),
(3, 'ADM/2026/003', 'Okello', 'Denis', '2012-11-05', 'Male', 'Secondary', 3, 'Active', '2026-10-14 17:46:38', NULL),
(4, 'ADM/2026/004', 'Lanyero', 'Fiona', '2015-02-28', 'Female', 'Primary', 2, 'Active', '2026-10-14 17:46:38', NULL),
(5, 'ADM/2026/006', 'Martha Matilda', 'Atim', '2004-12-01', 'Female', 'Primary', NULL, 'Active', '2026-11-20 12:13:01', NULL),
(6, 'AMD/2026/010', 'Nelson', 'Rachkara', '2020-10-20', 'Male', 'Primary', 2, 'Active', '2026-12-27 09:43:09', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `student_transport`
--

CREATE TABLE `student_transport` (
  `transport_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `route_id` int(11) NOT NULL,
  `pickup_stop_id` int(11) NOT NULL,
  `dropoff_stop_id` int(11) DEFAULT NULL,
  `term_id` int(11) NOT NULL,
  `trip_type` enum('Morning Only','Evening Only','Both Ways') NOT NULL DEFAULT 'Both Ways',
  `guardian_phone` varchar(20) DEFAULT NULL,
  `fee_amount` decimal(10,2) DEFAULT NULL,
  `fee_paid` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_transport`
--

INSERT INTO `student_transport` (`transport_id`, `student_id`, `route_id`, `pickup_stop_id`, `dropoff_stop_id`, `term_id`, `trip_type`, `guardian_phone`, `fee_amount`, `fee_paid`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 3, 1, 'Both Ways', '0775111222', 180000.00, 1, '2026-10-14 17:46:38', NULL),
(2, 2, 1, 2, 2, 1, 'Morning Only', '0775333444', 90000.00, 0, '2026-10-14 17:46:38', NULL),
(3, 3, 2, 4, 5, 1, 'Both Ways', '0782555666', 150000.00, 1, '2026-10-14 17:46:38', NULL),
(7, 5, 2, 5, 5, 1, 'Evening Only', '0783783095', 75000.00, 0, '2026-11-20 12:17:32', NULL),
(8, 6, 2, 5, 5, 1, 'Both Ways', '0761661259', 150000.00, 0, '2026-12-27 09:43:09', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `terms`
--

CREATE TABLE `terms` (
  `term_id` int(11) NOT NULL,
  `academic_year` varchar(9) NOT NULL,
  `term_name` enum('Term 1','Term 2','Term 3') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `terms`
--

INSERT INTO `terms` (`term_id`, `academic_year`, `term_name`, `start_date`, `end_date`, `is_current`, `created_at`, `updated_at`) VALUES
(1, '2026/2027', 'Term 1', '2026-09-01', '2026-12-05', 1, '2026-10-08 17:17:51', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `transport_incidents`
--

CREATE TABLE `transport_incidents` (
  `incident_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `incident_date` date NOT NULL,
  `incident_type` enum('Accident','Breakdown','Late Arrival','Misconduct','Traffic Offence') NOT NULL,
  `description` varchar(500) NOT NULL,
  `learners_involved` int(11) DEFAULT NULL,
  `action_taken` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transport_payments`
--

CREATE TABLE `transport_payments` (
  `payment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `term_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `reference_no` varchar(40) DEFAULT NULL,
  `note` varchar(150) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `transport_payments`
--

INSERT INTO `transport_payments` (`payment_id`, `student_id`, `term_id`, `amount`, `payment_date`, `reference_no`, `note`, `recorded_by`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 180000.00, '2026-11-19', NULL, 'Opening balance (migrated from fee_paid flag)', 1, '2026-11-19 14:01:01', NULL),
(2, 3, 1, 150000.00, '2026-11-19', NULL, 'Opening balance (migrated from fee_paid flag)', 1, '2026-11-19 14:01:01', NULL),
(5, 2, 1, 50000.00, '2026-11-19', NULL, NULL, 1, '2026-11-19 21:57:47', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `trip_logs`
--

CREATE TABLE `trip_logs` (
  `trip_id` bigint(20) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `trip_date` date NOT NULL,
  `trip_type` enum('Morning','Evening','Special') NOT NULL,
  `departure_time` time DEFAULT NULL,
  `arrival_time` time DEFAULT NULL,
  `start_mileage` int(11) DEFAULT NULL,
  `end_mileage` int(11) DEFAULT NULL,
  `learners_carried` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('Administrator','Transport Officer','Head Teacher','Bursar') NOT NULL,
  `linked_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password_hash`, `full_name`, `role`, `linked_id`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'robert_admin', '$2y$10$aWnOfl2oapmHPAV.usaae.Dcp0.Vlpo2RTKupSCk8femoc4Y8xk9K', 'Robert Okot', 'Administrator', NULL, 1, '2026-12-26 14:56:37', '2026-10-08 18:11:20', '2026-12-26 14:56:37'),
(2, 'peterson', '$2y$10$jN9Xp5UJ.8zU63jDccSckeYm6SJvSUylOq6BYA2NnBaOaNOpUyqmG', 'Okello Peter', 'Transport Officer', NULL, 1, '2026-10-15 10:47:53', '2026-10-15 10:47:26', '2026-10-15 10:47:53'),
(3, 'Edwinical', '$2y$10$agLYiu9mdk00p0QsDPw8d.nYwlSSMcI1qyiC8euP9yIWN8f/Q2n5O', 'Ayella Edwin Gabriel', 'Head Teacher', NULL, 1, '2026-12-20 15:13:58', '2026-12-20 14:59:24', '2026-12-20 15:13:58'),
(4, 'ronaldkato', '$2y$10$tm5FZsJaGP2wRfmYptCGxOrvv6IYgSiAIbTue4ke0WlNbd2ZisclG', 'Kato Ronald', 'Transport Officer', NULL, 1, '2026-12-27 11:06:53', '2026-12-26 15:26:51', '2026-12-27 11:06:53');

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `vehicle_id` int(11) NOT NULL,
  `registration_no` varchar(20) NOT NULL,
  `make_model` varchar(80) DEFAULT NULL,
  `vehicle_type` enum('Bus','Mini Bus','Van','Pickup','Other') NOT NULL,
  `seating_capacity` int(11) NOT NULL,
  `year_of_manufacture` year(4) DEFAULT NULL,
  `ownership` enum('Owned','Hired','Donated') NOT NULL DEFAULT 'Owned',
  `insurance_expiry` date DEFAULT NULL,
  `licence_expiry` date DEFAULT NULL,
  `current_mileage` int(11) DEFAULT NULL,
  `status` enum('Active','Under Repair','Grounded','Disposed') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`vehicle_id`, `registration_no`, `make_model`, `vehicle_type`, `seating_capacity`, `year_of_manufacture`, `ownership`, `insurance_expiry`, `licence_expiry`, `current_mileage`, `status`, `created_at`, `updated_at`) VALUES
(1, 'UBA 123X', 'Toyota Coaster Bus', 'Bus', 30, '2018', 'Owned', '2027-06-30', '2027-06-30', 45200, 'Under Repair', '2026-10-08 17:17:51', '2026-11-23 22:02:15'),
(2, 'UBB 456Y', 'Toyota HiAce Drone', 'Van', 14, '2020', 'Owned', '2027-04-15', '2027-04-15', 28100, 'Active', '2026-10-08 17:17:51', NULL),
(4, 'UBD 123X', 'Van', 'Van', 14, NULL, 'Owned', NULL, NULL, 500, 'Active', '2026-12-27 09:45:34', NULL),
(5, 'UBN 256B', 'Coster', 'Mini Bus', 30, NULL, 'Hired', NULL, NULL, 50000, 'Active', '2026-12-27 09:46:51', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_assignments`
--

CREATE TABLE `vehicle_assignments` (
  `assignment_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `route_id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `attendant_id` int(11) DEFAULT NULL,
  `term_id` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vehicle_assignments`
--

INSERT INTO `vehicle_assignments` (`assignment_id`, `vehicle_id`, `route_id`, `driver_id`, `attendant_id`, `term_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 1, NULL, 1, 0, '2026-11-23 21:45:27', '2026-11-23 22:02:41'),
(2, 2, 2, 1, 2, 1, 1, '2026-11-25 10:02:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_maintenance`
--

CREATE TABLE `vehicle_maintenance` (
  `maintenance_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `service_type` enum('Routine Service','Repair','Tyres','Body Work','Inspection') NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `garage` varchar(120) DEFAULT NULL,
  `service_date` date NOT NULL,
  `mileage_at_service` int(11) DEFAULT NULL,
  `cost` decimal(12,2) DEFAULT NULL,
  `next_service_due` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `fk_audit_log_user_id` (`user_id`);

--
-- Indexes for table `boarding_records`
--
ALTER TABLE `boarding_records`
  ADD PRIMARY KEY (`boarding_id`),
  ADD KEY `fk_boarding_records_trip_id` (`trip_id`),
  ADD KEY `fk_boarding_records_student_id` (`student_id`),
  ADD KEY `fk_boarding_records_stop_id` (`stop_id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`class_id`),
  ADD KEY `fk_classes_class_teacher_id` (`class_teacher_id`);

--
-- Indexes for table `drivers`
--
ALTER TABLE `drivers`
  ADD PRIMARY KEY (`driver_id`),
  ADD UNIQUE KEY `licence_no` (`licence_no`),
  ADD KEY `fk_drivers_staff_id` (`staff_id`);

--
-- Indexes for table `fee_payments`
--
ALTER TABLE `fee_payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `fk_fp_transport` (`transport_id`),
  ADD KEY `fk_fp_user` (`received_by`);

--
-- Indexes for table `fuel_records`
--
ALTER TABLE `fuel_records`
  ADD PRIMARY KEY (`fuel_id`),
  ADD KEY `fk_fuel_records_vehicle_id` (`vehicle_id`),
  ADD KEY `fk_fuel_records_driver_id` (`driver_id`);

--
-- Indexes for table `routes`
--
ALTER TABLE `routes`
  ADD PRIMARY KEY (`route_id`),
  ADD UNIQUE KEY `route_name` (`route_name`);

--
-- Indexes for table `route_stops`
--
ALTER TABLE `route_stops`
  ADD PRIMARY KEY (`stop_id`),
  ADD KEY `fk_route_stops_route_id` (`route_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`),
  ADD UNIQUE KEY `staff_no` (`staff_no`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `admission_no` (`admission_no`),
  ADD KEY `fk_students_class_id` (`class_id`);

--
-- Indexes for table `student_transport`
--
ALTER TABLE `student_transport`
  ADD PRIMARY KEY (`transport_id`),
  ADD KEY `fk_student_transport_student_id` (`student_id`),
  ADD KEY `fk_student_transport_route_id` (`route_id`),
  ADD KEY `fk_student_transport_pickup_stop_id` (`pickup_stop_id`),
  ADD KEY `fk_student_transport_dropoff_stop_id` (`dropoff_stop_id`),
  ADD KEY `fk_student_transport_term_id` (`term_id`);

--
-- Indexes for table `terms`
--
ALTER TABLE `terms`
  ADD PRIMARY KEY (`term_id`);

--
-- Indexes for table `transport_incidents`
--
ALTER TABLE `transport_incidents`
  ADD PRIMARY KEY (`incident_id`),
  ADD KEY `fk_transport_incidents_vehicle_id` (`vehicle_id`),
  ADD KEY `fk_transport_incidents_driver_id` (`driver_id`);

--
-- Indexes for table `transport_payments`
--
ALTER TABLE `transport_payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `fk_transport_payments_student_id` (`student_id`),
  ADD KEY `fk_transport_payments_term_id` (`term_id`),
  ADD KEY `fk_transport_payments_recorded_by` (`recorded_by`);

--
-- Indexes for table `trip_logs`
--
ALTER TABLE `trip_logs`
  ADD PRIMARY KEY (`trip_id`),
  ADD KEY `fk_trip_logs_assignment_id` (`assignment_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`vehicle_id`),
  ADD UNIQUE KEY `registration_no` (`registration_no`);

--
-- Indexes for table `vehicle_assignments`
--
ALTER TABLE `vehicle_assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `fk_vehicle_assignments_vehicle_id` (`vehicle_id`),
  ADD KEY `fk_vehicle_assignments_route_id` (`route_id`),
  ADD KEY `fk_vehicle_assignments_driver_id` (`driver_id`),
  ADD KEY `fk_vehicle_assignments_attendant_id` (`attendant_id`),
  ADD KEY `fk_vehicle_assignments_term_id` (`term_id`);

--
-- Indexes for table `vehicle_maintenance`
--
ALTER TABLE `vehicle_maintenance`
  ADD PRIMARY KEY (`maintenance_id`),
  ADD KEY `fk_vehicle_maintenance_vehicle_id` (`vehicle_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `log_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `boarding_records`
--
ALTER TABLE `boarding_records`
  MODIFY `boarding_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `drivers`
--
ALTER TABLE `drivers`
  MODIFY `driver_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `fee_payments`
--
ALTER TABLE `fee_payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fuel_records`
--
ALTER TABLE `fuel_records`
  MODIFY `fuel_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `routes`
--
ALTER TABLE `routes`
  MODIFY `route_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `route_stops`
--
ALTER TABLE `route_stops`
  MODIFY `stop_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `staff_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `student_transport`
--
ALTER TABLE `student_transport`
  MODIFY `transport_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `terms`
--
ALTER TABLE `terms`
  MODIFY `term_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `transport_incidents`
--
ALTER TABLE `transport_incidents`
  MODIFY `incident_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transport_payments`
--
ALTER TABLE `transport_payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `trip_logs`
--
ALTER TABLE `trip_logs`
  MODIFY `trip_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `vehicle_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `vehicle_assignments`
--
ALTER TABLE `vehicle_assignments`
  MODIFY `assignment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vehicle_maintenance`
--
ALTER TABLE `vehicle_maintenance`
  MODIFY `maintenance_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_log_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `boarding_records`
--
ALTER TABLE `boarding_records`
  ADD CONSTRAINT `fk_boarding_records_stop_id` FOREIGN KEY (`stop_id`) REFERENCES `route_stops` (`stop_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_boarding_records_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_boarding_records_trip_id` FOREIGN KEY (`trip_id`) REFERENCES `trip_logs` (`trip_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `fk_classes_class_teacher_id` FOREIGN KEY (`class_teacher_id`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `drivers`
--
ALTER TABLE `drivers`
  ADD CONSTRAINT `fk_drivers_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `fee_payments`
--
ALTER TABLE `fee_payments`
  ADD CONSTRAINT `fk_fp_transport` FOREIGN KEY (`transport_id`) REFERENCES `student_transport` (`transport_id`),
  ADD CONSTRAINT `fk_fp_user` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `fuel_records`
--
ALTER TABLE `fuel_records`
  ADD CONSTRAINT `fk_fuel_records_driver_id` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fuel_records_vehicle_id` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON UPDATE CASCADE;

--
-- Constraints for table `route_stops`
--
ALTER TABLE `route_stops`
  ADD CONSTRAINT `fk_route_stops_route_id` FOREIGN KEY (`route_id`) REFERENCES `routes` (`route_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `student_transport`
--
ALTER TABLE `student_transport`
  ADD CONSTRAINT `fk_student_transport_dropoff_stop_id` FOREIGN KEY (`dropoff_stop_id`) REFERENCES `route_stops` (`stop_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_student_transport_pickup_stop_id` FOREIGN KEY (`pickup_stop_id`) REFERENCES `route_stops` (`stop_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_student_transport_route_id` FOREIGN KEY (`route_id`) REFERENCES `routes` (`route_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_student_transport_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_student_transport_term_id` FOREIGN KEY (`term_id`) REFERENCES `terms` (`term_id`) ON UPDATE CASCADE;

--
-- Constraints for table `transport_incidents`
--
ALTER TABLE `transport_incidents`
  ADD CONSTRAINT `fk_transport_incidents_driver_id` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transport_incidents_vehicle_id` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON UPDATE CASCADE;

--
-- Constraints for table `transport_payments`
--
ALTER TABLE `transport_payments`
  ADD CONSTRAINT `fk_transport_payments_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transport_payments_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transport_payments_term_id` FOREIGN KEY (`term_id`) REFERENCES `terms` (`term_id`) ON UPDATE CASCADE;

--
-- Constraints for table `trip_logs`
--
ALTER TABLE `trip_logs`
  ADD CONSTRAINT `fk_trip_logs_assignment_id` FOREIGN KEY (`assignment_id`) REFERENCES `vehicle_assignments` (`assignment_id`) ON UPDATE CASCADE;

--
-- Constraints for table `vehicle_assignments`
--
ALTER TABLE `vehicle_assignments`
  ADD CONSTRAINT `fk_vehicle_assignments_attendant_id` FOREIGN KEY (`attendant_id`) REFERENCES `drivers` (`driver_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_vehicle_assignments_driver_id` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_vehicle_assignments_route_id` FOREIGN KEY (`route_id`) REFERENCES `routes` (`route_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_vehicle_assignments_term_id` FOREIGN KEY (`term_id`) REFERENCES `terms` (`term_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_vehicle_assignments_vehicle_id` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON UPDATE CASCADE;

--
-- Constraints for table `vehicle_maintenance`
--
ALTER TABLE `vehicle_maintenance`
  ADD CONSTRAINT `fk_vehicle_maintenance_vehicle_id` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
