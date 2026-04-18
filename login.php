<?php
/**
 * SocialWave – Login Page
 */
require_once __DIR__ . '/includes/functions.php';
startSession();
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? '')) { $errors['form'] = 'Invalid request, please refresh.'; }

    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';
    $remember   = !empty($_POST['remember']);

    if (empty($identifier)) $errors['identifier'] = 'Username or email is required.';
    if (empty($password))   $errors['password']   = 'Password is required.';
    $old['identifier'] = $identifier;

    if (empty($errors)) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1 LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors['form'] = 'Incorrect username/email or password.';
        } else {
            loginUser($user);

            // Remember Me cookie (30 days)
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?")->execute([$token, $user['id']]);
                setcookie('sw_remember', $token, time() + 86400 * 30, '/', '', false, true);
            }

            // Redirect to return URL if provided, otherwise to home
            $return = isset($_POST['return']) ? urldecode($_POST['return']) : (isset($_GET['return']) ? urldecode($_GET['return']) : '');
            $return = !empty($return) && strpos($return, BASE_URL) !== false ? $return : BASE_URL . '/index.php';
            header('Location: ' . $return);
            exit;
        }
    }
}

$pageTitle = 'Sign In – SocialWave';
$flash = getFlash();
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
</head>
<body class="logged-out">

<?php if ($flash): ?>
<div class="flash flash-<?= e($flash['type']) ?>" id="flashMsg" style="top:20px">
  <i class="fas fa-<?= $flash['type']==='success'?'check-circle':'exclamation-circle' ?>"></i>
  <?= e($flash['msg']) ?>
</div>
<?php endif; ?>

<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">
      <svg width="32" height="32" viewBox="0 0 32 32" fill="none"><circle cx="16" cy="16" r="16" fill="url(#lg)"/><path d="M8 20 Q16 8 24 20" stroke="#fff" stroke-width="2.5" stroke-linecap="round" fill="none"/><circle cx="16" cy="14" r="3" fill="#fff"/><defs><linearGradient id="lg" x1="0" y1="0" x2="32" y2="32"><stop stop-color="#6C63FF"/><stop offset="1" stop-color="#3ECFCF"/></linearGradient></defs></svg>
      SocialWave
    </div>
    <p class="auth-subtitle">Welcome back! Sign in to continue.</p>

    <?php if (!empty($errors['form'])): ?>
    <div class="flash flash-error" style="position:static;margin-bottom:16px;animation:none;">
      <i class="fas fa-exclamation-circle"></i> <?= e($errors['form']) ?>
    </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
      <?php if (!empty($_GET['return'])): ?>
      <input type="hidden" name="return" value="<?= e($_GET['return']) ?>">
      <?php endif; ?>

      <div class="form-group">
        <label>Username or Email</label>
        <div class="input-icon-sw">
          <i class="fas fa-user"></i>
          <input type="text" name="identifier" value="<?= e($old['identifier'] ?? '') ?>" placeholder="Enter username or email" class="<?= !empty($errors['identifier'])?'error':'' ?>" autofocus>
        </div>
        <?php if(!empty($errors['identifier'])): ?><div class="form-error"><?= e($errors['identifier']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label>Password</label>
        <div class="input-icon-sw">
          <i class="fas fa-lock"></i>
          <input type="password" name="password" id="pw" placeholder="Your password" class="<?= !empty($errors['password'])?'error':'' ?>">
          <i class="fas fa-eye toggle-pw-sw" id="toggleEye" onclick="togglePw()"></i>
        </div>
        <?php if(!empty($errors['password'])): ?><div class="form-error"><?= e($errors['password']) ?></div><?php endif; ?>
      </div>

      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:13.5px;color:var(--text2);font-weight:500;">
          <input type="checkbox" name="remember" style="accent-color:var(--primary);width:16px;height:16px;"> Remember me
        </label>
        <a href="<?= BASE_URL ?>/pages/forgot_password.php" style="font-size:13.5px;font-weight:600;color:var(--primary);">Forgot password?</a>
      </div>

      <button type="submit" class="btn btn-primary btn-block sw-login-btn">
        <span>Sign In</span> <i class="fas fa-arrow-right"></i>
      </button>
    </form>

    <div class="auth-divider">or join the wave</div>

    <div class="auth-footer" style="font-size:15px;">
      Don't have an account? <a href="<?= BASE_URL ?>/register.php<?= !empty($_GET['return']) ? '?return=' . urlencode($_GET['return']) : '' ?>" style="color:var(--primary);font-weight:700;">Create one free</a>
    </div>
  </div>
</div>

<style>
  .input-icon-sw { position: relative; }
  .input-icon-sw i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text3); transition: .2s; }
  .input-icon-sw input { 
    width: 100%; padding: 14px 16px 14px 46px !important; 
    border: 1.5px solid var(--border); border-radius: 12px !important; 
    background: var(--surface2); color: var(--text); transition: .2s; font-size: 15px;
  }
  .input-icon-sw input:focus { border-color: var(--primary); background: var(--bg); box-shadow: 0 0 0 4px var(--primary-lt); }
  .input-icon-sw input:focus + i { color: var(--primary); }
  .toggle-pw-sw { left: auto !important; right: 16px !important; cursor: pointer; color: var(--text3); }
  .toggle-pw-sw:hover { color: var(--primary); }
  .sw-login-btn { 
    padding: 14px !important; border-radius: 12px !important; font-size: 16px !important; 
    display: flex; align-items: center; justify-content: center; gap: 10px;
    box-shadow: 0 4px 12px rgba(108,99,255,0.25);
  }
  .sw-login-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(108,99,255,0.35); }
  .auth-card { border: none !important; box-shadow: 0 12px 40px rgba(0,0,0,0.12) !important; }
</style>

<script>
function togglePw() {
  const pw = document.getElementById('pw');
  const ic = document.getElementById('toggleEye');
  pw.type = pw.type === 'password' ? 'text' : 'password';
  ic.classList.toggle('fa-eye'); ic.classList.toggle('fa-eye-slash');
}
// Auto dismiss flash
setTimeout(() => { const f = document.getElementById('flashMsg'); if(f) f.remove(); }, 3500);
</script>
</body>
</html>
