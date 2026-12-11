-- ---------------------------------------------------------------------
-- FEATURE TABLES (v3.1): settings, cities, favourites, coupons, packages,
-- deliveries, availability, notifications, payouts, verification,
-- disputes, audit log, password reset and login throttling.
-- ---------------------------------------------------------------------
CREATE TABLE settings (
    k  VARCHAR(50) PRIMARY KEY,
    v  VARCHAR(255) NOT NULL
);

CREATE TABLE cities (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    name   VARCHAR(80) NOT NULL UNIQUE,
    state  VARCHAR(80) NOT NULL
);

CREATE TABLE favourites (
    user_id    INT NOT NULL,
    item_type  ENUM('gig','service') NOT NULL,
    item_id    INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, item_type, item_id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE coupons (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(30) NOT NULL UNIQUE,
    kind          ENUM('percent','flat') NOT NULL,
    value         INT NOT NULL,
    min_order     INT NOT NULL DEFAULT 0,
    max_discount  INT NULL,
    valid_from    DATE NOT NULL,
    valid_until   DATE NOT NULL,
    usage_limit   INT NULL,
    used_count    INT NOT NULL DEFAULT 0,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_coupon_value CHECK (value > 0)
);

CREATE TABLE gig_packages (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    gig_id         INT NOT NULL,
    tier           ENUM('basic','standard','premium') NOT NULL,
    price          INT NOT NULL,
    delivery_days  INT NOT NULL,
    description    VARCHAR(255) NOT NULL DEFAULT '',
    UNIQUE KEY uq_gig_tier (gig_id, tier),
    FOREIGN KEY (gig_id) REFERENCES gigs(id) ON DELETE CASCADE
);

CREATE TABLE gig_addons (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    gig_id  INT NOT NULL,
    title   VARCHAR(80) NOT NULL,
    price   INT NOT NULL,
    FOREIGN KEY (gig_id) REFERENCES gigs(id) ON DELETE CASCADE
);

-- Digital gigs: the provider delivers work, the customer accepts it or asks for a revision.
CREATE TABLE deliveries (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,
    message       TEXT NOT NULL,
    link          VARCHAR(255) NULL,
    status        ENUM('submitted','accepted','revision_requested') NOT NULL DEFAULT 'submitted',
    feedback      TEXT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    responded_at  TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id)
);

-- Weekly working hours of a provider (weekday 1 = Monday ... 7 = Sunday). NULL times = day off.
CREATE TABLE provider_availability (
    provider_id  INT NOT NULL,
    weekday      TINYINT NOT NULL,
    start_time   TIME NULL,
    end_time     TIME NULL,
    PRIMARY KEY (provider_id, weekday),
    FOREIGN KEY (provider_id) REFERENCES users(id),
    CONSTRAINT chk_weekday CHECK (weekday BETWEEN 1 AND 7)
);

CREATE TABLE notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    message     VARCHAR(255) NOT NULL,
    link        VARCHAR(120) NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notif_user (user_id, is_read),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Emails are written here instead of being sent, so the demo works without a mail server.
CREATE TABLE email_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NULL,
    to_email    VARCHAR(190) NOT NULL,
    subject     VARCHAR(190) NOT NULL,
    body        TEXT NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE payouts (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    provider_id   INT NOT NULL,
    amount        INT NOT NULL,
    method        VARCHAR(100) NOT NULL,
    status        ENUM('requested','paid','rejected') NOT NULL DEFAULT 'requested',
    reference     VARCHAR(60) NULL,
    admin_note    VARCHAR(255) NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at  TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (provider_id) REFERENCES users(id),
    CONSTRAINT chk_payout_amount CHECK (amount > 0)
);

CREATE TABLE provider_verifications (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    provider_id   INT NOT NULL,
    doc_type      ENUM('aadhaar','pan','driving_license','voter_id') NOT NULL,
    file_path     VARCHAR(160) NOT NULL,
    status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    admin_note    VARCHAR(255) NULL,
    submitted_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at   TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (provider_id) REFERENCES users(id)
);

CREATE TABLE disputes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    opened_by    INT NOT NULL,
    reason       TEXT NOT NULL,
    status       ENUM('open','refunded','rejected') NOT NULL DEFAULT 'open',
    admin_note   VARCHAR(255) NULL,
    handled_by   INT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at  TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (opened_by) REFERENCES users(id)
);

CREATE TABLE audit_log (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    admin_id     INT NOT NULL,
    action       VARCHAR(60) NOT NULL,
    target_type  VARCHAR(30) NOT NULL,
    target_id    INT NULL,
    details      VARCHAR(255) NOT NULL DEFAULT '',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_created (created_at),
    FOREIGN KEY (admin_id) REFERENCES users(id)
);

CREATE TABLE password_resets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    token_hash  CHAR(64) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_reset_hash (token_hash),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE login_attempts (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(190) NOT NULL,
    ip          VARCHAR(45) NOT NULL,
    success     TINYINT(1) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempt (email, created_at)
);
