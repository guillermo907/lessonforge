-- Run once for an existing installation. Safe to import again.
SET @showcase_sql = IF(
  EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE()
         AND table_name='forge_growth_settings' AND column_name='showcase_layout'),
  'SELECT 1', 'ALTER TABLE forge_growth_settings ADD COLUMN showcase_layout VARCHAR(12) NOT NULL DEFAULT ''carousel'''
);
PREPARE showcase_statement FROM @showcase_sql;
EXECUTE showcase_statement;
DEALLOCATE PREPARE showcase_statement;
