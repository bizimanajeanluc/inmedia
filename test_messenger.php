<?php
/**
 * Test Script for Messenger Conversations
 * This script tests the message sending and retrieval functionality
 */

require_once __DIR__ . '/includes/functions.php';
startSession();

// Find two test users
$userStmt = $db->query("SELECT id, full_name FROM users LIMIT 2");
$users = $userStmt->fetchAll(PDO::FETCH_ASSOC);

if (count($users) < 2) {
    die("Need at least 2 users in the database for testing.");
}

$testUser1 = $users[0]['id'];
$testUser2 = $users[1]['id'];

echo "Testing with User 1: {$users[0]['full_name']} (ID: $testUser1)<br>";
echo "Testing with User 2: {$users[1]['full_name']} (ID: $testUser2)<br><br>";

// Test 1: Send messages between two users
echo "<h2>Test 1: Sending Messages</h2>";

$db = getDB();

// Simulate login as user 1
$_SESSION['user_id'] = $testUser1;

$messages = [
    "Hello from User 1!",
    "How are you doing?",
    "This is a test message.",
    "Hope you're receiving these."
];

foreach ($messages as $content) {
    $stmt = $db->prepare("INSERT INTO messages (sender_id, recipient_id, content) VALUES (?,?,?)");
    $result = $stmt->execute([$testUser1, $testUser2, $content]);
    echo "Sent: '$content' - " . ($result ? "SUCCESS" : "FAILED") . "<br>";
}

// Test 2: Send messages from user 2 to user 1
echo "<h2>Test 2: User 2 Responding</h2>";

$_SESSION['user_id'] = $testUser2;

$responses = [
    "Hi User 1!",
    "I'm doing great, thanks!",
    "Received your messages.",
    "This is working perfectly!"
];

foreach ($responses as $content) {
    $stmt = $db->prepare("INSERT INTO messages (sender_id, recipient_id, content) VALUES (?,?,?)");
    $result = $stmt->execute([$testUser2, $testUser1, $content]);
    echo "Sent: '$content' - " . ($result ? "SUCCESS" : "FAILED") . "<br>";
}

// Test 3: Retrieve conversation
echo "<h2>Test 3: Retrieving Conversation</h2>";

$_SESSION['user_id'] = $testUser1;

$stmt = $db->prepare("
    SELECT * FROM messages
    WHERE (sender_id = ? AND recipient_id = ?)
       OR (sender_id = ? AND recipient_id = ?)
    ORDER BY created_at ASC
");
$stmt->execute([$testUser1, $testUser2, $testUser2, $testUser1]);
$conversation = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Conversation between User $testUser1 and User $testUser2:</h3>";
foreach ($conversation as $msg) {
    $sender = $msg['sender_id'] == $testUser1 ? "User 1" : "User 2";
    echo "<strong>$sender:</strong> {$msg['content']}<br>";
}

// Test 4: Test conversation list
echo "<h2>Test 4: Conversation List</h2>";

$stmt = $db->prepare("
    SELECT m.*, u.full_name, u.username, u.avatar_path, u.initials, u.avatar_color, u.slug
    FROM messages m
    JOIN users u ON (u.id = m.sender_id OR u.id = m.recipient_id)
    WHERE (m.sender_id = ? OR m.recipient_id = ?) AND u.id != ?
    AND m.id IN (
        SELECT MAX(id) FROM messages
        WHERE sender_id = ? OR recipient_id = ?
        GROUP BY IF(sender_id = ?, recipient_id, sender_id)
    )
    ORDER BY m.created_at DESC
");
$stmt->execute([$testUser1, $testUser1, $testUser1, $testUser1, $testUser1, $testUser1]);
$chats = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Conversation List for User $testUser1:</h3>";
foreach ($chats as $chat) {
    echo "Chat with: {$chat['full_name']} - Last message: {$chat['content']}<br>";
}

// Test 5: Mark messages as read
echo "<h2>Test 5: Marking Messages as Read</h2>";

$readCount = $db->prepare("UPDATE messages SET is_read = 1 WHERE recipient_id = ? AND sender_id = ? AND is_read = 0")
                ->execute([$testUser1, $testUser2]);
echo "Marked $readCount messages as read for User $testUser1 from User $testUser2<br>";

// Test 6: Check unread count
echo "<h2>Test 6: Unread Message Count</h2>";

$unreadStmt = $db->prepare("SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND is_read = 0");
$unreadStmt->execute([$testUser1]);
$unreadCount = $unreadStmt->fetchColumn();
echo "User $testUser1 has $unreadCount unread messages<br>";

// Clean up test data
echo "<h2>Cleaning up test data...</h2>";
$db->prepare("DELETE FROM messages WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)")
   ->execute([$testUser1, $testUser2, $testUser2, $testUser1]);
echo "Test messages deleted.<br>";

echo "<h2>All tests completed!</h2>";
?>