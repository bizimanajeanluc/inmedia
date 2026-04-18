<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

if (!verifyCsrf($_POST['csrf'] ?? '')) { echo json_encode(['success'=>false,'error'=>'CSRF']); exit; }

$cu      = currentUser();
$db      = getDB();
$type    = $_POST['type'] === 'image' ? 'image' : 'text';
$expires = date('Y-m-d H:i:s', strtotime('+16 hours'));

if ($type === 'text') {
    $content    = trim($_POST['content']    ?? '');
    $bg_color   = preg_replace('/[^#a-zA-Z0-9,\(\)\s\.%]/', '', $_POST['bg_color'] ?? '#6C63FF');
    $text_style = in_array($_POST['text_style'] ?? '', ['normal','italic','bold']) ? $_POST['text_style'] : 'normal';

    if (!$content) { echo json_encode(['success'=>false,'error'=>'Content required']); exit; }

    $db->prepare("INSERT INTO stories (user_id, type, content, bg_color, text_style, expires_at) VALUES (?,?,?,?,?,?)")
       ->execute([$cu['id'], 'text', $content, $bg_color, $text_style, $expires]);
} else {
    if (empty($_FILES['image']['name'])) { echo json_encode(['success'=>false,'error'=>'No image']); exit; }
    $imgName = uploadImage($_FILES['image'], STORY_IMG_PATH);
    if (!$imgName) { echo json_encode(['success'=>false,'error'=>'Upload failed']); exit; }

    $db->prepare("INSERT INTO stories (user_id, type, image_path, expires_at) VALUES (?,?,?,?)")
       ->execute([$cu['id'], 'image', $imgName, $expires]);
}

echo json_encode(['success'=>true]);
