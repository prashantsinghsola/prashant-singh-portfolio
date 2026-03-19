-- ============================================
--  Portfolio Database Setup
--  Run this in phpMyAdmin or MySQL CLI
-- ============================================

CREATE DATABASE IF NOT EXISTS portfolio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE portfolio_db;

-- Projects Table
CREATE TABLE IF NOT EXISTS projects (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  description TEXT,
  tags        VARCHAR(300),
  emoji       VARCHAR(10) DEFAULT '💻',
  category    ENUM('web','api','app','tool') DEFAULT 'web',
  link        VARCHAR(500),
  github      VARCHAR(500),
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Skills Table
CREATE TABLE IF NOT EXISTS skills (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  percentage  TINYINT UNSIGNED DEFAULT 80,
  category    VARCHAR(50) DEFAULT 'Backend',
  sort_order  TINYINT DEFAULT 0
);

-- Contacts Table
CREATE TABLE IF NOT EXISTS contacts (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(200),
  email      VARCHAR(200),
  subject    VARCHAR(300),
  message    TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── Seed: Sample Projects ──────────────────
INSERT INTO projects (title, description, tags, emoji, category, link, github) VALUES
('E-Commerce Platform',   'Full-stack shopping app with cart, payments & admin dashboard.', 'PHP,MySQL,Bootstrap',      '🛒', 'web',  '#', '#'),
('Blog CMS',              'Custom CMS with rich text editor, categories & SEO tools.',     'PHP,jQuery,SQLite',         '📝', 'web',  '#', '#'),
('REST API Service',      'RESTful API with JWT authentication and rate limiting.',         'PHP,Laravel,MySQL',         '⚡', 'api',  '#', '#'),
('Task Manager App',      'Real-time kanban board with drag & drop collaboration.',         'PHP,Vue.js,WebSocket',      '✅', 'app',  '#', '#'),
('Portfolio Generator',   'Auto-generate portfolio sites from GitHub profile data.',        'PHP,GitHub API',            '🎨', 'tool', '#', '#'),
('Invoice System',        'PDF invoice generation, client management & billing.',           'PHP,FPDF,Stripe',           '💼', 'app',  '#', '#');

-- ── Seed: Skills ──────────────────────────
INSERT INTO skills (name, percentage, category, sort_order) VALUES
('PHP',         92, 'Backend',  1),
('MySQL',        88, 'Backend',  2),
('Laravel',      80, 'Backend',  3),
('Node.js',      72, 'Backend',  4),
('HTML & CSS',   95, 'Frontend', 1),
('JavaScript',   85, 'Frontend', 2),
('React',        75, 'Frontend', 3),
('Vue.js',       68, 'Frontend', 4);
