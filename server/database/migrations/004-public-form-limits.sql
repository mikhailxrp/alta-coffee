CREATE TABLE public_form_limits (
    form_type         TEXT NOT NULL CHECK (form_type IN ('order', 'question', 'subscribe')),
    ip_hash           TEXT NOT NULL,
    window_started_at INTEGER NOT NULL,
    attempts          INTEGER NOT NULL CHECK (attempts > 0),
    PRIMARY KEY (form_type, ip_hash)
);
CREATE INDEX idx_public_form_limits_window ON public_form_limits (window_started_at);
