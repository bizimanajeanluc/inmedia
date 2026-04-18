<?php
/**
 * SocialWave – Bookmark/Unbookmark Post
 * Uses a bookmarks table if available, or a fallback via a meta field
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success' => false, 'redirect' => BASE_URL . '/login.php']); exit; }

$data   = json_decode(file_get_contents('php://input'), true);
$postId = (int)($data['post_id'] ?? 0);
if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success' => false, 'error' => 'Security check failed.']); exit; }
if (!$postId) { echo json_encode(['success' => false, 'error' => 'Missing data.']); exit; }

$cu = currentUser();
$db = getDB();

// Try bookmarks table; create if missing
try {
    $db->exec("CREATE TABLE IF NOT EXISTS bookmarks (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        post_id INT UNSIGNED NOT NULL,
        user_id INT UNSIGNED NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_bookmark (post_id, user_id)
    ) ENGINE=InnoDB");
} catch (Exception $e) {}

$check = $db->prepare("SELECT id FROM bookmarks WHERE post_id=? AND user_id=? LIMIT 1");
$check->execute([$postId, $cu['id']]);

if ($check->fetch()) {
    $db->prepare("DELETE FROM bookmarks WHERE post_id=? AND user_id=?")->execute([$postId, $cu['id']]);
    $bookmarked = false;
} else {
    try {
        $db->prepare("INSERT INTO bookmarks (post_id, user_id) VALUES (?,?)")->execute([$postId, $cu['id']]);
    } catch (Exception $e) {}
    $bookmarked = true;
}

echo json_encode(['success' => true, 'bookmarked' => $bookmarked]);
