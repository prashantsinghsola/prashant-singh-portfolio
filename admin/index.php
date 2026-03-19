<?php
session_start();

// Simple admin auth — change these!
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123'); // Change in production!

// Handle login
if (isset($_POST['login'])) {
    if ($_POST['username'] === ADMIN_USER && $_POST['password'] === ADMIN_PASS) {
        $_SESSION['admin'] = true;
    } else {
        $loginError = 'Invalid credentials.';
    }
}
if (isset($_GET['logout'])) { session_destroy(); header('Location: index.php'); exit; }

// Guard
$isLoggedIn = !empty($_SESSION['admin']);

require_once __DIR__ . '/../db.php';
$db = getDB();

// Handle project actions
if ($isLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_project']) && $db) {
        $stmt = $db->prepare("INSERT INTO projects (title,description,tags,emoji,category,link,github) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([
            $_POST['title'], $_POST['description'], $_POST['tags'],
            $_POST['emoji'], $_POST['category'], $_POST['link'], $_POST['github']
        ]);
        header('Location: index.php?msg=added'); exit;
    }
    if (isset($_POST['delete_project']) && $db) {
        $db->prepare("DELETE FROM projects WHERE id=?")->execute([(int)$_POST['project_id']]);
        header('Location: index.php?msg=deleted'); exit;
    }
    if (isset($_POST['update_skill']) && $db) {
        $db->prepare("UPDATE skills SET percentage=? WHERE id=?")->execute([(int)$_POST['percentage'], (int)$_POST['skill_id']]);
        header('Location: index.php?msg=updated'); exit;
    }
}

