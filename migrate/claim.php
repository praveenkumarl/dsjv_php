<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR
    . 'AI generated' . DIRECTORY_SEPARATOR . 'device_migration' . DIRECTORY_SEPARATOR . 'migration.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function migration_claim_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    migration_claim_response(405, ['error' => 'method_not_allowed']);
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== false) {
    $input = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($input)) {
        migration_claim_response(400, ['error' => 'invalid_json']);
    }
} else {
    $input = $_POST;
}

$code = $input['code'] ?? null;
$androidId = $input['android_id'] ?? null;
$model = $input['model'] ?? '';
if (!is_string($code) || trim($code) === ''
    || !is_string($androidId) || trim($androidId) === ''
    || !is_string($model)) {
    migration_claim_response(400, ['error' => 'missing_required_fields']);
}

try {
    $result = mig_claim(
        mig_connect(),
        $code,
        $androidId,
        (string)($_SERVER['REMOTE_ADDR'] ?? ''),
        $model
    );
} catch (Throwable $exception) {
    error_log('Migration claim failed: ' . $exception->getMessage());
    migration_claim_response(500, ['error' => 'server_error']);
}

if (!($result['ok'] ?? false)) {
    $error = (string)($result['error'] ?? 'server_error');
    $status = 400;
    if ($error === 'device_in_use') {
        $status = 409;
    } elseif ($error === 'rate_limited') {
        $status = 429;
    } elseif ($error === 'migration_closed' || $error === 'subscription_expired') {
        $status = 403;
    }
    migration_claim_response($status, ['error' => $error]);
}

migration_claim_response(200, [
    'ok' => true,
    'app_row_id' => (int)$result['app_row_id'],
    'already' => (bool)($result['already'] ?? false),
]);
