<?php
/**
 * SocialWave API – Get Chat Conversations & Messages
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

$cu = currentUser();
$db = getDB();

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    // Get list of conversations (latest message from each user)
    // Since we don't have a messages table yet, I'll return an empty list 
    // but the UI will be ready for it.
    // I'll also check if the messages table exists, if not, I'll create it on the fly.
    try {
        $db->query("SELECT 1 FROM messages LIMIT 1");
    } catch (Exception $e) {
        $db->exec("
            CREATE TABLE IF NOT EXISTS messages (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                sender_id INT UNSIGNED NOT NULL,
                receiver_id INT UNSIGNED NOT NULL,
                message TEXT NOT NULL,
                is_read TINYINT(1) DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB;
        ");
    }

    $stmt = $db->prepare("
        SELECT m.*, u.full_name, u.username, u.avatar_path, u.initials, u.avatar_color, u.slug
        FROM messages m
        JOIN users u ON (u.id = m.sender_id OR u.id = m.receiver_id)
        WHERE (m.sender_id = ? OR m.receiver_id = ?) AND u.id != ?
        AND m.id IN (
            SELECT MAX(id) FROM messages 
            WHERE sender_id = ? OR receiver_id = ? 
            GROUP BY IF(sender_id = ?, receiver_id, sender_id)
        )
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$cu['id'], $cu['id'], $cu['id'], $cu['id'], $cu['id'], $cu['id']]);
    $chats = $stmt->fetchAll();

    // Active now indicator: consider active if last_seen within 5 minutes
    $now = time();
    foreach ($chats as &$chat) {
        $chat['active_now'] = (isset($chat['last_seen']) && $chat['last_seen'] && strtotime($chat['last_seen']) >= $now - 300) ? 1 : 0;
    }
    unset($chat);

    echo json_encode(['success' => true, 'chats' => $chats]);
    exit;
}

if ($action === 'get_messages') {
    $targetId = (int)($_GET['user_id'] ?? 0);
    $stmt = $db->prepare("
        SELECT * FROM messages 
        WHERE (sender_id = ? AND receiver_id = ?) 
           OR (sender_id = ? AND receiver_id = ?)
        ORDER BY created_at ASC LIMIT 100
    ");
    $stmt->execute([$cu['id'], $targetId, $targetId, $cu['id']]);
    $messages = $stmt->fetchAll();
    
    // Mark as read
    $db->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?")->execute([$cu['id'], $targetId]);
    
    updateLastSeen($cu['id']);
    
    // Get partner's last_seen
    $partnerStmt = $db->prepare("SELECT last_seen FROM users WHERE id = ?");
    $partnerStmt->execute([$targetId]);
    $partner = $partnerStmt->fetch();
    $partnerLastSeen = $partner['last_seen'] ?? null;
    
    echo json_encode(['success' => true, 'messages' => $messages, 'partner_last_seen' => $partnerLastSeen]);
    exit;
}
