CREATE TABLE admins (
    id            INTEGER PRIMARY KEY,
    login         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    created_at    TEXT    NOT NULL
);

CREATE TABLE login_attempts (
    id           INTEGER PRIMARY KEY,
    ip           TEXT NOT NULL,
    attempted_at TEXT NOT NULL
);
CREATE INDEX idx_login_attempts_ip ON login_attempts (ip, attempted_at);

CREATE TABLE public_form_limits (
    form_type         TEXT NOT NULL CHECK (form_type IN ('order', 'question', 'subscribe')),
    ip_hash           TEXT NOT NULL,
    window_started_at INTEGER NOT NULL,
    attempts          INTEGER NOT NULL CHECK (attempts > 0),
    PRIMARY KEY (form_type, ip_hash)
);
CREATE INDEX idx_public_form_limits_window ON public_form_limits (window_started_at);

CREATE TABLE site_settings (
    id                         INTEGER PRIMARY KEY CHECK (id = 1),
    address_street             TEXT    NOT NULL,
    address_note               TEXT    NOT NULL,
    address_area               TEXT    NOT NULL,
    address_city               TEXT    NOT NULL,
    opens_at                   TEXT    NOT NULL,
    closes_at                  TEXT    NOT NULL,
    phone                      TEXT    NOT NULL,
    email                      TEXT    NOT NULL,
    telegram_url               TEXT    NOT NULL,
    vk_url                     TEXT    NOT NULL,
    subscribe_discount_percent INTEGER NOT NULL,
    promo_code                 TEXT    NOT NULL,
    rating_value               REAL    NOT NULL,
    rating_count               INTEGER NOT NULL,
    updated_at                 TEXT    NOT NULL
);

CREATE TABLE products (
    id           INTEGER PRIMARY KEY,
    category     TEXT    NOT NULL CHECK (category IN ('drinks', 'beans', 'merch')),
    title        TEXT    NOT NULL,
    badge        TEXT    NOT NULL DEFAULT '',
    variant      TEXT    NOT NULL DEFAULT '',
    description  TEXT    NOT NULL,
    price        INTEGER NOT NULL CHECK (price > 0),
    image_path   TEXT    NOT NULL,
    image_alt    TEXT    NOT NULL,
    image_width  INTEGER NOT NULL,
    image_height INTEGER NOT NULL,
    sort_order   INTEGER NOT NULL,
    is_published INTEGER NOT NULL DEFAULT 1 CHECK (is_published IN (0, 1)),
    created_at   TEXT    NOT NULL,
    updated_at   TEXT    NOT NULL
);
CREATE INDEX idx_products_category ON products (category, sort_order);

CREATE TABLE faq_items (
    id           INTEGER PRIMARY KEY,
    question     TEXT    NOT NULL,
    answer       TEXT    NOT NULL,
    sort_order   INTEGER NOT NULL,
    is_published INTEGER NOT NULL DEFAULT 1 CHECK (is_published IN (0, 1)),
    created_at   TEXT    NOT NULL,
    updated_at   TEXT    NOT NULL
);

CREATE TABLE reviews (
    id           INTEGER PRIMARY KEY,
    author_name  TEXT    NOT NULL,
    text         TEXT    NOT NULL,
    rating       INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    photo_path   TEXT    NOT NULL,
    photo_alt    TEXT    NOT NULL,
    photo_width  INTEGER NOT NULL,
    photo_height INTEGER NOT NULL,
    sort_order   INTEGER NOT NULL,
    is_published INTEGER NOT NULL DEFAULT 1 CHECK (is_published IN (0, 1)),
    created_at   TEXT    NOT NULL,
    updated_at   TEXT    NOT NULL
);

CREATE TABLE orders (
    id          INTEGER PRIMARY KEY,
    product_id  INTEGER REFERENCES products (id) ON DELETE SET NULL,
    item_title  TEXT    NOT NULL,
    item_price  INTEGER NOT NULL,
    category    TEXT    NOT NULL CHECK (category IN ('drinks', 'beans', 'merch')),
    pickup_at   TEXT    NOT NULL,
    note        TEXT    NOT NULL DEFAULT '',
    name        TEXT    NOT NULL,
    phone       TEXT    NOT NULL,
    status      TEXT    NOT NULL DEFAULT 'new'
                CHECK (status IN ('new', 'confirmed', 'done', 'cancelled')),
    created_at  TEXT    NOT NULL,
    updated_at  TEXT    NOT NULL
);
CREATE INDEX idx_orders_pickup ON orders (pickup_at);

