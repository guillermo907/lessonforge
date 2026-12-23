-- Daily counters only. No video IDs, OAuth tokens or transcripts.
CREATE TABLE IF NOT EXISTS forge_transcript_usage (
 usage_day DATE NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 requests INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(usage_day, account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
