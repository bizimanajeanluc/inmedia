<?php
require_once __DIR__ . '/includes/functions.php';
startSession();

// Mock a logged in user if not logged in (for testing purposes)
if (!isLoggedIn()) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users LIMIT 1");
    $stmt->execute();
    $user = $stmt->fetch();
    if ($user) {
        loginUser($user);
        echo "Logged in as: " . $user['username'] . "<br>";
    } else {
        die("No users found in database to test with.");
    }
}

$cu = currentUser();
$db = getDB();

// Find another user to send a message to
$stmt = $db->prepare("SELECT id, username FROM users WHERE id != ? LIMIT 1");
$stmt->execute([$cu['id']]);
$targetUser = $stmt->fetch();

if (!$targetUser) {
    die("No other users found to send a message to.");
}

echo "Testing message sending from " . $cu['username'] . " to " . $targetUser['username'] . " (ID: " . $targetUser['id'] . ")<br>";

$csrf = csrfToken();
$content = "Test message at " . date('Y-m-d H:i:s');

// We'll simulate what the API does
$url = BASE_URL . '/api/chat_send.php';
$data = [
    'recipient_id' => $targetUser['id'],
    'content' => $content,
    'csrf' => $csrf
];

$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\nCookie: " . session_name() . "=" . session_id() . "\r\n",
        'method'  => 'POST',
        'content' => json_encode($data),
    ],
];

$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);

echo "Response from API:<br>";
echo "<pre>";
var_dump($result);
echo "</pre>";

if ($result) {
    $response = json_decode($result, true);
    if ($response && $response['success']) {
        echo "SUCCESS: Message sent!";
    } else {
        echo "FAILURE: " . ($response['error'] ?? 'Unknown error');
    }
} else {
    echo "FAILURE: No response from API";
}
