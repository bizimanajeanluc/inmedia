<?php
/**
 * SocialWave – Bookmarks Page (placeholder)
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$cu = currentUser();
$pageTitle = 'Bookmarks – SocialWave';
include __DIR__ . '/../includes/header.php';
?>
<div class="container" style="max-width:680px;margin:0 auto;">
  <div class="card card-body" style="text-align:center;padding:60px 20px;">
    <i class="fas fa-bookmark" style="font-size:48px;color:var(--primary);margin-bottom:16px;opacity:.7;"></i>
    <h2 style="margin-bottom:8px;">Bookmarks</h2>
    <p style="color:var(--text2);font-size:14px;">Save posts you want to revisit. Click the bookmark icon on any post to save it here.</p>
    <p style="color:#9ca3af;font-size:13px;margin-top:16px;">Coming soon — this feature is under development.</p>
    <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary mt-4"><i class="fas fa-home"></i> Back to Feed</a>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
