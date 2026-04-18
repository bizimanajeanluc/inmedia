<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

$data   = json_decode(file_get_contents('php://input'), true);
$postId = (int)($data['post_id'] ?? 0);
if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success'=>false,'error'=>'CSRF']); exit; }

$cu = currentUser();
$db = getDB();

$stmt = $db->prepare("SELECT user_id, images FROM posts WHERE id=? LIMIT 1");
$stmt->execute([$postId]);
$post = $stmt->fetch();
if (!$post || $post['user_id'] != $cu['id']) { echo json_encode(['success'=>false,'error'=>'Not allowed']); exit; }

// Delete image files
if (!empty($post['images'])) {
    $imgs = json_decode($post['images'], true);
    foreach ((array)$imgs as $img) {
        $path = POST_IMG_PATH . $img;
        if (file_exists($path)) unlink($path);
    }
}

$db->prepare("DELETE FROM posts WHERE id=?")->execute([$postId]);
echo json_encode(['success'=>true]);
