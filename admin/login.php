<?php
require_once __DIR__ . '/../includes/config.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user']      = $username;
            header('Location: index.php');
            exit;
        }
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
  <style>
    :root{--bg:#0d0d0f;--bg2:#141417;--bg3:#1c1c21;--card:#18181d;
    --border:rgba(255,255,255,0.07);--accent:#7c5cfc;--accent2:#fc5c7d;
    --text:#f0f0f5;--text2:#9898b0;--radius:14px}
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);
      min-height:100vh;display:flex;align-items:center;justify-content:center}
    .card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);
      padding:2.5rem;width:100%;max-width:400px;box-shadow:0 20px 60px rgba(0,0,0,0.5)}
    .logo{font-family:'Syne',sans-serif;font-weight:800;font-size:1.5rem;text-align:center;
      background:linear-gradient(135deg,var(--accent),var(--accent2));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:.5rem}
    .subtitle{text-align:center;color:var(--text2);font-size:.88rem;margin-bottom:2rem}
    .form-group{display:flex;flex-direction:column;gap:.45rem;margin-bottom:1.1rem}
    label{font-size:.82rem;font-weight:600;color:var(--text2)}
    input{background:var(--bg3);border:1px solid var(--border);color:var(--text);
      font-family:'DM Sans',sans-serif;font-size:.9rem;padding:.75rem 1rem;
      border-radius:10px;outline:none;transition:border-color .2s;width:100%}
    input:focus{border-color:var(--accent)}
    .btn{width:100%;padding:.8rem;border-radius:10px;font-size:.95rem;font-weight:700;
      cursor:pointer;border:none;background:linear-gradient(135deg,var(--accent),var(--accent2));
      color:#fff;margin-top:.5rem;transition:transform .2s}
    .btn:hover{transform:translateY(-1px)}
    .error{background:rgba(252,92,125,.15);color:var(--accent2);border:1px solid rgba(252,92,125,.3);
      padding:.75rem 1rem;border-radius:10px;margin-bottom:1.25rem;font-size:.88rem;text-align:center}
    .back{display:block;text-align:center;color:var(--text2);font-size:.82rem;margin-top:1.25rem;
      text-decoration:none;transition:color .2s}
    .back:hover{color:var(--text)}
  </style>
</head>
<body>
<div class="card">
  <div class="logo">⚡ Admin Panel</div>
  <div class="subtitle">Sign in to manage your portfolio</div>

  <?php if ($error): ?>
    <div class="error">🔒 <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="form-group">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" placeholder="admin" autocomplete="username" required>
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
    </div>
    <button type="submit" class="btn">Sign In →</button>
  </form>
  <a href="/portfolio/" class="back">← Back to Portfolio</a>
</div>
</body>
</html>
