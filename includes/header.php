<?php
/**
 * SocialWave - Shared Header / Navigation v2.0
 */
require_once __DIR__ . '/functions.php';
startSession();
$flash = getFlash();
$cu    = isLoggedIn() ? currentUser() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'SocialWave') ?></title>
<meta name="description" content="<?= e($pageDesc ?? 'Connect, share and discover with SocialWave') ?>">
<meta property="og:title" content="<?= e($pageTitle ?? 'SocialWave') ?>">
<meta property="og:description" content="<?= e($pageDesc ?? 'Connect, share and discover with SocialWave') ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]" ?>">
<meta property="og:image" content="<?= e($pageImage ?? BASE_URL . '/assets/images/logo.svg') ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle ?? 'SocialWave') ?>">
<meta name="twitter:description" content="<?= e($pageDesc ?? 'Connect, share and discover with SocialWave') ?>">
<meta name="twitter:image" content="<?= e($pageImage ?? BASE_URL . '/assets/images/logo.svg') ?>">
<?php if(isLoggedIn()): ?>
<meta name="csrf" content="<?= csrfToken() ?>">
<meta name="base-url" content="<?= BASE_URL ?>">
<meta data-user-id="<?= e($cu['id'] ?? '0') ?>">
<?php endif; ?>
<link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
</head>
<body class="<?= isLoggedIn() ? 'logged-in' : 'logged-out' ?>">

<?php if ($flash): ?>
<div class="flash flash-<?= e($flash['type']) ?>" id="flashMsg">
  <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
  <?= e($flash['msg']) ?>
  <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
</div>
<?php endif; ?>

<?php if (isLoggedIn()): ?>
<!-- Navbar -->
<nav class="navbar" id="mainNav">
  <div class="nav-inner">
    <a href="<?= BASE_URL ?>/index.php" class="nav-logo">
      <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
        <circle cx="16" cy="16" r="16" fill="url(#swLg)"/>
        <path d="M8 20 Q16 8 24 20" stroke="#fff" stroke-width="2.5" stroke-linecap="round" fill="none"/>
        <circle cx="16" cy="14" r="3" fill="#fff"/>
        <defs><linearGradient id="swLg" x1="0" y1="0" x2="32" y2="32"><stop stop-color="#6C63FF"/><stop offset="1" stop-color="#3ECFCF"/></linearGradient></defs>
      </svg>
      <span class="nav-logo-text">SocialWave</span>
    </a>

    <div class="nav-search">
      <i class="fas fa-search"></i>
      <input type="text" placeholder="Search people, posts…" id="globalSearch" autocomplete="off">
      <div class="search-results" id="searchResults"></div>
    </div>

    <div class="nav-actions">
      <a href="<?= BASE_URL ?>/index.php" class="nav-icon" title="Home"><i class="fas fa-home"></i></a>
      <a href="<?= BASE_URL ?>/pages/messages.php" class="nav-icon" title="Messenger">
        <i class="fas fa-comment-dots"></i>
        <?php
          try {
            $mdb = getDB();
            $ms  = $mdb->prepare("SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND is_read=0");
            $ms->execute([$cu['id']]);
            $mc  = (int)$ms->fetchColumn();
            if ($mc) echo "<span class=\"badge\">$mc</span>";
          } catch (PDOException $e) {
            // Messages table not created yet - silently skip badge
          }
        ?>
      </a>
      <a href="<?= BASE_URL ?>/pages/notifications.php" class="nav-icon" title="Notifications">
        <i class="fas fa-bell"></i>
        <?php
          $ndb = getDB();
          $ns  = $ndb->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
          $ns->execute([$cu['id']]);
          $nc  = (int)$ns->fetchColumn();
          if ($nc) echo "<span class=\"badge\">$nc</span>";
        ?>
      </a>
      <div class="nav-avatar" id="navAvatarBtn">
        <?= avatarHtml($cu, '38px') ?>
        <div class="dropdown-menu" id="navDropdown">
          <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($cu['slug']) ?>"><i class="fas fa-user"></i> My Profile</a>
          <a href="<?= BASE_URL ?>/pages/settings.php"><i class="fas fa-cog"></i> Settings</a>
          <a href="<?= BASE_URL ?>/pages/bookmarks.php"><i class="fas fa-bookmark"></i> Bookmarks</a>
          <hr>
          <a href="<?= BASE_URL ?>/logout.php" class="danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
      </div>
    </div>
  </div>
</nav>

<!-- Mobile Bottom Nav -->
<nav class="bottom-nav">
  <a href="<?= BASE_URL ?>/index.php" <?= basename($_SERVER['PHP_SELF'])==='index.php'?'class="active"':'' ?>>
    <i class="fas fa-home"></i><span>Home</span>
  </a>
  <a href="<?= BASE_URL ?>/pages/messages.php" <?= basename($_SERVER['PHP_SELF'])==='messages.php'?'class="active"':'' ?> style="position:relative;">
    <i class="fas fa-comment-dots"></i><span>Chat</span>
    <?php
      try {
        if (($mc ?? 0) && basename($_SERVER['PHP_SELF']) !== 'messages.php') echo "<span class='badge' style='font-size:9px;min-width:16px;height:16px;top:4px;right:10px;'>$mc</span>";
      } catch (Exception $e) {
        // Messages table not created yet
      }
    ?>
  </a>
  <a href="#" id="mobileCreatePost" style="flex-direction:column;align-items:center;justify-content:center;">
    <div class="nav-post-btn"><i class="fas fa-plus"></i></div>
  </a>
  <a href="<?= BASE_URL ?>/pages/notifications.php" <?= basename($_SERVER['PHP_SELF'])==='notifications.php'?'class="active"':'' ?> style="position:relative;">
    <i class="fas fa-bell"></i><span>Alerts</span>
    <?php
      if ($nc ?? 0) echo "<span class='badge' style='font-size:9px;min-width:16px;height:16px;top:4px;right:10px;'>$nc</span>";
    ?>
  </a>
  <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($cu['slug']) ?>" <?= basename($_SERVER['PHP_SELF'])==='profile.php'?'class="active"':'' ?>>
    <i class="fas fa-user"></i><span>Me</span>
  </a>
</nav>
<?php endif; ?>

<?php if (isLoggedIn()): ?>
<script>
const base = '<?= BASE_URL ?>';
const csrf = '<?= csrfToken() ?>';

// Heartbeat to update last_seen every 60 seconds
setInterval(() => {
  fetch(base + '/api/heartbeat.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({csrf})
  }).catch(() => {}); // Silent fail
}, 60000);
</script>
<?php endif; ?>
