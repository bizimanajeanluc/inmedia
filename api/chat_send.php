<?php
/**
 * SocialWave API – Send Message
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

$data = json_decode(file_get_contents('php://input'), true);
$recipientId = (int)($data['recipient_id'] ?? 0);
$content = trim($data['content'] ?? '');

if (!$recipientId || !$content) { echo json_encode(['success'=>false, 'error'=>'Missing data']); exit; }

$cu = currentUser();
$db = getDB();

$stmt = $db->prepare("INSERT INTO messages (sender_id, recipient_id, content) VALUES (?,?,?)");
try {
    $stmt->execute([$cu['id'], $recipientId, $content]);
    $newId = $db->lastInsertId();

    updateLastSeen($cu['id']);

    echo json_encode(['success'=>true, 'message_id'=>$newId]);
} catch (PDOException $e) {
    // Log the error for debugging purposes (optional)
    // error_log('Database error: ' . $e->getMessage());
    echo json_encode(['success'=>false, 'error'=>'Failed to send message: ' . $e->getMessage()]);
    exit;
}
