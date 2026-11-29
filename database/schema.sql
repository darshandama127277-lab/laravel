-- Gym Trainer Management System Schema
-- Compatible with SQLite (default runtime) and MySQL 8+ (optional)

-- SQLite Schema:
CREATE TABLE IF NOT EXISTS trainers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    specialisation TEXT NOT NULL,
    experience_years REAL NOT NULL DEFAULT 0,
    shift_start TEXT NOT NULL,
    shift_end TEXT NOT NULL,
    working_days TEXT NOT NULL,
    compensation_type TEXT NOT NULL CHECK (compensation_type IN ('salary', 'fee')),
    monthly_amount REAL NOT NULL,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'on_leave', 'inactive')),
    certifications TEXT NOT NULL DEFAULT '',
    notes TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_trainers_name ON trainers(full_name);
CREATE INDEX IF NOT EXISTS idx_trainers_specialisation ON trainers(specialisation);
CREATE INDEX IF NOT EXISTS idx_trainers_experience ON trainers(experience_years);

-- MySQL 8+ Equivalent (for optional DB_DRIVER=mysql):
-- CREATE DATABASE IF NOT EXISTS gym_trainer_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE gym_trainer_management;
-- CREATE TABLE IF NOT EXISTS trainers (
--     id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
--     full_name VARCHAR(100) NOT NULL,
--     phone VARCHAR(30) NOT NULL,
--     email VARCHAR(150) NOT NULL UNIQUE,
--     specialisation VARCHAR(80) NOT NULL,
--     experience_years DECIMAL(4,1) NOT NULL DEFAULT 0.0,
--     shift_start CHAR(5) NOT NULL,
--     shift_end CHAR(5) NOT NULL,
--     working_days VARCHAR(64) NOT NULL,
--     compensation_type ENUM('salary', 'fee') NOT NULL,
--     monthly_amount DECIMAL(10,2) NOT NULL,
--     status ENUM('active', 'on_leave', 'inactive') NOT NULL DEFAULT 'active',
--     certifications VARCHAR(255) NOT NULL DEFAULT '',
--     notes TEXT NOT NULL,
--     created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
--     INDEX idx_trainers_name (full_name),
--     INDEX idx_trainers_specialisation (specialisation),
--     INDEX idx_trainers_experience (experience_years)
-- );
