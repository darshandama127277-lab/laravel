# IronPulse Gym — Gym Trainer Management System (Laravel 13)

A complete Laravel-based portal to manage gym trainers, contact details, coaching specialisations, experience, working hours, and monthly salary or fee (in INR `₹`), with full validation and search/filtering.

## Included Database Files

This repository includes ready-to-use database setup for both **SQLite** (default, zero-config) and **MySQL / phpMyAdmin**:

- `database/database.sqlite` — Pre-migrated and seeded SQLite database (8 trainers + Laravel system tables).
- `database/gym_trainer_management.sql` — Complete MySQL 8+ / MariaDB `.sql` dump (creates `gym_trainer_management` DB, all tables, and sample trainers).
- `database/schema.sql` — MySQL table definitions & sample records without `CREATE DATABASE` (for importing directly into an existing DB).
- `database/migrations/` — Official Laravel migrations (`trainers`, `users`, `cache`, `jobs`).
- `database/seeders/TrainerSeeder.php` & `DatabaseSeeder.php` — Laravel database seeders.

## Quick Setup

### Option 1: SQLite (Default)
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan serve
```
`database/database.sqlite` is already included and populated. To reset and re-seed at any time:
```bash
php artisan migrate:fresh --seed
```

### Option 2: MySQL (Laragon / XAMPP / phpMyAdmin)
1. Import `database/gym_trainer_management.sql` into MySQL / phpMyAdmin (creates database `gym_trainer_management` automatically).
2. Update `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=gym_trainer_management
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Run `php artisan serve`.

## Running Tests
```bash
php artisan test
```
