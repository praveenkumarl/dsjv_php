<?php
declare(strict_types=1);

require_once __DIR__ . '/migration.php';

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "PDO SQLite is required to run migration tests.\n");
    exit(2);
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('CREATE TABLE `user` (
    rowid INTEGER NOT NULL UNIQUE,
    imei TEXT NOT NULL PRIMARY KEY,
    phone TEXT NOT NULL,
    name TEXT,
    user_type TEXT NOT NULL DEFAULT "FREE"
)');
$pdo->exec('CREATE TABLE user_trial (
    imei TEXT NOT NULL PRIMARY KEY,
    phone TEXT NOT NULL,
    expiry_date TEXT NOT NULL
)');
$pdo->exec('CREATE TRIGGER update_user_trial AFTER UPDATE OF imei ON `user`
    BEGIN
        UPDATE user_trial SET imei = NEW.imei WHERE imei = OLD.imei;
    END');
$pdo->exec('CREATE TABLE migration_settings (
    setting_id INTEGER PRIMARY KEY,
    migration_open INTEGER NOT NULL DEFAULT 0
)');
$pdo->exec('INSERT INTO migration_settings (setting_id, migration_open) VALUES (1, 1)');
$pdo->exec('CREATE TABLE migration_codes (
    app_row_id INTEGER NOT NULL PRIMARY KEY,
    code TEXT NOT NULL UNIQUE,
    old_imei TEXT,
    created_at TEXT NOT NULL,
    expires_at TEXT NOT NULL,
    used_at TEXT
)');
$pdo->exec('CREATE TABLE migration_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    created_at TEXT NOT NULL,
    ip TEXT NOT NULL,
    device_hash TEXT NOT NULL,
    ok INTEGER NOT NULL
)');
$pdo->exec('CREATE TABLE migration_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    app_row_id INTEGER NOT NULL UNIQUE,
    old_android_id TEXT NOT NULL,
    new_android_id TEXT NOT NULL,
    migrated_at TEXT NOT NULL,
    ip TEXT,
    device_model TEXT,
    displaced_app_row_id INTEGER,
    displaced_android_id TEXT
)');

$insertUser = $pdo->prepare('INSERT INTO `user` (rowid, imei, phone, name) VALUES (?, ?, ?, ?)');
$insertTrial = $pdo->prepare('INSERT INTO user_trial (imei, phone, expiry_date) VALUES (?, ?, ?)');
$activeExpiry = gmdate('Y-m-d', time() + 86400 * 30);
$inactiveExpiry = '2000-01-01';
$accounts = [
    [1, 'old-aaa', '1001', 'Migrating account', $activeExpiry],
    [2, 'old-bbb', '1002', 'Expired source', $activeExpiry],
    [3, 'old-ccc', '1003', 'Inactive-ID collision source', $activeExpiry],
    [4, 'old-ddd', '1004', 'Active-ID collision source', $activeExpiry],
    [5, 'b000000000000005', '1005', 'Inactive conflicting account', $inactiveExpiry],
    [6, 'c000000000000006', '1006', 'Active conflicting account', $activeExpiry],
    [7, 'old-ggg', '1007', 'Rate-limit test account', $activeExpiry],
    [8, 'old-hhh', '1008', 'IP rate-limit test account', $activeExpiry],
    [9, 'old-iii', '1009', 'Disabled setting test account', $activeExpiry],
    [10, 'old-jjj', '1010', 'Expired code test account', $activeExpiry],
];
foreach ($accounts as [$rowId, $imei, $phone, $name, $expiry]) {
    $insertUser->execute([$rowId, $imei, $phone, $name]);
    $insertTrial->execute([$imei, $phone, $expiry]);
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function user_imei(PDO $pdo, int $rowId): string
{
    $stmt = $pdo->prepare('SELECT imei FROM `user` WHERE rowid = ?');
    $stmt->execute([$rowId]);
    return (string)$stmt->fetchColumn();
}

function trial_imei(PDO $pdo, string $imei): ?string
{
    $stmt = $pdo->prepare('SELECT imei FROM user_trial WHERE imei = ?');
    $stmt->execute([$imei]);
    $value = $stmt->fetchColumn();
    return $value === false ? null : (string)$value;
}

function migration_code(PDO $pdo, int $rowId): string
{
    $stmt = $pdo->prepare('SELECT code FROM migration_codes WHERE app_row_id = ?');
    $stmt->execute([$rowId]);
    return (string)$stmt->fetchColumn();
}

$code1 = mig_code_for($pdo, 1);
check(is_string($code1) && (bool)preg_match('/^[0-9A-HJKMNP-TV-Z]{8}$/', $code1), 'Code format is invalid.');
check(mig_code_for($pdo, 1) === $code1, 'Code should remain stable while valid.');
check(mig_code_for_legacy_imei($pdo, 'old-aaa') === $code1, 'Legacy IMEI lookup should find the code.');

$pdo->prepare('UPDATE migration_codes SET old_imei = NULL WHERE app_row_id = 1')->execute();
check(mig_code_for($pdo, 1) === $code1, 'Code lookup should preserve an existing code.');
$stmt = $pdo->prepare('SELECT old_imei FROM migration_codes WHERE app_row_id = 1');
$stmt->execute();
check($stmt->fetchColumn() === 'old-aaa', 'Legacy ID should be backfilled when an older code lacks it.');

$newId1 = 'a000000000000001';
$claim1 = mig_claim($pdo, $code1, $newId1, '198.51.100.1', 'Pixel 7');
check(($claim1['ok'] ?? false) === true, 'Valid Android ID claim should succeed.');
check(user_imei($pdo, 1) === $newId1, 'Claim should replace user.imei with the new Android ID.');
check(trial_imei($pdo, $newId1) === $newId1, 'Subscription row should follow the account ID change.');
check(mig_is_migrated($pdo, 1), 'Successful claim should mark the account as migrated.');
$claimAgain = mig_claim($pdo, $code1, $newId1, '198.51.100.1');
check(($claimAgain['already'] ?? false) === true, 'Same Android ID should be idempotent after success.');
$logStmt = $pdo->prepare(
    'SELECT old_android_id, new_android_id, device_model
       FROM migration_log WHERE app_row_id = 1'
);
$logStmt->execute();
$log = $logStmt->fetch(PDO::FETCH_ASSOC);
check($log['old_android_id'] === 'old-aaa' && $log['new_android_id'] === $newId1, 'Migration log should preserve both IDs.');
check($log['device_model'] === 'Pixel 7', 'Migration log should retain the device model.');

$code2 = mig_code_for($pdo, 2);
$pdo->prepare('UPDATE user_trial SET expiry_date = ? WHERE imei = ?')->execute([$inactiveExpiry, 'old-bbb']);
$expiredSource = mig_claim($pdo, $code2, 'a000000000000002', '198.51.100.2');
check(($expiredSource['error'] ?? '') === 'subscription_expired', 'Expired source accounts must not migrate.');
$unusedStmt = $pdo->prepare('SELECT used_at FROM migration_codes WHERE app_row_id = 2');
$unusedStmt->execute();
check($unusedStmt->fetchColumn() === null, 'An expired source should retain its unused code.');

$code3 = mig_code_for($pdo, 3);
$inactiveConflictId = 'b000000000000005';
$claimWithInactiveCollision = mig_claim($pdo, $code3, $inactiveConflictId, '198.51.100.3');
check(($claimWithInactiveCollision['ok'] ?? false) === true, 'Inactive conflicting Android ID should be released.');
check(user_imei($pdo, 3) === $inactiveConflictId, 'Source account should receive the released Android ID.');
$revokedId = user_imei($pdo, 5);
check(strpos($revokedId, 'revoked_') === 0, 'Inactive conflicting account should receive a private revocation ID.');
check(trial_imei($pdo, $revokedId) === $revokedId, 'Conflicting account trial row should follow its revocation ID.');
$displacementStmt = $pdo->prepare(
    'SELECT displaced_app_row_id, displaced_android_id
       FROM migration_log WHERE app_row_id = 3'
);
$displacementStmt->execute();
$displacement = $displacementStmt->fetch(PDO::FETCH_ASSOC);
check((int)$displacement['displaced_app_row_id'] === 5, 'Displaced account should be recorded.');
check($displacement['displaced_android_id'] === $inactiveConflictId, 'Displaced Android ID should be recorded.');

$code4 = mig_code_for($pdo, 4);
$activeConflictId = 'c000000000000006';
$activeConflict = mig_claim($pdo, $code4, $activeConflictId, '198.51.100.4');
check(($activeConflict['error'] ?? '') === 'device_in_use', 'Active conflicting Android ID should be refused.');
check(user_imei($pdo, 4) === 'old-ddd', 'Refused active collision must not change the source account.');
check(user_imei($pdo, 6) === $activeConflictId, 'Refused active collision must not change the existing account.');
check(!mig_is_migrated($pdo, 4), 'Refused active collision must not create a migration log.');
check(migration_code($pdo, 4) === $code4, 'Refused active collision must keep the migration code.');
$unusedStmt = $pdo->prepare('SELECT used_at FROM migration_codes WHERE app_row_id = 4');
$unusedStmt->execute();
check($unusedStmt->fetchColumn() === null, 'Refused active collision must leave the code unused.');
$claimAfterConflict = mig_claim($pdo, $code4, 'd000000000000004', '198.51.100.44');
check(($claimAfterConflict['ok'] ?? false) === true, 'The same code should work after resolving an active collision.');

$badAndroidId = mig_claim($pdo, mig_code_for($pdo, 7), 'not-an-android-id', '198.51.100.7');
check(($badAndroidId['error'] ?? '') === 'bad_android_id', 'Malformed Android ID should be rejected.');

$code7 = mig_code_for($pdo, 7);
$deviceLimitedId = 'e000000000000007';
for ($attempt = 0; $attempt < MIG_MAX_FAILS_DEV; $attempt++) {
    $badCode = mig_claim($pdo, 'NOPE-NOPE', $deviceLimitedId, '198.51.100.7');
    check(($badCode['error'] ?? '') === 'invalid_code', 'Invalid codes should be rejected.');
}
$rateLimit = mig_claim($pdo, $code7, 'e000000000000007', '198.51.100.7');
check(($rateLimit['error'] ?? '') === 'rate_limited', 'Repeated failures should be rate-limited per Android ID.');
$allowedFromOtherIp = mig_claim($pdo, $code7, 'f000000000000007', '198.51.100.77');
check(($allowedFromOtherIp['ok'] ?? false) === true, 'A different IP and Android ID should not inherit the device limit.');

$code8 = mig_code_for($pdo, 8);
for ($attempt = 1; $attempt <= MIG_MAX_FAILS_IP; $attempt++) {
    $otherDeviceId = sprintf('%016x', $attempt + 1000);
    $failedClaim = mig_claim($pdo, 'NOPE-NOPE', $otherDeviceId, '198.51.100.80');
    check(($failedClaim['error'] ?? '') === 'invalid_code', 'Invalid code should record a failed attempt for its IP.');
}
$ipLimitedClaim = mig_claim($pdo, $code8, 'f000000000000008', '198.51.100.80');
check(($ipLimitedClaim['error'] ?? '') === 'rate_limited', 'Repeated failures should be rate-limited per IP.');
$allowedOtherIp = mig_claim($pdo, $code8, 'f000000000000008', '198.51.100.81');
check(($allowedOtherIp['ok'] ?? false) === true, 'A different IP should not inherit an IP limit.');

$code9 = mig_code_for($pdo, 9);
$pdo->exec('UPDATE migration_settings SET migration_open = 0 WHERE setting_id = 1');
check(mig_code_for($pdo, 9) === null, 'Disabled migration should not issue a code.');
$closedClaim = mig_claim($pdo, $code9, 'f000000000000009', '198.51.100.9');
check(($closedClaim['error'] ?? '') === 'migration_closed', 'Disabled migration should reject claims.');
$unusedStmt = $pdo->prepare('SELECT used_at FROM migration_codes WHERE app_row_id = 9');
$unusedStmt->execute();
check($unusedStmt->fetchColumn() === null, 'Disabled migration must leave issued codes unused.');
$pdo->exec('UPDATE migration_settings SET migration_open = 1 WHERE setting_id = 1');

$code10 = mig_code_for($pdo, 10);
$expiresAt = gmdate('Y-m-d H:i:s', time() - 10);
$pdo->prepare('UPDATE migration_codes SET expires_at = ? WHERE app_row_id = 10')->execute([$expiresAt]);
$expiredCode = mig_claim($pdo, $code10, 'f000000000000010', '198.51.100.88');
check(($expiredCode['error'] ?? '') === 'invalid_code', 'Expired codes should not be claimable.');
$renewedCode = mig_code_for($pdo, 10);
check(is_string($renewedCode) && $renewedCode !== $code10, 'Expired unused codes should be replaced.');

echo "Migration tests passed.\n";
