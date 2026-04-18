<?php
require_once __DIR__ . '/includes/config.php';
$db = getDB();

try {
    echo "Checking messages table schema...\n";
    $stmt = $db->query("DESCRIBE messages");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $updates = [];
    
    // Check for receiver_id -> recipient_id
    $stmt = $db->query("DESCRIBE messages");
    $fullColumns = $stmt->fetchAll();
    $hasReceiverId = false;
    $hasRecipientId = false;
    $hasMessage = false;
    $hasContent = false;
    $hasConversationId = false;

    foreach ($fullColumns as $col) {
        if ($col['Field'] === 'receiver_id') $hasReceiverId = true;
        if ($col['Field'] === 'recipient_id') $hasRecipientId = true;
        if ($col['Field'] === 'message') $hasMessage = true;
        if ($col['Field'] === 'content') $hasContent = true;
        if ($col['Field'] === 'conversation_id') $hasConversationId = true;
    }

    if ($hasReceiverId && !$hasRecipientId) {
        echo "Renaming receiver_id to recipient_id...\n";
        $db->exec("ALTER TABLE messages CHANGE receiver_id recipient_id INT UNSIGNED NOT NULL");
    }
    
    if ($hasMessage && !$hasContent) {
        echo "Renaming message to content...\n";
        $db->exec("ALTER TABLE messages CHANGE message content LONGTEXT NOT NULL");
    }

    if (!$hasConversationId) {
        echo "Adding conversation_id column...\n";
        $db->exec("ALTER TABLE messages ADD COLUMN conversation_id INT UNSIGNED DEFAULT NULL AFTER recipient_id");
    }

    // Add other missing columns from the new schema if necessary
    $checkCols = [
        'media_path' => "VARCHAR(255) DEFAULT NULL",
        'media_type' => "ENUM('image','video','voice') DEFAULT NULL",
        'read_at' => "DATETIME DEFAULT NULL",
        'is_deleted' => "TINYINT(1) DEFAULT 0",
        'updated_at' => "DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
    ];

    foreach ($checkCols as $colName => $definition) {
        $found = false;
        foreach ($fullColumns as $col) {
            if ($col['Field'] === $colName) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            echo "Adding $colName column...\n";
            $db->exec("ALTER TABLE messages ADD COLUMN $colName $definition");
        }
    }

    // Ensure conversations table exists
    echo "Ensuring conversations table exists...\n";
    $db->exec("CREATE TABLE IF NOT EXISTS conversations (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user1_id INT UNSIGNED NOT NULL,
        user2_id INT UNSIGNED NOT NULL,
        is_blocked TINYINT(1) DEFAULT 0,
        blocked_by INT UNSIGNED DEFAULT NULL,
        last_message_id INT UNSIGNED DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (blocked_by) REFERENCES users(id) ON DELETE SET NULL,
        UNIQUE KEY unique_conversation (user1_id, user2_id),
        INDEX idx_user1_id (user1_id),
        INDEX idx_user2_id (user2_id)
    ) ENGINE=InnoDB");

    echo "Migration completed successfully!\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
