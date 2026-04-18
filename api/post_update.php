<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

$data   = json_decode(file_get_contents('php://input'), true);
$postId = (int)($data['post_id'] ?? 0);
$field  = $data['field']  ?? '';
$value  = $data['value']  ?? 0;
if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success'=>false,'error'=>'CSRF']); exit; }

// Only allow safe fields
$allowed = ['comments_closed','is_private','is_draft'];
if (!in_array($field, $allowed, true)) { echo json_encode(['success'=>false,'error'=>'Invalid field']); exit; }

$cu = currentUser();
$db = getDB();

$check = $db->prepare("SELECT user_id FROM posts WHERE id=? LIMIT 1");
$check->execute([$postId]);
$post = $check->fetch();
if (!$post || $post['user_id'] != $cu['id']) { echo json_encode(['success'=>false,'error'=>'Not allowed']); exit; }

$db->prepare("UPDATE posts SET $field=? WHERE id=?")->execute([(int)$value, $postId]);
echo json_encode(['success'=>true]);
