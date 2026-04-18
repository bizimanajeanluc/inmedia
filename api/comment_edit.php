<?php
/**
 * SocialWave – Edit Comment
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success' => false, 'error' => 'Not logged in.']); exit; }

$data      = json_decode(file_get_contents('php://input'), true);
$commentId = (int)($data['comment_id'] ?? 0);
$content   = trim($data['content'] ?? '');

if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success' => false, 'error' => 'Security check failed.']); exit; }
if (!$commentId || !$content) { echo json_encode(['success' => false, 'error' => 'Missing data.']); exit; }

$cu = currentUser();
$db = getDB();

$stmt = $db->prepare("SELECT user_id FROM comments WHERE id=? LIMIT 1");
$stmt->execute([$commentId]);
$c = $stmt->fetch();

if (!$c || $c['user_id'] != $cu['id']) { echo json_encode(['success' => false, 'error' => 'Not authorized.']); exit; }

$upd = $db->prepare("UPDATE comments SET content=?, updated_at=NOW() WHERE id=?");
$upd->execute([$content, $commentId]);

echo json_encode(['success' => true]);
