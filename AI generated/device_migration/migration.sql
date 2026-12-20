-- Additive tables for the current DSJV schema:
--   account key: user.rowid
--   stored Android ID: user.imei (NOT NULL primary key)
--   subscription expiry: user_trial.expiry_date
--
-- The new app's Settings.Secure.ANDROID_ID replaces the legacy value in user.imei.
-- This field is the app's Android ID, not a hardware IMEI.

CREATE TABLE IF NOT EXISTS migration_settings (
  setting_id TINYINT NOT NULL,
  migration_open TINYINT(1) NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL,
  updated_by_phone VARCHAR(20) NULL,
  PRIMARY KEY (setting_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO migration_settings (setting_id, migration_open, updated_at, updated_by_phone)
VALUES (1, 0, UTC_TIMESTAMP(), NULL)
ON DUPLICATE KEY UPDATE setting_id = VALUES(setting_id);

CREATE TABLE IF NOT EXISTS migration_codes (
  app_row_id INT NOT NULL,
  code CHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  old_imei VARCHAR(48) NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (app_row_id),
  UNIQUE KEY uq_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add old_imei to an existing migration_codes table when this script is rerun
-- after an earlier version of the migration schema was installed.
SET @migration_old_imei_exists = (
  SELECT COUNT(*)
    FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME = 'migration_codes'
     AND COLUMN_NAME = 'old_imei'
);
SET @migration_old_imei_sql = IF(
  @migration_old_imei_exists = 0,
  'ALTER TABLE migration_codes ADD COLUMN old_imei VARCHAR(48) NULL AFTER code',
  'SELECT 1'
);
PREPARE migration_old_imei_stmt FROM @migration_old_imei_sql;
EXECUTE migration_old_imei_stmt;
DEALLOCATE PREPARE migration_old_imei_stmt;

UPDATE migration_codes mc
JOIN `user` u ON u.rowid = mc.app_row_id
   SET mc.old_imei = u.imei
 WHERE mc.old_imei IS NULL
   AND mc.used_at IS NULL;

CREATE TABLE IF NOT EXISTS migration_log (
  id BIGINT NOT NULL AUTO_INCREMENT,
  app_row_id INT NOT NULL,
  old_android_id VARCHAR(48) NOT NULL,
  new_android_id VARCHAR(48) NOT NULL,
  migrated_at DATETIME NOT NULL,
  ip VARCHAR(45) NULL,
  device_model VARCHAR(100) NULL,
  displaced_app_row_id INT NULL,
  displaced_android_id VARCHAR(48) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_migration_app_row (app_row_id),
  KEY idx_new_android_id (new_android_id),
  KEY idx_displaced_app_row (displaced_app_row_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- If an older migration_attempts table exists without the `ok` column,
-- preserve it as migration_attempts_legacy before creating the new schema.
SET @migration_attempts_exists = (
  SELECT COUNT(*)
    FROM information_schema.TABLES
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME = 'migration_attempts'
);
SET @migration_attempts_has_ok = (
  SELECT COUNT(*)
    FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME = 'migration_attempts'
     AND COLUMN_NAME = 'ok'
);
SET @migration_attempts_rename_sql = IF(
  @migration_attempts_exists = 1 AND @migration_attempts_has_ok = 0,
  'RENAME TABLE migration_attempts TO migration_attempts_legacy',
  'SELECT 1'
);
PREPARE migration_attempts_rename_stmt FROM @migration_attempts_rename_sql;
EXECUTE migration_attempts_rename_stmt;
DEALLOCATE PREPARE migration_attempts_rename_stmt;

CREATE TABLE IF NOT EXISTS migration_attempts (
  id BIGINT NOT NULL AUTO_INCREMENT,
  ip VARCHAR(45) NOT NULL,
  device_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  ok TINYINT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_ip_created (ip, created_at),
  KEY idx_device_created (device_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
