<?php
/**
 * SocialWave – Settings Page
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$cu  = currentUser();
$db  = getDB();
$tab = $_GET['tab'] ?? 'profile';
$msg = '';
$err = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $action = $_POST['action'] ?? '';

    // ── Update Profile Info ─────────────────────────────────
    if ($action === 'profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $bio       = trim($_POST['bio'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $country   = trim($_POST['country'] ?? '');
        $district  = trim($_POST['district'] ?? '');
        $sector    = trim($_POST['sector'] ?? '');
        $website   = trim($_POST['website'] ?? '');

        if (empty($full_name)) { $err = 'Full name cannot be empty.'; }
        else {
            $avatarName = $cu['avatar_path'];
            if (!empty($_FILES['avatar']['name'])) {
                $up = uploadImage($_FILES['avatar'], AVATAR_PATH);
                if ($up) $avatarName = $up; else $err = 'Avatar upload failed.';
            }
            if (!$err) {
                $initials = getInitials($full_name);
                $db->prepare("UPDATE users SET full_name=?,bio=?,phone=?,country=?,district=?,sector=?,website=?,avatar_path=?,initials=? WHERE id=?")
                   ->execute([$full_name, $bio, $phone, $country, $district, $sector, $website, $avatarName, $initials, $cu['id']]);
                $_SESSION['full_name'] = $full_name;
                $_SESSION['initials']  = $initials;
                $_SESSION['avatar']    = $avatarName;
                $cu = currentUser();
                $msg = 'Profile updated successfully.';
                $tab = 'profile';
            }
        }
    }

    // ── Change Password ─────────────────────────────────────
    elseif ($action === 'password') {
        $old  = $_POST['old_password'] ?? '';
        $new  = $_POST['new_password'] ?? '';
        $new2 = $_POST['confirm_password'] ?? '';
        if (!password_verify($old, $cu['password'])) { $err = 'Current password is incorrect.'; }
        elseif (!validatePassword($new))              { $err = 'New password: min 8 chars, 1 uppercase, 1 number.'; }
        elseif ($new !== $new2)                       { $err = 'Passwords do not match.'; }
        else {
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_BCRYPT, ['cost'=>12]), $cu['id']]);
            $msg = 'Password changed successfully.';
        }
        $tab = 'password';
    }

    // ── Privacy ─────────────────────────────────────────────
    elseif ($action === 'privacy') {
        $is_private = isset($_POST['is_private']) ? 1 : 0;
        $db->prepare("UPDATE users SET is_private=? WHERE id=?")->execute([$is_private, $cu['id']]);
        $cu = currentUser();
        $msg = 'Privacy settings saved.';
        $tab = 'privacy';
    }

    // ── Delete Account ───────────────────────────────────────
    elseif ($action === 'delete') {
        $pw = $_POST['confirm_pw'] ?? '';
        if (!password_verify($pw, $cu['password'])) { $err = 'Incorrect password.'; $tab='danger'; }
        else {
            $db->prepare("DELETE FROM users WHERE id=?")->execute([$cu['id']]);
            session_destroy();
            setcookie('sw_remember', '', time()-3600, '/');
            header('Location: ' . BASE_URL . '/register.php'); exit;
        }
    }
}

$pageTitle = 'Settings – SocialWave';
include __DIR__ . '/../includes/header.php';
?>

<?php
$tabLabels = [
  'profile'       => ['icon'=>'fas fa-user-edit',            'label'=>'Edit Profile'],
  'password'      => ['icon'=>'fas fa-key',                  'label'=>'Change Password'],
  'privacy'       => ['icon'=>'fas fa-user-shield',          'label'=>'Privacy'],
  'notifications' => ['icon'=>'fas fa-bell',                 'label'=>'Notifications'],
  'appearance'    => ['icon'=>'fas fa-palette',              'label'=>'Appearance'],
  'posts'         => ['icon'=>'fas fa-th-list',              'label'=>'Post Manager'],
  'blocked'       => ['icon'=>'fas fa-ban',                  'label'=>'Blocked Users'],
  'danger'        => ['icon'=>'fas fa-exclamation-triangle', 'label'=>'Danger Zone'],
];
$currentTabInfo = $tabLabels[$tab] ?? $tabLabels['profile'];
?>

<!-- Mobile Settings Drawer Overlay -->
<div class="settings-drawer-overlay" id="settingsOverlay" onclick="closeSettingsDrawer()"></div>

<!-- Settings Drawer (mobile slide-in) -->
<div class="settings-drawer" id="settingsDrawer">
  <div class="settings-drawer-header">
    <svg width="28" height="28" viewBox="0 0 32 32" fill="none">
      <circle cx="16" cy="16" r="16" fill="url(#swDr)"/>
      <path d="M8 20 Q16 8 24 20" stroke="#fff" stroke-width="2.5" stroke-linecap="round" fill="none"/>
      <circle cx="16" cy="14" r="3" fill="#fff"/>
      <defs><linearGradient id="swDr" x1="0" y1="0" x2="32" y2="32"><stop stop-color="#6C63FF"/><stop offset="1" stop-color="#3ECFCF"/></linearGradient></defs>
    </svg>
    <span style="font-weight:700;font-size:16px;flex:1;margin-left:10px;">Settings</span>
    <button onclick="closeSettingsDrawer()" style="background:none;border:none;color:var(--text2);font-size:20px;cursor:pointer;width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:8px;">
      <i class="fas fa-times"></i>
    </button>
  </div>
  <nav class="settings-nav">
    <?php foreach ($tabLabels as $tKey => $tInfo): ?>
    <a href="?tab=<?= $tKey ?>" class="<?= $tab===$tKey?'active':'' ?>" onclick="closeSettingsDrawer()"
       <?= $tKey==='danger'?'style="color:var(--danger)"':'' ?>>
      <i class="<?= $tInfo['icon'] ?>" <?= $tKey==='danger'?'style="color:var(--danger)"':'' ?>></i>
      <?= $tInfo['label'] ?>
    </a>
    <?php endforeach; ?>
  </nav>
</div>

<div class="container">
  <!-- Mobile menu trigger (visible on mobile only) -->
  <div class="settings-mobile-header" onclick="openSettingsDrawer()">
    <div class="menu-icon"><i class="fas fa-bars"></i></div>
    <div style="flex:1;">
      <div class="menu-label">
        <i class="<?= $currentTabInfo['icon'] ?>" style="color:var(--primary);margin-right:6px;font-size:13px;"></i><?= $currentTabInfo['label'] ?>
      </div>
      <div style="font-size:11px;color:var(--text3);">Tap to navigate settings</div>
    </div>
    <div class="menu-arrow"><i class="fas fa-chevron-right"></i></div>
  </div>

  <h2 style="margin-bottom:20px;">⚙️ Settings</h2>
  <div class="settings-layout">
    <!-- Settings Nav (desktop) -->
    <div class="card card-body settings-sidebar-col">
      <nav class="settings-nav">
        <?php foreach ($tabLabels as $tKey => $tInfo): ?>
        <a href="?tab=<?= $tKey ?>" class="<?= $tab===$tKey?'active':'' ?>"
           <?= $tKey==='danger'?'style="color:var(--danger)"':'' ?>>
          <i class="<?= $tInfo['icon'] ?>" <?= $tKey==='danger'?'style="color:var(--danger)"':'' ?>></i>
          <?= $tInfo['label'] ?>
        </a>
        <?php endforeach; ?>
      </nav>
    </div>

    <!-- Settings Content -->
    <div class="card card-body settings-section settings-content-col">
      <?php if ($msg): ?><div class="flash flash-success" style="position:static;margin-bottom:16px;animation:none;"><i class="fas fa-check-circle"></i> <?= e($msg) ?></div><?php endif; ?>
      <?php if ($err): ?><div class="flash flash-error"   style="position:static;margin-bottom:16px;animation:none;"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div><?php endif; ?>

      <!-- ── Profile Settings ─────────────────────────────── -->
      <?php if ($tab === 'profile'): ?>
      <h3>Edit Profile</h3>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="profile">

        <!-- Avatar -->
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;">
          <div id="avatarEl"><?= avatarHtml($cu, '72px') ?></div>
          <div>
            <label class="btn btn-ghost btn-sm" style="cursor:pointer;"><i class="fas fa-camera"></i> Change Photo
              <input type="file" name="avatar" accept="image/*" style="display:none" onchange="prevAvatar(this)">
            </label>
            <p style="font-size:12px;color:#9ca3af;margin-top:4px;">JPG, PNG, GIF or WEBP. Max 5MB.</p>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
          <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" value="<?= e($cu['full_name']) ?>" required></div>
          <div class="form-group"><label>Username</label><input type="text" value="@<?= e($cu['username']) ?>" disabled style="opacity:.5;cursor:not-allowed;"></div>
        </div>
        <div class="form-group"><label>Bio</label><textarea name="bio" rows="3" placeholder="Tell people about yourself…"><?= e($cu['bio'] ?? '') ?></textarea></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
          <div class="form-group"><label>Phone</label><input type="tel" name="phone" value="<?= e($cu['phone'] ?? '') ?>"></div>
          <div class="form-group"><label>Website</label><input type="url" name="website" value="<?= e($cu['website'] ?? '') ?>" placeholder="https://"></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px">
          <div class="form-group"><label>Country</label><input type="text" name="country" value="<?= e($cu['country'] ?? '') ?>"></div>
          <div class="form-group"><label>District</label><input type="text" name="district" value="<?= e($cu['district'] ?? '') ?>"></div>
          <div class="form-group"><label>Sector</label><input type="text" name="sector" value="<?= e($cu['sector'] ?? '') ?>"></div>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
      </form>

      <!-- ── Password ──────────────────────────────────────── -->
      <?php elseif ($tab === 'password'): ?>
      <h3>Change Password</h3>
      <form method="POST" style="max-width:420px">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="password">
        <div class="form-group"><label>Current Password</label><input type="password" name="old_password" required></div>
        <div class="form-group"><label>New Password</label><input type="password" name="new_password" required><p style="font-size:12px;color:#9ca3af;margin-top:4px;">Min 8 chars, 1 uppercase, 1 number.</p></div>
        <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" required></div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Change Password</button>
      </form>

      <!-- ── Privacy ──────────────────────────────────────── -->
      <?php elseif ($tab === 'privacy'): ?>
      <h3>Privacy Settings</h3>
      <form method="POST">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="privacy">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid var(--border);">
          <div><strong>Private Account</strong><p style="font-size:13px;color:#9ca3af;margin-top:2px;">Only followers can see your posts.</p></div>
          <label style="position:relative;display:inline-block;width:48px;height:26px;cursor:pointer;">
            <input type="checkbox" name="is_private" <?= $cu['is_private']?'checked':'' ?> style="opacity:0;width:0;height:0;" onchange="this.form.submit()">
            <span style="position:absolute;inset:0;background:<?= $cu['is_private']?'var(--primary)':'#ccc'?>;border-radius:13px;transition:.3s;"></span>
            <span style="position:absolute;top:3px;left:<?= $cu['is_private']?'25px':'3px'?>;width:20px;height:20px;background:#fff;border-radius:50%;transition:.3s;"></span>
          </label>
        </div>
        <button type="submit" class="btn btn-primary mt-4"><i class="fas fa-save"></i> Save Privacy</button>
      </form>

      <!-- ── Notifications ─────────────────────────────────── -->
      <?php elseif ($tab === 'notifications'): ?>
      <h3>Notification Preferences</h3>
      <p style="color:var(--text2);font-size:14px;margin-bottom:20px;">Choose which notifications you'd like to receive.</p>
      <?php foreach(['New followers','Post likes','Comments','Mentions','Share alerts'] as $n): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid var(--border);">
        <strong style="font-size:14px;"><?= $n ?></strong>
        <input type="checkbox" checked style="accent-color:var(--primary);width:18px;height:18px;cursor:pointer;">
      </div>
      <?php endforeach; ?>
      <button class="btn btn-primary mt-4" onclick="showFlash('Preferences saved!','success')"><i class="fas fa-bell"></i> Save Preferences</button>

      <!-- ── Appearance ─────────────────────────────────────── -->
      <?php elseif ($tab === 'appearance'): ?>
      <h3 style="margin-bottom:6px;">Appearance</h3>
      <p style="color:var(--text2);font-size:14px;margin-bottom:22px;">Choose your theme. Saved automatically and works everywhere.</p>
      <div class="theme-picker">
        <div class="theme-card" data-theme="light" onclick="swApplyTheme('light')">
          <i class="sw-check fas fa-check-circle"></i>
          <div class="tc-icon">☀️</div>
          <div class="tc-label">Light</div>
          <div class="tc-sub">Always bright</div>
        </div>
        <div class="theme-card" data-theme="dark" onclick="swApplyTheme('dark')">
          <i class="sw-check fas fa-check-circle"></i>
          <div class="tc-icon">🌙</div>
          <div class="tc-label">Dark</div>
          <div class="tc-sub">Easy on eyes</div>
        </div>
        <div class="theme-card" data-theme="auto" onclick="swApplyTheme('auto')">
          <i class="sw-check fas fa-check-circle"></i>
          <div class="tc-icon">💻</div>
          <div class="tc-label">Auto</div>
          <div class="tc-sub">Follows system</div>
        </div>
      </div>
      <p style="font-size:13px;color:var(--text3);margin-top:4px;"><i class="fas fa-info-circle" style="color:var(--primary);"></i> Your choice is saved and applied on every page.</p>

      <!-- ── Post Manager ───────────────────────────────────── -->
      <?php elseif ($tab === 'posts'): ?>
      <h3>Post Manager</h3>
      <?php
        $myPostsStmt = $db->prepare("SELECT * FROM posts WHERE user_id=? ORDER BY created_at DESC LIMIT 30");
        $myPostsStmt->execute([$cu['id']]);
        $myPosts = $myPostsStmt->fetchAll();
      ?>
      <?php if (empty($myPosts)): ?>
        <div class="empty-state"><i class="fas fa-th-list"></i><p>No posts yet.</p></div>
      <?php else: ?>
      <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
          <thead><tr style="border-bottom:2px solid var(--border);">
            <th style="padding:10px;text-align:left;">Post</th>
            <th style="padding:10px;text-align:center;">Status</th>
            <th style="padding:10px;text-align:center;">Date</th>
            <th style="padding:10px;text-align:center;">Actions</th>
          </tr></thead>
          <tbody>
          <?php foreach ($myPosts as $mp): ?>
          <tr style="border-bottom:1px solid var(--border);">
            <td style="padding:10px;max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e(truncate($mp['title'] ?: $mp['content'], 50)) ?></td>
            <td style="padding:10px;text-align:center;">
              <?php if ($mp['is_draft']): ?><span style="background:#fff3e0;color:#f57c00;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;">Draft</span>
              <?php elseif($mp['is_private']): ?><span style="background:#e8eaf6;color:#3949ab;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;">Private</span>
              <?php else: ?><span style="background:#e8f5e9;color:#2e7d32;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;">Public</span>
              <?php endif; ?>
            </td>
            <td style="padding:10px;text-align:center;color:#9ca3af;"><?= date('M j, Y', strtotime($mp['created_at'])) ?></td>
            <td style="padding:10px;text-align:center;display:flex;gap:6px;justify-content:center;">
              <a href="<?= BASE_URL ?>/pages/post.php?p=<?= e($mp['slug']) ?>" class="btn btn-ghost btn-sm" title="View"><i class="fas fa-eye"></i></a>
              <a href="<?= BASE_URL ?>/pages/edit_post.php?id=<?= $mp['id'] ?>" class="btn btn-ghost btn-sm" title="Edit"><i class="fas fa-edit"></i></a>
              <button class="btn btn-danger btn-sm" onclick="if(confirm('Delete?'))fetch('/socialmedia/api/post_delete.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({post_id:<?=$mp['id']?>,csrf:'<?=csrfToken()?>'})}).then(r=>r.json()).then(d=>{if(d.success)this.closest('tr').remove()})" title="Delete"><i class="fas fa-trash"></i></button>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <!-- ── Blocked Users ──────────────────────────────────── -->
      <?php elseif ($tab === 'blocked'): ?>
      <h3>Blocked Users</h3>
      <div class="empty-state"><i class="fas fa-ban"></i><p>You haven't blocked anyone yet.</p></div>

      <!-- ── Danger Zone ────────────────────────────────────── -->
      <?php elseif ($tab === 'danger'): ?>
      <h3 style="color:var(--danger);">⚠️ Danger Zone</h3>
      <div style="border:2px solid var(--danger);border-radius:var(--radius);padding:20px;margin-top:16px;">
        <h4>Delete Account</h4>
        <p style="font-size:14px;color:var(--text2);margin:8px 0 16px;">This will permanently delete your account, all posts, comments, and data. This cannot be undone.</p>
        <form method="POST">
          <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
          <input type="hidden" name="action" value="delete">
          <div class="form-group" style="max-width:300px;"><label>Enter your password to confirm</label><input type="password" name="confirm_pw" required placeholder="Your password"></div>
          <button type="submit" class="btn btn-danger" onclick="return confirm('Are you ABSOLUTELY sure? This cannot be undone!')"><i class="fas fa-trash-alt"></i> Delete My Account</button>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function openSettingsDrawer() {
  document.getElementById('settingsDrawer').classList.add('open');
  document.getElementById('settingsOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeSettingsDrawer() {
  document.getElementById('settingsDrawer').classList.remove('open');
  document.getElementById('settingsOverlay').classList.remove('open');
  document.body.style.overflow = '';
}
// Close on escape
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSettingsDrawer(); });

function prevAvatar(input) {
  if (input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => { document.getElementById('avatarEl').innerHTML = `<img src="${e.target.result}" style="width:72px;height:72px;border-radius:50%;object-fit:cover;">`; };
    reader.readAsDataURL(input.files[0]);
  }
}
function showFlash(msg, type) {
  const el = document.createElement('div');
  el.className = `flash flash-${type} flash-js`;
  el.style.cssText = 'position:fixed;top:72px;right:20px;z-index:9999;';
  el.innerHTML = `<i class="fas fa-check-circle"></i> ${msg} <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>`;
  document.body.appendChild(el);
  setTimeout(()=>el.remove(), 3000);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
