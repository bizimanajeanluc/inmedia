<?php
/**
 * SocialWave – Home / Feed Page v2.0
 */
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$cu  = currentUser();
$db  = getDB();

// Stories (last 24h)
$stStmt = $db->prepare("
    SELECT s.*, u.username, u.full_name, u.slug, u.avatar_path, u.initials, u.avatar_color,
           (SELECT COUNT(*) FROM story_views sv WHERE sv.story_id = s.id) AS views
    FROM stories s
    JOIN users u ON u.id = s.user_id
    WHERE (s.is_hidden = 0 OR s.user_id = ?)
      AND (s.expires_at IS NULL OR s.expires_at > NOW())
    ORDER BY s.user_id = ? DESC, s.created_at DESC
    LIMIT 40
");
$stStmt->execute([$cu['id'], $cu['id']]);
$stories = $stStmt->fetchAll();

$storyUsers = [];
foreach ($stories as $st) {
    $storyUsers[$st['user_id']] = $storyUsers[$st['user_id']] ?? [
        'user_id' => $st['user_id'], 'username' => $st['username'],
        'full_name' => $st['full_name'], 'slug' => $st['slug'],
        'avatar_path' => $st['avatar_path'], 'initials' => $st['initials'],
        'avatar_color' => $st['avatar_color'], 'stories' => [],
    ];
    $storyUsers[$st['user_id']]['stories'][] = $st;
}

// Feed posts
$limit  = 10;
$offset = 0;
$feedStmt = $db->prepare("
    SELECT p.*, u.username, u.full_name, u.slug AS user_slug, u.avatar_path, u.initials, u.avatar_color
    FROM posts p
    JOIN users u ON u.id = p.user_id
    WHERE p.is_draft = 0 AND (p.is_private = 0 OR p.user_id = ?)
    ORDER BY p.created_at DESC
    LIMIT $limit OFFSET $offset
");
$feedStmt->execute([$cu['id']]);
$posts = $feedStmt->fetchAll();

// Trending (with images and comment counts)
$trendStmt = $db->query("
    SELECT p.slug, p.title, p.content, p.images,
           COUNT(DISTINCT l.id) as like_count,
           COUNT(DISTINCT c.id) as comment_count
    FROM posts p
    LEFT JOIN likes l ON l.post_id = p.id
    LEFT JOIN comments c ON c.post_id = p.id
    WHERE p.is_private = 0 AND p.is_draft = 0
    GROUP BY p.id ORDER BY like_count DESC, p.created_at DESC LIMIT 10
");
$trending = $trendStmt->fetchAll();

// My recent posts (for left sidebar)
$myPostsStmt = $db->prepare("
    SELECT id, slug, title, content, images, created_at
    FROM posts WHERE user_id=? AND is_draft=0 ORDER BY created_at DESC LIMIT 4
");
$myPostsStmt->execute([$cu['id']]);
$myRecentPosts = $myPostsStmt->fetchAll();

// Suggested users (top 10)
$sugStmt = $db->prepare("
    SELECT u.* FROM users u
    WHERE u.id != ? AND u.id NOT IN (SELECT following_id FROM followers WHERE follower_id = ?)
    ORDER BY RAND() LIMIT 10
");
$sugStmt->execute([$cu['id'], $cu['id']]);
$suggested = $sugStmt->fetchAll();

$fwingQ = $db->prepare("SELECT COUNT(*) FROM followers WHERE follower_id=?"); $fwingQ->execute([$cu['id']]);
$fwersQ = $db->prepare("SELECT COUNT(*) FROM followers WHERE following_id=?"); $fwersQ->execute([$cu['id']]);
$myPQ   = $db->prepare("SELECT COUNT(*) FROM posts WHERE user_id=? AND is_draft=0"); $myPQ->execute([$cu['id']]);

$pageTitle = 'Home – SocialWave';
include __DIR__ . '/includes/header.php';
?>

<div class="feed-layout">
  <!-- Left Sidebar -->
  <aside class="sidebar-left">
    <div class="card">
      <div style="padding:20px;text-align:center;">
        <div style="width:68px;height:68px;margin:0 auto 10px;"><?= avatarHtml($cu, '68px') ?></div>
        <div style="font-weight:700;font-size:15px;"><?= e($cu['full_name']) ?></div>
        <div style="color:#9ca3af;font-size:13px;margin-bottom:12px;">@<?= e($cu['username']) ?></div>
        <div style="display:flex;justify-content:center;gap:20px;">
          <div class="profile-stat"><div class="val"><?= formatCount((int)$myPQ->fetchColumn()) ?></div><div class="lbl">Posts</div></div>
          <div class="profile-stat"><div class="val"><?= formatCount((int)$fwersQ->fetchColumn()) ?></div><div class="lbl">Followers</div></div>
          <div class="profile-stat"><div class="val"><?= formatCount((int)$fwingQ->fetchColumn()) ?></div><div class="lbl">Following</div></div>
        </div>
      </div>
      <hr style="margin:0">
      <nav style="padding:10px 0;">
        <?php
        $navItems = [
          ['icon'=>'fas fa-home','label'=>'Home','url'=>BASE_URL.'/index.php'],
          ['icon'=>'fas fa-user','label'=>'My Profile','url'=>BASE_URL.'/pages/profile.php?u='.e($cu['slug'])],
          ['icon'=>'fas fa-compass','label'=>'Explore','url'=>BASE_URL.'/pages/explore.php'],
          ['icon'=>'fas fa-bookmark','label'=>'Bookmarks','url'=>BASE_URL.'/pages/bookmarks.php'],
          ['icon'=>'fas fa-bell','label'=>'Notifications','url'=>BASE_URL.'/pages/notifications.php'],
          ['icon'=>'fas fa-cog','label'=>'Settings','url'=>BASE_URL.'/pages/settings.php'],
        ];
        foreach ($navItems as $item): ?>
        <a href="<?= $item['url'] ?>" style="display:flex;align-items:center;gap:12px;padding:10px 20px;color:var(--text);text-decoration:none;border-radius:10px;transition:.2s;margin:1px 8px;" onmouseover="this.style.background='var(--surface2)'" onmouseout="this.style.background=''">
          <i class="<?= $item['icon'] ?>" style="color:var(--primary);width:18px;"></i> <?= $item['label'] ?>
        </a>
        <?php endforeach; ?>
      </nav>
    </div>

    <?php if (!empty($myRecentPosts)): ?>
    <div class="card">
      <div class="sidebar-section-label">
        <i class="fas fa-th"></i> Your Recent Posts
      </div>
      <div class="owner-post-grid">
        <?php foreach ($myRecentPosts as $mp):
          $mpImages = json_decode($mp['images'] ?? '[]', true);
          $mpThumb = !empty($mpImages) ? $mpImages[0] : null;
        ?>
        <a href="<?= BASE_URL ?>/pages/post.php?p=<?= e($mp['slug']) ?>" class="owner-post-thumb">
          <?php if ($mpThumb): ?>
            <img src="<?= BASE_URL ?>/uploads/posts/<?= e($mpThumb) ?>" alt="">
          <?php else: ?>
            <div class="owner-post-thumb-text"><?= e(truncate($mp['title'] ?: $mp['content'], 30)) ?></div>
          <?php endif; ?>
          <div class="owner-post-overlay"><i class="fas fa-eye"></i></div>
        </a>
        <?php endforeach; ?>
      </div>
      <div style="padding:0 12px 12px;">
        <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($cu['slug']) ?>" style="display:flex;align-items:center;justify-content:center;gap:6px;padding:8px;border:1.5px solid var(--border);border-radius:10px;color:var(--text2);text-decoration:none;font-size:13px;font-weight:600;transition:.2s;" onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text2)'">
          <i class="fas fa-grid-2"></i> View All Posts
        </a>
      </div>
    </div>
    <?php endif; ?>
  </aside>

  <!-- Main Feed -->
  <main>
    <!-- Stories Bar -->
    <div class="card mb-0">
      <div class="stories-bar" id="storiesBar">
        <!-- Add your story -->
        <div class="story-item" onclick="openCreateStory()">
          <button class="story-add-btn" title="Add Story"><i class="fas fa-plus"></i></button>
          <span class="story-label">Your Story</span>
        </div>

        <?php foreach ($storyUsers as $uid => $su):
          $storiesJson = json_encode(array_map(fn($s) => [
            'id'          => $s['id'],
            'type'        => $s['type'],
            'content'     => $s['content'],
            'image_path'  => $s['image_path'],
            'bg_color'    => $s['bg_color'],
            'text_style'  => $s['text_style'],
            'username'    => $s['username'],
            'initials'    => $s['initials'],
            'avatar_color'=> $s['avatar_color'],
            'time_ago'    => timeAgo($s['created_at']),
            'views'       => (int)$s['views'],
            'avatar_path' => $s['avatar_path'] ?? null,
            'is_own'      => ($s['user_id'] == $cu['id']),
            'is_hidden'   => (bool)($s['is_hidden'] ?? false),
          ], $su['stories']));
          $storyCount = count($su['stories']);
        ?>
        <div class="story-item" onclick='openStory(<?= htmlspecialchars($storiesJson, ENT_QUOTES) ?>)'>
          <div class="story-ring">
            <div class="story-ring-inner">
              <?php if ($su['avatar_path']): ?>
              <img src="<?= BASE_URL ?>/uploads/avatars/<?= e($su['avatar_path']) ?>" alt="">
              <?php else: ?>
              <div style="width:100%;height:100%;background:<?= e($su['avatar_color']) ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:18px;"><?= e($su['initials']) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <?php if ($storyCount > 1): ?>
          <span class="story-count-badge"><?= $storyCount ?></span>
          <?php endif; ?>
          <span class="story-label"><?= e($su['username']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Composer -->
      <div class="composer open-post-modal">
        <?= avatarHtml($cu, '42px') ?>
        <div class="composer-input">What's on your mind, <?= e(explode(' ', $cu['full_name'])[0]) ?>?</div>
      </div>
      <div class="composer-actions">
        <div class="composer-action open-post-modal"><i class="fas fa-image" style="color:#4ECDC4;"></i> <span>Photo</span></div>
        <div class="composer-action open-post-modal"><i class="fas fa-video" style="color:#FF6B6B;"></i> <span>Video</span></div>
        <div class="composer-action open-post-modal"><i class="fas fa-smile" style="color:#FFA726;"></i> <span>Feeling</span></div>
      </div>
    </div>

    <!-- Mobile Trending Row -->
    <?php if (!empty($trending)): ?>
    <div class="sidebar-right-mobile-row hidden-md-up" style="display:none;">
      <div class="section-header" style="padding: 10px 16px 0;">
        <h3 style="font-size: 14px;"><i class="fas fa-fire" style="color:#FF6B6B;"></i> Trending</h3>
      </div>
      <div class="scroll-container-wrapper" style="padding: 0 16px;">
        <div class="trending-mobile-row scroll-container">
          <?php foreach ($trending as $i => $tr):
            $trImages = json_decode($tr['images'] ?? '[]', true);
            $trThumb = !empty($trImages) ? $trImages[0] : null;
          ?>
          <a href="<?= BASE_URL ?>/pages/post.php?p=<?= e($tr['slug']) ?>" class="trending-mobile-card" style="flex:0 0 180px;background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);padding:16px 10px;text-decoration:none;text-align:center;display:flex;flex-direction:column;align-items:center;gap:8px;box-shadow:var(--shadow);scroll-snap-align:start;">
            <?php if ($trThumb): ?>
              <img src="<?= BASE_URL ?>/uploads/posts/<?= e($trThumb) ?>" alt="" class="trending-mobile-thumb" style="width:80px;height:80px;border-radius:8px;object-fit:cover;flex-shrink:0;">
            <?php else: ?>
              <div class="trending-mobile-thumb-placeholder" style="width:80px;height:80px;border-radius:8px;background:var(--surface2);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--text3);font-size:28px;">
                <i class="fas fa-newspaper"></i>
              </div>
            <?php endif; ?>
            <div class="trending-mobile-info" style="flex: 1; min-width: 0; width: 100%;">
              <div class="trending-mobile-title" style="font-weight:600;font-size:13px;color:var(--text);text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block;width:100%;"><?= e(truncate($tr['title'] ?: $tr['content'], 30)) ?></div>
              <div class="trending-mobile-stats" style="font-size:10px;color:var(--text3);margin-top:4px;display:flex;gap:6px;justify-content:center;">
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
    <?php endif; ?>

    <!-- Mobile Suggested Users Row -->
    <?php if (!empty($suggested)): ?>
    <div class="sidebar-right-mobile-row hidden-md-up" style="display:none;">
      <div class="section-header" style="padding: 10px 16px 0;">
        <h3 style="font-size: 14px;"><i class="fas fa-users" style="color:var(--primary);"></i> Suggested for you</h3>
      </div>
      <div class="scroll-container-wrapper" style="padding: 0 16px;">
        <div class="suggested-users-mobile-row scroll-container">
          <?php foreach ($suggested as $su): ?>
          <div class="suggested-user-card-mobile" style="flex:0 0 180px;background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);padding:16px 10px;text-decoration:none;text-align:center;display:flex;flex-direction:column;align-items:center;gap:8px;box-shadow:var(--shadow);scroll-snap-align:start;">
            <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($su['slug']) ?>" style="flex-shrink:0;text-decoration:none;"><?= avatarHtml($su, '48px') ?></a>
            <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($su['slug']) ?>" class="name" style="font-weight:700;font-size:13px;color:var(--text);text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block;width:100%;"><?= e($su['full_name']) ?></a>
            <div class="handle" style="font-size:11px;color:var(--text3);">@<?= e($su['username']) ?></div>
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
      @media(max-width:768px) { .sidebar-right-mobile-row { display: block !important; } }
    </style>
    <?php endif; ?>

    <!-- Feed Posts -->
    <div id="feedContainer">
      <?php if (empty($posts)): ?>
      <div class="card">
        <div class="empty-state">
          <i class="fas fa-newspaper"></i>
          <p>No posts yet. Follow people or create your first post!</p>
          <button class="btn btn-primary mt-4 open-post-modal"><i class="fas fa-pen"></i> Create Post</button>
        </div>
      </div>
      <?php else: ?>
      <?php foreach ($posts as $post): include __DIR__ . '/includes/post_card.php'; endforeach; ?>
      <?php endif; ?>
    </div>
  </main>

  <!-- Right Sidebar -->
  <aside class="sidebar-right">
    <?php if (!empty($trending)): ?>
    <div class="card">
      <div class="sidebar-title" style="display:flex;align-items:center;justify-content:space-between;">
        <span><i class="fas fa-fire" style="color:#FF6B6B;"></i> Trending</span>
        <a href="<?= BASE_URL ?>/pages/explore.php" style="font-size:11px;color:var(--primary);font-weight:600;">See all</a>
      </div>
      <div class="trending-card">
        <?php foreach ($trending as $i => $tr):
          $trImages = json_decode($tr['images'] ?? '[]', true);
          $trThumb = !empty($trImages) ? $trImages[0] : null;
          $rankClass = $i === 0 ? 'top1' : ($i === 1 ? 'top2' : ($i === 2 ? 'top3' : ''));
        ?>
        <a href="<?= BASE_URL ?>/pages/post.php?p=<?= e($tr['slug']) ?>" class="trending-post-item">
          <?php if ($trThumb): ?>
            <img src="<?= BASE_URL ?>/uploads/posts/<?= e($trThumb) ?>" alt="" class="trending-thumb">
          <?php else: ?>
            <div class="trending-thumb-placeholder">
              <i class="fas fa-<?= $i < 3 ? 'fire' : 'newspaper' ?>"></i>
            </div>
          <?php endif; ?>
          <div style="flex:1;min-width:0;">
            <div style="font-weight:600;font-size:12.5px;line-height:1.4;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;"><?= e(truncate($tr['title'] ?: $tr['content'], 45)) ?></div>
            <div class="trending-chips">
              <span class="trending-chip likes"><i class="fas fa-heart"></i><?= formatCount($tr['like_count']) ?></span>
              <span class="trending-chip comments"><i class="fas fa-comment"></i><?= formatCount($tr['comment_count']) ?></span>
            </div>
          </div>
          <div class="trending-rank-badge <?= $rankClass ?>"><?= $i + 1 ?></div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($suggested)): ?>
    <div class="card">
      <div class="sidebar-title" style="display:flex;align-items:center;justify-content:space-between;">
        <span><i class="fas fa-users" style="color:var(--primary);"></i> People to Follow</span>
        <span style="font-size:11px;color:var(--text3);">Top <?= count($suggested) ?></span>
      </div>
      <div style="padding:4px 0 8px;">
        <?php foreach ($suggested as $si => $su): ?>
        <div class="suggested-user-v2">
          <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($su['slug']) ?>"><?= avatarHtml($su, '38px') ?></a>
          <div class="user-info">
            <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($su['slug']) ?>" class="name"><?= e($su['full_name']) ?></a>
            <div class="handle">@<?= e($su['username']) ?></div>
          </div>
          <div style="display:flex;gap:8px;">
            <button class="follow-icon-btn" onclick="toggleFollow(<?= $su['id'] ?>, this)" title="Follow <?= e($su['username']) ?>">
              <i class="fas fa-user-plus"></i>
            </button>
            <button onclick="openChatWith(<?= $su['id'] ?>, '<?= addslashes($su['full_name']) ?>')" title="Message <?= e($su['username']) ?>" style="background:none;border:none;color:var(--primary);cursor:pointer;font-size:14px;padding:0;width:32px;height:32px;display:flex;align-items:center;justify-content:center;border-radius:50%;transition:.2s;" onmouseover="this.style.backgroundColor='rgba(var(--primary-rgb),0.1)'" onmouseout="this.style.backgroundColor='transparent'">
              <i class="fas fa-comment-dots"></i>
            </button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <p style="text-align:center;font-size:11px;color:#9ca3af;padding:8px;">
      &copy; <?= date('Y') ?> SocialWave &bull; <a href="<?= BASE_URL ?>/pages/settings.php" style="color:var(--text3);">Privacy</a>
    </p>
  </aside>
</div>

<!-- ─── Story Viewer ─────────────────────────────────────── -->
<div class="story-viewer-overlay" id="storyViewerOverlay" style="display:none;">
  <div class="story-viewer">
    <!-- Progress bars -->
    <div class="story-progress-bar-wrap" id="storyProgressBars"></div>
    <!-- Top -->
    <div class="story-top">
      <div class="story-user-info" id="storyUserInfo"></div>
      <div class="story-top-actions">
        <button class="story-top-btn" onclick="closeStoryViewer()" title="Close"><i class="fas fa-times"></i></button>
      </div>
    </div>
    <!-- Content -->
    <div class="story-content-area" id="storyContentArea">
      <!-- Tap areas -->
      <div id="storyTapPrev" class="story-tap-prev"></div>
      <div id="storyTapNext" class="story-tap-next"></div>
    </div>
    <!-- Views -->
    <div class="story-views-bar" id="storyViewsBar"></div>
    <!-- Bottom controls: pause + actions -->
    <div class="story-bottom-bar" id="storyBottomBar"></div>
  </div>
</div>

<!-- ─── Create Story Modal ───────────────────────────────── -->
<div class="modal-overlay" id="createStoryModal" style="display:none;align-items:center;justify-content:center;">
  <div class="story-shell">

    <!-- LEFT: Phone preview -->
    <div class="story-phone" id="storyPreview">
      <img id="storyImgBgLayer" src="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:none;z-index:0;border-radius:0;">
      <!-- gradient overlay on image -->
      <div id="storyImgOverlay" style="position:absolute;inset:0;z-index:1;background:linear-gradient(to bottom,rgba(0,0,0,.3) 0%,transparent 40%,transparent 60%,rgba(0,0,0,.4) 100%);display:none;border-radius:0;pointer-events:none;"></div>
      <!-- text preview centered -->
      <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:28px;z-index:2;pointer-events:none;">
        <div id="storyPreviewText" style="text-align:center;font-size:24px;font-weight:700;color:#fff;text-shadow:0 2px 20px rgba(0,0,0,.6);word-break:break-word;line-height:1.3;font-family:Inter,sans-serif;max-width:100%;"></div>
      </div>
      <!-- top bar gradient -->
      <div style="position:absolute;top:0;left:0;right:0;height:100px;background:linear-gradient(to bottom,rgba(0,0,0,.6),transparent);z-index:3;pointer-events:none;border-radius:0;"></div>
      <!-- Text / Photo pill switch -->
      <div class="story-type-pill" style="z-index:5;">
        <button class="story-type-btn stp-active" data-type="text" onclick="setStoryType('text')">
          <i class="fas fa-font"></i> Text
        </button>
        <button class="story-type-btn" data-type="image" onclick="setStoryType('image')">
          <i class="fas fa-image"></i> Photo
        </button>
      </div>
      <!-- close X -->
      <button onclick="closeStoryModal()" class="story-close-btn" style="z-index:6;">
        <i class="fas fa-times"></i>
      </button>
      <!-- bottom share btn -->
      <div style="position:absolute;bottom:0;left:0;right:0;padding:20px 20px 24px;z-index:5;background:linear-gradient(to top,rgba(0,0,0,.7) 0%,transparent 100%);">
        <button id="submitStoryBtn" onclick="submitStory()" class="story-share-btn">
          <i class="fas fa-paper-plane"></i> Share Story
        </button>
      </div>
    </div>

    <!-- RIGHT: Controls panel -->
    <div class="story-controls" id="storyControlsPanel">

      <!-- === TEXT MODE === -->
      <div id="storyTextArea">
        <div class="sc-section">
          <div class="sc-label">Your Story</div>
          <textarea id="storyTextContent" placeholder="Write something amazing..." rows="3" class="sc-textarea"
            oninput="updateStoryPreviewText(this.value)"
            onfocus="this.classList.add('focused')"
            onblur="this.classList.remove('focused')"></textarea>
        </div>
        <div class="sc-section">
          <div class="sc-label"><i class="fas fa-font" style="color:var(--primary);margin-right:5px;"></i>Font Style</div>
          <div class="sc-font-grid">
            <?php
            $fonts=[
              ['Inter,sans-serif','Inter'],
              ['"Sora",sans-serif','Sora'],
              ['Georgia,serif','Georgia'],
              ['"Playfair Display",Georgia,serif','Playfair'],
              ['"Courier New",monospace','Mono'],
              ['cursive','Cursive'],
              ['"Nunito",sans-serif','Nunito'],
              ['"Trebuchet MS",sans-serif','Trebuchet'],
              ['Impact,sans-serif','Impact'],
              ['"Palatino Linotype",serif','Palatino'],
              ['"Comic Sans MS",cursive','Comic'],
              ['"Arial Black",sans-serif','Arial Blk'],
              ['"Times New Roman",serif','Times'],
              ['Verdana,sans-serif','Verdana'],
              ['"Gill Sans",sans-serif','Gill Sans'],
              ['"Bookman Old Style",serif','Bookman'],
              ['"Brush Script MT",cursive','Brush'],
              ['Century Gothic,sans-serif','Century'],
              ['Garamond,serif','Garamond'],
              ['"Franklin Gothic Medium",sans-serif','Franklin'],
              ['Tahoma,sans-serif','Tahoma'],
              ['"Lucida Handwriting",cursive','Handwriting'],
            ];
            foreach($fonts as $i=>$f): ?>
            <div class="sc-font-chip <?=$i===0?'active':''?>" style="font-family:<?=$f[0]?>;" onclick="pickTextStyle('<?=$f[0]?>',this)"><?=$f[1]?></div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="sc-section">
          <div class="sc-label"><i class="fas fa-palette" style="color:var(--primary);margin-right:5px;"></i>Background</div>
          <div class="sc-color-grid">
            <?php
            $bgColors=[
              '#6C63FF','#FF6B6B','#4ECDC4','#45B7D1','#FFA726','#2ED573',
              '#1a1a2e','#FF4757','#FF6348','#2F3542','#00d2d3','#ff9f43',
              '#ee5a24','#0652DD','#1289A7','#5758BB','#6F1E51','#f9ca24',
              '#6ab04c','#eb4d4b','#e056fd',
              'linear-gradient(135deg,#6C63FF,#FF6B6B)',
              'linear-gradient(135deg,#11998e,#38ef7d)',
              'linear-gradient(135deg,#F7971E,#FFD200)',
              'linear-gradient(135deg,#FC466B,#3F5EFB)',
              'linear-gradient(135deg,#0F2027,#2C5364)',
              'linear-gradient(135deg,#c94b4b,#4b134f)',
            ];
            foreach($bgColors as $i=>$c): ?>
            <div class="sc-color-dot <?=$i===0?'active':''?>" style="background:<?=$c?>;" onclick="pickStoryColor('<?=$c?>',this)" title="<?=$c?>"></div>
            <?php endforeach; ?>
            <label class="sc-color-dot sc-color-custom" title="Custom color">
              <i class="fas fa-plus" style="font-size:11px;color:#fff;position:relative;z-index:1;"></i>
              <input type="color" onchange="pickStoryColor(this.value,this.parentElement)" style="position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;border:none;padding:0;">
            </label>
          </div>
        </div>
      </div>

      <!-- === IMAGE MODE === -->
      <div id="storyImageArea" style="display:none;">
        <div class="sc-section">
          <div class="sc-label"><i class="fas fa-image" style="color:var(--primary);margin-right:5px;"></i>Upload Photo</div>
          <label id="storyUploadZone" class="sc-upload-zone">
            <i class="fas fa-cloud-upload-alt" style="font-size:32px;color:var(--primary);"></i>
            <span class="sc-upload-title">Click to upload photo</span>
            <span class="sc-upload-sub">JPG, PNG or WebP</span>
            <input type="file" id="storyImageFile" accept="image/*" style="display:none" onchange="previewStoryImage(this)">
          </label>
        </div>
        <div id="storyTextOnImagePanel" style="display:none;" class="sc-section">
          <div class="sc-label">Text overlay (optional)</div>
          <textarea id="storyImgTextContent" placeholder="Add text on photo..." rows="2" class="sc-textarea"
            oninput="document.getElementById('storyPreviewText').textContent=this.value"
            onfocus="this.classList.add('focused')"
            onblur="this.classList.remove('focused')"></textarea>
        </div>
      </div>

    </div><!-- end controls -->
  </div>
</div>

<!-- ─── Create Post Modal ────────────────────────────────── -->
<div class="modal-overlay" id="createPostModal" style="display:none">
  <div class="modal-box" style="max-width:560px">
    <div class="modal-head">
      <h3><i class="fas fa-pen-nib" style="color:var(--primary);"></i> Create Post</h3>
      <button onclick="closePostModal()"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body" style="padding-top:16px;">

      <!-- Author -->
      <div class="post-author" style="margin-bottom:16px;">
        <?= avatarHtml($cu, '44px') ?>
        <div>
          <strong style="font-size:15px;display:block;"><?= e($cu['full_name']) ?></strong>
          <span style="font-size:12px;color:var(--text3);">@<?= e($cu['username']) ?></span>
        </div>
      </div>

      <!-- Toggle switches row -->
      <div class="post-switches-row">
        <label class="post-switch-item">
          <span class="post-switch-label"><span>🔒</span> Private</span>
          <div class="sw-toggle" id="swPrivate" onclick="toggleSwitch('private',this)"><div class="sw-knob"></div></div>
        </label>
        <label class="post-switch-item">
          <span class="post-switch-label"><span>📝</span> Draft</span>
          <div class="sw-toggle" id="swDraft" onclick="toggleSwitch('draft',this)"><div class="sw-knob"></div></div>
        </label>
        <label class="post-switch-item">
          <span class="post-switch-label"><span>💬</span> Close Comments</span>
          <div class="sw-toggle" id="swComments" onclick="toggleSwitch('comments',this)"><div class="sw-knob"></div></div>
        </label>
      </div>

      <!-- Emoji bar - FIXED no shift -->
      <div class="emoji-bar" style="margin-bottom:10px;">
        <?php foreach (['😊','❤️','😂','🔥','👏','😍','🙌','✨','💯','🎉','😢','💪'] as $em): ?>
        <span class="emoji-btn" onclick="insertEmoji('<?= $em ?>')"><?= $em ?></span>
        <?php endforeach; ?>
      </div>

      <input type="text" class="post-title-input" id="postTitle" placeholder="Post title (optional)">
      <textarea id="postContent" placeholder="What's on your mind?" rows="4"></textarea>
      <div id="linkPreviewArea"></div>

      <!-- SEO meta -->
      <div id="seoMetaWrap" style="display:none;margin-bottom:10px;">
        <label style="font-size:12px;font-weight:600;color:var(--text3);display:flex;align-items:center;gap:5px;margin-bottom:4px;">
          <i class="fas fa-search" style="color:var(--primary);"></i> SEO Meta Description <span style="font-weight:400;">(optional)</span>
        </label>
        <textarea id="postSeoMeta" placeholder="Describe your post for search engines (max 160 chars)" maxlength="160" rows="2"
          style="width:100%;border:1.5px solid var(--border);border-radius:10px;padding:10px 14px;outline:none;resize:none;font-size:13px;font-family:inherit;"
          oninput="document.getElementById('seoCharCount').textContent=this.value.length"></textarea>
        <div style="text-align:right;font-size:11px;color:var(--text3);"><span id="seoCharCount">0</span>/160</div>
      </div>

      <div class="post-tools">
        <label class="tool-btn" style="cursor:pointer;" title="Add photos (JPG, PNG, GIF, WebP)">
          <i class="fas fa-image" style="color:#4ECDC4;"></i> Photos
          <span style="font-size:10px;color:var(--text3);display:block;margin-top:2px;">JPG·PNG·GIF·WebP</span>
          <input type="file" id="postImages" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display:none" onchange="previewImages(this)">
        </label>
        <button type="button" class="tool-btn" onclick="var w=document.getElementById('seoMetaWrap');w.style.display=w.style.display==='none'?'block':'none'" title="Add SEO meta description">
          <i class="fas fa-search" style="color:#9b59b6;"></i> SEO
        </button>
      </div>
      <div class="img-preview-strip" id="imgPreviewArea"></div>
      <div class="modal-footer">
        <button class="btn btn-ghost btn-sm" onclick="closePostModal()">Cancel</button>
        <button class="btn btn-primary" id="submitPostBtn" onclick="submitPost()">
          <i class="fas fa-paper-plane"></i> Post
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ─── Image Viewer Modal (Split View) ───────────────────── -->
<div class="modal-overlay" id="imageModal" style="display:none; padding:0; backdrop-filter:blur(10px);">
  <div class="sw-image-viewer-container">
    <!-- Close btn -->
    <button class="sw-iv-close" onclick="closeImageModal()"><i class="fas fa-times"></i></button>
    
    <!-- LEFT: Image Area -->
    <div class="sw-iv-image-side">
      <button class="sw-iv-nav prev" id="ivPrevBtn" onclick="ivPrev()"><i class="fas fa-chevron-left"></i></button>
      <div class="sw-iv-img-wrapper">
        <img id="modalImage" src="" alt="Full image">
        <div class="sw-iv-overlay-actions">
           <button class="sw-iv-like-btn" id="ivLikeBtn" onclick="ivToggleLike()"><i class="far fa-heart"></i></button>
        </div>
        <!-- Photo Counter -->
        <div class="sw-iv-photo-counter" id="ivPhotoCounter"></div>
      </div>
      <button class="sw-iv-nav next" id="ivNextBtn" onclick="ivNext()"><i class="fas fa-chevron-right"></i></button>
    </div>

    <!-- RIGHT: Social Sidebar -->
    <div class="sw-iv-sidebar">
      <div class="sw-iv-sb-header">
        <div class="sw-iv-author" id="ivAuthorInfo"></div>
        <div class="sw-iv-post-time" id="ivPostTime"></div>
      </div>
      
      <div class="sw-iv-sb-content">
        <div class="sw-iv-section">
          <div class="sw-iv-sec-label"><i class="fas fa-heart" style="color:var(--danger);"></i> Likes</div>
          <div class="sw-iv-likes-list" id="ivLikesList">
            <div class="text-muted" style="font-size:12px;padding:10px;">No likes yet.</div>
          </div>
        </div>

        <div class="sw-iv-section">
          <div class="sw-iv-sec-label"><i class="fas fa-users" style="color:var(--primary);"></i> People you may know</div>
          <div class="sw-iv-suggested-list" id="ivSuggestedList">
            <?php foreach (array_slice($suggested, 0, 4) as $su): ?>
            <div class="suggested-user-v2">
              <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($su['slug']) ?>"><?= avatarHtml($su, '34px') ?></a>
              <div class="user-info">
                <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($su['slug']) ?>" class="name"><?= e($su['full_name']) ?></a>
              </div>
              <button class="follow-icon-btn" onclick="toggleFollow(<?= $su['id'] ?>, this)" style="width:28px;height:28px;font-size:11px;">
                <i class="fas fa-user-plus"></i>
              </button>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="sw-iv-sb-footer">
        <button class="btn btn-primary btn-block btn-sm" id="ivViewPostBtn">View Original Post</button>
      </div>
    </div>
  </div>
</div>

<!-- ─── Report Modal ─────────────────────────────────────── -->
<div class="modal-overlay" id="reportModal" style="display:none">
  <div class="modal-box" style="max-width:420px">
    <div class="modal-head">
      <h3><i class="fas fa-flag" style="color:var(--danger);"></i> Report Post</h3>
      <button onclick="document.getElementById('reportModal').style.display='none'"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <p style="font-size:14px;color:var(--text2);margin-bottom:12px;">Why are you reporting this post?</p>
      <div class="report-options">
        <?php foreach ([
          ['spam','Spam or misleading'],
          ['harassment','Harassment or bullying'],
          ['hate','Hate speech'],
          ['violence','Violence or dangerous content'],
          ['nudity','Nudity or sexual content'],
          ['other','Other'],
        ] as [$val,$label]): ?>
        <label class="report-opt">
          <input type="radio" name="reportReason" value="<?= $val ?>"> <?= $label ?>
        </label>
        <?php endforeach; ?>
      </div>
      <textarea id="reportDetails" rows="3" placeholder="Additional details (optional)"></textarea>
      <div class="modal-footer">
        <button class="btn btn-ghost btn-sm" onclick="document.getElementById('reportModal').style.display='none'">Cancel</button>
        <button class="btn btn-danger btn-sm" onclick="submitReport()"><i class="fas fa-flag"></i> Report</button>
      </div>
    </div>
  </div>
</div>

<script>
function openChatWith(userId, name) {
  window.location.href = '<?= BASE_URL ?>/pages/messenger.php?user_id=' + userId;
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
