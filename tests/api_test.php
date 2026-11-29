<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Database.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'TrainerValidator.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'TrainerRepository.php';

use App\Database;
use App\TrainerRepository;
use App\TrainerValidator;

$tempDbPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gym_trainer_test_' . uniqid('', true) . '.sqlite';

$assertions = 0;
function assertTrue(bool $condition, string $message): void
{
    global $assertions;
    $assertions++;
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function assertEquals(mixed $expected, mixed $actual, string $message): void
{
    assertTrue($expected === $actual, "{$message} (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")");
}

try {
    $pdo = Database::connect([
        'driver' => 'sqlite',
        'sqlite' => ['path' => $tempDbPath],
    ]);
    $repo = new TrainerRepository($pdo);

    // 1. Seeded data & summary stats
    $initial = $repo->list();
    assertEquals(8, count($initial['trainers']), 'Should seed 8 initial trainer records');
    assertEquals(8, $initial['stats']['total_trainers'], 'Total trainers stat should equal 8');
    assertEquals(7, $initial['stats']['active_trainers'], 'Active trainers stat should equal 7');

    // 2. Search by name (case-insensitive)
    $searchRes = $repo->list(['search' => 'marcus']);
    assertEquals(1, count($searchRes['trainers']), 'Search "marcus" should match 1 trainer');
    assertEquals('Marcus Vance', $searchRes['trainers'][0]['full_name'], 'Matched trainer should be Marcus Vance');

    // 3. Filter by specialisation
    $specRes = $repo->list(['specialisation' => 'Yoga & Mobility']);
    assertEquals(1, count($specRes['trainers']), 'Filter "Yoga & Mobility" should match Elena Rostova');
    assertEquals('Elena Rostova', $specRes['trainers'][0]['full_name'], 'Specialisation match check');

    // 4. Filter by experience range & min_experience
    $expSenior = $repo->list(['experience_range' => '6-10']);
    assertEquals(3, count($expSenior['trainers']), 'Experience 6-10 should return Marcus (9), Elena (7.5), Priya (6)');

    $expMaster = $repo->list(['experience_range' => '10+']);
    assertEquals(2, count($expMaster['trainers']), 'Experience 10+ should return Mateo (11) and Caleb (12.5)');

    $minExp = $repo->list(['min_experience' => '9']);
    assertEquals(3, count($minExp['trainers']), 'Min experience >= 9 should return Marcus (9), Mateo (11), Caleb (12.5)');

    // 5. Combined search + filter
    $combined = $repo->list([
        'search' => 'e',
        'specialisation' => 'Boxing & Combat Fitness',
        'experience_range' => '10+',
    ]);
    assertEquals(1, count($combined['trainers']), 'Combined search/specialisation/experience should match Mateo Silva');
    assertEquals('Mateo Silva', $combined['trainers'][0]['full_name'], 'Combined filter returned Mateo Silva');

    // 6. Validation failures
    $badPayload = TrainerValidator::validate([
        'full_name' => 'A',
        'phone' => '123',
        'email' => 'not-an-email',
        'specialisation' => '',
        'experience_years' => '-2',
        'shift_start' => '18:00',
        'shift_end' => '09:00',
        'working_days' => [],
        'compensation_type' => 'bonus',
        'monthly_amount' => '0',
    ]);
    assertEquals(false, $badPayload['valid'], 'Invalid payload must fail validation');
    foreach ([
        'full_name', 'phone', 'email', 'specialisation',
        'experience_years', 'shift_end', 'working_days',
        'compensation_type', 'monthly_amount'
    ] as $field) {
        assertTrue(isset($badPayload['errors'][$field]), "Expected validation error on {$field}");
    }

    // 7. Create valid trainer
    $validInput = [
        'full_name' => 'Amina Patel',
        'phone' => '+1 (555) 402-9811',
        'email' => 'amina.patel@ironpulse.gym',
        'specialisation' => 'Kettlebell & Conditioning',
        'experience_years' => '5.5',
        'shift_start' => '07:00',
        'shift_end' => '15:00',
        'working_days' => ['Mon', 'Wed', 'Fri', 'Sat'],
        'compensation_type' => 'fee',
        'monthly_amount' => '39500.50',
        'status' => 'active',
        'certifications' => 'SFG Level II',
        'notes' => 'Leads early-morning kettlebell labs.',
    ];
    $validated = TrainerValidator::validate($validInput);
    assertEquals(true, $validated['valid'], 'Valid trainer input should pass validation');
    $created = $repo->create($validated['data']);
    $createdId = (int) $created['id'];
    assertTrue($createdId > 0, 'Created trainer should receive an ID');
    assertEquals('Amina Patel', $created['full_name'], 'Created full_name check');
    assertEquals(32.0, $created['weekly_hours'], 'Weekly hours should calculate 8h * 4 days = 32');
    assertEquals(true, $repo->emailExists('AMINA.PATEL@ironpulse.gym'), 'Duplicate email check should be case-insensitive');
    assertEquals(false, $repo->emailExists('amina.patel@ironpulse.gym', $createdId), 'Email check should exclude self on update');

    // 8. Update trainer
    $updateInput = $validInput;
    $updateInput['experience_years'] = '6.5';
    $updateInput['compensation_type'] = 'salary';
    $updateInput['monthly_amount'] = '42000';
    $updateValidated = TrainerValidator::validate($updateInput);
    assertEquals(true, $updateValidated['valid'], 'Updated payload should be valid');
    $updated = $repo->update($createdId, $updateValidated['data']);
    assertTrue($updated !== null, 'Update should return updated trainer');
    assertEquals(6.5, $updated['experience_years'], 'Updated experience should equal 6.5');
    assertEquals('salary', $updated['compensation_type'], 'Updated compensation_type should equal salary');
    assertEquals(42000.0, $updated['monthly_amount'], 'Updated monthly_amount should equal 42000.0');

    // 9. Delete trainer & verify non-re-seeding when all rows removed
    $deleted = $repo->delete($createdId);
    assertEquals(true, $deleted, 'Delete should return true for existing trainer');
    assertEquals(null, $repo->findById($createdId), 'Deleted trainer should no longer exist');

    // Delete all remaining trainers and reconnect to ensure seed flag prevents re-seeding
    foreach ($repo->list()['trainers'] as $row) {
        $repo->delete((int) $row['id']);
    }
    assertEquals(0, count($repo->list()['trainers']), 'All trainers deleted');
    Database::reset();
    $pdo2 = Database::connect([
        'driver' => 'sqlite',
        'sqlite' => ['path' => $tempDbPath],
    ]);
    $repo2 = new TrainerRepository($pdo2);
    assertEquals(0, count($repo2->list()['trainers']), 'Reconnecting after emptying roster must NOT re-seed');

    echo "PASS: {$assertions} backend assertions succeeded.\n";
} finally {
    Database::reset();
    @unlink($tempDbPath);
    @unlink($tempDbPath . '-wal');
    @unlink($tempDbPath . '-shm');
}
