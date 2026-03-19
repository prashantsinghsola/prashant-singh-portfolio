-- ============================================
--  schema.sql — Run this ONCE to set up the DB
-- ============================================

CREATE DATABASE IF NOT EXISTS portfolio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE portfolio_db;

-- Projects table
CREATE TABLE IF NOT EXISTS projects (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150)  NOT NULL,
    description TEXT          NOT NULL,
    emoji       VARCHAR(10)   DEFAULT '🚀',
    image_url   VARCHAR(255)  DEFAULT '',
    live_url    VARCHAR(255)  DEFAULT '',
    github_url  VARCHAR(255)  DEFAULT '',
    tags        VARCHAR(300)  DEFAULT '',   -- comma-separated e.g. "PHP,MySQL,Bootstrap"
    featured    TINYINT(1)    DEFAULT 0,
    sort_order  INT           DEFAULT 0,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- Skills table
CREATE TABLE IF NOT EXISTS skills (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    category    VARCHAR(100) NOT NULL,
    category_icon VARCHAR(10) DEFAULT '⚡',
    name        VARCHAR(100) NOT NULL,
    percentage  INT          NOT NULL CHECK (percentage BETWEEN 0 AND 100),
    sort_order  INT          DEFAULT 0
);

-- Messages (contact form)
CREATE TABLE IF NOT EXISTS messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    subject    VARCHAR(200) DEFAULT '',
    message    TEXT         NOT NULL,
    is_read    TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- Admin users
CREATE TABLE IF NOT EXISTS admins (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    username     VARCHAR(60)  NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL,   -- bcrypt hash
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ─── Seed data ───────────────────────────────

INSERT INTO projects (title, description, emoji, tags, live_url, github_url, featured, sort_order) VALUES
('E-Commerce Platform', 'A full-stack shopping app with cart, checkout, and admin panel built with PHP & MySQL.', '🛒', 'PHP,MySQL,Bootstrap,jQuery', 'https://example.com', 'https://github.com', 1, 1),
('Blog CMS', 'Custom content management system with markdown support, tags, and SEO tools.', '✍️', 'PHP,SQLite,TailwindCSS', '', 'https://github.com', 1, 2),
('REST API', 'RESTful API with JWT authentication, rate limiting, and full documentation.', '⚡', 'PHP,MySQL,JWT', '', 'https://github.com', 0, 3),
('Portfolio Builder', 'Drag-and-drop portfolio generator that exports static HTML sites.', '🎨', 'PHP,JavaScript,CSS', 'https://example.com', 'https://github.com', 0, 4);

INSERT INTO skills (category, category_icon, name, percentage, sort_order) VALUES
('Backend', '⚙️', 'PHP 8+',    92, 1),
('Backend', '⚙️', 'MySQL',     88, 2),
('Backend', '⚙️', 'Laravel',   80, 3),
('Backend', '⚙️', 'Node.js',   72, 4),
('Frontend', '🎨', 'HTML/CSS',  95, 1),
('Frontend', '🎨', 'JavaScript',85, 2),
('Frontend', '🎨', 'React',     75, 3),
('Frontend', '🎨', 'TailwindCSS',82, 4),
('Tools', '🛠️', 'Git/GitHub',  90, 1),
('Tools', '🛠️', 'Docker',      65, 2),
('Tools', '🛠️', 'Linux/CLI',   78, 3),
('Tools', '🛠️', 'Figma',       70, 4);

-- Default admin: username=admin  password=admin123  (CHANGE IN PRODUCTION!)
INSERT INTO admins (username, password) VALUES
('admin', '$2y$12$xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
-- Replace the hash above with: password_hash('admin123', PASSWORD_BCRYPT)
