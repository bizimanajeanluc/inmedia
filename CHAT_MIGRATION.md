# Chat System Database Migration

The messenger feature requires two new tables: `messages` and `conversations`. 

## Option 1: Using phpMyAdmin (Recommended)

1. Open **phpMyAdmin** at `http://localhost/phpmyadmin`
2. Select your database: `afrino3_inmedia_db`
3. Click the **SQL** tab
4. Copy and paste the SQL below
5. Click **Execute**

```sql
-- ============================================================
-- MESSAGES TABLE (Facebook-Style Messenger)
-- ============================================================
CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id INT UNSIGNED NOT NULL,
    recipient_id INT UNSIGNED NOT NULL,
    conversation_id INT UNSIGNED DEFAULT NULL,
    content LONGTEXT NOT NULL,
    media_path VARCHAR(255) DEFAULT NULL,
    media_type ENUM('image','video','voice') DEFAULT NULL,
    is_read TINYINT(1) DEFAULT 0,
    read_at DATETIME DEFAULT NULL,
    is_deleted TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_sender_id (sender_id),
    INDEX idx_recipient_id (recipient_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at),
    INDEX idx_conversation (sender_id, recipient_id)
) ENGINE=InnoDB;

-- ============================================================
-- CONVERSATIONS TABLE (Store active/blocked conversations)
-- ============================================================
CREATE TABLE IF NOT EXISTS conversations (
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
) ENGINE=InnoDB;
```

## Option 2: Using MySQL CLI

```bash
mysql -u root afrino3_inmedia_db < migration.sql
```

(Save the SQL above to a file called `migration.sql`)

## Option 3: Dynamic Migration (Running from header.php)

If you want automatic migration on first page load, add this to `includes/functions.php`:

```php
function createMessagesTable() {
  try {
    $db = getDB();
    $check = $db->query("SHOW TABLES LIKE 'messages'");
    if ($check->rowCount() === 0) {
      // Create tables
      $sql = file_get_contents(__DIR__ . '/../database.sql');
      // Extract and execute the CREATE TABLE statements
    }
  } catch (Exception $e) {
    // Silently fail - tables may already exist
  }
}
```

## After Migration

1. Refresh your browser
2. You should see the **Messenger** icon in the top navbar
3. The badge will show unread message count
4. Click "Chat" in mobile nav to open messenger

## Troubleshooting

**Error: "Unknown column 'recipient_id'"**
- The tables haven't been created yet
- Run the SQL migration from Option 1 or 2 above

**Messages not showing**
- Check that the `messages` table exists in phpMyAdmin
- Verify relationships: `sender_id` and `recipient_id` should reference the `users` table

**Badge not showing**
- Check browser console for errors
- Make sure tables are created and CSRF token is valid
