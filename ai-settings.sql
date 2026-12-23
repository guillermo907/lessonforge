-- Run once on an existing Chalkraft database before uploading the new code.
-- The five columns are added together. Safe to re-run after a successful upgrade.
SET @upgrade_ai = IF(EXISTS(
    SELECT 1 FROM information_schema.columns
    WHERE table_schema=DATABASE() AND table_name='generations' AND column_name='reasoning_effort'
), 'SELECT 1', 'ALTER TABLE generations
    ADD COLUMN reasoning_effort VARCHAR(12) NULL,
    ADD COLUMN max_output_tokens INT UNSIGNED NULL,
    ADD COLUMN cache_hit TINYINT UNSIGNED NULL,
    ADD COLUMN cached_input_tokens INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN cache_write_tokens INT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX generation_report(created_at)');
PREPARE upgrade_ai FROM @upgrade_ai;
EXECUTE upgrade_ai;
DEALLOCATE PREPARE upgrade_ai;

-- Each change is a new row. The latest id per key provides the current value.
CREATE TABLE IF NOT EXISTS ai_settings (
 id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
 setting_key VARCHAR(64) CHARACTER SET ascii NOT NULL,
 setting_value VARCHAR(150) NOT NULL,
 previous_value VARCHAR(150) NOT NULL,
 changed_by BIGINT UNSIGNED NULL,
 changed_email VARCHAR(254) CHARACTER SET ascii NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX current_setting(setting_key,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A stable row serializes concurrent saves, including the first one.
INSERT IGNORE INTO ai_settings (id,setting_key,setting_value,previous_value) VALUES(1,'_lock','','');
