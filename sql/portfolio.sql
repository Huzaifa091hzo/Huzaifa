-- ============================================================
-- Portfolio Database Schema
-- Author: Huzaifa
-- ============================================================

CREATE DATABASE IF NOT EXISTS portfolio_db;
USE portfolio_db;

-- -------------------------------------------------------
-- Table: admin_users
-- Stores admin login credentials (password is hashed)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,  -- bcrypt hash
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Default admin: username=admin, password=Admin@1234
INSERT INTO admin_users (username, password)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- -------------------------------------------------------
-- Table: projects
-- Stores portfolio project entries shown on the site
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS projects (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    description TEXT         NOT NULL,
    tech_stack  VARCHAR(255),          -- e.g. "HTML, CSS, JS, PHP"
    github_url  VARCHAR(255),
    live_url    VARCHAR(255),
    category    VARCHAR(50) DEFAULT 'Web',
    featured    TINYINT(1)  DEFAULT 0,
    created_at  DATETIME    DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO projects (title, description, tech_stack, github_url, live_url, category, featured) VALUES
('E-Commerce Platform',      'A fully functional multi-vendor marketplace with cart, checkout, and payment flow.', 'PHP, MySQL, HTML5, CSS3, JavaScript', 'https://github.com/', 'https://demo.example.com/', 'Web', 1),
('Network Topology Sim',     'OMNeT++ / INET simulation covering DHCP, PingApp, TelnetApp and multi-area routing.', 'OMNeT++, NED, INET', 'https://github.com/', '', 'Networking', 1),
('Task Management App',      'Kanban-style board with drag-and-drop, due dates, and local-storage persistence.', 'HTML5, CSS3, Vanilla JS', 'https://github.com/', 'https://demo.example.com/', 'Web', 0),
('University DB System',     'Relational database design for a student management system with ER diagrams.', 'MySQL, SQL, PHP', 'https://github.com/', '', 'Database', 0),
('Weather Dashboard',        'Real-time weather app consuming a public REST API with interactive charts.', 'JavaScript, Fetch API, Chart.js', 'https://github.com/', 'https://demo.example.com/', 'Web', 0),
('Portfolio Website',        'This very portfolio — full-stack with PHP, MySQL, AJAX, and an admin dashboard.', 'PHP, MySQL, HTML5, CSS3, JavaScript', 'https://github.com/', 'https://demo.example.com/', 'Web', 1);

-- -------------------------------------------------------
-- Table: contacts
-- Stores messages submitted through the contact form
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS contacts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    subject    VARCHAR(200),
    message    TEXT         NOT NULL,
    is_read    TINYINT(1)   DEFAULT 0,
    sent_at    DATETIME     DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- Table: skills
-- Stores skill categories shown in the About section
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS skills (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(80)  NOT NULL,
    level      INT          DEFAULT 80,  -- percentage 0-100
    category   VARCHAR(50)  DEFAULT 'Frontend'
);

INSERT INTO skills (name, level, category) VALUES
('HTML5 / CSS3',  95, 'Frontend'),
('JavaScript',    85, 'Frontend'),
('Responsive Design', 90, 'Frontend'),
('PHP',           80, 'Backend'),
('MySQL',         80, 'Backend'),
('AJAX / Fetch API', 75, 'Backend'),
('OMNeT++ / NED', 78, 'Networking'),
('Git & GitHub',  85, 'Tools');
