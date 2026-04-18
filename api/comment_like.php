<?php
/**
 * SocialWave – Like/Unlike a Comment
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success' => false, 'redirect' => BASE_URL . '/login.php']); exit; }

$data      = json_decode(file_get_contents('php://input'), true);
$commentId = (int)($data['comment_id'] ?? 0);

if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success' => false, 'error' => 'Security check failed.']); exit; }
if (!$commentId) { echo json_encode(['success' => false, 'error' => 'Missing data.']); exit; }

$cu = currentUser();
$db = getDB();

$check = $db->prepare("SELECT id FROM likes WHERE comment_id=? AND user_id=? LIMIT 1");
$check->execute([$commentId, $cu['id']]);
$existing = $check->fetch();

if ($existing) {
    $db->prepare("DELETE FROM likes WHERE comment_id=? AND user_id=?")->execute([$commentId, $cu['id']]);
    $liked = false;
} else {
    $db->prepare("INSERT INTO likes (comment_id, user_id) VALUES (?,?)")->execute([$commentId, $cu['id']]);
    $liked = true;
}

$countStmt = $db->prepare("SELECT COUNT(*) FROM likes WHERE comment_id=?");
$countStmt->execute([$commentId]);
$count = (int)$countStmt->fetchColumn();

echo json_encode(['success' => true, 'liked' => $liked, 'count' => $count]);
