<?php
/**
 * SocialWave – Delete Comment
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success' => false, 'error' => 'Not logged in.']); exit; }

$data      = json_decode(file_get_contents('php://input'), true);
$commentId = (int)($data['comment_id'] ?? 0);

if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success' => false, 'error' => 'Security check failed.']); exit; }
if (!$commentId) { echo json_encode(['success' => false, 'error' => 'Missing data.']); exit; }

$cu = currentUser();
$db = getDB();

// Allow: comment owner OR post owner
$stmt = $db->prepare("SELECT c.user_id, p.user_id AS post_owner_id FROM comments c JOIN posts p ON p.id = c.post_id WHERE c.id=? LIMIT 1");
$stmt->execute([$commentId]);
$row = $stmt->fetch();

if (!$row) { echo json_encode(['success' => false, 'error' => 'Comment not found.']); exit; }
if ($row['user_id'] != $cu['id'] && $row['post_owner_id'] != $cu['id']) {
    echo json_encode(['success' => false, 'error' => 'Not authorized.']); exit;
}

$del = $db->prepare("DELETE FROM comments WHERE id=?");
$del->execute([$commentId]);
echo json_encode(['success' => true]);
