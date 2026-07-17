-- phpMyAdmin SQL Dump
-- version 5.1.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 07, 2025 at 01:43 AM
-- Server version: 5.7.36
-- PHP Version: 8.1.3

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `cargo_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `cargo_details`
--

CREATE TABLE `cargo_details` (
  `id` int(11) NOT NULL,
  `ship_id` int(11) NOT NULL,
  `cargo_description` text COLLATE utf8mb4_unicode_ci,
  `cargo_value` decimal(15,2) DEFAULT NULL,
  `insurance_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `insurance_company` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `container_count` int(11) DEFAULT '1',
  `container_type` enum('20ft','40ft','refrigerated','tank') COLLATE utf8mb4_unicode_ci DEFAULT '20ft',
  `hazardous_material` tinyint(1) DEFAULT '0',
  `temperature_control` tinyint(1) DEFAULT '0',
  `min_temperature` decimal(5,2) DEFAULT NULL,
  `max_temperature` decimal(5,2) DEFAULT NULL,
  `customs_cleared` tinyint(1) DEFAULT '0',
  `customs_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `documents_attached` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ports`
--

CREATE TABLE `ports` (
  `id` int(11) NOT NULL,
  `port_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `country` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,6) NOT NULL,
  `longitude` decimal(10,6) NOT NULL,
  `capacity` int(11) DEFAULT '10',
  `current_ships` int(11) DEFAULT '0',
  `depth` decimal(5,2) DEFAULT NULL,
  `area_hectares` decimal(10,2) DEFAULT NULL,
  `contact_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','maintenance','closed') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ports`
--

INSERT INTO `ports` (`id`, `port_name`, `country`, `city`, `latitude`, `longitude`, `capacity`, `current_ships`, `depth`, `area_hectares`, `contact_phone`, `contact_email`, `status`, `description`, `created_at`) VALUES
(1, 'Сплит', 'Хрватска', 'Сплит', '43.508100', '16.440200', 15, 0, '15.00', '250.00', '+385 21 123 456', 'split@pristaniste.mk', 'active', 'Главно пристаниште со најголем капацитет за контејнерски товар. Има модерна опрема за брзо товарење/истоварување.', '2025-12-01 22:57:38'),
(2, 'Драч', 'Албанија', 'Драч', '41.316700', '19.450000', 10, 0, '12.00', '180.00', '+355 52 123 456', 'drac@pristaniste.mk', 'active', 'Стратешки лоцирано пристаниште за трговија со Балканот. Специјализирано за насипен товар.', '2025-12-01 22:57:38'),
(3, 'Бари', 'Италија', 'Бари', '41.125300', '16.866000', 12, 0, '14.00', '200.00', '+39 080 123 456', 'bari@pristaniste.mk', 'active', 'Важно пристаниште за трговија со Италија. Има ферозни врски до други градови во Италија.', '2025-12-01 22:57:38'),
(4, 'Дубровник', 'Хрватска', 'Дубровник', '42.640300', '18.108300', 8, 0, '10.00', '120.00', '+385 20 123 456', 'dubrovnik@pristaniste.mk', 'maintenance', 'Историско пристаниште со туристички капацитети. Во моментов во фаза на реновирање.', '2025-12-01 22:57:38'),
(5, 'Крф', 'Грција', 'Крф', '39.624300', '19.921700', 6, 0, '9.00', '100.00', '+30 2661 123456', 'krf@pristaniste.mk', 'active', 'Пристаниште за јахти и мали бродови. Идеално за туристички рути.', '2025-12-01 22:57:38');

-- --------------------------------------------------------

--
-- Table structure for table `ships`
--

CREATE TABLE `ships` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ship_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `from_port` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_port` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cargo_weight` decimal(10,2) NOT NULL,
  `cargo_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,6) DEFAULT NULL,
  `longitude` decimal(10,6) DEFAULT NULL,
  `progress` decimal(5,2) DEFAULT '0.00',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int(11) DEFAULT NULL,
  `current_latitude` decimal(10,6) DEFAULT NULL,
  `current_longitude` decimal(10,6) DEFAULT NULL,
  `destination_latitude` decimal(10,6) DEFAULT NULL,
  `destination_longitude` decimal(10,6) DEFAULT NULL,
  `speed` decimal(5,2) DEFAULT '20.00',
  `last_position_update` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ship_logs`
--

CREATE TABLE `ship_logs` (
  `id` int(11) NOT NULL,
  `ship_id` int(11) NOT NULL,
  `log_type` enum('departure','arrival','position_update','status_change','cargo_update','maintenance','incident') COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,6) DEFAULT NULL,
  `longitude` decimal(10,6) DEFAULT NULL,
  `speed_knots` decimal(5,2) DEFAULT NULL,
  `fuel_consumption` decimal(8,2) DEFAULT NULL,
  `weather_conditions` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sea_state` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ship_count` int(11) DEFAULT '0',
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `role` enum('admin','user') COLLATE utf8mb4_unicode_ci DEFAULT 'user',
  `profile_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `phone`, `company`, `ship_count`, `password`, `created_at`, `role`, `profile_image`, `last_login`, `is_active`) VALUES
(1, 'Nikola Stojanov', 'nikolastojanov54@gmail.com', '0777777777', 'a', 6, '$2y$10$0a9eFZg5F37xG8kXYHJBUOfYiNjZBK4vGjZDn4sgckMUg/aXr6DJ2', '2025-11-30 20:55:39', 'admin', NULL, '2025-12-02 23:56:38', 1),
(2, 'Vasko ludo', 'vasko@gmail.com', '07123456789', 'ugd', 6, '$2y$10$jINsmALMGGZq9DsMopapr.Wblw3.rfUlTp485P5odIeHuM1ahVUbG', '2025-11-30 20:56:53', 'user', NULL, '2025-12-02 23:50:20', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cargo_details`
--
ALTER TABLE `cargo_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ship_id` (`ship_id`);

--
-- Indexes for table `ports`
--
ALTER TABLE `ports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `port_name` (`port_name`);

--
-- Indexes for table `ships`
--
ALTER TABLE `ships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `ship_logs`
--
ALTER TABLE `ship_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ship_id` (`ship_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cargo_details`
--
ALTER TABLE `cargo_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ports`
--
ALTER TABLE `ports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `ships`
--
ALTER TABLE `ships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `ship_logs`
--
ALTER TABLE `ship_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cargo_details`
--
ALTER TABLE `cargo_details`
  ADD CONSTRAINT `cargo_details_ibfk_1` FOREIGN KEY (`ship_id`) REFERENCES `ships` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ships`
--
ALTER TABLE `ships`
  ADD CONSTRAINT `ships_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ships_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ship_logs`
--
ALTER TABLE `ship_logs`
  ADD CONSTRAINT `ship_logs_ibfk_1` FOREIGN KEY (`ship_id`) REFERENCES `ships` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ship_logs_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
