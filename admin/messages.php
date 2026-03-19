<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$db = getDB();

if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM messages WHERE id = ?")->execute([(int)$_GET['delete']]);
    header('Location: messages.php'); exit;
}
if (isset($_GET['read'])) {
    $db->prepare("UPDATE messages SET is_read = 1 WHERE id = ?")->execute([(int)$_GET['read']]);
    header('Location: messages.php'); exit;
}

$messages = $db->query("SELECT * FROM messages ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8"><title>Messages</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
  <style>
    :root{--bg:#0d0d0f;--bg2:#141417;--bg3:#1c1c21;--card:#18181d;
    --border:rgba(255,255,255,0.07);--accent:#7c5cfc;--accent2:#fc5c7d;--text:#f0f0f5;--text2:#9898b0;--radius:12px}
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
    .msg-card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:1.5rem;margin-bottom:1rem}
    .msg-card.unread{border-left:3px solid var(--accent)}
    .msg-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem}
    .msg-from{font-weight:600}
    .msg-date{font-size:.8rem;color:var(--text2)}
    .msg-subject{font-size:.9rem;color:var(--accent);margin-bottom:.5rem}
    .msg-body{font-size:.88rem;color:var(--text2);line-height:1.7}
    .msg-actions{display:flex;gap:.6rem;margin-top:1rem}
    .btn{display:inline-flex;align-items:center;padding:.4rem .9rem;border-radius:8px;font-size:.8rem;font-weight:600;cursor:pointer;border:none}
    .btn-success{background:rgba(52,211,153,.15);color:#34d399;border:1px solid rgba(52,211,153,.3)}
    .btn-danger{background:rgba(252,92,125,.15);color:var(--accent2);border:1px solid rgba(252,92,125,.3)}
    .empty{text-align:center;color:var(--text2);padding:3rem;font-size:.95rem}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-logo">⚡ Admin</div>
  <nav>
    <a href="index.php"    class="nav-item">📊 Dashboard</a>
    <a href="projects.php" class="nav-item">🚀 Projects</a>
    <a href="skills.php"   class="nav-item">⚡ Skills</a>
    <a href="messages.php" class="nav-item active">✉️ Messages</a>
  </nav>
  <div class="sidebar-bottom">
    <a href="/portfolio/" class="nav-item">🌐 View Site</a>
    <a href="logout.php"  class="nav-item">🚪 Logout</a>
  </div>
</aside>
<main class="main">
  <h1>✉️ Messages (<?= count($messages) ?>)</h1>
  <?php if (empty($messages)): ?>
    <div class="empty">📭 No messages yet.</div>
  <?php else: ?>
    <?php foreach ($messages as $m): ?>
    <div class="msg-card <?= !$m['is_read'] ? 'unread' : '' ?>">
      <div class="msg-header">
        <span class="msg-from">
          <?= !$m['is_read'] ? '🔵 ' : '' ?>
          <?= htmlspecialchars($m['name']) ?>
          <span style="color:var(--text2);font-weight:400"> — <?= htmlspecialchars($m['email']) ?></span>
        </span>
        <span class="msg-date"><?= date('M d, Y g:i A', strtotime($m['created_at'])) ?></span>
      </div>
      <?php if ($m['subject']): ?>
        <div class="msg-subject">📌 <?= htmlspecialchars($m['subject']) ?></div>
      <?php endif; ?>
      <div class="msg-body"><?= nl2br(htmlspecialchars($m['message'])) ?></div>
      <div class="msg-actions">
        <?php if (!$m['is_read']): ?>
          <a href="?read=<?= $m['id'] ?>" class="btn btn-success">✓ Mark Read</a>
        <?php endif; ?>
        <a href="mailto:<?= htmlspecialchars($m['email']) ?>?subject=Re: <?= urlencode($m['subject'] ?: 'Your Message') ?>"
           class="btn" style="background:var(--bg3);color:var(--text2);border:1px solid var(--border)">↩ Reply</a>
        <a href="?delete=<?= $m['id'] ?>" class="btn btn-danger"
           onclick="return confirm('Delete this message?')">🗑 Delete</a>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
</body>
</html>
