<?php
/**
 * API: Send Message
 * Accepts: POST with recipient_id, content, and optional media
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireLogin();

$cu = currentUser();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit(json_encode(['success' => false, 'error' => 'Method not allowed']));
}

// Verify CSRF
$data = json_decode(file_get_contents('php://input'), true);
if (empty($data['csrf']) || !verifyCsrf($data['csrf'])) {
  http_response_code(403);
  exit(json_encode(['success' => false, 'error' => 'CSRF token invalid']));
}

$recipientId = (int)($data['recipient_id'] ?? 0);
$content = trim($data['content'] ?? '');

if (!$recipientId || $recipientId === $cu['id']) {
  exit(json_encode(['success' => false, 'error' => 'Invalid recipient']));
}

if (empty($content) && empty($data['media_path'])) {
  exit(json_encode(['success' => false, 'error' => 'Message cannot be empty']));
}

// Check if recipient exists
$recipientStmt = $db->prepare("SELECT id FROM users WHERE id=?");
$recipientStmt->execute([$recipientId]);
if (!$recipientStmt->fetch()) {
  exit(json_encode(['success' => false, 'error' => 'User not found']));
}

function columnExists(PDO $db, string $table, string $column): bool {
  $stmt = $db->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
  $stmt->execute([$column]);
  return (bool)$stmt->fetch();
}

$recipientField = columnExists($db, 'messages', 'recipient_id') ? 'recipient_id' : 'receiver_id';
$contentField   = columnExists($db, 'messages', 'content') ? 'content' : 'message';

try {
  // Create/update conversation
  $convCheck = $db->prepare("
    SELECT id FROM conversations 
    WHERE (user1_id=? AND user2_id=?) OR (user1_id=? AND user2_id=?)
  ");
  $convCheck->execute([$cu['id'], $recipientId, $recipientId, $cu['id']]);
  $conv = $convCheck->fetch();
  
  if (!$conv) {
    // Create new conversation
    $convInsert = $db->prepare("
      INSERT INTO conversations (user1_id, user2_id, created_at) 
      VALUES (?, ?, NOW())
    ");
    $convInsert->execute([$cu['id'], $recipientId]);
    $conversationId = $db->lastInsertId();
  } else {
    $conversationId = $conv['id'];
  }
  
  // Insert message
  $msgInsert = $db->prepare("
    INSERT INTO messages (sender_id, {$recipientField}, conversation_id, {$contentField}, media_path, media_type, created_at)
    VALUES (?, ?, ?, ?, ?, ?, NOW())
  ");
  
  $mediaPath = $data['media_path'] ?? null;
  $mediaType = $data['media_type'] ?? null;
  
  $msgInsert->execute([
    $cu['id'],
    $recipientId,
    $conversationId,
    $content,
    $mediaPath,
    $mediaType
  ]);
  
  $messageId = $db->lastInsertId();
  
  // Update conversation's last_message_id
  $convUpdate = $db->prepare("UPDATE conversations SET last_message_id=?, updated_at=NOW() WHERE id=?");
  $convUpdate->execute([$messageId, $conversationId]);
  
  echo json_encode([
    'success' => true,
    'message_id' => $messageId,
    'msg' => 'Message sent'
  ]);
  
} catch (Exception $e) {
  http_response_code(500);
  exit(json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]));
}
