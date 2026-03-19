<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db     = getDB();
$action = $_GET['action'] ?? 'list';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error  = ''; $success = '';

// ── Handle delete ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_project'])) {
    $pid  = (int)$_POST['delete_project'];
    $proj = $db->query("SELECT image_path FROM projects WHERE id=$pid")->fetch();
    if ($proj && $proj['image_path']) deleteUploadedImage($proj['image_path']);
    $db->prepare("DELETE FROM projects WHERE id=?")->execute([$pid]);
    header('Location: projects.php?deleted=1'); exit;
}

// ── Handle save ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_project'])) {
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $live_url    = trim($_POST['live_url']    ?? '');
    $github_url  = trim($_POST['github_url']  ?? '');
    $tags        = trim($_POST['tags']        ?? '');
    $featured    = isset($_POST['featured']) ? 1 : 0;
    $sort_order  = (int)($_POST['sort_order'] ?? 0);
    $pid         = (int)($_POST['project_id'] ?? 0);
    $image_path  = trim($_POST['existing_image'] ?? '');

    if (empty($title) || empty($description)) {
        $error = 'Title and description are required.';
    } else {
        if (!empty($_FILES['project_image']['name'])) {
            $upload = handleImageUpload('project_image', 'project');
            if ($upload['ok']) {
                if ($image_path) deleteUploadedImage($image_path);
                $image_path = $upload['path'];
            } else {
                $error = $upload['error'];
            }
        }
        if (!$error) {
            try {
                if ($pid) {
                    $db->prepare("UPDATE projects SET title=?,description=?,image_path=?,live_url=?,github_url=?,tags=?,featured=?,sort_order=? WHERE id=?")
                       ->execute([$title,$description,$image_path,$live_url,$github_url,$tags,$featured,$sort_order,$pid]);
                    $success = 'Project updated!';
                    $action = 'edit'; $id = $pid;
                } else {
                    $db->prepare("INSERT INTO projects (title,description,image_path,live_url,github_url,tags,featured,sort_order) VALUES (?,?,?,?,?,?,?,?)")
                       ->execute([$title,$description,$image_path,$live_url,$github_url,$tags,$featured,$sort_order]);
                    $success = 'Project added!'; $action = 'list';
                }
            } catch (PDOException $e) { $error = 'DB error: ' . $e->getMessage(); }
        }
    }
}

