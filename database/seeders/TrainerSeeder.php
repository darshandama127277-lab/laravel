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
            [
                'full_name' => 'Jordan Avery',
                'phone' => '+91 98206 67890',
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
                'full_name' => 'Neha Verma',
                'phone' => '+91 98207 78901',
                'email' => 'neha.verma@ironpulse.gym',
                'specialisation' => 'Pilates & Core',
                'experience_years' => 3.5,
                'shift_start' => '08:00',
                'shift_end' => '15:00',
                'working_days' => 'Tue,Wed,Thu,Fri,Sat',
                'compensation_type' => 'fee',
                'monthly_amount' => 30000.00,
                'status' => 'active',
                'certifications' => 'PMA-CPT, Pre/Postnatal Corrective Exercise',
                'notes' => 'Focuses on posture alignment, reformer fundamentals, and core stability.',
            ],
            [
                'full_name' => 'Dr. Caleb Mercer',
                'phone' => '+91 98208 89012',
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

        foreach ($trainers as $trainer) {
            Trainer::updateOrCreate(['email' => $trainer['email']], $trainer);
        }
    }
}
