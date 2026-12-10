CREATE TABLE IF NOT EXISTS content_blocks (
    content_key TEXT PRIMARY KEY,
    value       TEXT NOT NULL,
    updated_at  TEXT NOT NULL
);
