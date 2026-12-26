-- Add editable theme palettes without changing existing preferences or resources.
CREATE TABLE IF NOT EXISTS forge_theme_palettes (
 theme VARCHAR(32) PRIMARY KEY,
 palette TEXT NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 updated_by BIGINT UNSIGNED NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS forge_site_appearance (
 id TINYINT UNSIGNED PRIMARY KEY,
 settings TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
