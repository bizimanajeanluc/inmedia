<?php
/**
 * SocialWave – Registration Page
 */
require_once __DIR__ . '/includes/functions.php';
startSession();
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!verifyCsrf($_POST['csrf'] ?? '')) { $errors['csrf'] = 'Invalid request.'; }

    $old = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'username'  => trim($_POST['username']  ?? ''),
        'email'     => trim($_POST['email']     ?? ''),
        'phone'     => trim($_POST['phone']     ?? ''),
        'country'   => trim($_POST['country']   ?? ''),
        'district'  => trim($_POST['district']  ?? ''),
        'sector'    => trim($_POST['sector']    ?? ''),
    ];
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    // Validate
    if (empty($old['full_name']))                          $errors['full_name'] = 'Full name is required.';
    if (empty($old['username']))                           $errors['username']  = 'Username is required.';
    elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $old['username']))
                                                           $errors['username']  = 'Username: 3-30 chars, letters/numbers/underscores.';
    if (empty($old['email']))                              $errors['email']     = 'Email is required.';
    elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Invalid email format.';
    if (empty($password))                                  $errors['password']  = 'Password is required.';
    elseif (!validatePassword($password))                  $errors['password']  = 'Min 8 chars, 1 uppercase, 1 number.';
    if ($password !== $password2)                          $errors['password2'] = 'Passwords do not match.';

    // Duplicate check
    if (empty($errors)) {
        $db = getDB();
        $st = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        $st->execute([$old['username'], $old['email']]);
        $dup = $st->fetch();
        if ($dup) {
            // Find which one
            $st2 = $db->prepare("SELECT username, email FROM users WHERE username = ? LIMIT 1");
            $st2->execute([$old['username']]);
            if ($st2->fetch()) $errors['username'] = 'Username already taken.';
            else               $errors['email']    = 'Email already registered.';
        }
    }

    // Avatar
    $avatarName = null;
    if (!empty($_FILES['avatar']['name'])) {
        $avatarName = uploadImage($_FILES['avatar'], AVATAR_PATH);
        if (!$avatarName) $errors['avatar'] = 'Avatar must be JPG/PNG/GIF/WEBP under 5MB.';
    }

    // Create user
    if (empty($errors)) {
        $initials = getInitials($old['full_name']);
        $color    = randomAvatarColor();
        $slug     = uniqueSlug('users', $old['username']);
        $hash     = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $db = getDB();
        $ins = $db->prepare("INSERT INTO users (full_name, username, slug, email, password, phone, country, district, sector, avatar_path, initials, avatar_color) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $ins->execute([
            $old['full_name'], $old['username'], $slug, $old['email'],
            $hash, $old['phone'], $old['country'], $old['district'], $old['sector'],
            $avatarName, $initials, $color
        ]);

        $stmt2 = $db->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
        $stmt2->execute([$db->lastInsertId()]);
        $newU = $stmt2->fetch();
        if ($newU) loginUser($newU);
        setFlash('success', 'Welcome to SocialWave!');
        
        // Redirect to return URL if provided, otherwise to home
        $return = isset($_POST['return']) ? urldecode($_POST['return']) : (isset($_GET['return']) ? urldecode($_GET['return']) : '');
        $return = !empty($return) && strpos($return, BASE_URL) !== false ? $return : BASE_URL . '/index.php';
        header('Location: ' . $return);
        exit;
    }
}

