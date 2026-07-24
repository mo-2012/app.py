<?php
require_once __DIR__ . '/config.php';
require_login();
$me = current_user();
$tags = sb_select('game_tags', [], '*', 'id.asc');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $caption = trim($_POST['caption'] ?? '');
    $tagId = (int)($_POST['game_tag_id'] ?? 0) ?: null;
    $mediaPath = null;

    if (!empty($_FILES['media']['name'])) {
        $file = $_FILES['media'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Upload failed.';
        } elseif ($file['size'] > MAX_UPLOAD_BYTES) {
            $error = 'File too large (max 5MB).';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $mimeByExt = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
            if (!isset($mimeByExt[$ext])) {
                $error = 'Only jpg, png, gif, webp allowed.';
            } else {
                // Upload straight to Supabase Storage — no local uploads/ folder needed,
                // so this works fine even when the code is deployed straight from GitHub.
                $objectName = bin2hex(random_bytes(12)) . '.' . $ext;
                $uploadUrl = rtrim(SUPABASE_URL, '/') . '/storage/v1/object/' . SUPABASE_STORAGE_BUCKET . '/' . $objectName;

                $ch = curl_init($uploadUrl);
                curl_setopt_array($ch, [
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_HTTPHEADER => [
                        'apikey: ' . SUPABASE_SERVICE_KEY,
                        'Authorization: Bearer ' . SUPABASE_SERVICE_KEY,
                        'Content-Type: ' . $mimeByExt[$ext],
                    ],
                    CURLOPT_POSTFIELDS => file_get_contents($file['tmp_name']),
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 30,
                ]);
                $resp = curl_exec($ch);
                $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($status !== 200) {
                    $error = 'Could not upload the image.';
                } else {
                    $mediaPath = rtrim(SUPABASE_URL, '/') . '/storage/v1/object/public/' . SUPABASE_STORAGE_BUCKET . '/' . $objectName;
                }
            }
        }
    }

    if (!$error && $caption === '' && !$mediaPath) {
        $error = 'Add a caption or an image.';
    }

    if (!$error) {
        sb_insert('posts', [
            'user_id' => $me['id'],
            'caption' => $caption,
            'media_path' => $mediaPath,
            'game_tag_id' => $tagId,
        ]);
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
  <div class="auth-card">
    <h1 class="auth-title"><?= e(t('post_button')) ?></h1>
    <?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="post-form">
      <textarea name="caption" rows="3" maxlength="500" placeholder="<?= e(t('post_placeholder')) ?>"></textarea>
      <select name="game_tag_id">
        <?php foreach ($tags as $tag): ?>
          <option value="<?= (int)$tag['id'] ?>"><?= e($tag['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="file" name="media" accept="image/*">
      <p class="hint"><?= e(t('post_upload_hint')) ?></p>
      <button type="submit" class="btn-primary"><?= e(t('post_button')) ?></button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
