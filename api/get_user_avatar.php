<?php
/**
 * SocialWave API – Get User Avatar HTML
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$userId = (int)($_GET['user_id'] ?? 0);
if (!$userId) {
    echo json_encode(['success' => false, 'error' => 'Invalid User ID']);
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT full_name, avatar_path, initials, avatar_color FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch();

echo json_encode([
    'success' => !!$user,
    'avatar_html' => $user ? avatarHtml($user, '32px') : ''
]);