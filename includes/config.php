<?php
// ============================================
//  config.php — Database configuration
// ============================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'portfolio_db');
define('DB_USER', 'root');          // ← change to your MySQL username
define('DB_PASS', '');              // ← change to your MySQL password
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME',  'Alex Morgan');
define('SITE_EMAIL', 'alex@example.com');
define('SITE_ROLE',  'Full Stack Developer|UI/UX Designer|PHP Expert');

// PDO connection (singleton)
function getDB(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        die('<p style="color:red;font-family:sans-serif;padding:2rem;">
            DB Error: ' . htmlspecialchars($e->getMessage()) . '
        </p>');
    }
    return $pdo;
}

// Optional: session for admin
session_start();

function isLoggedIn(): bool {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: admin/login.php');
        exit;
    }
}
