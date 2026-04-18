<?php
/**
 * SocialWave – Explore Page v3.0
 * Modern Instagram-style grid + people discovery
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$cu  = currentUser();
$db  = getDB();

$q    = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'posts';

if ($q) {
    $like = '%'.$q.'%';
    $postsStmt = $db->prepare("
        SELECT p.*, u.username, u.full_name, u.slug AS user_slug, u.avatar_path, u.initials, u.avatar_color,
               (SELECT COUNT(*) FROM likes l WHERE l.post_id=p.id) AS like_count,
               (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) AS comment_count
        FROM posts p JOIN users u ON u.id=p.user_id
        WHERE p.is_draft=0 AND p.is_private=0 AND (p.title LIKE ? OR p.content LIKE ?)
        ORDER BY p.created_at DESC LIMIT 30
    ");
    $postsStmt->execute([$like, $like]);
    $posts = $postsStmt->fetchAll();

    $usersStmt = $db->prepare("SELECT * FROM users WHERE (full_name LIKE ? OR username LIKE ?) AND is_active=1 LIMIT 20");
    $usersStmt->execute([$like, $like]);
    $users = $usersStmt->fetchAll();
} else {
    $postsStmt = $db->query("
        SELECT p.*, u.username, u.full_name, u.slug AS user_slug, u.avatar_path, u.initials, u.avatar_color,
               COUNT(DISTINCT l.id) AS like_count,
               COUNT(DISTINCT c.id) AS comment_count
        FROM posts p JOIN users u ON u.id=p.user_id
        LEFT JOIN likes l ON l.post_id=p.id
        LEFT JOIN comments c ON c.post_id=p.id
        WHERE p.is_draft=0 AND p.is_private=0
        GROUP BY p.id ORDER BY like_count DESC, p.created_at DESC LIMIT 30
    ");
    $posts = $postsStmt->fetchAll();

    $usersStmt = $db->query("SELECT u.*, COUNT(f.follower_id) AS follower_count FROM users u LEFT JOIN followers f ON f.following_id=u.id WHERE u.is_active=1 GROUP BY u.id ORDER BY follower_count DESC LIMIT 12");
    $users = $usersStmt->fetchAll();
}

$pageTitle = $q ? "Search: $q – SocialWave" : 'Explore – SocialWave';
include __DIR__ . '/../includes/header.php';
?>

<div class="container" style="max-width:900px;margin:0 auto;padding-top:12px;">

  <!-- Hero Search -->
  <div class="explore-hero">
    <h2><i class="fas fa-compass"></i> Explore SocialWave</h2>
    <p>Discover trending posts, new people, and fresh content</p>
    <form method="GET" action="" class="explore-search-wrap">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search posts, people, topics…" autocomplete="off">
      <button type="submit"><i class="fas fa-search"></i></button>
    </form>
  </div>

  <?php if ($q): ?>
  <!-- Search results view -->
  <div class="explore-tabs">
    <a href="?q=<?= urlencode($q) ?>&type=posts" class="explore-tab <?= $type!=='users'?'active':'' ?>">
      <i class="fas fa-th"></i> Posts (<?= count($posts) ?>)
    </a>
    <a href="?q=<?= urlencode($q) ?>&type=users" class="explore-tab <?= $type==='users'?'active':'' ?>">
      <i class="fas fa-users"></i> People (<?= count($users) ?>)
    </a>
  </div>

  <?php if ($type === 'users'): ?>
  <div class="section-header">
    <h3><i class="fas fa-users" style="color:var(--primary);"></i> People</h3>
  </div>
  <div class="explore-people-grid">
    <?php foreach ($users as $u):
      $isMe = $u['id'] == $cu['id'];
      $followingHim = isFollowing($cu['id'], $u['id']);
    ?>
    <div class="explore-person-card">
      <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($u['slug']) ?>" style="text-decoration:none;">
        <div style="margin:0 auto 8px;width:56px;height:56px;"><?= avatarHtml($u, '56px') ?></div>
        <div class="explore-person-name"><?= e($u['full_name']) ?></div>
        <div class="explore-person-handle">@<?= e($u['username']) ?></div>
      </a>
      <?php if (!$isMe): ?>
      <button class="btn btn-sm <?= $followingHim?'btn-ghost':'btn-primary' ?> btn-block" onclick="toggleFollow(<?= $u['id'] ?>,this)">
        <?= $followingHim ? '<i class="fas fa-check"></i> Following' : '<i class="fas fa-user-plus"></i> Follow' ?>
      </button>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if (empty($users)): ?>
    <div style="grid-column:1/-1;" class="empty-state"><i class="fas fa-user-slash"></i><p>No people found for "<?= e($q) ?>"</p></div>
    <?php endif; ?>
  </div>

  <?php else: ?>
  <!-- Posts grid for search -->
  <?php if (empty($posts)): ?>
  <div class="card"><div class="empty-state"><i class="fas fa-search"></i><p>No posts found for "<?= e($q) ?>"</p></div></div>
  <?php else: ?>
  <div class="section-header">
    <h3><i class="fas fa-th" style="color:var(--primary);"></i> Posts</h3>
    <span style="font-size:13px;color:var(--text3);"><?= count($posts) ?> results</span>
  </div>
  <div class="explore-post-grid">
    <?php foreach ($posts as $pi => $post):
      $postImages = json_decode($post['images'] ?? '[]', true);
      $thumb = !empty($postImages) ? $postImages[0] : null;
    ?>
    <a href="<?= BASE_URL ?>/pages/post.php?p=<?= e($post['slug']) ?>"
       class="explore-post-cell <?= $pi === 0 ? 'explore-cell-featured' : '' ?>">
      <?php if ($thumb): ?>
        <img src="<?= BASE_URL ?>/uploads/posts/<?= e($thumb) ?>" alt="" loading="lazy">
      <?php else: ?>
        <div class="explore-post-cell-text"><?= e(truncate($post['title'] ?: $post['content'], 60)) ?></div>
      <?php endif; ?>
      <div class="explore-post-cell-overlay">
        <span><i class="fas fa-heart"></i> <?= formatCount($post['like_count'] ?? 0) ?></span>
        <span><i class="fas fa-comment"></i> <?= formatCount($post['comment_count'] ?? 0) ?></span>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>

  <?php else: ?>
  <!-- Discover view (no search) -->

  <!-- People to discover -->
  <?php if (!empty($users)): ?>
  <div class="section-header" style="margin-bottom:14px;">
    <h3><i class="fas fa-star" style="color:#FFA726;"></i> Discover People</h3>
    <a href="?type=users&q=">See more</a>
  </div>
  <div style="display:flex;gap:10px;overflow-x:auto;padding-bottom:8px;scrollbar-width:none;margin-bottom:20px;" class="people-scroll">
    <?php foreach (array_slice($users, 0, 8) as $u):
      $isMe = $u['id'] == $cu['id'];
      $followingHim = isFollowing($cu['id'], $u['id']);
    ?>
    <div style="flex-shrink:0;width:130px;background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:16px 10px;text-align:center;box-shadow:var(--shadow);">
      <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($u['slug']) ?>" style="text-decoration:none;">
        <div style="margin:0 auto 8px;width:52px;height:52px;"><?= avatarHtml($u, '52px') ?></div>
        <div style="font-weight:700;font-size:12px;color:var(--text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($u['full_name']) ?></div>
        <div style="font-size:10px;color:var(--text3);margin-bottom:8px;">@<?= e($u['username']) ?></div>
        <?php if (isset($u['follower_count'])): ?>
        <div style="font-size:10px;color:var(--text2);margin-bottom:8px;"><?= formatCount((int)$u['follower_count']) ?> followers</div>
        <?php endif; ?>
      </a>
      <?php if (!$isMe): ?>
      <button style="width:100%;padding:5px;border-radius:8px;font-size:11px;font-weight:700;border:1.5px solid var(--primary);color:var(--primary);background:transparent;cursor:pointer;transition:.2s;" onclick="toggleFollow(<?= $u['id'] ?>,this)"
        onmouseover="this.style.background='var(--primary)';this.style.color='#fff'"
        onmouseout="this.style.background='transparent';this.style.color='var(--primary)'">
        <?= $followingHim ? '✓ Following' : '+ Follow' ?>
      </button>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Trending posts grid -->
  <div class="section-header" style="margin-bottom:14px;">
    <h3><i class="fas fa-fire" style="color:#FF6B6B;"></i> Trending Posts</h3>
    <span style="font-size:13px;color:var(--text3);"><?= count($posts) ?> posts</span>
  </div>

  <?php if (empty($posts)): ?>
  <div class="card"><div class="empty-state"><i class="fas fa-newspaper"></i><p>No posts yet. Be the first to post!</p></div></div>
  <?php else: ?>
  <div class="explore-post-grid">
    <?php foreach ($posts as $pi => $post):
      $postImages = json_decode($post['images'] ?? '[]', true);
      $thumb = !empty($postImages) ? $postImages[0] : null;
      $featured = ($pi === 0 || $pi === 7);
    ?>
    <a href="<?= BASE_URL ?>/pages/post.php?p=<?= e($post['slug']) ?>"
       class="explore-post-cell <?= $featured ? 'explore-cell-featured' : '' ?>">
      <?php if ($thumb): ?>
        <img src="<?= BASE_URL ?>/uploads/posts/<?= e($thumb) ?>" alt="" loading="lazy">
      <?php else: ?>
        <div class="explore-post-cell-text"><?= e(truncate($post['title'] ?: $post['content'], 80)) ?></div>
      <?php endif; ?>
      <div class="explore-post-cell-overlay">
        <span><i class="fas fa-heart"></i> <?= formatCount($post['like_count'] ?? 0) ?></span>
        <span><i class="fas fa-comment"></i> <?= formatCount($post['comment_count'] ?? 0) ?></span>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Full people grid below -->
  <?php if (!empty($users)): ?>
  <div class="section-header" style="margin-top:28px;margin-bottom:14px;">
    <h3><i class="fas fa-users" style="color:var(--primary);"></i> All Users</h3>
  </div>
  <div class="explore-people-grid">
    <?php foreach ($users as $u):
      $isMe = $u['id'] == $cu['id'];
      $followingHim = isFollowing($cu['id'], $u['id']);
    ?>
    <div class="explore-person-card">
      <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($u['slug']) ?>" style="text-decoration:none;">
        <div style="margin:0 auto 8px;width:56px;height:56px;"><?= avatarHtml($u, '56px') ?></div>
        <div class="explore-person-name"><?= e($u['full_name']) ?></div>
        <div class="explore-person-handle">@<?= e($u['username']) ?></div>
        <?php if (isset($u['follower_count'])): ?>
        <div style="font-size:11px;color:var(--text3);margin-bottom:4px;"><?= formatCount((int)$u['follower_count']) ?> followers</div>
        <?php endif; ?>
      </a>
      <?php if (!$isMe): ?>
      <button class="btn btn-sm <?= $followingHim?'btn-ghost':'btn-primary' ?> btn-block" onclick="toggleFollow(<?= $u['id'] ?>,this)">
        <?= $followingHim ? '<i class="fas fa-check"></i> Following' : '<i class="fas fa-user-plus"></i> Follow' ?>
      </button>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