$project = null;
if ($action === 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM projects WHERE id=?");
    $stmt->execute([$id]);
    $project = $stmt->fetch();
    if (!$project) { header('Location: projects.php'); exit; }
}
$projects = $db->query("SELECT * FROM projects ORDER BY sort_order,id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Manage Projects</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
  <style>
    :root{--bg:#0d0d0f;--bg2:#141417;--bg3:#1c1c21;--card:#18181d;--border:rgba(255,255,255,.07);--accent:#7c5cfc;--accent2:#fc5c7d;--text:#f0f0f5;--text2:#9898b0;--radius:12px}
    *{box-sizing:border-box;margin:0;padding:0} body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh} a{color:inherit;text-decoration:none}
    .sidebar{width:240px;background:var(--bg2);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:1.5rem;flex-shrink:0;position:sticky;top:0;height:100vh;overflow:auto}
    .sidebar-logo{font-family:'Syne',sans-serif;font-weight:800;font-size:1.3rem;background:linear-gradient(135deg,var(--accent),var(--accent2));-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:2rem}
    .nav-item{display:flex;align-items:center;gap:.75rem;padding:.7rem 1rem;border-radius:10px;font-size:.9rem;font-weight:500;color:var(--text2);transition:all .2s;margin-bottom:.25rem}
    .nav-item:hover,.nav-item.active{background:var(--bg3);color:var(--text)} .nav-item.active{border-left:2px solid var(--accent);color:var(--accent)} .sidebar-bottom{margin-top:auto}
    .main{flex:1;padding:2rem;overflow:auto} h1{font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;margin-bottom:1.5rem}
    .form-card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:2rem;max-width:720px;margin-bottom:2rem}
    .form-card h2{font-family:'Syne',sans-serif;font-weight:700;font-size:1.1rem;margin-bottom:1.5rem;padding-bottom:.75rem;border-bottom:1px solid var(--border)}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
    .form-group{display:flex;flex-direction:column;gap:.4rem;margin-bottom:1rem}
    label{font-size:.82rem;font-weight:600;color:var(--text2)}
    input,textarea{background:var(--bg3);border:1px solid var(--border);color:var(--text);font-family:'DM Sans',sans-serif;font-size:.9rem;padding:.75rem 1rem;border-radius:10px;outline:none;transition:border-color .2s;width:100%}
    input:focus,textarea:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(124,92,252,.1)} textarea{min-height:110px;resize:vertical}
    .checkbox-row{display:flex;align-items:center;gap:.6rem;margin-top:.3rem} input[type=checkbox]{width:18px;height:18px;accent-color:var(--accent);flex-shrink:0}

    /* Upload */
    .upload-box{border:2px dashed var(--border);border-radius:var(--radius);padding:1.75rem 1rem;text-align:center;cursor:pointer;transition:all .25s;background:var(--bg3);position:relative;overflow:hidden}
    .upload-box:hover,.upload-box.over{border-color:var(--accent);background:rgba(124,92,252,.06)}
    .upload-box input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
    .upload-icon{font-size:2.5rem;margin-bottom:.5rem}
    .upload-text{font-size:.9rem;color:var(--text2)} .upload-text span{color:var(--accent);font-weight:600}
    .upload-hint{font-size:.75rem;color:var(--text2);margin-top:.3rem;opacity:.7}
    .preview-box{margin-top:1rem;display:none} .preview-box.show{display:block}
    .preview-img{width:100%;max-height:220px;object-fit:cover;border-radius:10px;border:1px solid var(--border)}
    .preview-label{font-size:.78rem;color:var(--text2);margin-bottom:.4rem;font-weight:600}
    .remove-btn{background:rgba(252,92,125,.15);color:var(--accent2);border:1px solid rgba(252,92,125,.3);font-size:.78rem;padding:.3rem .8rem;border-radius:6px;cursor:pointer;margin-top:.5rem;font-family:'DM Sans',sans-serif;font-weight:600}

    /* Buttons */
    .btn{display:inline-flex;align-items:center;gap:.4rem;padding:.6rem 1.4rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;border:none;transition:all .2s}
    .btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff}
    .btn-primary:hover{transform:translateY(-1px);box-shadow:0 4px 20px rgba(124,92,252,.3)}
    .btn-ghost{background:var(--bg3);color:var(--text2);border:1px solid var(--border)}
    .btn-danger{background:rgba(252,92,125,.15);color:var(--accent2);border:1px solid rgba(252,92,125,.3)}
    .btn-sm{padding:.35rem .8rem;font-size:.78rem} .btn-row{display:flex;gap:.75rem;margin-top:.5rem;flex-wrap:wrap}
    .alert{padding:.8rem 1rem;border-radius:10px;margin-bottom:1.25rem;font-size:.88rem;font-weight:500}
    .alert.success{background:rgba(52,211,153,.15);color:#34d399;border:1px solid rgba(52,211,153,.3)}
    .alert.error  {background:rgba(252,92,125,.15);color:var(--accent2);border:1px solid rgba(252,92,125,.3)}
    .table-card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:2rem}
    .table-head{padding:1.1rem 1.5rem;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center}
    .table-head h2{font-family:'Syne',sans-serif;font-size:1rem;font-weight:700}
    table{width:100%;border-collapse:collapse}
    th,td{padding:.85rem 1.25rem;text-align:left;font-size:.86rem;border-bottom:1px solid var(--border)}
    th{color:var(--text2);font-size:.75rem;letter-spacing:.5px;text-transform:uppercase;font-weight:600}
    tr:last-child td{border-bottom:none} tr:hover td{background:var(--bg3)}
    .proj-thumb{width:54px;height:42px;object-fit:cover;border-radius:6px;border:1px solid var(--border)}
    .proj-no-img{width:54px;height:42px;background:var(--bg3);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;border:1px solid var(--border)}
    .tag{background:var(--bg3);color:var(--text2);font-size:.7rem;padding:.2rem .55rem;border-radius:50px;margin:1px;display:inline-block}
    @media(max-width:700px){.sidebar{display:none}.form-row{grid-template-columns:1fr}}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-logo">⚡ Admin</div>
  <nav>
    <a href="index.php"    class="nav-item">📊 Dashboard</a>
    <a href="projects.php" class="nav-item active">🚀 Projects</a>
    <a href="skills.php"   class="nav-item">⚡ Skills</a>
    <a href="messages.php" class="nav-item">✉️ Messages</a>
    <a href="profile.php"  class="nav-item">👤 Profile & About</a>
  </nav>
  <div class="sidebar-bottom">
    <a href="/portfolio/" class="nav-item">🌐 View Site</a>
    <a href="logout.php"  class="nav-item">🚪 Logout</a>
  </div>
