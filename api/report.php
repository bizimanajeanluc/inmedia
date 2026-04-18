<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

$data   = json_decode(file_get_contents('php://input'), true);
$postId = (int)($data['post_id'] ?? 0);
$reason = trim($data['reason'] ?? '');
$details= trim($data['details'] ?? '');
if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success'=>false]); exit; }
if (!$postId || !$reason) { echo json_encode(['success'=>false,'error'=>'Missing data']); exit; }

$cu = currentUser();
$db = getDB();

$db->prepare("INSERT INTO reports (reporter_id, post_id, reason, details) VALUES (?,?,?,?)")
   ->execute([$cu['id'], $postId, $reason, $details]);

echo json_encode(['success'=>true]);
