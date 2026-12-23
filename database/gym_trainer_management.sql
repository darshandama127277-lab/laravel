-- ============================================================================
-- Gym Trainer Management System (Laravel 13) - Full MySQL Database Export
-- Import this file in phpMyAdmin, Laragon HeidiSQL, or MySQL CLI.
-- It creates the `gym_trainer_management` database, all Laravel tables,
-- and pre-populates the trainer roster with sample data.
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `gym_trainer_management`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gym_trainer_management`;

-- ----------------------------------------------------------------------------
-- Table structure for `migrations`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `users`, `password_reset_tokens`, and `sessions`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `cache` and `cache_locks`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `jobs`, `job_batches`, and `failed_jobs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`, `queue`, `failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table structure for `trainers`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `trainers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(150) NOT NULL,
  `specialisation` varchar(80) NOT NULL,
  `experience_years` decimal(4,1) NOT NULL DEFAULT '0.0',
  `shift_start` varchar(5) NOT NULL,
  `shift_end` varchar(5) NOT NULL,
  `working_days` varchar(64) NOT NULL,
  `compensation_type` enum('salary','fee') NOT NULL,
  `monthly_amount` decimal(10,2) NOT NULL,
  `status` enum('active','on_leave','inactive') NOT NULL DEFAULT 'active',
  `certifications` varchar(255) NOT NULL DEFAULT '',
  `notes` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trainers_email_unique` (`email`),
  KEY `trainers_full_name_index` (`full_name`),
  KEY `trainers_specialisation_index` (`specialisation`),
  KEY `trainers_experience_years_index` (`experience_years`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Seeded Laravel Migration History
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_29_000001_create_trainers_table', 1);

-- ----------------------------------------------------------------------------
-- Seeded Trainer Records
-- ----------------------------------------------------------------------------
INSERT INTO `trainers` (
  `id`, `full_name`, `phone`, `email`, `specialisation`, `experience_years`,
  `shift_start`, `shift_end`, `working_days`, `compensation_type`,
  `monthly_amount`, `status`, `certifications`, `notes`, `created_at`, `updated_at`
) VALUES
(1, 'Marcus Vance', '+91 98201 12345', 'marcus.vance@ironpulse.gym', 'Strength & Conditioning', 7.5, '06:00', '14:00', 'Mon,Tue,Wed,Thu,Fri', 'salary', 45000.00, 'active', 'NSCA-CSCS, CPR/AED', 'Leads elite athletic strength sessions and Olympic lifting workshops.', NOW(), NOW()),
(2, 'Priya Sharma', '+91 98202 23456', 'priya.sharma@ironpulse.gym', 'Yoga & Mobility', 5.0, '07:00', '13:00', 'Mon,Wed,Fri,Sat', 'fee', 32000.00, 'active', 'RYT-500 Yoga Alliance', 'Conducts morning mobility clinics and post-rehab flexibility classes.', NOW(), NOW()),
(3, 'Devon Reed', '+91 98203 34567', 'devon.reed@ironpulse.gym', 'HIIT & Functional Training', 4.0, '13:00', '21:00', 'Mon,Tue,Wed,Thu,Fri,Sat', 'salary', 38000.00, 'active', 'ACE-CPT, Kettlebell Lv 2', 'Evening high-intensity bootcamps and functional movement screening.', NOW(), NOW()),
(4, 'Aisha Patel', '+91 98204 45678', 'aisha.patel@ironpulse.gym', 'Weight Loss & Nutrition', 8.0, '09:00', '17:00', 'Tue,Wed,Thu,Fri,Sat', 'salary', 48000.00, 'active', 'Precision Nutrition L2, NASM-CNC', 'Comprehensive fat-loss programming with macronutrient meal planning.', NOW(), NOW()),
(5, 'Rohan Kulkarni', '+91 98205 56789', 'rohan.kulkarni@ironpulse.gym', 'Bodybuilding & Hypertrophy', 11.0, '14:00', '22:00', 'Mon,Tue,Wed,Thu,Fri', 'salary', 55000.00, 'active', 'IFBB Pro Coach, ISSA Bodybuilding', 'Hypertrophy periodization, prep coaching, and pose coaching.', NOW(), NOW()),
(6, 'Jordan Avery', '+91 98206 67890', 'jordan.avery@ironpulse.gym', 'CrossFit', 1.5, '06:30', '12:30', 'Mon,Wed,Fri,Sat,Sun', 'fee', 24500.00, 'active', 'CrossFit Level 1 (CF-L1), First Aid & CPR', 'Coaches beginner foundations classes and weekend partner WOD sessions.', NOW(), NOW()),
(7, 'Neha Verma', '+91 98207 78901', 'neha.verma@ironpulse.gym', 'Pilates & Core', 3.5, '08:00', '15:00', 'Tue,Wed,Thu,Fri,Sat', 'fee', 30000.00, 'active', 'PMA-CPT, Pre/Postnatal Corrective Exercise', 'Focuses on posture alignment, reformer fundamentals, and core stability.', NOW(), NOW()),
(8, 'Dr. Caleb Mercer', '+91 98208 89012', 'caleb.mercer@ironpulse.gym', 'Rehab & Injury Recovery', 12.5, '10:00', '16:00', 'Mon,Tue,Thu,Fri', 'fee', 54000.00, 'on_leave', 'DPT, CSCS, FMS Level 2', 'Return-to-sport screening and post-rehab corrective programming.', NOW(), NOW())
ON DUPLICATE KEY UPDATE
  `full_name` = VALUES(`full_name`),
  `phone` = VALUES(`phone`),
  `specialisation` = VALUES(`specialisation`),
  `experience_years` = VALUES(`experience_years`),
  `shift_start` = VALUES(`shift_start`),
  `shift_end` = VALUES(`shift_end`),
  `working_days` = VALUES(`working_days`),
  `compensation_type` = VALUES(`compensation_type`),
  `monthly_amount` = VALUES(`monthly_amount`),
  `status` = VALUES(`status`),
  `certifications` = VALUES(`certifications`),
  `notes` = VALUES(`notes`),
  `updated_at` = NOW();
