<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');

$data   = json_decode(file_get_contents('php://input'), true);
$postId = (int)($data['post_id'] ?? 0);
if (!$postId || !verifyCsrf($data['csrf'] ?? '')) { 
    echo json_encode(['success'=>false, 'error' => 'Invalid request']); 
    exit; 
}

$db     = getDB();
$userId = isLoggedIn() ? $_SESSION['user_id'] : null;
$db->prepare("INSERT INTO shares (post_id, user_id) VALUES (?,?)")->execute([$postId, $userId]);

// Notify post owner
if ($userId) {
    $stmt = $db->prepare("SELECT user_id FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $p = $stmt->fetch();
    if ($p && $p['user_id'] != $userId) {
        $db->prepare("INSERT INTO notifications (user_id, from_user_id, type, reference_id, reference_type) VALUES (?,?,?,?,?)")
           ->execute([$p['user_id'], $userId, 'share', $postId, 'post']);
    }
}

echo json_encode(['success'=>true]);
