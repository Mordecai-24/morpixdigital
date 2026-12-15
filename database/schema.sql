-- Morpix Digital database schema
-- Import into the morpix_digital database (phpMyAdmin > Import).
-- Safe to import again: existing tables are left untouched.
-- Tables are added step by step as each feature is built.

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- Portfolio projects (managed from the admin dashboard)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS portfolio_projects (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title         VARCHAR(150) NOT NULL,
    description   VARCHAR(500) NOT NULL,
    image_path    VARCHAR(255) NULL DEFAULT NULL COMMENT 'Path inside public/uploads, e.g. portfolio/abc123.jpg',
    website_url   VARCHAR(500) NULL DEFAULT NULL,
    is_featured   TINYINT(1) NOT NULL DEFAULT 0,
    is_published  TINYINT(1) NOT NULL DEFAULT 1,
    sort_order    INT NOT NULL DEFAULT 0,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_portfolio_listing (is_published, is_featured, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Customer inquiries from the contact form
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS inquiries (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(190) NOT NULL,
    phone       VARCHAR(30) NULL DEFAULT NULL,
    service     VARCHAR(50) NOT NULL,
    message     TEXT NOT NULL,
    status      ENUM('new', 'in_progress', 'closed') NOT NULL DEFAULT 'new',
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    ip_hash     CHAR(64) NULL DEFAULT NULL COMMENT 'Keyed hash of the visitor IP, never the raw address',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_inquiries_read (is_read),
    KEY idx_inquiries_status_date (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Rate limiting counters (one row per action + visitor, hashed)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rate_limits (
    rate_key      CHAR(64) NOT NULL,
    action        VARCHAR(40) NOT NULL,
    hits          INT UNSIGNED NOT NULL DEFAULT 1,
    window_start  DATETIME NOT NULL,
    PRIMARY KEY (rate_key),
    KEY idx_rate_limits_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Log of emails the website tried to send.
-- "accepted" means the SMTP server accepted the message. It does NOT prove delivery.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS email_logs (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email_type     VARCHAR(40) NOT NULL,
    recipient      VARCHAR(255) NOT NULL,
    subject        VARCHAR(255) NOT NULL,
    status         ENUM('accepted', 'failed') NOT NULL,
    error_message  VARCHAR(500) NULL DEFAULT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_email_logs_type_date (email_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- Blog categories
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS blog_categories (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(80) NOT NULL,
    slug        VARCHAR(100) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_blog_categories_name (name),
    UNIQUE KEY uq_blog_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Blog posts. "content" is sanitized HTML.
-- A post is public only when status = 'published' AND published_at <= now.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS blog_posts (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id         INT UNSIGNED NOT NULL,
    title               VARCHAR(200) NOT NULL,
    slug                VARCHAR(200) NOT NULL,
    excerpt             VARCHAR(300) NOT NULL,
    content             MEDIUMTEXT NOT NULL,
    featured_image      VARCHAR(255) NULL DEFAULT NULL COMMENT 'Path inside public/uploads, e.g. blog/abc123.jpg',
    featured_image_alt  VARCHAR(200) NULL DEFAULT NULL,
    author_name         VARCHAR(100) NOT NULL DEFAULT 'Morpix Digital',
    status              ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    published_at        DATETIME NULL DEFAULT NULL,
    seo_title           VARCHAR(70) NULL DEFAULT NULL,
    meta_description    VARCHAR(170) NULL DEFAULT NULL,
    canonical_url       VARCHAR(500) NULL DEFAULT NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_blog_posts_slug (slug),
    KEY idx_blog_posts_listing (status, published_at),
    KEY idx_blog_posts_category (category_id, status, published_at),
    CONSTRAINT fk_blog_posts_category FOREIGN KEY (category_id)
        REFERENCES blog_categories (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Newsletter subscribers (double opt-in)
-- Only 'active' subscribers ever receive newsletters.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email                     VARCHAR(190) NOT NULL,
    status                    ENUM('pending', 'active', 'unsubscribed') NOT NULL DEFAULT 'pending',
    confirm_token_hash        CHAR(64) NULL DEFAULT NULL COMMENT 'SHA-256 of the emailed token, never the token itself',
    confirm_token_expires_at  DATETIME NULL DEFAULT NULL,
    confirmation_sent_at      DATETIME NULL DEFAULT NULL,
    source                    VARCHAR(30) NOT NULL DEFAULT 'website',
    signup_ip_hash            CHAR(64) NULL DEFAULT NULL COMMENT 'Keyed hash of the IP at sign-up, never the raw address',
    created_at                TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmed_at              DATETIME NULL DEFAULT NULL,
    unsubscribed_at           DATETIME NULL DEFAULT NULL,
    updated_at                TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_newsletter_email (email),
    UNIQUE KEY uq_newsletter_confirm_token (confirm_token_hash),
    KEY idx_newsletter_status (status, confirmed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Administrators (accounts are created with bin/create-admin.php)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email          VARCHAR(190) NOT NULL,
    name           VARCHAR(100) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    is_active      TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at  DATETIME NULL DEFAULT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;