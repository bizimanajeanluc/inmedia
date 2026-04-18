<?php
/**
 * SocialWave – Edit Post Page
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$cu  = currentUser();
$db  = getDB();

$postId = (int)($_GET['id'] ?? 0);
if (!$postId) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$stmt = $db->prepare("SELECT * FROM posts WHERE id=? AND user_id=? LIMIT 1");
$stmt->execute([$postId, $cu['id']]);
$post = $stmt->fetch();
if (!$post) { header('Location: ' . BASE_URL . '/index.php'); exit; }
normalizeCommentsClosed($post);

$errors = [];
$msg    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $title      = trim($_POST['title']   ?? '');
    $content    = trim($_POST['content'] ?? '');
    $is_private = (int)($_POST['is_private'] ?? 0);
    $is_draft   = (int)($_POST['is_draft']   ?? 0);
    $alt_text   = trim($_POST['alt_text'] ?? '');
    $comments_closed = (int)($_POST['comments_closed'] ?? 0);

    if (empty($content)) { $errors[] = 'Content cannot be empty.'; }

    if (empty($errors)) {
        // Handle new images
        $existingImages = !empty($post['images']) ? json_decode($post['images'], true) : [];
        $newImages      = $existingImages;

        if (!empty($_FILES['images']['name'][0])) {
            $files = $_FILES['images'];
            $count = count($files['name']);
            $newImages = [];
            for ($i = 0; $i < $count; $i++) {
                $file = [
                    'name'     => $files['name'][$i],
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];
                $name = uploadImage($file, POST_IMG_PATH);
                if ($name) $newImages[] = $name;
            }
            // Delete old images
            foreach ($existingImages as $img) {
                $path = POST_IMG_PATH . $img;
                if (file_exists($path)) unlink($path);
            }
        }

        $db->prepare("UPDATE posts SET title=?,content=?,images=?,alt_text=?,is_private=?,is_draft=?,comments_closed=? WHERE id=?")
           ->execute([$title, $content, $newImages ? json_encode($newImages) : null, $alt_text, $is_private, $is_draft, $comments_closed, $post['id']]);

        setFlash('success', 'Post updated successfully.');
        header('Location: ' . BASE_URL . '/pages/post.php?p=' . $post['slug']);
        exit;
    }
}

$postImages = !empty($post['images']) ? json_decode($post['images'], true) : [];
$pageTitle  = 'Edit Post – SocialWave';
include __DIR__ . '/../includes/header.php';
?>
<div class="container" style="max-width:680px;margin:0 auto;">
  <div class="card card-body">
    <h2 style="margin-bottom:20px;"><i class="fas fa-edit" style="color:var(--primary);"></i> Edit Post</h2>

    <?php foreach ($errors as $e): ?>
    <div class="flash flash-error" style="position:static;margin-bottom:12px;animation:none;"><?= e($e) ?></div>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

      <div class="form-group">
        <label>Title <span style="color:#9ca3af;">(optional)</span></label>
        <input type="text" name="title" value="<?= e($post['title']) ?>" placeholder="Post title">
      </div>

      <div class="form-group">
        <label>Content *</label>
        <textarea name="content" rows="6" required placeholder="What's on your mind?"><?= e($post['content']) ?></textarea>
      </div>

      <div class="form-group">
        <label>Alt text for images</label>
        <input type="text" name="alt_text" value="<?= e($post['alt_text'] ?? '') ?>" placeholder="Describe images for accessibility">
      </div>

      <!-- Current Images -->
      <?php if (!empty($postImages)): ?>
      <div class="form-group">
        <label style="font-weight:600;font-size:13px;color:var(--text2);display:block;margin-bottom:8px;">Current Images</label>
        <div class="ep-current-imgs">
          <?php foreach ($postImages as $img): ?>
          <img src="<?= BASE_URL ?>/uploads/posts/<?= e($img) ?>" class="ep-current-img" alt="">
          <?php endforeach; ?>
        </div>
        <p style="font-size:12px;color:var(--text3);margin-top:8px;"><i class="fas fa-info-circle"></i> Uploading new images below will replace these.</p>
      </div>
      <?php endif; ?>

      <div class="form-group">
        <label style="font-weight:600;font-size:13px;color:var(--text2);display:block;margin-bottom:8px;">Replace Images</label>
        <label for="editImgsInput" class="ep-upload-btn">
          <i class="fas fa-cloud-upload-alt"></i>
          <span id="epUploadLabel">Click to choose new images</span>
          <small>JPG, PNG, WEBP · Max 5MB each</small>
        </label>
        <input type="file" id="editImgsInput" name="images[]" multiple accept="image/*"
               style="display:none" onchange="previewEditImages(this)">
        <div id="editImgPreview" class="ep-preview-grid"></div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:20px;">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px;">
          <input type="checkbox" name="is_private" value="1" <?= $post['is_private']?'checked':'' ?> style="accent-color:var(--primary);width:16px;height:16px;"> 🔒 Private
        </label>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px;">
          <input type="checkbox" name="is_draft" value="1" <?= $post['is_draft']?'checked':'' ?> style="accent-color:var(--primary);width:16px;height:16px;"> 📝 Draft
        </label>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px;">
          <input type="checkbox" name="comments_closed" value="1" <?= $post['comments_closed']?'checked':'' ?> style="accent-color:var(--primary);width:16px;height:16px;"> 💬 Close Comments
        </label>
      </div>

      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
        <a href="<?= BASE_URL ?>/pages/post.php?p=<?= e($post['slug']) ?>" class="btn btn-ghost"><i class="fas fa-times"></i> Cancel</a>
      </div>
    </form>
  </div>
</div>

<script>
function previewEditImages(input) {
  const area  = document.getElementById('editImgPreview');
  const label = document.getElementById('epUploadLabel');
  const files = Array.from(input.files);
  area.innerHTML = '';
  if (label) label.textContent = files.length + ' image' + (files.length !== 1 ? 's' : '') + ' selected';
  files.forEach((file, i) => {
    const wrap = document.createElement('div');
    wrap.className = 'ep-preview-item';
    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    img.alt = file.name;
    const badge = document.createElement('div');
    badge.className = 'ep-preview-badge';
    badge.textContent = (i + 1);
    wrap.appendChild(img);
    wrap.appendChild(badge);
    area.appendChild(wrap);
  });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
