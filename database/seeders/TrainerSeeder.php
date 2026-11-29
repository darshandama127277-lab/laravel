<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Trainer;

class TrainerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $trainers = [
            [
                'full_name' => 'Marcus Vance',
                'phone' => '+91 98201 12345',
                'email' => 'marcus.vance@ironpulse.gym',
                'specialisation' => 'Strength & Conditioning',
                'experience_years' => 7.5,
                'shift_start' => '06:00',
                'shift_end' => '14:00',
                'working_days' => 'Mon,Tue,Wed,Thu,Fri',
                'compensation_type' => 'salary',
                'monthly_amount' => 45000.00,
                'status' => 'active',
                'certifications' => 'NSCA-CSCS, CPR/AED',
                'notes' => 'Leads elite athletic strength sessions and Olympic lifting workshops.',
            ],
            [
                'full_name' => 'Priya Sharma',
                'phone' => '+91 98202 23456',
                'email' => 'priya.sharma@ironpulse.gym',
                'specialisation' => 'Yoga & Mobility',
                'experience_years' => 5.0,
                'shift_start' => '07:00',
                'shift_end' => '13:00',
                'working_days' => 'Mon,Wed,Fri,Sat',
                'compensation_type' => 'fee',
                'monthly_amount' => 32000.00,
                'status' => 'active',
                'certifications' => 'RYT-500 Yoga Alliance',
                'notes' => 'Conducts morning mobility clinics and post-rehab flexibility classes.',
            ],
            [
                'full_name' => 'Devon Reed',
                'phone' => '+91 98203 34567',
                'email' => 'devon.reed@ironpulse.gym',
                'specialisation' => 'HIIT & Functional Training',
                'experience_years' => 4.0,
                'shift_start' => '13:00',
                'shift_end' => '21:00',
                'working_days' => 'Mon,Tue,Wed,Thu,Fri,Sat',
                'compensation_type' => 'salary',
                'monthly_amount' => 38000.00,
                'status' => 'active',
                'certifications' => 'ACE-CPT, Kettlebell Lv 2',
                'notes' => 'Evening high-intensity bootcamps and functional movement screening.',
            ],
            [
                'full_name' => 'Aisha Patel',
                'phone' => '+91 98204 45678',
                'email' => 'aisha.patel@ironpulse.gym',
                'specialisation' => 'Weight Loss & Nutrition',
                'experience_years' => 8.0,
                'shift_start' => '09:00',
                'shift_end' => '17:00',
                'working_days' => 'Tue,Wed,Thu,Fri,Sat',
                'compensation_type' => 'salary',
                'monthly_amount' => 48000.00,
                'status' => 'active',
                'certifications' => 'Precision Nutrition L2, NASM-CNC',
                'notes' => 'Comprehensive fat-loss programming with macronutrient meal planning.',
            ],
            [
                'full_name' => 'Rohan Kulkarni',
                'phone' => '+91 98205 56789',
                'email' => 'rohan.kulkarni@ironpulse.gym',
                'specialisation' => 'Bodybuilding & Hypertrophy',
                'experience_years' => 11.0,
                'shift_start' => '14:00',
                'shift_end' => '22:00',
                'working_days' => 'Mon,Tue,Wed,Thu,Fri',
                'compensation_type' => 'salary',
                'monthly_amount' => 55000.00,
                'status' => 'active',
                'certifications' => 'IFBB Pro Coach, ISSA Bodybuilding',
                'notes' => 'Hypertrophy periodization, prep coaching, and pose coaching.',
            ],
        ];

        foreach ($trainers as $trainer) {
            Trainer::updateOrCreate(['email' => $trainer['email']], $trainer);
        }
    }
}
