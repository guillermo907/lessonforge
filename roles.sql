SET @add_role = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='users' AND column_name='role'),
 'SELECT 1', 'ALTER TABLE users ADD COLUMN `role` ENUM(''teacher'',''admin'',''master_admin'') NOT NULL DEFAULT ''teacher''');
PREPARE role_change FROM @add_role;
EXECUTE role_change;
DEALLOCATE PREPARE role_change;
-- Assign master_admin explicitly to the verified owner in your own database.
CREATE TABLE IF NOT EXISTS google_accounts (
 subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL UNIQUE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
