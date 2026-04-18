<?php
/**
 * SocialWave API – Heartbeat (Update Last Seen)
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

$data = json_decode(file_get_contents('php://input'), true);
$csrf = $data['csrf'] ?? '';
if (!verifyCsrf($csrf)) { echo json_encode(['success'=>false, 'error'=>'Invalid token']); exit; }

$cu = currentUser();
updateLastSeen($cu['id']);

echo json_encode(['success'=>true]);
?>