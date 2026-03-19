-- ============================================
--  update_schema.sql — Run this in phpMyAdmin
-- ============================================

USE portfolio_db;

ALTER TABLE projects ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) DEFAULT '' AFTER image_url;

CREATE TABLE IF NOT EXISTS site_settings (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    `key`     VARCHAR(100) NOT NULL UNIQUE,
    `value`   TEXT         NOT NULL DEFAULT '',
    updated_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO site_settings (`key`, `value`) VALUES
('site_name',       'Alex Morgan'),
('site_email',      'alex@example.com'),
('site_role',       'Full Stack Developer|UI/UX Designer|PHP Expert'),
('site_location',   'Bareilly, Uttar Pradesh, India'),
('site_available',  '1'),
('profile_image',   ''),
('about_image',     ''),
('about_title',     'Crafting digital experiences'),
('about_text1',     'I am a passionate full-stack developer with 5+ years of experience building scalable web applications. I specialize in PHP, MySQL, and modern JavaScript frameworks — always writing clean, maintainable code.'),
('about_text2',     'When I am not coding, you will find me exploring open-source projects, writing technical articles, or experimenting with UI/UX design principles. I believe great software solves real problems beautifully.'),
('about_chips',     'Problem Solver,Clean Code,Team Player,Fast Learner,Detail-Oriented,Open Source,Remote-Ready'),
('hero_stats_projects', '50'),
('hero_stats_experience', '5'),
('hero_stats_clients', '30'),
('social_github',   'https://github.com'),
('social_linkedin', 'https://linkedin.com'),
('social_twitter',  'https://twitter.com')
ON DUPLICATE KEY UPDATE `key` = `key`;
