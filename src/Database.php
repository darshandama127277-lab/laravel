<?php
declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

/**
 * Manages PDO database connections, schema bootstrapping, and initial seed data.
 */
final class Database
{
    private static ?PDO $instance = null;

    /**
     * Returns a singleton PDO instance using config/database.php (or custom config).
     *
     * @param array<string, mixed>|null $overrideConfig
     */
    public static function connect(?array $overrideConfig = null): PDO
    {
        if (self::$instance !== null && $overrideConfig === null) {
            return self::$instance;
        }

        $config = $overrideConfig ?? require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
        $driver = strtolower((string) ($config['driver'] ?? 'sqlite'));

        if ($driver === 'mysql') {
            $pdo = self::connectMySql($config['mysql'] ?? []);
        } elseif ($driver === 'sqlite') {
            $pdo = self::connectSqlite($config['sqlite'] ?? []);
        } else {
            throw new RuntimeException("Unsupported database driver: {$driver}");
        }

        self::initializeSchema($pdo, $driver);
        self::seedInitialData($pdo);

        if ($overrideConfig === null) {
            self::$instance = $pdo;
        }

        return $pdo;
    }

    /**
     * Resets the singleton instance (primarily for automated tests).
     */
    public static function reset(): void
    {
        self::$instance = null;
    }

    /**
     * @param array<string, mixed> $sqliteConfig
     */
    private static function connectSqlite(array $sqliteConfig): PDO
    {
        $path = (string) ($sqliteConfig['path'] ?? '');
        if ($path === '') {
            throw new RuntimeException('SQLite path is not configured.');
        }

        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("Unable to create storage directory: {$dir}");
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');
        $pdo->exec('PRAGMA journal_mode = WAL;');

        return $pdo;
    }