$pageTitle = 'Create Account – SocialWave';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
<style>
.avatar-preview-section { text-align:center; margin-bottom:20px; }
.avatar-preview-section .avatar-initials-preview { margin: 0 auto 10px; }
</style>
</head>
<body class="logged-out">
<div class="auth-wrap">
  <div class="auth-card" style="max-width:520px">
    <div class="auth-logo">
      <svg width="32" height="32" viewBox="0 0 32 32" fill="none"><circle cx="16" cy="16" r="16" fill="url(#lg)"/><path d="M8 20 Q16 8 24 20" stroke="#fff" stroke-width="2.5" stroke-linecap="round" fill="none"/><circle cx="16" cy="14" r="3" fill="#fff"/><defs><linearGradient id="lg" x1="0" y1="0" x2="32" y2="32"><stop stop-color="#6C63FF"/><stop offset="1" stop-color="#3ECFCF"/></linearGradient></defs></svg>
      SocialWave
    </div>
    <p class="auth-subtitle">Create your free account today</p>

    <?php if (!empty($errors['csrf'])): ?>
    <div class="flash flash-error" style="position:static;margin-bottom:16px;"><?= e($errors['csrf']) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
      <?php if (!empty($_GET['return'])): ?>
      <input type="hidden" name="return" value="<?= e($_GET['return']) ?>">
      <?php endif; ?>

      <!-- Avatar Preview Section -->
      <div class="avatar-preview-section-sw">
        <div class="avatar-ring-sw">
          <div class="avatar-initials-preview" id="avatarPreviewEl">
            <i class="fas fa-user"></i>
          </div>
        </div>
        <label for="avatar" class="sw-upload-badge" title="Upload Photo">
          <i class="fas fa-camera"></i>
        </label>
        <input type="file" name="avatar" id="avatar" accept="image/*" style="display:none" onchange="previewAvatar(this)">
        <p style="font-size:12px;color:var(--text3);margin-top:8px;">Add a profile photo (optional)</p>
        <?php if (!empty($errors['avatar'])): ?><div class="form-error"><?= e($errors['avatar']) ?></div><?php endif; ?>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group">
          <label>Full Name *</label>
          <div class="input-icon-sw">
            <i class="fas fa-user"></i>
            <input type="text" name="full_name" value="<?= e($old['full_name'] ?? '') ?>" placeholder="John Doe" class="<?= !empty($errors['full_name'])?'error':'' ?>" oninput="updateInitials(this.value)">
          </div>
          <?php if(!empty($errors['full_name'])): ?><div class="form-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
          <label>Username *</label>
          <div class="input-icon-sw">
            <i class="fas fa-at"></i>
            <input type="text" name="username" value="<?= e($old['username'] ?? '') ?>" placeholder="johndoe" class="<?= !empty($errors['username'])?'error':'' ?>">
          </div>
          <?php if(!empty($errors['username'])): ?><div class="form-error"><?= e($errors['username']) ?></div><?php endif; ?>
        </div>
      </div>

      <div class="form-group">
        <label>Email Address *</label>
        <div class="input-icon-sw">
          <i class="fas fa-envelope"></i>
          <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" placeholder="john@example.com" class="<?= !empty($errors['email'])?'error':'' ?>">
        </div>
        <?php if(!empty($errors['email'])): ?><div class="form-error"><?= e($errors['email']) ?></div><?php endif; ?>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group">
          <label>Password *</label>
          <div class="input-icon-sw">
            <i class="fas fa-lock"></i>
            <input type="password" name="password" id="pw1" placeholder="Min 8 chars" class="<?= !empty($errors['password'])?'error':'' ?>">
            <i class="fas fa-eye toggle-pw-sw" onclick="togglePw('pw1',this)"></i>
          </div>
          <?php if(!empty($errors['password'])): ?><div class="form-error"><?= e($errors['password']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
          <label>Confirm Password *</label>
          <div class="input-icon-sw">
            <i class="fas fa-lock"></i>
            <input type="password" name="password2" id="pw2" placeholder="Repeat password" class="<?= !empty($errors['password2'])?'error':'' ?>">
            <i class="fas fa-eye toggle-pw-sw" onclick="togglePw('pw2',this)"></i>
          </div>
          <?php if(!empty($errors['password2'])): ?><div class="form-error"><?= e($errors['password2']) ?></div><?php endif; ?>
        </div>
      </div>

      <div class="form-group">
        <label>Phone Number <span style="color:var(--text3);">(optional)</span></label>
        <div class="input-icon-sw">
          <i class="fas fa-phone"></i>
          <input type="tel" name="phone" value="<?= e($old['phone'] ?? '') ?>" placeholder="+1 234 567 8900">
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
        <div class="form-group">
          <label>Country</label>
          <input type="text" name="country" value="<?= e($old['country'] ?? '') ?>" placeholder="Country" style="border-radius:10px;">
        </div>
        <div class="form-group">
          <label>District</label>
          <input type="text" name="district" value="<?= e($old['district'] ?? '') ?>" placeholder="District" style="border-radius:10px;">
        </div>
        <div class="form-group">
          <label>Sector</label>
          <input type="text" name="sector" value="<?= e($old['sector'] ?? '') ?>" placeholder="Sector" style="border-radius:10px;">
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block sw-auth-btn">
        <i class="fas fa-user-plus"></i> Create Account
      </button>
    </form>

    <div class="auth-footer" style="font-size:15px;">
      Already have an account? <a href="<?= BASE_URL ?>/login.php<?= !empty($_GET['return']) ? '?return=' . urlencode($_GET['return']) : '' ?>" style="color:var(--primary);font-weight:700;">Sign In</a>
    </div>
  </div>
</div>

<style>
  .avatar-preview-section-sw { text-align: center; margin-bottom: 24px; position: relative; }
  .avatar-ring-sw { 
    width: 86px; height: 86px; margin: 0 auto; padding: 4px; 
    background: linear-gradient(135deg, var(--primary), var(--accent)); 
    border-radius: 50%; box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  }
  .avatar-initials-preview { 
    width: 100%; height: 100%; background: var(--primary); border-radius: 50%; 
    display: flex; align-items: center; justify-content: center; 
    font-size: 32px; font-weight: 800; color: #fff; border: 3px solid #fff;
  }
  .sw-upload-badge { 
    position: absolute; bottom: 25px; left: calc(50% + 22px); 
    width: 32px; height: 32px; background: var(--primary); color: #fff; 
    border-radius: 50%; border: 3px solid #fff; display: flex; 
    align-items: center; justify-content: center; cursor: pointer; 
    font-size: 13px; transition: .2s; box-shadow: 0 2px 8px rgba(0,0,0,0.2);
  }
  .sw-upload-badge:hover { transform: scale(1.1); background: var(--primary-d); }
  
  .input-icon-sw { position: relative; }
  .input-icon-sw i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text3); transition: .2s; }
  .input-icon-sw input { 
    width: 100%; padding: 12px 16px 12px 46px !important; 
    border: 1.5px solid var(--border); border-radius: 12px !important; 
    background: var(--surface2); color: var(--text); transition: .2s; font-size: 14.5px;
  }
  .input-icon-sw input:focus { border-color: var(--primary); background: var(--bg); box-shadow: 0 0 0 4px var(--primary-lt); }
  .input-icon-sw input:focus + i { color: var(--primary); }
  .toggle-pw-sw { left: auto !important; right: 16px !important; cursor: pointer; color: var(--text3); }
  .sw-auth-btn { 
    padding: 14px !important; border-radius: 12px !important; font-size: 16px !important; 
    display: flex; align-items: center; justify-content: center; gap: 10px;
    box-shadow: 0 6px 16px rgba(108,99,255,0.25); margin-top: 10px;
  }
  .sw-auth-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(108,99,255,0.35); }
  .auth-card { border: none !important; box-shadow: 0 12px 60px rgba(0,0,0,0.15) !important; }
</style>

<script>
const colors = ['#FF6B6B','#4ECDC4','#45B7D1','#96CEB4','#BB8FCE','#52BE80','#F1948A','#85C1E9'];
let selectedColor = colors[Math.floor(Math.random()*colors.length)];
document.getElementById('avatarPreviewEl').style.background = selectedColor;

function getInitials(name) {
  const parts = name.trim().split(' ');
  let ini = parts[0][0]?.toUpperCase() || '';
  if (parts.length > 1) ini += parts[parts.length-1][0]?.toUpperCase() || '';
  return ini || '?';
}

function updateInitials(name) {
  const el = document.getElementById('avatarPreviewEl');
  if (el.querySelector('img')) return; // Has real avatar
  const ini = getInitials(name);
  el.innerHTML = ini || '<i class="fas fa-user"></i>';
}

function previewAvatar(input) {
  const el = document.getElementById('avatarPreviewEl');
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => {
      el.innerHTML = `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;
      el.style.background = 'transparent';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

function togglePw(id, icon) {
  const inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('fa-eye'); icon.classList.toggle('fa-eye-slash');
}
</script>
</body>
</html>
