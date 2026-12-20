<?php
/**
 * Device migration helpers for the current DSJV schema.
 *
 * Accounts are identified by user.rowid. Subscription expiry lives in
 * user_trial.expiry_date. A successful claim replaces user.imei with the new
 * app's Android ID; the existing update_user_trial trigger keeps the trial
 * row linked to that value. An inactive account occupying that ID is retained
 * with a private revocation ID.
 *
 * The old app must call mig_code_for_legacy_imei() only after authenticating
 * the current user.imei value. The new app claims with Settings.Secure.ANDROID_ID
 * and then continues using that ID through the existing authentication flow.
 */

defined('MIG_CODE_TTL_DAYS') || define('MIG_CODE_TTL_DAYS', 45);
defined('MIG_MAX_FAILS_IP')  || define('MIG_MAX_FAILS_IP', 10);
defined('MIG_MAX_FAILS_DEV') || define('MIG_MAX_FAILS_DEV', 5);
defined('MIG_WINDOW_SEC')    || define('MIG_WINDOW_SEC', 900);

const MIG_ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

function mig_connect(): PDO
{
    require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'db_config.php';
    $pdo = new PDO(
        'mysql:host=' . $servername . ';dbname=' . $db . ';charset=utf8mb4',
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $pdo;
}

function mig_now(): string
{
    return gmdate('Y-m-d H:i:s');
}

function mig_is_open(PDO $pdo, bool $lock = false): bool
{
    $sql = 'SELECT migration_open FROM migration_settings WHERE setting_id = 1'
        . ($lock ? mig_for_update($pdo) : '');
    $s = $pdo->query($sql);
    $enabled = $s->fetchColumn();
    return $enabled !== false && (int)$enabled === 1;
}

function mig_today(): string
{
    return (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
}

function mig_for_update(PDO $pdo): string
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
}

function mig_account_exists(PDO $pdo, int $appRowId, bool $lock = false): bool
{
    $sql = 'SELECT rowid FROM `user` WHERE rowid = ?' . ($lock ? mig_for_update($pdo) : '');
    $s = $pdo->prepare($sql);
    $s->execute([$appRowId]);
    return $s->fetchColumn() !== false;
}

function mig_account_active(PDO $pdo, int $appRowId, ?string $today = null, bool $lock = false): bool
{
    $today = $today ?? mig_today();
    $s = $pdo->prepare(
        'SELECT ut.expiry_date
           FROM `user` u
           JOIN user_trial ut ON ut.phone = u.phone AND ut.imei = u.imei
          WHERE u.rowid = ?
          ORDER BY ut.expiry_date DESC
          LIMIT 1' . ($lock ? mig_for_update($pdo) : '')
    );
    $s->execute([$appRowId]);
    $expiry = $s->fetchColumn();
    return $expiry !== false && $expiry !== null && (string)$expiry >= $today;
}

function mig_is_migrated(PDO $pdo, int $appRowId): bool
{
    $s = $pdo->prepare('SELECT 1 FROM migration_log WHERE app_row_id = ?');
    $s->execute([$appRowId]);
    return $s->fetchColumn() !== false;
}

function mig_generate_code(): string
{
    $code = '';
    for ($i = 0; $i < 8; $i++) {
        $code .= MIG_ALPHABET[random_int(0, 31)];
    }
    return $code;
}

function mig_format(string $code): string
{
    return substr($code, 0, 4) . '-' . substr($code, 4);
}

function mig_normalize(string $input): string
{
    $normalized = strtoupper(preg_replace('/[\s\-]+/', '', $input));
    return strtr($normalized, ['O' => '0', 'I' => '1', 'L' => '1']);
}

function mig_valid_code(string $code): bool
{
    return (bool)preg_match('/^[0-9A-HJKMNP-TV-Z]{8}$/', $code);
}

function mig_valid_android_id(string $androidId): bool
{
    return (bool)preg_match('/\A[a-f0-9]{16}\z/i', $androidId);
}

function mig_is_code_collision(PDOException $exception): bool
{
    $details = isset($exception->errorInfo[2]) ? (string)$exception->errorInfo[2] : '';
    return stripos($details, 'uq_code') !== false
        || strpos($details, 'UNIQUE constraint failed: migration_codes.code') !== false;
}

/**
 * Issue/reuse a code for a trusted user.rowid. Do not pass an ID supplied by
 * an unauthenticated client.
 */
function mig_code_for(PDO $pdo, int $appRowId): ?string
{
    $pdo->beginTransaction();
    try {
        if (!mig_is_open($pdo, true)
            || !mig_account_exists($pdo, $appRowId, true)
            || !mig_account_active($pdo, $appRowId, null, true)
            || mig_is_migrated($pdo, $appRowId)) {
            $pdo->commit();
            return null;
        }

        $now = mig_now();
        $s = $pdo->prepare('SELECT imei FROM `user` WHERE rowid = ?');
        $s->execute([$appRowId]);
        $currentImei = $s->fetchColumn();
        if ($currentImei === false) {
            throw new RuntimeException('Account has no legacy device identifier.');
        }

        $s = $pdo->prepare(
            'SELECT code, old_imei FROM migration_codes
              WHERE app_row_id = ? AND used_at IS NULL AND expires_at > ?'
        );
        $s->execute([$appRowId, $now]);
        $existing = $s->fetch(PDO::FETCH_ASSOC);
        if ($existing !== false && $existing['old_imei'] === null) {
            $pdo->prepare(
                'UPDATE migration_codes SET old_imei = ? WHERE app_row_id = ? AND used_at IS NULL'
            )->execute([$currentImei, $appRowId]);
            $pdo->commit();
            return (string)$existing['code'];
        }
        if ($existing !== false && (string)$existing['old_imei'] === (string)$currentImei) {
            $pdo->commit();
            return (string)$existing['code'];
        }

        $pdo->prepare(
            'DELETE FROM migration_codes WHERE app_row_id = ? AND used_at IS NULL'
        )->execute([$appRowId]);

        $expiresAt = gmdate('Y-m-d H:i:s', time() + MIG_CODE_TTL_DAYS * 86400);
        for ($try = 0; $try < 5; $try++) {
            $code = mig_generate_code();
            try {
                $pdo->prepare(
                    'INSERT INTO migration_codes (app_row_id, code, old_imei, expires_at, created_at)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([$appRowId, $code, $currentImei, $expiresAt, $now]);
                $pdo->commit();
                return $code;
            } catch (PDOException $exception) {
                if (!mig_is_code_collision($exception)) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Unable to allocate a unique migration code.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/** Issue a code only for the legacy IMEI that authenticated this request. */
function mig_code_for_legacy_imei(PDO $pdo, string $legacyImei): ?string
{
    $s = $pdo->prepare('SELECT rowid FROM `user` WHERE imei = ?');
    $s->execute([$legacyImei]);
    $appRowId = $s->fetchColumn();
    return $appRowId === false ? null : mig_code_for($pdo, (int)$appRowId);
}

function mig_banner(PDO $pdo, int $appRowId): string
{
    $code = mig_code_for($pdo, $appRowId);
    if ($code === null) {
        return '';
    }
    return 'New app available. To move your account, install it and enter code '
        . mig_format($code) . '. Do not share this code.';
}

function mig_banner_for_legacy_imei(PDO $pdo, string $legacyImei): string
{
    $code = mig_code_for_legacy_imei($pdo, $legacyImei);
    return $code === null ? '' : mig_banner_text($code);
}

function mig_banner_text(string $code): string
{
    return 'New app available. To move your account, install it and enter code '
        . mig_format($code) . '. Do not share this code.';
}

function mig_log(PDO $pdo, string $ip, string $deviceHash, bool $ok): void
{
    $pdo->prepare(
        'INSERT INTO migration_attempts (ip, device_hash, ok, created_at) VALUES (?, ?, ?, ?)'
    )->execute([$ip, $deviceHash, $ok ? 1 : 0, mig_now()]);
}

function mig_revoke_legacy_imei(PDO $pdo, int $appRowId, string $oldImei): string
{
    $replacement = 'revoked_' . bin2hex(random_bytes(16));
    $s = $pdo->prepare('UPDATE `user` SET imei = ? WHERE rowid = ? AND imei = ?');
    $s->execute([$replacement, $appRowId, $oldImei]);
    if ($s->rowCount() !== 1) {
        throw new RuntimeException('Could not revoke the legacy device identifier.');
    }
    $pdo->prepare('UPDATE user_trial SET imei = ? WHERE imei = ?')
        ->execute([$replacement, $oldImei]);
    return $replacement;
}

/** Claim a code by replacing the account's legacy key with the new Android ID. */
function mig_claim(PDO $pdo, string $codeInput, string $newAndroidId, string $ip, string $model = ''): array
{
    $newAndroidId = strtolower(trim($newAndroidId));
    if (!mig_valid_android_id($newAndroidId)) {
        return ['ok' => false, 'error' => 'bad_android_id'];
    }
    $androidIdHash = hash('sha256', $newAndroidId);

    $s = $pdo->prepare(
        'SELECT ml.app_row_id
           FROM migration_log ml
           JOIN `user` u ON u.rowid = ml.app_row_id AND u.imei = ml.new_android_id
          WHERE ml.new_android_id = ?'
    );
    $s->execute([$newAndroidId]);
    $existingId = $s->fetchColumn();
    if ($existingId !== false) {
        return ['ok' => true, 'app_row_id' => (int)$existingId, 'already' => true];
    }

    $since = gmdate('Y-m-d H:i:s', time() - MIG_WINDOW_SEC);
    $q = $pdo->prepare(
        'SELECT COUNT(*) FROM migration_attempts WHERE ok = 0 AND created_at > ? AND ip = ?'
    );
    $q->execute([$since, $ip]);
    $failsIp = (int)$q->fetchColumn();
    $q = $pdo->prepare(
        'SELECT COUNT(*) FROM migration_attempts WHERE ok = 0 AND created_at > ? AND device_hash = ?'
    );
    $q->execute([$since, $androidIdHash]);
    $failsDevice = (int)$q->fetchColumn();
    if ($failsIp >= MIG_MAX_FAILS_IP || $failsDevice >= MIG_MAX_FAILS_DEV) {
        return ['ok' => false, 'error' => 'rate_limited'];
    }

    $code = mig_normalize($codeInput);
    if (!mig_valid_code($code)) {
        mig_log($pdo, $ip, $androidIdHash, false);
        return ['ok' => false, 'error' => 'invalid_code'];
    }

    $now = mig_now();
    try {
        $pdo->beginTransaction();
        if (!mig_is_open($pdo, true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'migration_closed'];
        }

        $s = $pdo->prepare(
            'SELECT app_row_id, old_imei FROM migration_codes
              WHERE code = ? AND used_at IS NULL AND expires_at > ?'
        );
        $s->execute([$code, $now]);
        $codeRow = $s->fetch(PDO::FETCH_ASSOC);
        if ($codeRow === false) {
            $pdo->rollBack();
            mig_log($pdo, $ip, $androidIdHash, false);
            return ['ok' => false, 'error' => 'invalid_code'];
        }
        $appRowId = (int)$codeRow['app_row_id'];
        if (!mig_account_exists($pdo, $appRowId, true)) {
            $pdo->rollBack();
            mig_log($pdo, $ip, $androidIdHash, false);
            return ['ok' => false, 'error' => 'invalid_code'];
        }

        $s = $pdo->prepare('SELECT imei FROM `user` WHERE rowid = ?');
        $s->execute([$appRowId]);
        $oldAndroidId = $s->fetchColumn();
        if ($oldAndroidId === false) {
            throw new RuntimeException('Account disappeared during device migration.');
        }
        if ($codeRow['old_imei'] !== null && (string)$codeRow['old_imei'] !== (string)$oldAndroidId) {
            $pdo->rollBack();
            mig_log($pdo, $ip, $androidIdHash, false);
            return ['ok' => false, 'error' => 'invalid_code'];
        }
        if ($codeRow['old_imei'] === null) {
            $pdo->prepare(
                'UPDATE migration_codes SET old_imei = ? WHERE code = ? AND used_at IS NULL'
            )->execute([$oldAndroidId, $code]);
        }
        if (!mig_account_active($pdo, $appRowId, null, true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'subscription_expired'];
        }
        if (mig_is_migrated($pdo, $appRowId)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'invalid_code'];
        }

        $collisionQuery = $pdo->prepare(
            'SELECT rowid, imei FROM `user` WHERE imei = ?' . mig_for_update($pdo)
        );
        $collisionQuery->execute([$newAndroidId]);
        $collision = $collisionQuery->fetch(PDO::FETCH_ASSOC);
        $displacedRowId = null;
        $displacedAndroidId = null;
        $alreadyLinked = $collision !== false && (int)$collision['rowid'] === $appRowId;

        if ($collision !== false && !$alreadyLinked) {
            $displacedRowId = (int)$collision['rowid'];
            $displacedAndroidId = (string)$collision['imei'];
            if (mig_account_active($pdo, $displacedRowId, null, true)) {
                $pdo->rollBack();
                mig_log($pdo, $ip, $androidIdHash, false);
                return ['ok' => false, 'error' => 'device_in_use'];
            }
            mig_revoke_legacy_imei($pdo, $displacedRowId, $displacedAndroidId);
        }

        $useCode = $pdo->prepare(
            'UPDATE migration_codes SET used_at = ?
              WHERE code = ? AND used_at IS NULL AND expires_at > ?'
        );
        $useCode->execute([$now, $code, $now]);
        if ($useCode->rowCount() !== 1) {
            $pdo->rollBack();
            mig_log($pdo, $ip, $androidIdHash, false);
            return ['ok' => false, 'error' => 'invalid_code'];
        }

        if (!$alreadyLinked) {
            $updateUser = $pdo->prepare(
                'UPDATE `user` SET imei = ? WHERE rowid = ? AND imei = ?'
            );
            $updateUser->execute([$newAndroidId, $appRowId, $oldAndroidId]);
            if ($updateUser->rowCount() !== 1) {
                throw new RuntimeException('Could not link the new Android ID to the account.');
            }
            $pdo->prepare('UPDATE user_trial SET imei = ? WHERE imei = ?')
                ->execute([$newAndroidId, $oldAndroidId]);
        }

        $pdo->prepare(
            'INSERT INTO migration_log
                (app_row_id, old_android_id, new_android_id, migrated_at, ip, device_model,
                 displaced_app_row_id, displaced_android_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $appRowId,
            $oldAndroidId,
            $newAndroidId,
            $now,
            $ip,
            substr($model, 0, 100),
            $displacedRowId,
            $displacedAndroidId,
        ]);

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    mig_log($pdo, $ip, $androidIdHash, true);
    return [
        'ok' => true,
        'app_row_id' => $appRowId,
        'already' => $alreadyLinked,
        'displaced_app_row_id' => $displacedRowId,
    ];
}
