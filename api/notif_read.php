<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

$id = (int)($_GET['id'] ?? 0);
$cu = currentUser();
$db = getDB();
$db->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$id, $cu['id']]);
echo json_encode(['success'=>true]);
