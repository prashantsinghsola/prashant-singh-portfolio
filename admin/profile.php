<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$error = ''; $success = '';

// ── Handle form submit ───────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $section = $_POST['section'] ?? '';

    // ── Profile Image ──
    if ($section === 'profile_image') {
        if (!empty($_FILES['profile_img']['name'])) {
            $upload = handleImageUpload('profile_img', 'profile');
            if ($upload['ok']) {
                $old = getSetting('profile_image');
                if ($old) deleteUploadedImage($old);
                saveSetting('profile_image', $upload['path']);
                $success = 'Profile image updated!';
            } else { $error = $upload['error']; }
        } elseif (isset($_POST['remove_profile'])) {
            deleteUploadedImage(getSetting('profile_image'));
            saveSetting('profile_image', '');
            $success = 'Profile image removed.';
        }
    }

    // ── About Image ──
    elseif ($section === 'about_image') {
        if (!empty($_FILES['about_img']['name'])) {
            $upload = handleImageUpload('about_img', 'about');
            if ($upload['ok']) {
                $old = getSetting('about_image');
                if ($old) deleteUploadedImage($old);
                saveSetting('about_image', $upload['path']);
                $success = 'About section image updated!';
            } else { $error = $upload['error']; }
        } elseif (isset($_POST['remove_about'])) {
            deleteUploadedImage(getSetting('about_image'));
            saveSetting('about_image', '');
            $success = 'About image removed.';
        }
    }

    // ── Site Info ──
    elseif ($section === 'site_info') {
        $fields = ['site_name','site_email','site_role','site_location','site_available',
                   'social_github','social_linkedin','social_twitter',
                   'hero_stats_projects','hero_stats_experience','hero_stats_clients'];
        foreach ($fields as $f) {
            if (isset($_POST[$f])) saveSetting($f, trim($_POST[$f]));
        }
        $success = 'Site information saved!';
    }

    // ── About Me Text ──
    elseif ($section === 'about_text') {
        $fields = ['about_title','about_text1','about_text2','about_chips'];
        foreach ($fields as $f) {
            if (isset($_POST[$f])) saveSetting($f, trim($_POST[$f]));
        }
        $success = 'About Me section saved!';
    }

    // Clear settings cache by reloading
    header("Location: profile.php?success=" . urlencode($success));
    exit;
}

