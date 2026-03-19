<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$db = getDB();
$error = ''; $success = '';

// Add skill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $db->prepare("INSERT INTO skills (category, category_icon, name, percentage, sort_order) VALUES (?,?,?,?,?)")
           ->execute([
               trim($_POST['category'] ?? ''),
               trim($_POST['category_icon'] ?? '⚡'),
               trim($_POST['name'] ?? ''),
               min(100, max(0, (int)($_POST['percentage'] ?? 0))),
               (int)($_POST['sort_order'] ?? 0),
           ]);
        $success = 'Skill added!';
    } elseif ($_POST['action'] === 'delete') {
        $db->prepare("DELETE FROM skills WHERE id = ?")->execute([(int)$_POST['id']]);
        $success = 'Skill deleted!';
    } elseif ($_POST['action'] === 'update') {
        $db->prepare("UPDATE skills SET percentage = ? WHERE id = ?")
           ->execute([(int)$_POST['percentage'], (int)$_POST['id']]);
        $success = 'Skill updated!';
    }
}

$skills = $db->query("SELECT * FROM skills ORDER BY category, sort_order")->fetchAll();
$grouped = [];
foreach ($skills as $s) $grouped[$s['category']][] = $s;
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8"><title>Manage Skills</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
  <style>
    :root{--bg:#0d0d0f;--bg2:#141417;--bg3:#1c1c21;--card:#18181d;--border:rgba(255,255,255,0.07);--accent:#7c5cfc;--accent2:#fc5c7d;--text:#f0f0f5;--text2:#9898b0;--radius:12px}
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh}
    a{color:inherit;text-decoration:none}
    .sidebar{width:240px;background:var(--bg2);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:1.5rem;flex-shrink:0;position:sticky;top:0;height:100vh}
    .sidebar-logo{font-family:'Syne',sans-serif;font-weight:800;font-size:1.3rem;background:linear-gradient(135deg,var(--accent),var(--accent2));-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:2rem}
    .nav-item{display:flex;align-items:center;gap:.75rem;padding:.7rem 1rem;border-radius:10px;font-size:.9rem;font-weight:500;color:var(--text2);transition:all .2s;margin-bottom:.25rem}
    .nav-item:hover,.nav-item.active{background:var(--bg3);color:var(--text)}
    .nav-item.active{border-left:2px solid var(--accent);color:var(--accent)}
    .sidebar-bottom{margin-top:auto}
    .main{flex:1;padding:2rem;overflow:auto}
    h1{font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;margin-bottom:1.5rem}
    .grid{display:grid;grid-template-columns:1fr 1.5fr;gap:2rem;align-items:start}
    .card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:1.5rem;margin-bottom:1.5rem}
    .card h2{font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;margin-bottom:1.25rem}
    .form-group{display:flex;flex-direction:column;gap:.4rem;margin-bottom:.9rem}
    label{font-size:.8rem;font-weight:600;color:var(--text2)}
    input,select{background:var(--bg3);border:1px solid var(--border);color:var(--text);font-family:'DM Sans',sans-serif;font-size:.9rem;padding:.7rem 1rem;border-radius:10px;outline:none;transition:border-color .2s;width:100%}
    input:focus{border-color:var(--accent)}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:.75rem}
    .btn{display:inline-flex;align-items:center;gap:.4rem;padding:.55rem 1.2rem;border-radius:8px;font-size:.85rem;font-weight:600;cursor:pointer;border:none;transition:all .2s}
    .btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;width:100%;justify-content:center}
    .btn-sm{padding:.3rem .7rem;font-size:.75rem}
    .btn-danger{background:rgba(252,92,125,.15);color:var(--accent2);border:1px solid rgba(252,92,125,.3)}
    .alert{padding:.7rem 1rem;border-radius:10px;margin-bottom:1.25rem;font-size:.85rem}
    .alert.success{background:rgba(52,211,153,.15);color:#34d399;border:1px solid rgba(52,211,153,.3)}
    .skill-row{display:flex;align-items:center;gap:.75rem;padding:.7rem 0;border-bottom:1px solid var(--border)}
    .skill-row:last-child{border:none}
    .skill-name{flex:1;font-size:.88rem}
    .skill-pct{font-size:.8rem;font-weight:700;color:var(--accent);min-width:36px}
    .skill-bar{flex:2;height:5px;background:var(--bg3);border-radius:3px;overflow:hidden}
    .skill-fill{height:100%;background:linear-gradient(90deg,var(--accent),var(--accent2));border-radius:3px}
    .cat-title{font-family:'Syne',sans-serif;font-weight:700;font-size:.9rem;margin:1rem 0 .5rem;color:var(--text2);display:flex;align-items:center;gap:.4rem}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-logo">⚡ Admin</div>
  <nav>
    <a href="index.php"    class="nav-item">📊 Dashboard</a>
    <a href="projects.php" class="nav-item">🚀 Projects</a>
    <a href="skills.php"   class="nav-item active">⚡ Skills</a>
    <a href="messages.php" class="nav-item">✉️ Messages</a>
  </nav>
  <div class="sidebar-bottom">
    <a href="/portfolio/" class="nav-item">🌐 View Site</a>
    <a href="logout.php"  class="nav-item">🚪 Logout</a>
  </div>
</aside>

<main class="main">
  <h1>⚡ Skills</h1>
  <?php if ($success): ?><div class="alert success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

  <div class="grid">
    <!-- Add Form -->
    <div class="card">
      <h2>➕ Add New Skill</h2>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
          <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" placeholder="Backend" required>
          </div>
          <div class="form-group">
            <label>Icon</label>
            <input type="text" name="category_icon" placeholder="⚙️" maxlength="5">
          </div>
        </div>
        <div class="form-group">
          <label>Skill Name</label>
          <input type="text" name="name" placeholder="PHP 8+" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Percentage (0–100)</label>
            <input type="number" name="percentage" min="0" max="100" placeholder="85" required>
          </div>
          <div class="form-group">
            <label>Sort Order</label>
            <input type="number" name="sort_order" placeholder="1">
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Add Skill</button>
      </form>
    </div>

    <!-- Skills List -->
    <div class="card">
      <h2>📋 Current Skills</h2>
      <?php foreach ($grouped as $cat => $catSkills): ?>
        <div class="cat-title"><?= $catSkills[0]['category_icon'] ?> <?= htmlspecialchars($cat) ?></div>
        <?php foreach ($catSkills as $s): ?>
        <div class="skill-row">
          <span class="skill-name"><?= htmlspecialchars($s['name']) ?></span>
          <div class="skill-bar">
            <div class="skill-fill" style="width:<?= $s['percentage'] ?>%"></div>
          </div>
          <span class="skill-pct"><?= $s['percentage'] ?>%</span>
          <form method="POST" style="display:flex;gap:.4rem;align-items:center">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= $s['id'] ?>">
            <input type="number" name="percentage" value="<?= $s['percentage'] ?>" min="0" max="100"
              style="width:60px;padding:.3rem .5rem;font-size:.78rem">
            <button type="submit" class="btn btn-sm" style="background:var(--bg3);color:var(--text);border:1px solid var(--border)">✓</button>
          </form>
          <form method="POST" onsubmit="return confirm('Delete?')">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $s['id'] ?>">
            <button type="submit" class="btn btn-sm btn-danger">✕</button>
          </form>
        </div>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </div>
  </div>
</main>
</body>
</html>