    /**
     * @param array<string, mixed> $mysqlConfig
     */
    private static function connectMySql(array $mysqlConfig): PDO
    {
        $host = (string) ($mysqlConfig['host'] ?? '127.0.0.1');
        $port = (int) ($mysqlConfig['port'] ?? 3306);
        $database = (string) ($mysqlConfig['database'] ?? 'gym_trainer_management');
        $username = (string) ($mysqlConfig['username'] ?? 'root');
        $password = (string) ($mysqlConfig['password'] ?? '');
        $charset = (string) ($mysqlConfig['charset'] ?? 'utf8mb4');

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";
        return new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    private static function initializeSchema(PDO $pdo, string $driver): void
    {
        if ($driver === 'mysql') {
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS trainers (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    full_name VARCHAR(100) NOT NULL,
                    phone VARCHAR(30) NOT NULL,
                    email VARCHAR(150) NOT NULL UNIQUE,
                    specialisation VARCHAR(80) NOT NULL,
                    experience_years DECIMAL(4,1) NOT NULL DEFAULT 0.0,
                    shift_start CHAR(5) NOT NULL,
                    shift_end CHAR(5) NOT NULL,
                    working_days VARCHAR(64) NOT NULL,
                    compensation_type ENUM('salary', 'fee') NOT NULL,
                    monthly_amount DECIMAL(10,2) NOT NULL,
                    status ENUM('active', 'on_leave', 'inactive') NOT NULL DEFAULT 'active',
                    certifications VARCHAR(255) NOT NULL DEFAULT '',
                    notes TEXT NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_trainers_name (full_name),
                    INDEX idx_trainers_specialisation (specialisation),
                    INDEX idx_trainers_experience (experience_years)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS system_meta (
                    meta_key VARCHAR(64) PRIMARY KEY,
                    meta_value VARCHAR(255) NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            return;
        }

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS trainers (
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
            )"
        );

        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_trainers_name ON trainers(full_name)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_trainers_specialisation ON trainers(specialisation)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_trainers_experience ON trainers(experience_years)');

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS system_meta (
                meta_key TEXT PRIMARY KEY,
                meta_value TEXT NOT NULL
            )"
        );
    }

    private static function seedInitialData(PDO $pdo): void
    {
        $stmt = $pdo->prepare('SELECT meta_value FROM system_meta WHERE meta_key = :key');
        $stmt->execute([':key' => 'initial_seed_v1']);
        if ($stmt->fetchColumn() !== false) {
            return;
        }

        $count = (int) $pdo->query('SELECT COUNT(*) FROM trainers')->fetchColumn();
        if ($count === 0) {
            $seedRows = self::defaultSeedRecords();
            $insert = $pdo->prepare(
                'INSERT INTO trainers (
                    full_name, phone, email, specialisation, experience_years,
                    shift_start, shift_end, working_days, compensation_type,
                    monthly_amount, status, certifications, notes, created_at, updated_at
                ) VALUES (
                    :full_name, :phone, :email, :specialisation, :experience_years,
                    :shift_start, :shift_end, :working_days, :compensation_type,
                    :monthly_amount, :status, :certifications, :notes, :created_at, :updated_at
                )'
            );

            $now = gmdate('Y-m-d H:i:s');
            foreach ($seedRows as $row) {
                $insert->execute([
                    ':full_name' => $row['full_name'],
                    ':phone' => $row['phone'],
                    ':email' => $row['email'],
                    ':specialisation' => $row['specialisation'],
                    ':experience_years' => $row['experience_years'],
                    ':shift_start' => $row['shift_start'],
                    ':shift_end' => $row['shift_end'],
                    ':working_days' => $row['working_days'],
                    ':compensation_type' => $row['compensation_type'],
                    ':monthly_amount' => $row['monthly_amount'],
                    ':status' => $row['status'],
                    ':certifications' => $row['certifications'],
                    ':notes' => $row['notes'],
                    ':created_at' => $now,
                    ':updated_at' => $now,
                ]);
            }
        }

        $metaInsert = $pdo->prepare('INSERT INTO system_meta (meta_key, meta_value) VALUES (:key, :val)');
        $metaInsert->execute([':key' => 'initial_seed_v1', ':val' => '1']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function defaultSeedRecords(): array
    {
        return [
            [
                'full_name' => 'Marcus Vance',
                'phone' => '+1 (555) 234-8910',
                'email' => 'marcus.vance@ironpulse.gym',
                'specialisation' => 'Strength & Conditioning',
                'experience_years' => 9.0,
                'shift_start' => '06:00',
                'shift_end' => '14:00',
                'working_days' => 'Mon,Tue,Wed,Thu,Fri,Sat',
                'compensation_type' => 'salary',
                'monthly_amount' => 48000.00,
                'status' => 'active',
                'certifications' => 'NSCA-CSCS, USAW Level 2',
                'notes' => 'Lead athletic strength coach overseeing morning barbell and powerlifting clinics.',
            ],
            [
                'full_name' => 'Elena Rostova',
                'phone' => '+1 (555) 398-4421',
                'email' => 'elena.rostova@ironpulse.gym',
                'specialisation' => 'Yoga & Mobility',
                'experience_years' => 7.5,
                'shift_start' => '07:00',
                'shift_end' => '13:00',
                'working_days' => 'Mon,Tue,Thu,Fri,Sat,Sun',
                'compensation_type' => 'fee',
                'monthly_amount' => 34000.00,
                'status' => 'active',
                'certifications' => 'E-RYT 500, FRCms Mobility Specialist',
                'notes' => 'Runs vinyasa flow, active recovery, and joint mobility workshops.',
            ],
            [
                'full_name' => 'Devon Brooks',
                'phone' => '+1 (555) 612-7745',
                'email' => 'devon.brooks@ironpulse.gym',
                'specialisation' => 'HIIT & Functional Training',
                'experience_years' => 4.5,
                'shift_start' => '13:00',
                'shift_end' => '21:00',
                'working_days' => 'Mon,Tue,Wed,Thu,Fri',
                'compensation_type' => 'salary',
                'monthly_amount' => 36500.00,
                'status' => 'active',
                'certifications' => 'NASM-CPT, TRX Rip Trainer',
                'notes' => 'Specialises in small-group metabolic conditioning and turf circuit programming.',
            ],
            [
                'full_name' => 'Priya Nair',
                'phone' => '+1 (555) 745-1192',
                'email' => 'priya.nair@ironpulse.gym',
                'specialisation' => 'Pilates & Core',
                'experience_years' => 6.0,
                'shift_start' => '08:00',
                'shift_end' => '15:00',
                'working_days' => 'Tue,Wed,Thu,Fri,Sat',
                'compensation_type' => 'fee',
                'monthly_amount' => 32000.00,
                'status' => 'active',
                'certifications' => 'PMA-CPT, Pre/Postnatal Corrective Exercise',
                'notes' => 'Focuses on posture alignment, reformer fundamentals, and core stability.',
            ],
            [
                'full_name' => 'Mateo Silva',
                'phone' => '+1 (555) 890-3304',
                'email' => 'mateo.silva@ironpulse.gym',
                'specialisation' => 'Boxing & Combat Fitness',
                'experience_years' => 11.0,
                'shift_start' => '14:00',
                'shift_end' => '21:30',
                'working_days' => 'Mon,Tue,Wed,Thu,Fri,Sat',
                'compensation_type' => 'salary',
                'monthly_amount' => 49500.00,
                'status' => 'active',
                'certifications' => 'USA Boxing Level 2 Coach, NASM-PES',
                'notes' => 'Technical boxing fundamentals, heavy bag conditioning, and footwork drills.',
            ],
            [
                'full_name' => 'Hannah Lindqvist',
                'phone' => '+1 (555) 481-9920',
                'email' => 'hannah.lindqvist@ironpulse.gym',
                'specialisation' => 'Weight Loss & Nutrition',
                'experience_years' => 3.0,
                'shift_start' => '09:00',
                'shift_end' => '17:00',
                'working_days' => 'Mon,Tue,Wed,Thu,Fri',
                'compensation_type' => 'salary',
                'monthly_amount' => 33000.00,
                'status' => 'active',
                'certifications' => 'ACE-CPT, Precision Nutrition Level 1',
                'notes' => 'Designs sustainable body-recomposition blocks and habit-based nutrition check-ins.',
            ],
            [
                'full_name' => 'Jordan Avery',
                'phone' => '+1 (555) 319-5508',
                'email' => 'jordan.avery@ironpulse.gym',
                'specialisation' => 'CrossFit',
                'experience_years' => 1.5,
                'shift_start' => '06:30',
                'shift_end' => '12:30',
                'working_days' => 'Mon,Wed,Fri,Sat,Sun',
                'compensation_type' => 'fee',
                'monthly_amount' => 24500.00,
                'status' => 'active',
                'certifications' => 'CrossFit Level 1 (CF-L1), First Aid & CPR',
                'notes' => 'Coaches beginner foundations classes and weekend partner WOD sessions.',
            ],
            [
                'full_name' => 'Dr. Caleb Mercer',
                'phone' => '+1 (555) 904-6612',
                'email' => 'caleb.mercer@ironpulse.gym',
                'specialisation' => 'Rehab & Injury Recovery',
                'experience_years' => 12.5,
                'shift_start' => '10:00',
                'shift_end' => '16:00',
                'working_days' => 'Mon,Tue,Thu,Fri',
                'compensation_type' => 'fee',
                'monthly_amount' => 54000.00,
                'status' => 'on_leave',
                'certifications' => 'DPT, CSCS, FMS Level 2',
                'notes' => 'Return-to-sport screening and post-rehab corrective programming.',
            ],
        ];
    }
}
