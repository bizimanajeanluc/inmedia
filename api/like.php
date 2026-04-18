<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success'=>false,'redirect'=>BASE_URL.'/login.php']); exit; }

$data   = json_decode(file_get_contents('php://input'), true);
$postId = (int)($data['post_id'] ?? 0);
$type   = $data['type'] ?? 'like';
if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success'=>false,'error'=>'Invalid CSRF']); exit; }

$cu = currentUser();
$db = getDB();

$exists = $db->prepare("SELECT id FROM likes WHERE post_id=? AND user_id=? LIMIT 1");
$exists->execute([$postId, $cu['id']]);

if ($exists->fetch()) {
    $db->prepare("DELETE FROM likes WHERE post_id=? AND user_id=?")->execute([$postId, $cu['id']]);
    $liked = false;
} else {
    $db->prepare("INSERT INTO likes (post_id,user_id,type) VALUES (?,?,?)")->execute([$postId, $cu['id'], $type]);
    $liked = true;
    // Notify post owner
    $post = $db->prepare("SELECT user_id FROM posts WHERE id=?"); $post->execute([$postId]); $p = $post->fetch();
    if ($p && $p['user_id'] != $cu['id']) {
        $db->prepare("INSERT INTO notifications (user_id,from_user_id,type,reference_id,reference_type) VALUES (?,?,?,?,?)")
           ->execute([$p['user_id'], $cu['id'], 'like', $postId, 'post']);
    }
}

$count = (int)$db->prepare("SELECT COUNT(*) FROM likes WHERE post_id=?")->execute([$postId]) ? $db->query("SELECT COUNT(*) FROM likes WHERE post_id=$postId")->fetchColumn() : 0;
$stmt = $db->prepare("SELECT COUNT(*) FROM likes WHERE post_id=?"); $stmt->execute([$postId]); $count = (int)$stmt->fetchColumn();

echo json_encode(['success'=>true,'liked'=>$liked,'count'=>formatCount($count)]);
