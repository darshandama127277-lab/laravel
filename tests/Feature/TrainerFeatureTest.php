<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TrainerFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_load_main_portal_page(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Gym Trainer Management Portal');
        $response->assertSee('IronPulse Athletic Club');
    }

    public function test_can_create_trainer_via_api(): void
    {
        $payload = [
            'full_name' => 'Arjun Kapoor',
            'phone' => '+91 98765 43210',
            'email' => 'arjun.kapoor@example.com',
            'specialisation' => 'Boxing & Combat Fitness',
            'experience_years' => 6.0,
            'shift_start' => '07:00',
            'shift_end' => '15:00',
            'working_days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
            'compensation_type' => 'salary',
            'monthly_amount' => 42000,
            'status' => 'active',
            'certifications' => 'WBC Boxing Coach',
            'notes' => 'Sparring coach and pad technician',
        ];

        $response = $this->postJson('/api/trainers', $payload);
        $response->assertStatus(201);
        $response->assertJson([
            'ok' => true,
            'message' => 'Trainer record added successfully.',
        ]);

        $this->assertDatabaseHas('trainers', [
            'email' => 'arjun.kapoor@example.com',
            'full_name' => 'Arjun Kapoor',
        ]);
    }

    public function test_validates_required_fields_on_create(): void
    {
        $response = $this->postJson('/api/trainers', []);
        $response->assertStatus(422);
        $response->assertJsonStructure(['ok', 'message', 'errors']);
    }

    public function test_can_update_trainer_via_api(): void
    {
        $trainer = Trainer::create([
            'full_name' => 'Neha Verma',
            'phone' => '+91 98111 22233',
            'email' => 'neha.verma@example.com',
            'specialisation' => 'Pilates & Core',
            'experience_years' => 3.5,
            'shift_start' => '08:00',
            'shift_end' => '16:00',
            'working_days' => 'Mon,Wed,Fri',
            'compensation_type' => 'fee',
            'monthly_amount' => 28000,
            'status' => 'active',
        ]);

        $updatePayload = [
            'full_name' => 'Neha Verma Kapoor',
            'phone' => '+91 98111 22233',
            'email' => 'neha.verma@example.com',
            'specialisation' => 'Pilates & Core',
            'experience_years' => 4.0,
            'shift_start' => '08:00',
            'shift_end' => '16:00',
            'working_days' => ['Mon', 'Wed', 'Fri'],
            'compensation_type' => 'fee',
            'monthly_amount' => 32000,
            'status' => 'active',
        ];

        $response = $this->putJson('/api/trainers/' . $trainer->id, $updatePayload);
        $response->assertStatus(200);
        $response->assertJson([
            'ok' => true,
            'message' => 'Trainer record updated successfully.',
        ]);

        $this->assertDatabaseHas('trainers', [
            'id' => $trainer->id,
            'full_name' => 'Neha Verma Kapoor',
            'monthly_amount' => 32000,
        ]);
    }

    public function test_can_delete_trainer_via_api(): void
    {
        $trainer = Trainer::create([
            'full_name' => 'Siddharth Rao',
            'phone' => '+91 98444 55566',
            'email' => 'siddharth@example.com',
            'specialisation' => 'CrossFit',
            'experience_years' => 5,
            'shift_start' => '06:00',
            'shift_end' => '14:00',
            'working_days' => 'Mon,Tue,Wed,Thu,Fri',
            'compensation_type' => 'salary',
            'monthly_amount' => 35000,
            'status' => 'active',
        ]);

        $response = $this->deleteJson('/api/trainers/' . $trainer->id);
        $response->assertStatus(200);
        $response->assertJson([
            'ok' => true,
            'message' => 'Trainer record deleted successfully.',
        ]);

        $this->assertDatabaseMissing('trainers', ['id' => $trainer->id]);
    }

    public function test_can_search_and_filter_trainers_and_run_seeder(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertDatabaseCount('trainers', 8);

        // Search by name
        $searchResp = $this->getJson('/api/trainers?search=Priya');
        $searchResp->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonCount(1, 'trainers')
            ->assertJsonPath('trainers.0.full_name', 'Priya Sharma');

        // Filter by specialisation
        $specResp = $this->getJson('/api/trainers?specialisation=' . urlencode('CrossFit'));
        $specResp->assertStatus(200)
            ->assertJsonCount(1, 'trainers')
            ->assertJsonPath('trainers.0.full_name', 'Jordan Avery');

        // Filter by experience range (10+ years: Rohan 11.0, Dr. Caleb 12.5)
        $expResp = $this->getJson('/api/trainers?experience_range=10%2B');
        $expResp->assertStatus(200)
            ->assertJsonCount(2, 'trainers');
    }

    public function test_rejects_invalid_shift_order_and_allows_null_optional_fields(): void
    {
        $badShift = [
            'full_name' => 'Kabir Singh',
            'phone' => '+91 98123 45678',
            'email' => 'kabir@example.com',
            'specialisation' => 'CrossFit',
            'experience_years' => 2,
            'shift_start' => '18:00',
            'shift_end' => '10:00',
            'working_days' => ['Mon', 'Wed'],
            'compensation_type' => 'salary',
            'monthly_amount' => 25000,
        ];

        $this->postJson('/api/trainers', $badShift)
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['shift_end']]);

        $validWithNulls = array_merge($badShift, [
            'shift_start' => '08:00',
            'shift_end' => '16:00',
            'certifications' => null,
            'notes' => null,
        ]);

        $this->postJson('/api/trainers', $validWithNulls)
            ->assertStatus(201)
            ->assertJsonPath('trainer.certifications', '')
            ->assertJsonPath('trainer.notes', '');
    }
}
