<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/error_guard.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

require_once __DIR__ . '/AI generated/device_migration/migration.php';

$code        = isset($_POST['code']) ? trim((string)$_POST['code']) : '';
$newDeviceId = isset($_POST['new_device_id']) ? trim((string)$_POST['new_device_id']) : '';
$deviceModel = isset($_POST['device_model']) ? trim((string)$_POST['device_model']) : '';

if ($code === '' || $newDeviceId === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please enter your 8-character migration code.']);
    exit;
}

$ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
if (strpos($ip, ',') !== false) {
    $ip = trim(explode(',', $ip)[0]);
}

try {
    $pdo = mig_connect();
    $res = mig_claim($pdo, $code, $newDeviceId, $ip, $deviceModel);

    if (!empty($res['ok'])) {
        http_response_code(200);
        echo json_encode([
            'ok'      => true,
            'message' => 'Device migrated successfully',
            'already' => !empty($res['already']),
        ]);
        exit;
    }

    $errCode = (string)($res['error'] ?? 'invalid_code');
    $errorMap = [
        'bad_android_id'       => [400, 'Invalid device identifier. Please restart the app and try again.'],
        'invalid_code'         => [401, 'Invalid, expired, or already used migration code.'],
        'subscription_expired' => [403, 'Your subscription has expired. Please renew before migrating.'],
        'device_in_use'        => [409, 'This device is already linked to another active account.'],
        'migration_closed'     => [403, 'Device migration is currently closed. Please contact support.'],
        'rate_limited'         => [429, 'Too many failed attempts. Please wait 15 minutes and try again.'],
    ];

    [$status, $message] = $errorMap[$errCode] ?? [400, 'Migration failed. Please try again.'];
    http_response_code($status);
    echo json_encode(['ok' => false, 'code' => $errCode, 'error' => $message]);
} catch (Throwable $e) {
    error_log('verify_migration.php error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error during migration. Please try again.']);
}