CREATE TABLE order_comments (
    id           INTEGER PRIMARY KEY,
    order_id     INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
    admin_id     INTEGER REFERENCES admins (id) ON DELETE SET NULL,
    author_login TEXT    NOT NULL,
    body         TEXT    NOT NULL,
    created_at   TEXT    NOT NULL
);
CREATE INDEX idx_order_comments_order ON order_comments (order_id, created_at);

CREATE TABLE questions (
    id         INTEGER PRIMARY KEY,
    name       TEXT NOT NULL,
    contact    TEXT NOT NULL,
    message    TEXT NOT NULL,
    status     TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'answered')),
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE subscribers (
    id                INTEGER PRIMARY KEY,
    email             TEXT NOT NULL UNIQUE COLLATE NOCASE,
    unsubscribe_token TEXT UNIQUE,
    unsubscribed_at   TEXT,
    created_at        TEXT NOT NULL
);
CREATE UNIQUE INDEX idx_subscribers_unsubscribe_token ON subscribers (unsubscribe_token);

CREATE TABLE schema_migrations (
    name       TEXT PRIMARY KEY,
    applied_at TEXT NOT NULL
);

CREATE TABLE content_blocks (
    content_key TEXT PRIMARY KEY,
    value       TEXT NOT NULL,
    updated_at  TEXT NOT NULL
);

CREATE TABLE mail_settings (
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

CREATE TABLE mail_log (
    id         INTEGER PRIMARY KEY,
    kind       TEXT NOT NULL CHECK (kind IN ('order', 'question', 'test')),
    recipients TEXT NOT NULL,
    subject    TEXT NOT NULL,
    status     TEXT NOT NULL CHECK (status IN ('sent', 'failed')),
    error      TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL
);
CREATE INDEX idx_mail_log_created ON mail_log (created_at);

CREATE TABLE mail_templates (
    id           INTEGER PRIMARY KEY,
    name         TEXT    NOT NULL,
    style        TEXT    NOT NULL CHECK (style IN ('sale', 'promo', 'news', 'plain')),
    is_system    INTEGER NOT NULL DEFAULT 0 CHECK (is_system IN (0, 1)),
    subject      TEXT    NOT NULL,
    preheader    TEXT    NOT NULL DEFAULT '',
    badge        TEXT    NOT NULL DEFAULT '',
    heading      TEXT    NOT NULL,
    body         TEXT    NOT NULL,
    button_text  TEXT    NOT NULL DEFAULT '',
    button_url   TEXT    NOT NULL DEFAULT '',
    created_at   TEXT    NOT NULL,
    updated_at   TEXT    NOT NULL
);

CREATE TABLE campaigns (
    id                 INTEGER PRIMARY KEY,
    template_id        INTEGER REFERENCES mail_templates (id) ON DELETE SET NULL,
    name               TEXT    NOT NULL,
    style              TEXT    NOT NULL CHECK (style IN ('sale', 'promo', 'news', 'plain')),
    subject            TEXT    NOT NULL,
    preheader          TEXT    NOT NULL DEFAULT '',
    badge              TEXT    NOT NULL DEFAULT '',
    heading            TEXT    NOT NULL,
    body               TEXT    NOT NULL,
    button_text        TEXT    NOT NULL DEFAULT '',
    button_url         TEXT    NOT NULL DEFAULT '',
    status             TEXT    NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'sending', 'sent')),
    recipients_total   INTEGER NOT NULL DEFAULT 0,
    sent_count         INTEGER NOT NULL DEFAULT 0,
    failed_count       INTEGER NOT NULL DEFAULT 0,
    batch_locked_until TEXT,
    created_at         TEXT    NOT NULL,
    updated_at         TEXT    NOT NULL,
    started_at         TEXT,
    finished_at        TEXT
);

CREATE TABLE campaign_recipients (
    id            INTEGER PRIMARY KEY,
    campaign_id   INTEGER NOT NULL REFERENCES campaigns (id) ON DELETE CASCADE,
    subscriber_id INTEGER REFERENCES subscribers (id) ON DELETE SET NULL,
    email         TEXT    NOT NULL,
    status        TEXT    NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'sent', 'failed', 'skipped')),
    error         TEXT    NOT NULL DEFAULT '',
    sent_at       TEXT,
    UNIQUE (campaign_id, email)
);
CREATE INDEX idx_campaign_recipients_status ON campaign_recipients (campaign_id, status);
