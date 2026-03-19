<?php
// ============================================
//  includes/helpers.php
//  Image upload + settings helpers
// ============================================

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', '/portfolio/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg','image/png','image/webp','image/gif']);

// ── Ensure upload folder exists ──────────────
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// ── Get a single site setting ────────────────
function getSetting(string $key, string $default = ''): string {
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    try {
        $db   = getDB();
        $stmt = $db->prepare("SELECT `value` FROM site_settings WHERE `key` = ? LIMIT 1");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? $row['value'] : $default;
    } catch (Exception $e) {
        $cache[$key] = $default;
    }
    return $cache[$key];
}

// ── Get all settings as key=>value array ─────
function getAllSettings(): array {
    try {
        $db   = getDB();
        $rows = $db->query("SELECT `key`, `value` FROM site_settings")->fetchAll();
        $out  = [];
        foreach ($rows as $r) $out[$r['key']] = $r['value'];
        return $out;
    } catch (Exception $e) {
        return [];
    }
}

// ── Save a single setting ────────────────────
function saveSetting(string $key, string $value): void {
    $db = getDB();
    $db->prepare("INSERT INTO site_settings (`key`,`value`) VALUES (?,?)
                  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)")
       ->execute([$key, $value]);
}

// ── Handle image file upload ─────────────────
// Returns ['ok'=>true,'path'=>'...'] or ['ok'=>false,'error'=>'...']
function handleImageUpload(string $inputName, string $prefix = 'img'): array {
    if (empty($_FILES[$inputName]['name'])) {
        return ['ok' => false, 'error' => 'No file selected.'];
    }

    $file     = $_FILES[$inputName];
    $tmpPath  = $file['tmp_name'];
    $origName = basename($file['name']);
    $size     = $file['size'];
    $mimeType = mime_content_type($tmpPath);

    if ($size > MAX_FILE_SIZE) {
        return ['ok' => false, 'error' => 'File too large. Max 5MB allowed.'];
    }
    if (!in_array($mimeType, ALLOWED_TYPES, true)) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, WebP, GIF images allowed.'];
    }

    // Generate unique filename
    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $filename = $prefix . '_' . uniqid() . '.' . $ext;
    $destPath = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'error' => 'Failed to save file. Check folder permissions.'];
    }

    return ['ok' => true, 'path' => UPLOAD_URL . $filename, 'filename' => $filename];
}

// ── Delete an uploaded image ─────────────────
function deleteUploadedImage(string $urlPath): void {
    if (empty($urlPath)) return;
    $filename = basename($urlPath);
    $fullPath = UPLOAD_DIR . $filename;
    if (file_exists($fullPath)) @unlink($fullPath);
}

// ── Return image src (uploaded path or fallback) ─
function imgSrc(string $stored, string $fallback = ''): string {
    return !empty($stored) ? htmlspecialchars($stored) : htmlspecialchars($fallback);
}