$projects = $isLoggedIn ? getProjects($db) : [];
$skills   = $isLoggedIn ? getSkills($db)   : [];
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel — Portfolio</title>
  <link rel="stylesheet" href="/portfolio/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    body { padding-top: 0; }
    .admin-wrap { max-width: 1100px; margin: 0 auto; padding: 30px 20px; }
    .admin-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:40px; padding-bottom:20px; border-bottom:1px solid var(--border); }
    .admin-header h1 { font-size:1.8rem; color:var(--accent); }
    .admin-grid { display:grid; grid-template-columns:1fr 1fr; gap:30px; }
    .admin-card { background:var(--card); border:1px solid var(--border); border-radius:var(--radius); padding:28px; }
    .admin-card h2 { font-size:1.1rem; margin-bottom:20px; padding-bottom:12px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:10px; }
    .admin-table { width:100%; border-collapse:collapse; font-size:.85rem; }
    .admin-table th { text-align:left; padding:8px 12px; font-size:.72rem; text-transform:uppercase; letter-spacing:1px; color:var(--text-muted); border-bottom:1px solid var(--border); }
    .admin-table td { padding:10px 12px; border-bottom:1px solid var(--border); }
    .admin-table tr:last-child td { border:none; }
    .admin-input { background:var(--bg3); border:1px solid var(--border); border-radius:8px; padding:9px 14px; color:var(--text); font-family:'DM Sans',sans-serif; font-size:.85rem; width:100%; outline:none; }
    .admin-input:focus { border-color:var(--accent); }
    .admin-form { display:flex; flex-direction:column; gap:12px; }
    .admin-form-row { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    .form-label { font-size:.72rem; text-transform:uppercase; letter-spacing:1px; color:var(--text-muted); margin-bottom:5px; display:block; }
    .btn-sm { padding:7px 14px; font-size:.78rem; border-radius:6px; }
    .btn-danger { background:rgba(239,68,68,.15); color:#ef4444; border:1px solid rgba(239,68,68,.25); cursor:pointer; font-family:'DM Sans',sans-serif; transition:var(--transition); }
    .btn-danger:hover { background:rgba(239,68,68,.3); }
    .alert { padding:12px 16px; border-radius:10px; margin-bottom:20px; font-size:.88rem; background:rgba(34,197,94,.1); border:1px solid rgba(34,197,94,.25); color:#22c55e; }
    /* Login */
    .login-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center; }
    .login-card { background:var(--card); border:1px solid var(--border); border-radius:var(--radius); padding:44px; width:100%; max-width:380px; }
    .login-card h1 { font-size:1.8rem; color:var(--accent); text-align:center; margin-bottom:.5rem; }
    .login-card p { text-align:center; color:var(--text-muted); margin-bottom:2rem; font-size:.9rem; }
    .skill-bar-admin { display:flex; align-items:center; gap:10px; }
    .skill-bar-admin input[type=range] { flex:1; accent-color:var(--accent); }
    .skill-bar-admin .pct-badge { background:var(--accent-glow); color:var(--accent); padding:3px 10px; border-radius:100px; font-size:.78rem; font-weight:600; min-width:44px; text-align:center; }
    @media(max-width:768px){ .admin-grid{grid-template-columns:1fr} .admin-form-row{grid-template-columns:1fr} }
  </style>
</head>
<body>

<?php if (!$isLoggedIn): ?>
<!-- LOGIN FORM -->
<div class="login-wrap">
  <div class="login-card">
    <h1>🔐 Admin</h1>
    <p>Portfolio management panel</p>
    <?php if (isset($loginError)): ?>
      <div class="alert" style="background:rgba(239,68,68,.1);border-color:rgba(239,68,68,.25);color:#ef4444"><?= $loginError ?></div>
    <?php endif; ?>
    <form method="POST" style="display:flex;flex-direction:column;gap:14px">
      <div>
        <label class="form-label">Username</label>
        <input class="admin-input" type="text" name="username" required placeholder="admin">
      </div>
      <div>
        <label class="form-label">Password</label>
        <input class="admin-input" type="password" name="password" required placeholder="••••••••">
      </div>
      <button type="submit" name="login" class="btn btn-primary" style="margin-top:8px">
        <i class="fas fa-sign-in-alt"></i> Login
      </button>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ADMIN DASHBOARD -->
<div class="admin-wrap">
  <div class="admin-header">
    <h1>⚙️ Admin Panel</h1>
    <div style="display:flex;gap:10px;align-items:center">
      <a href="/portfolio/index.php" class="btn btn-outline btn-sm" style="text-decoration:none">
        <i class="fas fa-eye"></i> View Portfolio
      </a>
      <a href="?logout=1" class="btn btn-sm btn-danger" style="text-decoration:none;border-radius:6px;padding:7px 14px">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </div>
  </div>

  <?php if (isset($_GET['msg'])): ?>
    <div class="alert">
      <?= ['added'=>'✅ Project added!','deleted'=>'🗑️ Project deleted.','updated'=>'✅ Skill updated!'][$_GET['msg']] ?? '✅ Done!' ?>
    </div>
  <?php endif; ?>

  <div class="admin-grid">

    <!-- ── Add Project ── -->
    <div class="admin-card">
      <h2><i class="fas fa-plus-circle" style="color:var(--accent)"></i> Add Project</h2>
      <form method="POST" class="admin-form">
        <div class="admin-form-row">
          <div>
            <label class="form-label">Title</label>
            <input class="admin-input" type="text" name="title" required placeholder="Project name">
          </div>
          <div>
            <label class="form-label">Emoji Icon</label>
            <input class="admin-input" type="text" name="emoji" placeholder="🛒" maxlength="4">
          </div>
        </div>
        <div>
          <label class="form-label">Description</label>
          <textarea class="admin-input" name="description" rows="3" placeholder="Short description…" required style="resize:vertical"></textarea>
        </div>
        <div class="admin-form-row">
          <div>
            <label class="form-label">Tags (comma separated)</label>
            <input class="admin-input" type="text" name="tags" placeholder="PHP,MySQL,Bootstrap">
          </div>
          <div>
            <label class="form-label">Category</label>
            <select class="admin-input" name="category">
              <option value="web">Web App</option>
              <option value="api">API</option>
              <option value="app">Application</option>
              <option value="tool">Tool</option>
            </select>
          </div>
        </div>
        <div class="admin-form-row">
          <div>
            <label class="form-label">Live Link</label>
            <input class="admin-input" type="url" name="link" placeholder="https://…">
          </div>
          <div>
            <label class="form-label">GitHub Link</label>
            <input class="admin-input" type="url" name="github" placeholder="https://github.com/…">
          </div>
        </div>
        <button type="submit" name="add_project" class="btn btn-primary btn-sm">
          <i class="fas fa-plus"></i> Add Project
        </button>
      </form>
    </div>

    <!-- ── Skills Manager ── -->
    <div class="admin-card">
      <h2><i class="fas fa-chart-bar" style="color:var(--accent)"></i> Manage Skills</h2>
      <?php if ($db): ?>
        <?php foreach ($skills as $skill): ?>
        <form method="POST" style="margin-bottom:16px">
          <div style="display:flex;justify-content:space-between;margin-bottom:6px">
            <span style="font-size:.88rem;font-weight:500"><?= htmlspecialchars($skill['name']) ?></span>
            <span style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars($skill['category']) ?></span>
          </div>
          <div class="skill-bar-admin">
            <input type="range" name="percentage" min="0" max="100" value="<?= (int)$skill['percentage'] ?>"
              oninput="this.nextElementSibling.textContent=this.value+'%'">
            <span class="pct-badge"><?= (int)$skill['percentage'] ?>%</span>
          </div>
          <input type="hidden" name="skill_id" value="<?= (int)$skill['id'] ?>">
          <button type="submit" name="update_skill" class="btn btn-outline btn-sm" style="margin-top:8px;font-size:.75rem;padding:5px 12px">
            Save
          </button>
        </form>
        <?php endforeach; ?>
      <?php else: ?>
        <p style="color:var(--text-muted);font-size:.88rem">
          Connect MySQL database to manage skills dynamically.<br><br>
          Edit <code style="color:var(--accent)">db.php</code> with your credentials.
        </p>
      <?php endif; ?>
    </div>

    <!-- ── Projects List ── -->
    <div class="admin-card" style="grid-column:1/-1">
      <h2><i class="fas fa-folder-open" style="color:var(--accent)"></i> All Projects (<?= count($projects) ?>)</h2>
      <div style="overflow-x:auto">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Emoji</th><th>Title</th><th>Tags</th><th>Category</th><th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($projects as $p): ?>
            <tr>
              <td><?= htmlspecialchars($p['emoji'] ?? '💻') ?></td>
              <td><?= htmlspecialchars($p['title']) ?></td>
              <td><span style="color:var(--text-muted);font-size:.8rem"><?= htmlspecialchars($p['tags']) ?></span></td>
              <td><span class="tag"><?= htmlspecialchars($p['category']) ?></span></td>
              <td>
                <?php if ($db): ?>
                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this project?')">
                  <input type="hidden" name="project_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" name="delete_project" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
                <?php else: ?>
                <span style="color:var(--text-muted);font-size:.78rem">DB needed</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div><!-- /admin-grid -->
</div><!-- /admin-wrap -->

<?php endif; ?>
<script src="/portfolio/js/main.js"></script>
</body>
</html>
