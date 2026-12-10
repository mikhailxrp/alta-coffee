CREATE TABLE IF NOT EXISTS mail_settings (
    id                 INTEGER PRIMARY KEY CHECK (id = 1),
    is_enabled         INTEGER NOT NULL DEFAULT 0 CHECK (is_enabled IN (0, 1)),
    host               TEXT    NOT NULL DEFAULT '',
    port               INTEGER NOT NULL DEFAULT 465,
    encryption         TEXT    NOT NULL DEFAULT 'ssl' CHECK (encryption IN ('ssl', 'tls', 'none')),
    username           TEXT    NOT NULL DEFAULT '',
    password_encrypted TEXT    NOT NULL DEFAULT '',
    from_email         TEXT    NOT NULL DEFAULT '',
    from_name          TEXT    NOT NULL DEFAULT 'Альта-Кофе',
    recipients         TEXT    NOT NULL DEFAULT '',
    notify_orders      INTEGER NOT NULL DEFAULT 1 CHECK (notify_orders IN (0, 1)),
    notify_questions   INTEGER NOT NULL DEFAULT 1 CHECK (notify_questions IN (0, 1)),
    updated_at         TEXT    NOT NULL
);

INSERT OR IGNORE INTO mail_settings (id, updated_at) VALUES (1, '1970-01-01 00:00:00');

CREATE TABLE IF NOT EXISTS mail_log (
    id         INTEGER PRIMARY KEY,
    kind       TEXT NOT NULL CHECK (kind IN ('order', 'question', 'test')),
    recipients TEXT NOT NULL,
    subject    TEXT NOT NULL,
    status     TEXT NOT NULL CHECK (status IN ('sent', 'failed')),
    error      TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_mail_log_created ON mail_log (created_at);
