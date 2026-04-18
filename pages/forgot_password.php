<?php
/**
 * SocialWave – Forgot Password Page
 * (Token-based reset — for production, send actual email)
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Please enter a valid email address.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id FROM users WHERE email=? AND is_active=1 LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        // Always show same message (security)
        $msg = 'If that email exists in our system, a reset link has been sent.';
        // In production: generate token, save to DB, send email
    }
}

$pageTitle = 'Forgot Password – SocialWave';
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
<div class="auth-wrap">
  <div class="auth-card" style="max-width:420px;">
    <div class="auth-logo">
      <svg width="32" height="32" viewBox="0 0 32 32" fill="none"><circle cx="16" cy="16" r="16" fill="url(#lg)"/><path d="M8 20 Q16 8 24 20" stroke="#fff" stroke-width="2.5" stroke-linecap="round" fill="none"/><circle cx="16" cy="14" r="3" fill="#fff"/><defs><linearGradient id="lg" x1="0" y1="0" x2="32" y2="32"><stop stop-color="#6C63FF"/><stop offset="1" stop-color="#3ECFCF"/></linearGradient></defs></svg>
      SocialWave
    </div>
    <h2 style="text-align:center;margin-bottom:6px;font-size:20px;">Forgot Password?</h2>
    <p class="auth-subtitle">Enter your email and we'll send you a reset link.</p>

    <?php if ($msg): ?>
    <div class="flash flash-success" style="position:static;margin-bottom:16px;animation:none;"><i class="fas fa-check-circle"></i> <?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
    <div class="flash flash-error" style="position:static;margin-bottom:16px;animation:none;"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
      <div class="form-group">
        <label>Email Address</label>
        <div class="input-icon">
          <i class="fas fa-envelope"></i>
          <input type="email" name="email" placeholder="Enter your email" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block" style="font-size:15px;padding:12px;">
        <i class="fas fa-paper-plane"></i> Send Reset Link
      </button>
    </form>

    <div class="auth-footer">
      <a href="<?= BASE_URL ?>/login.php"><i class="fas fa-arrow-left"></i> Back to Sign In</a>
    </div>
  </div>
</div>
</body>
</html>