$s = getAllSettings();
if (isset($_GET['success'])) $success = $_GET['success'];
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Profile &amp; About — Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
  <style>
    :root{--bg:#0d0d0f;--bg2:#141417;--bg3:#1c1c21;--card:#18181d;--border:rgba(255,255,255,.07);--accent:#7c5cfc;--accent2:#fc5c7d;--text:#f0f0f5;--text2:#9898b0;--radius:12px}
    *{box-sizing:border-box;margin:0;padding:0} body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh} a{color:inherit;text-decoration:none}
    .sidebar{width:240px;background:var(--bg2);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:1.5rem;flex-shrink:0;position:sticky;top:0;height:100vh;overflow:auto}
    .sidebar-logo{font-family:'Syne',sans-serif;font-weight:800;font-size:1.3rem;background:linear-gradient(135deg,var(--accent),var(--accent2));-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:2rem}
    .nav-item{display:flex;align-items:center;gap:.75rem;padding:.7rem 1rem;border-radius:10px;font-size:.9rem;font-weight:500;color:var(--text2);transition:all .2s;margin-bottom:.25rem}
    .nav-item:hover,.nav-item.active{background:var(--bg3);color:var(--text)} .nav-item.active{border-left:2px solid var(--accent);color:var(--accent)} .sidebar-bottom{margin-top:auto}
    .main{flex:1;padding:2rem;max-width:900px;overflow:auto}
    h1{font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;margin-bottom:1.75rem}
    .section-card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:1.75rem;margin-bottom:1.75rem}
    .section-card h2{font-family:'Syne',sans-serif;font-size:1.05rem;font-weight:700;
      margin-bottom:1.5rem;padding-bottom:.75rem;border-bottom:1px solid var(--border);
      display:flex;align-items:center;gap:.5rem}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
    .form-group{display:flex;flex-direction:column;gap:.4rem;margin-bottom:1rem}
    label{font-size:.82rem;font-weight:600;color:var(--text2)}
    input,textarea,select{background:var(--bg3);border:1px solid var(--border);color:var(--text);font-family:'DM Sans',sans-serif;font-size:.9rem;padding:.75rem 1rem;border-radius:10px;outline:none;transition:border-color .2s;width:100%}
    input:focus,textarea:focus,select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(124,92,252,.1)}
    textarea{resize:vertical;min-height:100px}
    .hint{font-size:.76rem;color:var(--text2);margin-top:.2rem;opacity:.8}

    /* Image Upload */
    .img-section{display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start}
    .upload-box{border:2px dashed var(--border);border-radius:var(--radius);padding:1.5rem;text-align:center;cursor:pointer;transition:all .25s;background:var(--bg3);position:relative;overflow:hidden}
    .upload-box:hover,.upload-box.over{border-color:var(--accent);background:rgba(124,92,252,.06)}
    .upload-box input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
    .upload-icon{font-size:2.2rem;margin-bottom:.4rem}
    .upload-label{font-size:.88rem;color:var(--text2)} .upload-label span{color:var(--accent);font-weight:600}
    .upload-hint{font-size:.74rem;color:var(--text2);margin-top:.2rem;opacity:.7}
    .img-preview-area{text-align:center}
    .preview-title{font-size:.8rem;font-weight:600;color:var(--text2);margin-bottom:.6rem}
    .current-img{width:100%;max-height:220px;object-fit:cover;border-radius:10px;border:1px solid var(--border)}
    .no-img-placeholder{width:100%;height:160px;background:var(--bg3);border-radius:10px;border:1px solid var(--border);display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--text2);font-size:.88rem;gap:.5rem}
    .profile-circle{width:130px;height:130px;border-radius:50%;object-fit:cover;border:3px solid var(--accent);margin:0 auto;display:block}
    .profile-placeholder{width:130px;height:130px;border-radius:50%;background:var(--bg3);border:2px dashed var(--border);display:flex;align-items:center;justify-content:center;margin:0 auto;font-size:3rem}
    .new-preview-wrap{margin-top:1rem;display:none} .new-preview-wrap.show{display:block}

    /* Buttons */
    .btn{display:inline-flex;align-items:center;gap:.4rem;padding:.6rem 1.4rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;border:none;transition:all .2s;font-family:'DM Sans',sans-serif}
    .btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff}
    .btn-primary:hover{transform:translateY(-1px);box-shadow:0 4px 20px rgba(124,92,252,.3)}
    .btn-danger{background:rgba(252,92,125,.15);color:var(--accent2);border:1px solid rgba(252,92,125,.3)}
    .btn-row{display:flex;gap:.75rem;flex-wrap:wrap;margin-top:.5rem}
    .alert{padding:.8rem 1.1rem;border-radius:10px;margin-bottom:1.5rem;font-size:.88rem;font-weight:500}
    .alert.success{background:rgba(52,211,153,.15);color:#34d399;border:1px solid rgba(52,211,153,.3)}
    .alert.error  {background:rgba(252,92,125,.15);color:var(--accent2);border:1px solid rgba(252,92,125,.3)}
    .divider{border:none;border-top:1px solid var(--border);margin:1rem 0}
    .chip-hint{background:var(--bg3);border:1px solid var(--border);padding:.6rem .9rem;border-radius:8px;font-size:.78rem;color:var(--text2);margin-top:.4rem}
    @media(max-width:700px){.sidebar{display:none}.form-row,.img-section{grid-template-columns:1fr}}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-logo">⚡ Admin</div>
  <nav>
    <a href="index.php"    class="nav-item">📊 Dashboard</a>
    <a href="projects.php" class="nav-item">🚀 Projects</a>
    <a href="skills.php"   class="nav-item">⚡ Skills</a>
    <a href="messages.php" class="nav-item">✉️ Messages</a>
    <a href="profile.php"  class="nav-item active">👤 Profile &amp; About</a>
  </nav>
  <div class="sidebar-bottom">
    <a href="/portfolio/" class="nav-item">🌐 View Site</a>
    <a href="logout.php"  class="nav-item">🚪 Logout</a>
  </div>
</aside>

<main class="main">
  <h1>👤 Profile &amp; About Me</h1>

  <?php if ($error):   ?><div class="alert error">❌ <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

  <!-- ════════════════════════════════════════
       SECTION 1 — PROFILE / HERO IMAGE
  ════════════════════════════════════════ -->
  <div class="section-card">
    <h2>🖼️ Profile Photo <span style="font-size:.8rem;color:var(--text2);font-weight:400">(shown in hero section)</span></h2>

    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="section" value="profile_image">

      <div class="img-section">
        <!-- Upload box -->
        <div>
          <div class="upload-box" id="profileUploadBox">
            <input type="file" name="profile_img" id="profileImgInput" accept="image/jpeg,image/png,image/webp">
            <div class="upload-icon">🤳</div>
            <div class="upload-label"><span>Click to upload</span> your photo</div>
            <div class="upload-hint">Best: square image, min 400×400px, max 5MB</div>
          </div>

          <!-- New preview -->
          <div class="new-preview-wrap" id="profileNewPreview" style="margin-top:.75rem;text-align:center">
            <div class="preview-title">New photo preview:</div>
            <img src="" id="profilePreviewImg" class="profile-circle" alt="Preview">
          </div>

          <div class="btn-row" style="margin-top:1rem">
            <button type="submit" class="btn btn-primary">💾 Save Profile Photo</button>
            <?php if (!empty($s['profile_image'])): ?>
              <button type="submit" name="remove_profile" value="1" class="btn btn-danger"
                onclick="return confirm('Remove profile photo?')">🗑 Remove</button>
            <?php endif; ?>
          </div>
        </div>

        <!-- Current photo -->
        <div class="img-preview-area">
          <div class="preview-title">Current profile photo:</div>
          <?php if (!empty($s['profile_image'])): ?>
            <img src="<?= htmlspecialchars($s['profile_image']) ?>" class="profile-circle" alt="Profile Photo">
            <p style="font-size:.78rem;color:var(--text2);margin-top:.6rem">✅ Photo is set</p>
          <?php else: ?>
            <div class="profile-placeholder">👤</div>
            <p style="font-size:.78rem;color:var(--text2);margin-top:.6rem">No photo uploaded yet</p>
          <?php endif; ?>
        </div>
      </div>
    </form>
  </div>

  <!-- ════════════════════════════════════════
       SECTION 2 — ABOUT SECTION IMAGE
  ════════════════════════════════════════ -->
  <div class="section-card">
    <h2>📷 About Section Image <span style="font-size:.8rem;color:var(--text2);font-weight:400">(left side of About Me)</span></h2>

    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="section" value="about_image">

      <div class="img-section">
        <div>
          <div class="upload-box" id="aboutUploadBox">
            <input type="file" name="about_img" id="aboutImgInput" accept="image/jpeg,image/png,image/webp">
            <div class="upload-icon">📸</div>
            <div class="upload-label"><span>Click to upload</span> about image</div>
            <div class="upload-hint">Best: portrait/tall image, min 600×700px, max 5MB</div>
          </div>

          <div class="new-preview-wrap" id="aboutNewPreview" style="margin-top:.75rem">
            <div class="preview-title">New image preview:</div>
            <img src="" id="aboutPreviewImg" class="current-img" alt="Preview">
          </div>

          <div class="btn-row" style="margin-top:1rem">
            <button type="submit" class="btn btn-primary">💾 Save About Image</button>
            <?php if (!empty($s['about_image'])): ?>
              <button type="submit" name="remove_about" value="1" class="btn btn-danger"
                onclick="return confirm('Remove about image?')">🗑 Remove</button>
            <?php endif; ?>
          </div>
        </div>

        <div class="img-preview-area">
          <div class="preview-title">Current about image:</div>
          <?php if (!empty($s['about_image'])): ?>
            <img src="<?= htmlspecialchars($s['about_image']) ?>" class="current-img" alt="About Image">
          <?php else: ?>
            <div class="no-img-placeholder">
              <span style="font-size:2rem">🖼️</span>
              <span>No image uploaded yet</span>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </form>
  </div>

  <!-- ════════════════════════════════════════
       SECTION 3 — ABOUT ME TEXT
  ════════════════════════════════════════ -->
  <div class="section-card">
    <h2>✍️ About Me Details</h2>

    <form method="POST">
      <input type="hidden" name="section" value="about_text">

      <div class="form-group">
        <label>Section Headline</label>
        <input type="text" name="about_title" value="<?= htmlspecialchars($s['about_title'] ?? 'Crafting digital experiences') ?>" placeholder="Crafting digital experiences">
        <div class="hint">This appears as the big heading in the About section</div>
      </div>

      <div class="form-group">
        <label>First Paragraph</label>
        <textarea name="about_text1" rows="4" placeholder="Tell visitors who you are…"><?= htmlspecialchars($s['about_text1'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label>Second Paragraph</label>
        <textarea name="about_text2" rows="4" placeholder="Hobbies, passions, interests…"><?= htmlspecialchars($s['about_text2'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label>Skill Chips / Traits</label>
        <input type="text" name="about_chips"
          value="<?= htmlspecialchars($s['about_chips'] ?? 'Problem Solver,Clean Code,Team Player') ?>"
          placeholder="Problem Solver,Clean Code,Team Player,Fast Learner">
        <div class="chip-hint">
          💡 Separate each tag with a <strong>comma</strong> — e.g: <em>Problem Solver,Clean Code,Remote-Ready</em>
        </div>
      </div>

      <div class="btn-row">
        <button type="submit" class="btn btn-primary">💾 Save About Me</button>
      </div>
    </form>
  </div>

  <!-- ════════════════════════════════════════
       SECTION 4 — SITE INFO
  ════════════════════════════════════════ -->
  <div class="section-card">
    <h2>⚙️ Site Information &amp; Stats</h2>

    <form method="POST">
      <input type="hidden" name="section" value="site_info">

      <div class="form-row">
        <div class="form-group">
          <label>Your Full Name</label>
          <input type="text" name="site_name" value="<?= htmlspecialchars($s['site_name'] ?? '') ?>" placeholder="Alex Morgan">
        </div>
        <div class="form-group">
          <label>Contact Email</label>
          <input type="email" name="site_email" value="<?= htmlspecialchars($s['site_email'] ?? '') ?>" placeholder="you@example.com">
        </div>
      </div>

      <div class="form-group">
        <label>Roles (pipe-separated for typing animation)</label>
        <input type="text" name="site_role" value="<?= htmlspecialchars($s['site_role'] ?? '') ?>" placeholder="Full Stack Developer|UI/UX Designer|PHP Expert">
        <div class="hint">💡 Separate each role with <strong>|</strong> — they will rotate automatically</div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Location</label>
          <input type="text" name="site_location" value="<?= htmlspecialchars($s['site_location'] ?? '') ?>" placeholder="Delhi, India">
        </div>
        <div class="form-group">
          <label>Availability Badge</label>
          <select name="site_available">
            <option value="1" <?= ($s['site_available']??'1')==='1'?'selected':'' ?>>✅ Available for hire</option>
            <option value="0" <?= ($s['site_available']??'1')==='0'?'selected':'' ?>>🔴 Not available</option>
          </select>
        </div>
      </div>

      <hr class="divider">
      <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:.9rem;color:var(--text2);margin-bottom:.75rem">📊 Hero Stats</div>

      <div class="form-row" style="grid-template-columns:1fr 1fr 1fr">
        <div class="form-group">
          <label>Projects Done</label>
          <input type="number" name="hero_stats_projects" value="<?= htmlspecialchars($s['hero_stats_projects']??'50') ?>" min="0">
        </div>
        <div class="form-group">
          <label>Years Experience</label>
          <input type="number" name="hero_stats_experience" value="<?= htmlspecialchars($s['hero_stats_experience']??'5') ?>" min="0">
        </div>
        <div class="form-group">
          <label>Happy Clients</label>
          <input type="number" name="hero_stats_clients" value="<?= htmlspecialchars($s['hero_stats_clients']??'30') ?>" min="0">
        </div>
      </div>

      <hr class="divider">
      <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:.9rem;color:var(--text2);margin-bottom:.75rem">🔗 Social Links</div>

      <div class="form-row">
        <div class="form-group">
          <label>GitHub URL</label>
          <input type="url" name="social_github" value="<?= htmlspecialchars($s['social_github']??'') ?>" placeholder="https://github.com/yourusername">
        </div>
        <div class="form-group">
          <label>LinkedIn URL</label>
          <input type="url" name="social_linkedin" value="<?= htmlspecialchars($s['social_linkedin']??'') ?>" placeholder="https://linkedin.com/in/yourname">
        </div>
      </div>
      <div class="form-group" style="max-width:48%">
        <label>Twitter / X URL</label>
        <input type="url" name="social_twitter" value="<?= htmlspecialchars($s['social_twitter']??'') ?>" placeholder="https://twitter.com/yourhandle">
      </div>

      <div class="btn-row">
        <button type="submit" class="btn btn-primary">💾 Save Site Info</button>
      </div>
    </form>
  </div>

</main>

<script>
// Profile image preview
document.getElementById('profileImgInput')?.addEventListener('change', function() {
  if (!this.files[0]) return;
  const r = new FileReader();
  r.onload = e => {
    document.getElementById('profilePreviewImg').src = e.target.result;
    document.getElementById('profileNewPreview').classList.add('show');
  };
  r.readAsDataURL(this.files[0]);
});

// About image preview
document.getElementById('aboutImgInput')?.addEventListener('change', function() {
  if (!this.files[0]) return;
  const r = new FileReader();
  r.onload = e => {
    document.getElementById('aboutPreviewImg').src = e.target.result;
    document.getElementById('aboutNewPreview').classList.add('show');
  };
  r.readAsDataURL(this.files[0]);
});

// Drag over highlights
['profileUploadBox','aboutUploadBox'].forEach(id => {
  const box = document.getElementById(id);
  if (!box) return;
  ['dragover','dragenter'].forEach(ev => box.addEventListener(ev, e => { e.preventDefault(); box.classList.add('over'); }));
  ['dragleave','drop'].forEach(ev => box.addEventListener(ev, () => box.classList.remove('over')));
});
</script>
</body>
</html>
