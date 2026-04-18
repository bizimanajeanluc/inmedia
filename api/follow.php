<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success'=>false,'redirect'=>BASE_URL.'/login.php']); exit; }

$data   = json_decode(file_get_contents('php://input'), true);
$userId = (int)($data['user_id'] ?? 0);
if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success'=>false,'error'=>'CSRF']); exit; }

$cu = currentUser();
$db = getDB();

if ($userId === $cu['id']) { echo json_encode(['success'=>false,'error'=>"Can't follow yourself"]); exit; }

$check = $db->prepare("SELECT id FROM followers WHERE follower_id=? AND following_id=?");
$check->execute([$cu['id'], $userId]);

if ($check->fetch()) {
    $db->prepare("DELETE FROM followers WHERE follower_id=? AND following_id=?")->execute([$cu['id'], $userId]);
    $following = false;
} else {
    $db->prepare("INSERT INTO followers (follower_id, following_id) VALUES (?,?)")->execute([$cu['id'], $userId]);
    $following = true;
    // Notify
    $db->prepare("INSERT INTO notifications (user_id,from_user_id,type) VALUES (?,?,?)")->execute([$userId, $cu['id'], 'follow']);
}

echo json_encode(['success'=>true,'following'=>$following]);
