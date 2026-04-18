<?php
/**
 * SocialWave – Logout
 */
require_once __DIR__ . '/includes/functions.php';
startSession();

// Clear remember-me cookie
if (isset($_COOKIE['sw_remember'])) {
    $db = getDB();
    if (isset($_SESSION['user_id'])) {
        $db->prepare("UPDATE users SET remember_token=NULL WHERE id=?")->execute([$_SESSION['user_id']]);
    }
    setcookie('sw_remember', '', time() - 3600, '/', '', false, true);
}

session_unset();
session_destroy();
setFlash('success', 'You have been logged out successfully.');
header('Location: ' . BASE_URL . '/login.php');
exit;
