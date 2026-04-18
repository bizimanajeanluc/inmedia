<?php
/**
 * SocialWave – Hide/Unhide Comment (post owner only)
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success' => false, 'error' => 'Not logged in.']); exit; }

$data      = json_decode(file_get_contents('php://input'), true);
$commentId = (int)($data['comment_id'] ?? 0);

if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success' => false, 'error' => 'Security check failed.']); exit; }

$cu = currentUser();
$db = getDB();

$stmt = $db->prepare("SELECT c.is_hidden, p.user_id AS post_owner_id FROM comments c JOIN posts p ON p.id = c.post_id WHERE c.id=? LIMIT 1");
$stmt->execute([$commentId]);
$row = $stmt->fetch();

if (!$row || $row['post_owner_id'] != $cu['id']) {
    echo json_encode(['success' => false, 'error' => 'Not authorized.']); exit;
}

$newHidden = $row['is_hidden'] ? 0 : 1;
$db->prepare("UPDATE comments SET is_hidden=? WHERE id=?")->execute([$newHidden, $commentId]);
echo json_encode(['success' => true, 'hidden' => (bool)$newHidden]);
