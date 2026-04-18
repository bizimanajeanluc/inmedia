<?php
/**
 * SocialWave – User Profile Page v2.0
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$cu = currentUser();
$db = getDB();

$slug = trim($_GET['u'] ?? '');
if (!$slug) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$stmt = $db->prepare("SELECT * FROM users WHERE slug = ? LIMIT 1");
$stmt->execute([$slug]);
$profile = $stmt->fetch();
if (!$profile) { http_response_code(404); die('<h1>User not found</h1>'); }

$isOwn      = ($cu['id'] == $profile['id']);
$isFollowing = !$isOwn && isFollowing($cu['id'], $profile['id']);

// Stats
$pcQ = $db->prepare("SELECT COUNT(*) FROM posts WHERE user_id=? AND is_draft=0"); $pcQ->execute([$profile['id']]);
$postsCount = (int)$pcQ->fetchColumn();
$fcQ = $db->prepare("SELECT COUNT(*) FROM followers WHERE following_id=?"); $fcQ->execute([$profile['id']]);
$followersCount = (int)$fcQ->fetchColumn();
$fgQ = $db->prepare("SELECT COUNT(*) FROM followers WHERE follower_id=?"); $fgQ->execute([$profile['id']]);
$followingCount = (int)$fgQ->fetchColumn();

// Posts
$postsStmt = $db->prepare("
    SELECT p.*, u.username, u.full_name, u.slug AS user_slug, u.avatar_path, u.initials, u.avatar_color
    FROM posts p JOIN users u ON u.id = p.user_id
    WHERE p.user_id = ? AND p.is_draft = 0 " . ($isOwn ? '' : "AND p.is_private = 0") . "
    ORDER BY p.created_at DESC LIMIT 20
");
$postsStmt->execute([$profile['id']]);
$posts = $postsStmt->fetchAll();

// Followers/Following lists
$fwersStmt = $db->prepare("SELECT u.* FROM followers f JOIN users u ON u.id=f.follower_id WHERE f.following_id=? LIMIT 16");
$fwersStmt->execute([$profile['id']]);
$followersList = $fwersStmt->fetchAll();

$fwingStmt = $db->prepare("SELECT u.* FROM followers f JOIN users u ON u.id=f.following_id WHERE f.follower_id=? LIMIT 16");
$fwingStmt->execute([$profile['id']]);
$followingList = $fwingStmt->fetchAll();

// Trending posts (first 4 by likes; fallback to recent if none)
$trendStmt = $db->query("
    SELECT p.slug, p.title, p.content, p.images,
           COUNT(DISTINCT l.id) as like_count,
           COUNT(DISTINCT c.id) as comment_count
    FROM posts p
    LEFT JOIN likes l ON l.post_id = p.id
    LEFT JOIN comments c ON c.post_id = p.id
    WHERE p.is_private = 0 AND p.is_draft = 0
    GROUP BY p.id ORDER BY like_count DESC, p.created_at DESC LIMIT 4
");
$trendingPosts = $trendStmt->fetchAll();
// If no trending posts at all, show the most recent 4
if (empty($trendingPosts)) {
    $recentStmt = $db->query("
        SELECT p.slug, p.title, p.content, p.images, 0 as like_count, 0 as comment_count
        FROM posts p WHERE p.is_private=0 AND p.is_draft=0
        ORDER BY p.created_at DESC LIMIT 4
    ");
    $trendingPosts = $recentStmt->fetchAll();
}

// Suggested users (8, not the profile owner, not already followed by current user)
$sugStmt = $db->prepare("
    SELECT u.* FROM users u
    WHERE u.id != ? AND u.id != ?
    AND u.id NOT IN (SELECT following_id FROM followers WHERE follower_id = ?)
    ORDER BY RAND() LIMIT 8
");
$sugStmt->execute([$cu['id'], $profile['id'], $cu['id']]);
$suggestedUsers = $sugStmt->fetchAll();

$pageTitle = e($profile['full_name']) . ' – SocialWave';
include __DIR__ . '/../includes/header.php';
?>

<div class="container" style="max-width:1060px;margin:0 auto;padding-top:16px;">
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;" class="profile-two-col">
<div>
  <!-- Profile Card -->
  <div class="card" style="overflow:visible;margin-bottom:16px;">
    <!-- Cover -->
    <div class="profile-cover"></div>

    <!-- Avatar -->
    <div class="profile-avatar-wrap">
      <?php if (!empty($profile['avatar_path'])): ?>
      <img src="<?= BASE_URL ?>/uploads/avatars/<?= e($profile['avatar_path']) ?>" class="avatar" style="width:84px;height:84px;border-radius:50%;border:4px solid #fff;box-shadow:var(--shadow);object-fit:cover;" alt="">
      <?php else: ?>
      <div style="width:84px;height:84px;border-radius:50%;background:<?= e($profile['avatar_color']) ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:26px;border:4px solid #fff;box-shadow:var(--shadow);">
        <?= e($profile['initials']) ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Info Bar -->
    <div class="profile-info-bar">
      <div>
        <div class="profile-name"><?= e($profile['full_name']) ?></div>
        <div class="profile-username">@<?= e($profile['username']) ?>
          <?php if ($profile['is_verified']): ?> <i class="fas fa-check-circle" style="color:var(--primary);font-size:14px;"></i><?php endif; ?>
        </div>
        <?php if (!empty($profile['bio'])): ?>
        <div class="profile-bio"><?= nl2br(e($profile['bio'])) ?></div>
        <?php endif; ?>
        <?php if (!empty($profile['website'])): ?>
        <div style="margin-top:6px;font-size:13px;">
          <i class="fas fa-link" style="color:var(--primary);"></i>
          <a href="<?= e($profile['website']) ?>" target="_blank" rel="noopener"><?= e($profile['website']) ?></a>
        </div>
        <?php endif; ?>
        <div class="profile-stats">
          <div class="profile-stat" onclick="showTab('posts')">
            <div class="val"><?= formatCount($postsCount) ?></div><div class="lbl">Posts</div>
          </div>
          <div class="profile-stat" onclick="showTab('followers')">
            <div class="val"><?= formatCount($followersCount) ?></div><div class="lbl">Followers</div>
          </div>
          <div class="profile-stat" onclick="showTab('following')">
            <div class="val"><?= formatCount($followingCount) ?></div><div class="lbl">Following</div>
          </div>
        </div>
      </div>
      <div style="display:flex;gap:8px;align-items:flex-start;flex-wrap:wrap;margin-left:auto;">
        <?php if ($isOwn): ?>
          <a href="<?= BASE_URL ?>/pages/settings.php" class="btn btn-ghost btn-sm" style="border-radius:20px;font-weight:600;">
            <i class="fas fa-cog"></i> Settings
          </a>
        <?php else: ?>
          <button class="btn btn-ghost btn-sm" onclick="openChatWith(<?= $profile['id'] ?>, '<?= addslashes($profile['full_name']) ?>')" style="margin-right:8px;">
            <i class="fas fa-comment-dots"></i> Message
          </button>
          <button class="btn <?= $isFollowing ? 'btn-ghost' : 'btn-primary' ?> btn-sm" id="followBtn" onclick="toggleFollow(<?= $profile['id'] ?>, this)">
            <?php if ($isFollowing): ?>
              <i class="fas fa-check"></i> Following
            <?php else: ?>
              <i class="fas fa-user-plus"></i> Follow
            <?php endif; ?>
          </button>
        <?php endif; ?>
      </div>
    </div>

    <!-- Tabs -->
    <div class="profile-tabs" style="padding:0 20px;">
      <div class="profile-tab active" id="tab-posts" onclick="showTab('posts')">
        <i class="fas fa-th-large"></i> Posts
      </div>
      <div class="profile-tab" id="tab-followers" onclick="showTab('followers')">
        <i class="fas fa-users"></i> Followers
      </div>
      <div class="profile-tab" id="tab-following" onclick="showTab('following')">
        <i class="fas fa-user-friends"></i> Following
      </div>
    </div>
  </div>

  <!-- Posts Tab: compact grid -->
  <div id="tabContent-posts">
    <?php if (empty($posts)): ?>
    <div class="card"><div class="empty-state"><i class="fas fa-camera-retro"></i><p>No posts yet.</p></div></div>
    <?php else: ?>
    <div class="card" style="overflow:hidden;">
      <div class="profile-posts-grid">
        <?php foreach ($posts as $post):
          $pgImgs = json_decode($post['images'] ?? '[]', true);
          $pgThumb = !empty($pgImgs) ? $pgImgs[0] : null;
        ?>
        <a href="<?= BASE_URL ?>/pages/post.php?p=<?= e($post['slug']) ?>" class="profile-post-cell">
          <?php if ($pgThumb): ?>
            <img src="<?= BASE_URL ?>/uploads/posts/<?= e($pgThumb) ?>" alt="" loading="lazy">
          <?php else:
            $initLetter = strtoupper(mb_substr($post['title'] ?: $post['content'], 0, 1));
            $colors = ['#6C63FF','#FF6B6B','#4ECDC4','#FFA726','#2ED573','#FF4757','#45B7D1','#FF6348'];
            $bgCol = $colors[crc32($post['slug']) % count($colors)];
          ?>\n            <div class="profile-post-text" style="background:<?= $bgCol ?>;flex-direction:column;gap:6px;">
              <span style="font-size:36px;font-weight:900;opacity:.9;line-height:1;"><?= e($initLetter) ?></span>
              <span style="font-size:10px;font-weight:500;opacity:.8;padding:0 10px;line-height:1.3;"><?= e(truncate($post['title'] ?: $post['content'], 28)) ?></span>
            </div>
          <?php endif; ?>
          <div class="profile-post-overlay">
            <span><i class="fas fa-heart"></i> <?= formatCount(getPostLikeCount($post['id'])) ?></span>
            <span><i class="fas fa-comment"></i> <?= formatCount(getCommentCount($post['id'])) ?></span>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Followers Tab -->
  <div id="tabContent-followers" style="display:none">
    <div class="card card-body">
      <h3 style="margin-bottom:16px;display:flex;align-items:center;gap:8px;">
        <i class="fas fa-users" style="color:var(--primary);"></i> Followers (<?= formatCount($followersCount) ?>)
      </h3>
      <?php if (empty($followersList)): ?>
        <div class="empty-state" style="padding:30px"><i class="fas fa-user-slash"></i><p>No followers yet.</p></div>
      <?php else: ?>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;">
        <?php foreach ($followersList as $fw): ?>
        <span style="display:flex;flex-direction:column;align-items:center;gap:8px;padding:16px 10px;border:1.5px solid var(--border);border-radius:12px;text-decoration:none;color:var(--text);transition:.2s;">
          <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($fw['slug']) ?>" style="text-decoration:none;color:var(--text);"><?= avatarHtml($fw, '40px') ?></a>
          <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($fw['slug']) ?>" style="font-weight:600;font-size:13px;text-decoration:none;color:var(--text);overflow:hidden;text-overflow:ellipsis;"><?= e($fw['full_name']) ?></a>
          <div style="font-size:12px;color:#9ca3af;">@<?= e($fw['username']) ?></div>
          <button onclick="openChatWith(<?= $fw['id'] ?>, '<?= addslashes($fw['full_name']) ?>')" class="btn btn-ghost btn-xs" style="width:100%;padding:6px;font-size:11px;border-radius:12px;background:var(--primary-lt);color:var(--primary);border:none;font-weight:700;cursor:pointer;"><i class="fas fa-comment-dots"></i> Message</button>
        </span>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Following Tab -->
  <div id="tabContent-following" style="display:none">
    <div class="card card-body">
      <h3 style="margin-bottom:16px;display:flex;align-items:center;gap:8px;">
        <i class="fas fa-user-check" style="color:var(--primary);"></i> Following (<?= formatCount($followingCount) ?>)
      </h3>
      <?php if (empty($followingList)): ?>
        <div class="empty-state" style="padding:30px"><i class="fas fa-user-slash"></i><p>Not following anyone yet.</p></div>
      <?php else: ?>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;">
        <?php foreach ($followingList as $fw): ?>
        <span style="display:flex;flex-direction:column;align-items:center;gap:8px;padding:16px 10px;border:1.5px solid var(--border);border-radius:12px;text-decoration:none;color:var(--text);transition:.2s;">
          <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($fw['slug']) ?>" style="text-decoration:none;color:var(--text);"><?= avatarHtml($fw, '40px') ?></a>
          <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($fw['slug']) ?>" style="font-weight:600;font-size:13px;text-decoration:none;color:var(--text);overflow:hidden;text-overflow:ellipsis;"><?= e($fw['full_name']) ?></a>
          <div style="font-size:12px;color:#9ca3af;">@<?= e($fw['username']) ?></div>
          <button onclick="openChatWith(<?= $fw['id'] ?>, '<?= addslashes($fw['full_name']) ?>')" class="btn btn-ghost btn-xs" style="width:100%;padding:6px;font-size:11px;border-radius:12px;background:var(--primary-lt);color:var(--primary);border:none;font-weight:700;cursor:pointer;"><i class="fas fa-comment-dots"></i> Message</button>
        </span>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div><!-- end left column -->

<!-- Right Sidebar (Desktop Only) -->
<aside style="position:sticky;top:80px;display:flex;flex-direction:column;gap:16px;" class="sidebar-right-desktop" style="display:none;">

  <!-- Trending Posts (Desktop - Hidden on mobile) -->
  <div class="card" style="overflow:hidden;display:none;" class="trending-desktop">
    <div style="padding:13px 16px 11px;display:flex;align-items:center;gap:8px;border-bottom:1px solid var(--border);">
      <i class="fas fa-fire" style="color:#FF6B6B;font-size:15px;"></i>
      <span style="font-family:'Sora',sans-serif;font-weight:700;font-size:12px;color:var(--text2);text-transform:uppercase;letter-spacing:.7px;">Trending Posts</span>
    </div>
    <?php if (empty($trendingPosts)): ?>
    <div style="padding:20px;text-align:center;color:var(--text3);font-size:13px;">No posts yet</div>
    <?php else: ?>
    <?php foreach ($trendingPosts as $i => $tr):
      $trImgs = json_decode($tr['images'] ?? '[]', true);
      $trThumb = !empty($trImgs) ? $trImgs[0] : null;
      $rankColors = ['#FF6B6B','#FFA726','#4ECDC4','#6C63FF'];
      $rc = $rankColors[$i % 4];
    ?>
    <a href="<?= BASE_URL ?>/pages/post.php?p=<?= e($tr['slug']) ?>" class="sidebar-post-row">
      <div style="width:8px;height:8px;border-radius:50%;background:<?= $rc ?>;flex-shrink:0;box-shadow:0 0 8px <?= $rc ?>cc;margin-top:2px;"></div>
      <?php if ($trThumb): ?>
        <img src="<?= BASE_URL ?>/uploads/posts/<?= e($trThumb) ?>" style="width:44px;height:44px;border-radius:10px;object-fit:cover;flex-shrink:0;" alt="">
      <?php else: ?>
        <div style="width:44px;height:44px;border-radius:10px;background:linear-gradient(135deg,<?= $rc ?>,<?= $rankColors[($i+1)%4] ?>);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:18px;font-weight:900;color:#fff;opacity:.85;">
          <?= strtoupper(mb_substr($tr['title'] ?: $tr['content'], 0, 1)) ?>
        </div>
      <?php endif; ?>
      <div style="min-width:0;flex:1;">
        <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text);"><?= e(truncate($tr['title'] ?: $tr['content'], 30)) ?></div>
        <div style="font-size:11px;color:var(--text3);margin-top:2px;display:flex;gap:10px;">
          <span><i class="fas fa-heart" style="color:#FF6B6B;"></i> <?= formatCount($tr['like_count']) ?></span>
          <span><i class="fas fa-comment" style="color:var(--primary);"></i> <?= formatCount($tr['comment_count']) ?></span>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Suggested Users (Desktop) -->
  <div class="card" style="overflow:hidden;display:none;" class="suggested-desktop">

  <!-- Suggested Users to follow -->
  <?php if (!empty($suggestedUsers)): ?>
  <div class="card" style="overflow:hidden;">
    <div style="padding:13px 16px 11px;display:flex;align-items:center;gap:8px;border-bottom:1px solid var(--border);">
      <i class="fas fa-user-plus" style="color:var(--primary);font-size:14px;"></i>
      <span style="font-family:'Sora',sans-serif;font-weight:700;font-size:12px;color:var(--text2);text-transform:uppercase;letter-spacing:.7px;">People to Follow</span>
    </div>
    <div class="scroll-container-wrapper" style="padding: 0; margin: 0;">
      <div class="suggested-users-list scroll-container">
        <?php foreach (array_slice($suggestedUsers, 0, 8) as $si => $su): ?>
        <div class="suggested-user-card" style="flex:0 0 180px;background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);padding:16px 10px;text-decoration:none;text-align:center;display:flex;flex-direction:column;align-items:center;gap:8px;box-shadow:var(--shadow);scroll-snap-align:start;">
          <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($su['slug']) ?>" style="flex-shrink:0;text-decoration:none;"><?= avatarHtml($su, '40px') ?></a>
          <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($su['slug']) ?>" style="font-weight:700;font-size:13px;color:var(--text);text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block;width:100%;"><?= e($su['full_name']) ?></a>
          <div style="font-size:11px;color:var(--text3);">@<?= e($su['username']) ?></div>
          <div style="display:flex;gap:6px;width:100%;margin-top:4px;">
            <button onclick="toggleFollow(<?= $su['id'] ?>, this)" class="btn btn-primary btn-sm" style="flex:1;font-size:11px;padding:6px 8px;border-radius:12px;font-weight:600;">
              Follow
            </button>
            <button onclick="openChatWith(<?= $su['id'] ?>, '<?= addslashes($su['full_name']) ?>')" style="flex:1;background:var(--primary-lt);border:none;color:var(--primary);cursor:pointer;font-size:11px;padding:6px 8px;border-radius:12px;font-weight:700;transition:.2s;" title="Message">
              <i class="fas fa-comment-dots"></i>
            </button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <button class="scroll-arrow scroll-arrow-left" type="button"><i class="fas fa-chevron-left"></i></button>
      <button class="scroll-arrow scroll-arrow-right" type="button"><i class="fas fa-chevron-right"></i></button>
    </div>
    <?php if (count($suggestedUsers) > 4): ?>
    <div style="padding:10px 16px;text-align:center;">
      <button onclick="showAllSuggested(this)" style="background:none;border:none;color:var(--primary);font-size:13px;font-weight:600;cursor:pointer;"><i class="fas fa-chevron-down"></i> See more</button>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

</aside>

<!-- Mobile Trending Posts Row (Mobile Only) -->
<?php if (!empty($trendingPosts)): ?>
<div class="sidebar-trending-mobile-row hidden-md-up" style="display:none;margin-top:16px;">
  <div class="section-header" style="padding: 10px 16px 0;">
    <h3 style="font-size: 14px;"><i class="fas fa-fire" style="color:#FF6B6B;"></i> Trending Posts</h3>
  </div>
  <div class="scroll-container-wrapper" style="padding: 0 16px;">
    <div class="trending-mobile-row scroll-container">
      <?php foreach (array_slice($trendingPosts, 0, 8) as $i => $tr):
        $trImgs = json_decode($tr['images'] ?? '[]', true);
        $trThumb = !empty($trImgs) ? $trImgs[0] : null;
      ?>
      <a href="<?= BASE_URL ?>/pages/post.php?p=<?= e($tr['slug']) ?>" class="trending-mobile-card" style="flex:0 0 180px;background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);padding:16px 10px;text-decoration:none;text-align:center;display:flex;flex-direction:column;align-items:center;gap:8px;box-shadow:var(--shadow);scroll-snap-align:start;">
        <?php if ($trThumb): ?>
          <img src="<?= BASE_URL ?>/uploads/posts/<?= e($trThumb) ?>" style="width:80px;height:80px;border-radius:8px;object-fit:cover;flex-shrink:0;" alt="">
        <?php else: ?>
          <div style="width:80px;height:80px;border-radius:8px;background:var(--surface2);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--text3);font-size:28px;">
            <i class="fas fa-newspaper"></i>
          </div>
        <?php endif; ?>
        <div style="flex: 1; min-width: 0; width: 100%;">
          <div style="font-weight:600;font-size:13px;color:var(--text);text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block;width:100%;"><?= e(truncate($tr['title'] ?: $tr['content'], 30)) ?></div>
          <div style="font-size:10px;color:var(--text3);margin-top:4px;display:flex;gap:6px;justify-content:center;">
            <span><i class="fas fa-heart"></i> <?= formatCount($tr['like_count']) ?></span>
            <span><i class="fas fa-comment"></i> <?= formatCount($tr['comment_count']) ?></span>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <button class="scroll-arrow scroll-arrow-left" type="button"><i class="fas fa-chevron-left"></i></button>
    <button class="scroll-arrow scroll-arrow-right" type="button"><i class="fas fa-chevron-right"></i></button>
  </div>
</div>
<style>
  @media(max-width:768px) { .sidebar-trending-mobile-row, .sidebar-right-desktop { display: block !important; } }
  @media(min-width:769px) { .sidebar-trending-mobile-row { display: none !important; } }
</style>
<?php endif; ?>

<!-- Mobile Suggested Users Row (Mobile Only) -->
<?php if (!empty($suggestedUsers)): ?>
<div class="sidebar-suggested-mobile-row hidden-md-up" style="display:none;margin-top:16px;">
  <div class="section-header" style="padding: 10px 16px 0;">
    <h3 style="font-size: 14px;"><i class="fas fa-users" style="color:var(--primary);"></i> Suggested for you</h3>
  </div>
  <div class="scroll-container-wrapper" style="padding: 0 16px;">
    <div class="suggested-users-mobile-row scroll-container">
      <?php foreach (array_slice($suggestedUsers, 0, 8) as $su): ?>
      <div class="suggested-user-card-mobile" style="flex:0 0 180px;background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);padding:16px 10px;text-decoration:none;text-align:center;display:flex;flex-direction:column;align-items:center;gap:8px;box-shadow:var(--shadow);scroll-snap-align:start;">
        <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($su['slug']) ?>" style="flex-shrink:0;text-decoration:none;"><?= avatarHtml($su, '48px') ?></a>
        <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($su['slug']) ?>" style="font-weight:700;font-size:13px;color:var(--text);text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block;width:100%;"><?= e($su['full_name']) ?></a>
        <div style="font-size:11px;color:var(--text3);">@<?= e($su['username']) ?></div>
        <div style="display:flex;gap:6px;width:100%;margin-top:4px;">
          <button class="follow-btn-sm" onclick="toggleFollow(<?= $su['id'] ?>, this)" style="flex:1;padding:6px 8px;font-size:11px;border-radius:12px;">Follow</button>
          <button onclick="openChatWith(<?= $su['id'] ?>, '<?= addslashes($su['full_name']) ?>')" style="flex:1;padding:6px;font-size:11px;border-radius:12px;background:var(--primary-lt);color:var(--primary);border:none;font-weight:700;cursor:pointer;"><i class="fas fa-comment-dots"></i></button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <button class="scroll-arrow scroll-arrow-left" type="button"><i class="fas fa-chevron-left"></i></button>
    <button class="scroll-arrow scroll-arrow-right" type="button"><i class="fas fa-chevron-right"></i></button>
  </div>
</div>
<style>
  @media(max-width:768px) { .sidebar-suggested-mobile-row { display: block !important; } }
  @media(min-width:769px) { .sidebar-suggested-mobile-row { display: none !important; } }
</style>
<?php endif; ?>
</div><!-- end grid -->
</div><!-- end container -->

<script>
function showTab(name) {
  ['posts','followers','following'].forEach(t => {
    document.getElementById('tab-'+t).classList.toggle('active', t===name);
    document.getElementById('tabContent-'+t).style.display = t===name ? 'block' : 'none';
  });
}
function showAllSuggested(btn) {
  document.querySelectorAll('.sugg-hidden').forEach(el => { el.style.display = 'flex'; el.classList.remove('sugg-hidden'); });
  btn.parentElement.style.display = 'none';
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
