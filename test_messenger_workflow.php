<?php
require_once __DIR__ . '/includes/functions.php';
startSession();

// Ensure we are logged in for testing
if (!isLoggedIn()) {
    // Attempt to log in a user for testing purposes if not logged in
    $db = getDB();
    try {
        $stmt = $db->prepare("SELECT * FROM users ORDER BY id LIMIT 1");
        $stmt->execute();
        $user = $stmt->fetch();
        if ($user) {
            loginUser($user);
            echo "Mock logged in as: " . htmlspecialchars($user['username']) . "<br>";
        } else {
            die("Error: No users found in the database to perform tests.");
        }
    } catch (PDOException $e) {
        die("Error setting up test user: " . $e->getMessage());
    }
}

$currentUser = currentUser();
$db = getDB();

// --- Test Setup: Find a recipient --- 
$recipient = null;
try {
    $stmt = $db->prepare("SELECT id, username, full_name FROM users WHERE id != ? ORDER BY RAND() LIMIT 1");
    $stmt->execute([$currentUser['id']]);
    $recipient = $stmt->fetch();
    if (!$recipient) {
        die("Error: Could not find another user to send a message to.");
    }
    echo "Target recipient: " . htmlspecialchars($recipient['username']) . " (ID: " . $recipient['id'] . ")<br>";
} catch (PDOException $e) {
    die("Error finding recipient: " . $e->getMessage());
}

// --- Test Case 1: Send a message --- 
echo "<hr><b>Test Case 1: Sending a message...</b><br>";
$messageContent = "Test message at " . date('Y-m-d H:i:s') . " - Content: " . bin2hex(random_bytes(8));
$recipientId = $recipient['id'];
$csrfToken = csrfToken(); // Assuming csrfToken() is available

$urlSend = BASE_URL . '/api/chat_send.php';
$postData = [
    'recipient_id' => $recipientId,
    'content' => $messageContent,
    'csrf' => $csrfToken
];

// Using cURL to simulate POST request
$chSend = curl_init($urlSend);
curl_setopt($chSend, CURLOPT_POST, 1);
curl_setopt($chSend, CURLOPT_POSTFIELDS, http_build_query($postData));
curl_setopt($chSend, CURLOPT_RETURNTRANSFER, true);
// Crucially, forward the session cookie
curl_setopt($chSend, CURLOPT_COOKIE, session_name() . '=' . session_id());
curl_setopt($chSend, CURLOPT_HEADER, 0); // Don't include header in output
curl_setopt($chSend, CURLOPT_FAILONERROR, true); // Fail on HTTP status codes >= 400

$responseSend = curl_exec($chSend);
$httpCodeSend = curl_getinfo($chSend, CURLINFO_HTTP_CODE);
$curlErrorSend = curl_error($chSend);
curl_close($chSend);

echo "Response from API (chat_send.php) [HTTP Code: $httpCodeSend]: <pre>";
if ($responseSend === false) {
    echo "Error: cURL request failed.";
    echo "
Error: " . $curlErrorSend;
} else {
    echo htmlspecialchars($responseSend);
    $responseData = json_decode($responseSend, true);
    if ($responseData && $responseData['success']) {
        echo "<b>SUCCESS: Message sent successfully!</b><br>";
        $sentMessageId = $responseData['message_id'] ?? null;
        echo "Sent Message ID (if provided): " . ($sentMessageId ? $sentMessageId : 'N/A') . "<br>";
    } else {
        echo "<b>FAILURE: Message sending failed.</b><br>";
        echo "Error: " . ($responseData['error'] ?? 'Unknown error') . "<br>";
        $sentMessageId = null;
    }
}
echo "</pre>";

// --- Test Case 2: Fetch messages and check status --- 
echo "<hr><b>Test Case 2: Fetching messages for conversation...</b><br>";
$urlFetch = BASE_URL . '/api/chat_get.php?action=get_messages&user_id=' . $recipientId;

// Using cURL to simulate GET request
$chFetch = curl_init($urlFetch);
curl_setopt($chFetch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($chFetch, CURLOPT_COOKIE, session_name() . '=' . session_id()); // Forward session cookie
curl_setopt($chFetch, CURLOPT_HEADER, 0);
curl_setopt($chFetch, CURLOPT_FAILONERROR, true);

$responseFetch = curl_exec($chFetch);
$httpCodeFetch = curl_getinfo($chFetch, CURLINFO_HTTP_CODE);
$curlErrorFetch = curl_error($chFetch);
curl_close($chFetch);

echo "Response from API (chat_get.php) [HTTP Code: $httpCodeFetch]: <pre>";
if ($responseFetch === false) {
    echo "Error: cURL request failed.";
    echo "
Error: " . $curlErrorFetch;
} else {
    echo htmlspecialchars($responseFetch);
    $fetchData = json_decode($responseFetch, true);
    if ($fetchData && $fetchData['success']) {
        echo "<b>SUCCESS: Messages fetched.</b><br>";
        if (isset($fetchData['messages']) && !empty($fetchData['messages'])) {
            $foundSentMessage = false;
            foreach ($fetchData['messages'] as $msg) {
                if ($msg['sender_id'] == $currentUser['id'] && strpos($msg['content'], "Test message at") !== false) {
                    $foundSentMessage = true;
                    echo "Found sent message in fetched history.<br>";
                    echo "Sender: " . $msg['sender_id'] . ", Receiver: " . $msg['receiver_id'] . ", Content: " . htmlspecialchars($msg['content']) . ", Status: " . ($msg['is_read'] ? 'Seen' : 'Sent/Delivered') . ", Timestamp: " . $msg['created_at'] . "<br>";
                    
                    if ($msg['is_read']) {
                        echo "<b>Status Check: Message is marked as Read (Seen).</b><br>";
                    } else {
                        echo "<b>Status Check: Message is NOT marked as Read (Seen).</b> - Note: This might be expected if recipient hasn't fetched it or marked it.";
                    }
                    break;
                }
            }
            if (!$foundSentMessage) {
                echo "Could not find the specific sent message in the fetched history.";
            }
        } else {
            echo "No messages found in the fetched history.";
        }
    } else {
        echo "<b>FAILURE: Failed to fetch messages.</b><br>";
        echo "Error: " . ($fetchData['error'] ?? 'Unknown error') . "<br>";
    }
}
echo "</pre>";

// --- Test Case 3: Simulate recipient reading the message --- 
echo "<hr><b>Test Case 3: Simulating 'Seen' status.</b><br>";
echo "(Note: To properly test 'Seen' status, the recipient user needs to fetch messages and have the 'is_read' flag updated. The current API setup marks messages as read when 'get_messages' is called by the recipient.)<br>";

?>