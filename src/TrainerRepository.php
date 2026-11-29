<?php
declare(strict_types=1);

namespace App;

use PDO;

/**
 * Handles persistence, filtering, sorting, and summary stats for trainer records.
 */
final class TrainerRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Lists trainers matching optional search/filter/sort criteria, plus metadata and summary stats.
     *
     * @param array<string, mixed> $filters
     * @return array{
     *   trainers: list<array<string, mixed>>,
     *   stats: array<string, mixed>,
     *   specialisations: list<string>
     * }
     */
    public function list(array $filters = []): array
    {
        $conditions = [];
        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $conditions[] = "LOWER(full_name) LIKE :search ESCAPE '\\'";
            $params[':search'] = '%' . $escaped . '%';
        }

        $specialisation = trim((string) ($filters['specialisation'] ?? ''));
        if ($specialisation !== '' && strtolower($specialisation) !== 'all') {
            $conditions[] = 'LOWER(specialisation) = LOWER(:specialisation)';
            $params[':specialisation'] = $specialisation;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && strtolower($status) !== 'all') {
            $conditions[] = 'status = :status';
            $params[':status'] = strtolower($status);
        }

        $expRange = trim((string) ($filters['experience_range'] ?? ''));
        if ($expRange !== '' && strtolower($expRange) !== 'all') {
            switch ($expRange) {
                case '0-2':
                    $conditions[] = 'experience_years >= 0 AND experience_years <= 2';
                    break;
                case '3-5':
                    $conditions[] = 'experience_years > 2 AND experience_years <= 5';
                    break;
                case '6-10':
                    $conditions[] = 'experience_years > 5 AND experience_years <= 10';
                    break;
                case '10+':
                    $conditions[] = 'experience_years > 10';
                    break;
            }
        }

        if (isset($filters['min_experience']) && $filters['min_experience'] !== '' && is_numeric($filters['min_experience'])) {
            $conditions[] = 'experience_years >= :min_experience';
            $params[':min_experience'] = (float) $filters['min_experience'];
        }

        if (isset($filters['max_experience']) && $filters['max_experience'] !== '' && is_numeric($filters['max_experience'])) {
            $conditions[] = 'experience_years <= :max_experience';
            $params[':max_experience'] = (float) $filters['max_experience'];
        }

        $whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $sortKey = (string) ($filters['sort'] ?? 'name_asc');
        $orderSql = match ($sortKey) {
            'name_desc' => 'ORDER BY full_name COLLATE NOCASE DESC, id DESC',
            'exp_desc' => 'ORDER BY experience_years DESC, full_name COLLATE NOCASE ASC',
            'exp_asc' => 'ORDER BY experience_years ASC, full_name COLLATE NOCASE ASC',
            'amount_desc' => 'ORDER BY monthly_amount DESC, full_name COLLATE NOCASE ASC',
            'amount_asc' => 'ORDER BY monthly_amount ASC, full_name COLLATE NOCASE ASC',
            'recent' => 'ORDER BY id DESC',
            default => 'ORDER BY full_name COLLATE NOCASE ASC, id ASC',
        };

        // MySQL fallback if COLLATE NOCASE isn't supported
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver !== 'sqlite') {
            $orderSql = str_replace(' COLLATE NOCASE', '', $orderSql);
        }

        $sql = "SELECT * FROM trainers {$whereSql} {$orderSql}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $trainers = array_map(fn (array $row): array => self::formatRecord($row), $rows);

        return [
            'trainers' => $trainers,
            'stats' => $this->getSummaryStats(),
            'specialisations' => $this->getAllSpecialisations(),
        ];
    }

    /**
     * Finds a single trainer by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM trainers WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? self::formatRecord($row) : null;
    }

    /**
     * Checks whether an email address already belongs to another trainer.
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->pdo->prepare('SELECT id FROM trainers WHERE LOWER(email) = LOWER(:email) AND id != :id LIMIT 1');
            $stmt->execute([':email' => $email, ':id' => $excludeId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT id FROM trainers WHERE LOWER(email) = LOWER(:email) LIMIT 1');
            $stmt->execute([':email' => $email]);
        }

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Inserts a validated trainer record and returns the formatted row.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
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

        $stmt->execute([
            ':full_name' => $data['full_name'],
            ':phone' => $data['phone'],
            ':email' => $data['email'],
            ':specialisation' => $data['specialisation'],
            ':experience_years' => $data['experience_years'],
            ':shift_start' => $data['shift_start'],
            ':shift_end' => $data['shift_end'],
            ':working_days' => $data['working_days'],
            ':compensation_type' => $data['compensation_type'],
            ':monthly_amount' => $data['monthly_amount'],
            ':status' => $data['status'],
            ':certifications' => $data['certifications'],
            ':notes' => $data['notes'],
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        $id = (int) $this->pdo->lastInsertId();
        return $this->findById($id) ?? [];
    }

    /**
     * Updates an existing trainer record by ID and returns the updated record.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    public function update(int $id, array $data): ?array
    {
        if ($this->findById($id) === null) {
            return null;
        }

        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'UPDATE trainers SET
                full_name = :full_name,
                phone = :phone,
                email = :email,
                specialisation = :specialisation,
                experience_years = :experience_years,
                shift_start = :shift_start,
                shift_end = :shift_end,
                working_days = :working_days,
                compensation_type = :compensation_type,
                monthly_amount = :monthly_amount,
                status = :status,
                certifications = :certifications,
                notes = :notes,
                updated_at = :updated_at
            WHERE id = :id'
        );

        $stmt->execute([
            ':id' => $id,
            ':full_name' => $data['full_name'],
            ':phone' => $data['phone'],
            ':email' => $data['email'],
            ':specialisation' => $data['specialisation'],
            ':experience_years' => $data['experience_years'],
            ':shift_start' => $data['shift_start'],
            ':shift_end' => $data['shift_end'],
            ':working_days' => $data['working_days'],
            ':compensation_type' => $data['compensation_type'],
            ':monthly_amount' => $data['monthly_amount'],
            ':status' => $data['status'],
            ':certifications' => $data['certifications'],
            ':notes' => $data['notes'],
            ':updated_at' => $now,
        ]);

        return $this->findById($id);
    }

    /**
     * Deletes a trainer record by ID. Returns true if deleted, false if not found.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM trainers WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Computes live gym-wide trainer stats.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStats(): array
    {
        $row = $this->pdo->query(
            "SELECT
                COUNT(*) AS total_trainers,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_trainers,
                COUNT(DISTINCT specialisation) AS specialisations_count,
                COALESCE(AVG(experience_years), 0) AS avg_experience,
                COALESCE(SUM(monthly_amount), 0) AS total_monthly_payroll,
                SUM(CASE WHEN compensation_type = 'salary' THEN 1 ELSE 0 END) AS salaried_count,
                SUM(CASE WHEN compensation_type = 'fee' THEN 1 ELSE 0 END) AS fee_based_count
            FROM trainers"
        )->fetch();

        return [
            'total_trainers' => (int) ($row['total_trainers'] ?? 0),
            'active_trainers' => (int) ($row['active_trainers'] ?? 0),
            'specialisations_count' => (int) ($row['specialisations_count'] ?? 0),
            'avg_experience' => round((float) ($row['avg_experience'] ?? 0), 1),
            'total_monthly_payroll' => round((float) ($row['total_monthly_payroll'] ?? 0), 2),
            'salaried_count' => (int) ($row['salaried_count'] ?? 0),
            'fee_based_count' => (int) ($row['fee_based_count'] ?? 0),
        ];
    }

    /**
     * Returns sorted distinct specialisations currently in the database combined with core presets.
     *
     * @return list<string>
     */
    public function getAllSpecialisations(): array
    {
        $rows = $this->pdo->query('SELECT DISTINCT specialisation FROM trainers ORDER BY specialisation ASC')->fetchAll();
        $fromDb = array_map(static fn (array $r): string => (string) $r['specialisation'], $rows);

        $merged = array_values(array_unique(array_merge($fromDb, TrainerValidator::DEFAULT_SPECIALISATIONS)));
        natcasesort($merged);

        return array_values($merged);
    }

    /**
     * Normalizes DB column types and adds computed presentation fields.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function formatRecord(array $row): array
    {
        $daysList = array_values(array_filter(
            array_map('trim', explode(',', (string) ($row['working_days'] ?? ''))),
            static fn (string $d): bool => $d !== ''
        ));

        $shiftStart = (string) $row['shift_start'];
        $shiftEnd = (string) $row['shift_end'];
        $dailyMinutes = max(0, self::timeToMinutes($shiftEnd) - self::timeToMinutes($shiftStart));
        $weeklyHours = round(($dailyMinutes / 60) * count($daysList), 1);

        return [
            'id' => (int) $row['id'],
            'full_name' => (string) $row['full_name'],
            'phone' => (string) $row['phone'],
            'email' => (string) $row['email'],
            'specialisation' => (string) $row['specialisation'],
            'experience_years' => (float) $row['experience_years'],
            'shift_start' => $shiftStart,
            'shift_end' => $shiftEnd,
            'working_days' => (string) $row['working_days'],
            'working_days_list' => $daysList,
            'working_days_label' => self::formatDaysLabel($daysList),
            'working_hours_display' => self::format12Hour($shiftStart) . ' – ' . self::format12Hour($shiftEnd),
            'weekly_hours' => $weeklyHours,
            'compensation_type' => (string) $row['compensation_type'],
            'monthly_amount' => round((float) $row['monthly_amount'], 2),
            'status' => (string) $row['status'],
            'certifications' => (string) ($row['certifications'] ?? ''),
            'notes' => (string) ($row['notes'] ?? ''),
            'created_at' => (string) $row['created_at'],
            'updated_at' => (string) $row['updated_at'],
        ];
    }

    private static function timeToMinutes(string $time): int
    {
        if (!str_contains($time, ':')) {
            return 0;
        }
        [$h, $m] = array_map('intval', explode(':', $time));
        return ($h * 60) + $m;
    }

    private static function format12Hour(string $time24): string
    {
        if (!str_contains($time24, ':')) {
            return $time24;
        }
        [$h, $m] = array_map('intval', explode(':', $time24));
        $period = $h >= 12 ? 'PM' : 'AM';
        $hour12 = $h % 12;
        if ($hour12 === 0) {
            $hour12 = 12;
        }
        return sprintf('%02d:%02d %s', $hour12, $m, $period);
    }

    /**
     * Compresses consecutive day sequences (e.g. Mon..Sat -> Mon–Sat) when 3+ days are contiguous.
     *
     * @param list<string> $days
     */
    private static function formatDaysLabel(array $days): string
    {
        if ($days === []) {
            return 'No days set';
        }
        if (count($days) === 7) {
            return 'Daily (Mon–Sun)';
        }

        $indices = [];
        foreach ($days as $day) {
            $idx = array_search($day, TrainerValidator::VALID_DAYS, true);
            if ($idx !== false) {
                $indices[] = $idx;
            }
        }

        if (count($indices) >= 3) {
            $isContiguous = true;
            for ($i = 1, $n = count($indices); $i < $n; $i++) {
                if ($indices[$i] !== $indices[$i - 1] + 1) {
                    $isContiguous = false;
                    break;
                }
            }
            if ($isContiguous) {
                return $days[0] . '–' . $days[count($days) - 1];
            }
        }

        return implode(', ', $days);
    }
}
