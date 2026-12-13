-- Morpix Digital database schema
-- Import into the morpix_digital database (phpMyAdmin > Import).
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