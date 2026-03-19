<?php
// ── Database Configuration ──────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'portfolio_db');
define('DB_USER', 'root');
define('DB_PASS', '');  // Change this!

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            // Return null so portfolio still works with static data
            return null;
        }
    }
    return $pdo;
}

// ── Static fallback data (used if DB not connected) ──
function getProjects(?PDO $db): array {
    if ($db) {
        $stmt = $db->query("SELECT * FROM projects ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }
    return [
        ['id'=>1,'title'=>'E-Commerce Platform','description'=>'Full-stack shopping app with cart, payments & admin dashboard built in PHP & MySQL.','tags'=>'PHP,MySQL,Bootstrap','emoji'=>'🛒','category'=>'web','link'=>'#','github'=>'#'],
        ['id'=>2,'title'=>'Blog CMS','description'=>'Custom content management system with rich text editor, categories & SEO tools.','tags'=>'PHP,jQuery,SQLite','emoji'=>'📝','category'=>'web','link'=>'#','github'=>'#'],
        ['id'=>3,'title'=>'REST API Service','description'=>'RESTful API with JWT authentication, rate limiting and full documentation.','tags'=>'PHP,Laravel,MySQL','emoji'=>'⚡','category'=>'api','link'=>'#','github'=>'#'],
        ['id'=>4,'title'=>'Task Manager App','description'=>'Real-time kanban board with drag & drop, team collaboration & notifications.','tags'=>'PHP,Vue.js,WebSocket','emoji'=>'✅','category'=>'app','link'=>'#','github'=>'#'],
        ['id'=>5,'title'=>'Portfolio Generator','description'=>'Automated portfolio site generator from GitHub profile data with custom themes.','tags'=>'PHP,GitHub API','emoji'=>'🎨','category'=>'tool','link'=>'#','github'=>'#'],
        ['id'=>6,'title'=>'Invoice System','description'=>'PDF invoice generation, client management, recurring billing and payment tracking.','tags'=>'PHP,FPDF,Stripe','emoji'=>'💼','category'=>'app','link'=>'#','github'=>'#'],
    ];
}

function getSkills(?PDO $db): array {
    if ($db) {
        $stmt = $db->query("SELECT * FROM skills ORDER BY category, sort_order");
        return $stmt->fetchAll();
    }
    return [
        ['name'=>'PHP',        'percentage'=>92,'category'=>'Backend'],
        ['name'=>'MySQL',      'percentage'=>88,'category'=>'Backend'],
        ['name'=>'Laravel',    'percentage'=>80,'category'=>'Backend'],
        ['name'=>'Node.js',    'percentage'=>72,'category'=>'Backend'],
        ['name'=>'HTML & CSS', 'percentage'=>95,'category'=>'Frontend'],
        ['name'=>'JavaScript', 'percentage'=>85,'category'=>'Frontend'],
        ['name'=>'React',      'percentage'=>75,'category'=>'Frontend'],
        ['name'=>'Vue.js',     'percentage'=>68,'category'=>'Frontend'],
    ];
}
?>
