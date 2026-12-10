CREATE TABLE IF NOT EXISTS mail_templates (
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

CREATE TABLE IF NOT EXISTS campaigns (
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

CREATE TABLE IF NOT EXISTS campaign_recipients (
    id            INTEGER PRIMARY KEY,
    campaign_id   INTEGER NOT NULL REFERENCES campaigns (id) ON DELETE CASCADE,
    subscriber_id INTEGER REFERENCES subscribers (id) ON DELETE SET NULL,
    email         TEXT    NOT NULL,
    status        TEXT    NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'sent', 'failed', 'skipped')),
    error         TEXT    NOT NULL DEFAULT '',
    sent_at       TEXT,
    UNIQUE (campaign_id, email)
);
CREATE INDEX IF NOT EXISTS idx_campaign_recipients_status ON campaign_recipients (campaign_id, status);

ALTER TABLE subscribers ADD COLUMN unsubscribe_token TEXT;
ALTER TABLE subscribers ADD COLUMN unsubscribed_at TEXT;
UPDATE subscribers SET unsubscribe_token = lower(hex(randomblob(16))) WHERE unsubscribe_token IS NULL;
CREATE UNIQUE INDEX IF NOT EXISTS idx_subscribers_unsubscribe_token ON subscribers (unsubscribe_token);

INSERT INTO mail_templates (
    name, style, is_system, subject, preheader, badge, heading, body, button_text, button_url, created_at, updated_at
) VALUES
(
    'Акция',
    'sale',
    1,
    '[Название акции] в Альта-Кофе',
    '[Коротко: что, на сколько дешевле, до какого числа]',
    'Акция',
    '[Что и на сколько дешевле]',
    '[Условия: на что скидка, размер, сроки].' || char(10) || char(10) || 'Ждём тебя на {address}, ежедневно {opening_hours}.',
    'Выбрать кофе',
    '/#hits',
    '2026-01-01 00:00:00',
    '2026-01-01 00:00:00'
),
(
    'Промо',
    'promo',
    1,
    'Скидка {discount_percent}% на первый кофе — промокод внутри',
    'Назови промокод бариста у стойки',
    'Промокод',
    'Первый кофе со скидкой {discount_percent}%',
    'Назови бариста промокод {promo_code} — скидка {discount_percent}% на первую чашку.' || char(10) || char(10) || 'Ждём тебя на {address}, ежедневно {opening_hours}.',
    'Как нас найти',
    '/#contacts',
    '2026-01-01 00:00:00',
    '2026-01-01 00:00:00'
),
(
    'Новости',
    'news',
    1,
    '[Тема новости] — новости Альта-Кофе',
    '[Одна фраза о главном]',
    'Новости',
    '[Заголовок новости]',
    '[Что нового: лот, напиток или изменение графика — коротко и с фактами].' || char(10) || char(10) || 'Заходи на {address}, мы работаем ежедневно {opening_hours}.',
    'Открыть сайт',
    '/',
    '2026-01-01 00:00:00',
    '2026-01-01 00:00:00'
);
