<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Trainer extends Model
{
    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'specialisation',
        'experience_years',
        'shift_start',
        'shift_end',
        'working_days',
        'compensation_type',
        'monthly_amount',
        'status',
        'certifications',
        'notes',
    ];

    protected $casts = [
        'experience_years' => 'float',
        'monthly_amount'   => 'float',
    ];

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
     * Get working days as an array.
     */
    protected function workingDaysList(): Attribute
    {
        return Attribute::make(
            get: fn () => array_filter(explode(',', $this->working_days ?? ''), fn ($v) => $v !== ''),
        );
    }

    /**
     * Get working hours display string (e.g. "07:00 – 15:00").
     */
    protected function workingHoursDisplay(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->shift_start . ' – ' . $this->shift_end,
        );
    }

    /**
     * Get working days label (e.g. "Mon–Fri").
     */
    protected function workingDaysLabel(): Attribute
    {
        return Attribute::make(
            get: function () {
                $days = $this->working_days_list;
                if (empty($days)) return 'No days';
                if (count($days) === 7) return 'Every day';
                if (count($days) === 1) return $days[0];
                return $days[0] . '–' . end($days);
            },
        );
    }

    /**
     * Calculate weekly hours.
     */
    protected function weeklyHours(): Attribute
    {
        return Attribute::make(
            get: function () {
                $startMins = $this->timeToMinutes($this->shift_start);
                $endMins = $this->timeToMinutes($this->shift_end);
                $daysCount = count($this->working_days_list);

                if ($startMins === null || $endMins === null || $endMins <= $startMins) {
                    return 0;
                }

                $dailyHrs = ($endMins - $startMins) / 60;
                return round($dailyHrs * $daysCount, 1);
            },
        );
    }

    /**
     * Convert time string to minutes.
     */
    private function timeToMinutes(?string $time): ?int
    {
        if (!$time || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            return null;
        }
        [$hours, $minutes] = array_map('intval', explode(':', $time));
        return ($hours * 60) + $minutes;
    }

    /**
     * Serialize to array with computed properties for the frontend.
     */
    public function toFrontendArray(): array
    {
        return [
            'id'                   => $this->id,
            'full_name'            => $this->full_name,
            'phone'                => $this->phone,
            'email'                => $this->email,
            'specialisation'       => $this->specialisation,
            'experience_years'     => $this->experience_years,
            'shift_start'          => $this->shift_start,
            'shift_end'            => $this->shift_end,
            'working_days'         => $this->working_days,
            'working_days_list'    => $this->working_days_list,
            'working_hours_display'=> $this->working_hours_display,
            'working_days_label'   => $this->working_days_label,
            'weekly_hours'         => $this->weekly_hours,
            'compensation_type'    => $this->compensation_type,
            'monthly_amount'       => $this->monthly_amount,
            'status'               => $this->status,
            'certifications'       => $this->certifications,
            'notes'                => $this->notes,
            'created_at'           => $this->created_at?->toDateTimeString(),
            'updated_at'           => $this->updated_at?->toDateTimeString(),
        ];
    }
}
