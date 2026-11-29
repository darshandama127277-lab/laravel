<?php
declare(strict_types=1);

namespace App;

/**
 * Validates and normalizes trainer payloads for create/update operations.
 */
final class TrainerValidator
{
    public const VALID_DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    public const VALID_COMPENSATION_TYPES = ['salary', 'fee'];
    public const VALID_STATUSES = ['active', 'on_leave', 'inactive'];

    public const DEFAULT_SPECIALISATIONS = [
        'Strength & Conditioning',
        'HIIT & Functional Training',
        'Yoga & Mobility',
        'Bodybuilding & Hypertrophy',
        'CrossFit',
        'Pilates & Core',
        'Boxing & Combat Fitness',
        'Weight Loss & Nutrition',
        'Rehab & Injury Recovery',
        'Cardio & Endurance',
    ];

    /**
     * Validates raw trainer input and returns ['valid' => bool, 'errors' => array, 'data' => array].
     *
     * @param array<string, mixed> $input
     * @return array{valid: bool, errors: array<string, string>, data: array<string, mixed>}
     */
    public static function validate(array $input): array
    {
        $errors = [];

        // 1. Full Name
        $fullName = self::cleanSingleLine((string) ($input['full_name'] ?? ''));
        if ($fullName === '') {
            $errors['full_name'] = 'Trainer name is required.';
        } elseif (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
            $errors['full_name'] = 'Trainer name must be between 2 and 100 characters.';
        } elseif (!preg_match('/^[\p{L}\p{M}\s.\'-]+$/u', $fullName)) {
            $errors['full_name'] = 'Trainer name may only contain letters, spaces, periods, hyphens, and apostrophes.';
        }

        // 2. Contact Details: Phone & Email
        $phone = self::cleanSingleLine((string) ($input['phone'] ?? ''));
        $digitsOnly = preg_replace('/\D+/', '', $phone) ?? '';
        if ($phone === '') {
            $errors['phone'] = 'Phone number is required.';
        } elseif (!preg_match('/^[+\d\s().-]{7,25}$/', $phone) || strlen($digitsOnly) < 7 || strlen($digitsOnly) > 15) {
            $errors['phone'] = 'Enter a valid phone number (7 to 15 digits).';
        }

        $email = strtolower(self::cleanSingleLine((string) ($input['email'] ?? '')));
        if ($email === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (mb_strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Enter a valid email address.';
        }

        // 3. Specialisation
        $specialisation = self::cleanSingleLine((string) ($input['specialisation'] ?? ''));
        if ($specialisation === '') {
            $errors['specialisation'] = 'Specialisation is required.';
        } elseif (mb_strlen($specialisation) < 2 || mb_strlen($specialisation) > 80) {
            $errors['specialisation'] = 'Specialisation must be between 2 and 80 characters.';
        }

        // 4. Experience (Years)
        $expRaw = $input['experience_years'] ?? null;
        $experienceYears = 0.0;
        if ($expRaw === null || $expRaw === '') {
            $errors['experience_years'] = 'Experience (in years) is required.';
        } elseif (!is_numeric($expRaw)) {
            $errors['experience_years'] = 'Experience must be a valid number.';
        } else {
            $experienceYears = round((float) $expRaw, 1);
            if ($experienceYears < 0 || $experienceYears > 60) {
                $errors['experience_years'] = 'Experience must be between 0 and 60 years.';
            }
        }

        // 5. Working Hours (Shift Start, Shift End, Working Days)
        $shiftStart = self::cleanSingleLine((string) ($input['shift_start'] ?? ''));
        $shiftEnd = self::cleanSingleLine((string) ($input['shift_end'] ?? ''));

        $startValid = self::isValidTime($shiftStart);
        $endValid = self::isValidTime($shiftEnd);

        if ($shiftStart === '') {
            $errors['shift_start'] = 'Shift start time is required.';
        } elseif (!$startValid) {
            $errors['shift_start'] = 'Start time must be in HH:MM (24-hour) format.';
        }

        if ($shiftEnd === '') {
            $errors['shift_end'] = 'Shift end time is required.';
        } elseif (!$endValid) {
            $errors['shift_end'] = 'End time must be in HH:MM (24-hour) format.';
        }

        if ($startValid && $endValid) {
            $startMinutes = self::toMinutes($shiftStart);
            $endMinutes = self::toMinutes($shiftEnd);
            if ($endMinutes <= $startMinutes) {
                $errors['shift_end'] = 'Shift end time must be later than start time.';
            } elseif (($endMinutes - $startMinutes) > 16 * 60) {
                $errors['shift_end'] = 'Daily shift duration cannot exceed 16 hours.';
            }
        }

        $workingDays = self::normalizeWorkingDays($input['working_days'] ?? []);
        if ($workingDays === []) {
            $errors['working_days'] = 'Select at least one working day.';
        }

        // 6. Monthly Salary or Fee
        $compensationType = strtolower(self::cleanSingleLine((string) ($input['compensation_type'] ?? '')));
        if (!in_array($compensationType, self::VALID_COMPENSATION_TYPES, true)) {
            $errors['compensation_type'] = 'Select either Monthly Salary or Monthly Fee.';
        }

        $amountRaw = $input['monthly_amount'] ?? null;
        $monthlyAmount = 0.0;
        if ($amountRaw === null || $amountRaw === '') {
            $errors['monthly_amount'] = 'Monthly salary or fee amount is required.';
        } elseif (!is_numeric($amountRaw)) {
            $errors['monthly_amount'] = 'Monthly amount must be a valid number.';
        } else {
            $monthlyAmount = round((float) $amountRaw, 2);
            if ($monthlyAmount <= 0 || $monthlyAmount > 10000000) {
                $errors['monthly_amount'] = 'Monthly amount must be greater than 0 and up to ₹1,00,00,000.';
            }
        }

        // 7. Optional Status, Certifications & Notes
        $status = strtolower(self::cleanSingleLine((string) ($input['status'] ?? 'active')));
        if ($status === '') {
            $status = 'active';
        }
        if (!in_array($status, self::VALID_STATUSES, true)) {
            $errors['status'] = 'Status must be Active, On Leave, or Inactive.';
        }

        $certifications = self::cleanSingleLine((string) ($input['certifications'] ?? ''));
        if (mb_strlen($certifications) > 255) {
            $errors['certifications'] = 'Certifications cannot exceed 255 characters.';
        }

        $notes = trim(preg_replace("/\r\n|\r/", "\n", (string) ($input['notes'] ?? '')) ?? '');
        if (mb_strlen($notes) > 1000) {
            $errors['notes'] = 'Notes cannot exceed 1000 characters.';
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'data' => [
                'full_name' => $fullName,
                'phone' => $phone,
                'email' => $email,
                'specialisation' => $specialisation,
                'experience_years' => $experienceYears,
                'shift_start' => $shiftStart,
                'shift_end' => $shiftEnd,
                'working_days' => implode(',', $workingDays),
                'compensation_type' => $compensationType,
                'monthly_amount' => $monthlyAmount,
                'status' => $status,
                'certifications' => $certifications,
                'notes' => $notes,
            ],
        ];
    }

    /**
     * @param mixed $rawDays
     * @return list<string>
     */
    private static function normalizeWorkingDays(mixed $rawDays): array
    {
        if (is_string($rawDays)) {
            $rawDays = array_filter(array_map('trim', explode(',', $rawDays)), static fn (string $v): bool => $v !== '');
        }
        if (!is_array($rawDays)) {
            return [];
        }

        $selected = [];
        foreach ($rawDays as $day) {
            $normalized = ucfirst(strtolower(trim((string) $day)));
            if (in_array($normalized, self::VALID_DAYS, true) && !in_array($normalized, $selected, true)) {
                $selected[] = $normalized;
            }
        }

        // Sort strictly in Mon -> Sun canonical order
        usort($selected, static function (string $a, string $b): int {
            return array_search($a, self::VALID_DAYS, true) <=> array_search($b, self::VALID_DAYS, true);
        });

        return $selected;
    }

    private static function cleanSingleLine(string $value): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($value));
        return $collapsed === null ? trim($value) : $collapsed;
    }

    private static function isValidTime(string $time): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time);
    }

    private static function toMinutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));
        return ($hours * 60) + $minutes;
    }
}