</aside>

<main class="main">
  <h1><?= $action==='edit'?'✏️ Edit Project':($action==='new'?'➕ Add Project':'🚀 Projects') ?></h1>

  <?php if ($error):   ?><div class="alert error">❌ <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if (isset($_GET['deleted'])): ?><div class="alert success">✅ Project deleted.</div><?php endif; ?>

  <?php if ($action==='new' || $action==='edit'): ?>
  <div class="form-card">
    <h2><?= $action==='edit' ? '✏️ '.htmlspecialchars($project['title']??'') : '➕ New Project' ?></h2>
    <form method="POST" action="projects.php" enctype="multipart/form-data">
      <?php if ($action==='edit'): ?>
        <input type="hidden" name="project_id" value="<?= $project['id'] ?>">
        <input type="hidden" name="existing_image" value="<?= htmlspecialchars($project['image_path']??'') ?>" id="existingImage">
      <?php endif; ?>

      <div class="form-row">
        <div class="form-group">
          <label>Project Title *</label>
          <input type="text" name="title" value="<?= htmlspecialchars($project['title']??'') ?>" placeholder="My Awesome Project" required>
        </div>
        <div class="form-group">
          <label>Tags (comma-separated)</label>
          <input type="text" name="tags" value="<?= htmlspecialchars($project['tags']??'') ?>" placeholder="PHP,MySQL,Bootstrap">
        </div>
      </div>

      <div class="form-group">
        <label>Description *</label>
        <textarea name="description" placeholder="What does this project do?"><?= htmlspecialchars($project['description']??'') ?></textarea>
      </div>

      <!-- ── IMAGE UPLOAD ── -->
      <div class="form-group">
        <label>Project Image <span style="color:var(--text2);font-weight:400">(JPG/PNG/WebP, max 5MB)</span></label>

        <div class="upload-box" id="uploadBox">
          <input type="file" name="project_image" id="imgInput" accept="image/jpeg,image/png,image/webp,image/gif">
          <div class="upload-icon">🖼️</div>
          <div class="upload-text"><span>Click to upload</span> or drag &amp; drop image here</div>
          <div class="upload-hint">Recommended: 800×500px or wider</div>
        </div>

        <!-- Preview of newly selected image -->
        <div class="preview-box" id="newPreview">
          <div class="preview-label">📸 New image selected:</div>
          <img src="" id="previewImg" class="preview-img" alt="Preview">
        </div>

        <!-- Current saved image -->
        <?php if (!empty($project['image_path'])): ?>
        <div style="margin-top:.9rem" id="currentImgSection">
          <div class="preview-label">📌 Current image:</div>
          <img src="<?= htmlspecialchars($project['image_path']) ?>" class="preview-img" alt="Current project image">
          <br>
          <button type="button" class="remove-btn" onclick="removeImage()">🗑 Remove current image</button>
        </div>
        <?php endif; ?>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Live URL</label>
          <input type="url" name="live_url" value="<?= htmlspecialchars($project['live_url']??'') ?>" placeholder="https://yoursite.com">
        </div>
        <div class="form-group">
          <label>GitHub URL</label>
          <input type="url" name="github_url" value="<?= htmlspecialchars($project['github_url']??'') ?>" placeholder="https://github.com/user/repo">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Sort Order</label>
          <input type="number" name="sort_order" value="<?= $project['sort_order']??0 ?>" min="0">
        </div>
        <div class="form-group">
          <label>&nbsp;</label>
          <div class="checkbox-row">
            <input type="checkbox" name="featured" id="featured" <?= ($project['featured']??0)?'checked':'' ?>>
            <label for="featured" style="color:var(--text);font-size:.9rem;font-weight:500">⭐ Mark as Featured</label>
          </div>
        </div>
      </div>

      <div class="btn-row">
        <button type="submit" class="btn btn-primary">💾 Save Project</button>
        <a href="projects.php" class="btn btn-ghost">← Back to List</a>
      </div>
    </form>
  </div>

  <?php else: ?>
  <div style="margin-bottom:1.5rem">
    <a href="projects.php?action=new" class="btn btn-primary">+ Add New Project</a>
  </div>
  <div class="table-card">
    <div class="table-head">
      <h2>All Projects (<?= count($projects) ?>)</h2>
    </div>
    <table>
      <thead><tr><th>Image</th><th>Title</th><th>Tags</th><th>Featured</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($projects as $p): ?>
        <tr>
          <td>
            <?php if (!empty($p['image_path'])): ?>
              <img src="<?= htmlspecialchars($p['image_path']) ?>" class="proj-thumb" alt="">
            <?php else: ?>
              <div class="proj-no-img">🚀</div>
            <?php endif; ?>
          </td>
          <td><strong><?= htmlspecialchars($p['title']) ?></strong></td>
          <td><?php foreach(array_filter(explode(',',$p['tags'])) as $t): ?><span class="tag"><?= htmlspecialchars(trim($t)) ?></span><?php endforeach; ?></td>
          <td><?= $p['featured']?'⭐':'—' ?></td>
          <td>
            <a href="projects.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-ghost btn-sm">✏️ Edit</a>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this project?')">
              <input type="hidden" name="delete_project" value="<?= $p['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">🗑</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($projects)): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--text2);padding:2.5rem">No projects yet. <a href="projects.php?action=new" style="color:var(--accent)">Add your first →</a></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</main>

