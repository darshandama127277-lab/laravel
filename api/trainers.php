<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Database.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Response.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'TrainerValidator.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'TrainerRepository.php';

use App\Database;
use App\Response;
use App\TrainerRepository;
use App\TrainerValidator;

try {
    $pdo = Database::connect();
    $repository = new TrainerRepository($pdo);

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'POST') {
        $override = $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? ($_GET['_method'] ?? '');
        if (is_string($override) && in_array(strtoupper($override), ['PUT', 'PATCH', 'DELETE'], true)) {
            $method = strtoupper($override);
        }
    }

    if ($method === 'GET') {
        $idParam = $_GET['id'] ?? null;
        if ($idParam !== null && $idParam !== '') {
            if (!ctype_digit((string) $idParam) || (int) $idParam <= 0) {
                Response::error('Invalid trainer ID.', 400);
            }
            $trainer = $repository->findById((int) $idParam);
            if ($trainer === null) {
                Response::error('Trainer record not found.', 404);
            }
            Response::json([
                'ok' => true,
                'trainer' => $trainer,
            ]);
        }

        $result = $repository->list($_GET);
        Response::json([
            'ok' => true,
            'trainers' => $result['trainers'],
            'stats' => $result['stats'],
            'specialisations' => $result['specialisations'],
        ]);
    }

    $rawBody = file_get_contents('php://input');
    $payload = [];
    if ($rawBody !== false && trim($rawBody) !== '') {
        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            Response::error('Invalid JSON request payload.', 400);
        }
        $payload = $decoded;
    }

    if ($method === 'POST') {
        $validation = TrainerValidator::validate($payload);
        if (!$validation['valid']) {
            Response::error('Please fix the highlighted validation errors.', 422, $validation['errors']);
        }

        if ($repository->emailExists($validation['data']['email'])) {
            Response::error('A trainer with this email address already exists.', 422, [
                'email' => 'This email address is already registered to another trainer.',
            ]);
        }

        $created = $repository->create($validation['data']);
        Response::json([
            'ok' => true,
            'message' => 'Trainer record added successfully.',
            'trainer' => $created,
            'stats' => $repository->getSummaryStats(),
            'specialisations' => $repository->getAllSpecialisations(),
        ], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $idRaw = $_GET['id'] ?? ($payload['id'] ?? null);
        if ($idRaw === null || !ctype_digit((string) $idRaw) || (int) $idRaw <= 0) {
            Response::error('A valid trainer ID is required to update.', 400);
        }
        $id = (int) $idRaw;

        if ($repository->findById($id) === null) {
            Response::error('Trainer record not found.', 404);
        }

        $validation = TrainerValidator::validate($payload);
        if (!$validation['valid']) {
            Response::error('Please fix the highlighted validation errors.', 422, $validation['errors']);
        }

        if ($repository->emailExists($validation['data']['email'], $id)) {
            Response::error('A trainer with this email address already exists.', 422, [
                'email' => 'This email address is already registered to another trainer.',
            ]);
        }

        $updated = $repository->update($id, $validation['data']);
        Response::json([
            'ok' => true,
            'message' => 'Trainer record updated successfully.',
            'trainer' => $updated,
            'stats' => $repository->getSummaryStats(),
            'specialisations' => $repository->getAllSpecialisations(),
        ]);
    }

    if ($method === 'DELETE') {
        $idRaw = $_GET['id'] ?? ($payload['id'] ?? null);
        if ($idRaw === null || !ctype_digit((string) $idRaw) || (int) $idRaw <= 0) {
            Response::error('A valid trainer ID is required to delete.', 400);
        }
        $id = (int) $idRaw;

        $deleted = $repository->delete($id);
        if (!$deleted) {
            Response::error('Trainer record not found.', 404);
        }

        Response::json([
            'ok' => true,
            'message' => 'Trainer record deleted successfully.',
            'stats' => $repository->getSummaryStats(),
            'specialisations' => $repository->getAllSpecialisations(),
        ]);
    }

    Response::error('Method not allowed.', 405);
} catch (Throwable $e) {
    error_log('Gym Trainer API error: ' . $e->getMessage());
    Response::error('An unexpected server error occurred. Please try again.', 500);
}
