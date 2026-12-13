CREATE TABLE IF NOT EXISTS order_comments (
    id           INTEGER PRIMARY KEY,
    order_id     INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
    admin_id     INTEGER REFERENCES admins (id) ON DELETE SET NULL,
    author_login TEXT    NOT NULL,
    body         TEXT    NOT NULL,
    created_at   TEXT    NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_order_comments_order ON order_comments (order_id, created_at);