<script>
// Image preview
document.getElementById('imgInput')?.addEventListener('change', function() {
  if (!this.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => {
    document.getElementById('previewImg').src = e.target.result;
    document.getElementById('newPreview').classList.add('show');
  };
  reader.readAsDataURL(this.files[0]);
});

// Drag & drop
const box = document.getElementById('uploadBox');
if (box) {
  ['dragover','dragenter'].forEach(ev => box.addEventListener(ev, e => { e.preventDefault(); box.classList.add('over'); }));
  ['dragleave','drop'].forEach(ev => box.addEventListener(ev, () => box.classList.remove('over')));
  box.addEventListener('drop', e => {
    e.preventDefault();
    const file = e.dataTransfer.files[0];
    if (!file) return;
    const inp = document.getElementById('imgInput');
    const dt  = new DataTransfer(); dt.items.add(file); inp.files = dt.files;
    const reader = new FileReader();
    reader.onload = ev => {
      document.getElementById('previewImg').src = ev.target.result;
      document.getElementById('newPreview').classList.add('show');
    };
    reader.readAsDataURL(file);
  });
}

// Remove current image
function removeImage() {
  if (!confirm('Remove current image?')) return;
  document.getElementById('existingImage').value = '';
  const sec = document.getElementById('currentImgSection');
  if (sec) sec.style.display = 'none';
}
</script>
</body>
</html>
