<?php
/**
 * SocialWave – Story View + Actions (delete, hide, unhide)
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success' => false]); exit; }

$data    = json_decode(file_get_contents('php://input'), true);
$storyId = (int)($data['story_id'] ?? 0);
$action  = $data['action'] ?? 'view';

if (!$storyId) { echo json_encode(['success' => false, 'error' => 'Missing story id']); exit; }

$cu = currentUser();
$db = getDB();

// Delete story — only owner can delete
if ($action === 'delete') {
    if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success' => false, 'error' => 'Invalid token']); exit; }
    $check = $db->prepare("SELECT user_id FROM stories WHERE id = ? LIMIT 1");
    $check->execute([$storyId]);
    $story = $check->fetch();
    if (!$story || $story['user_id'] != $cu['id']) {
        echo json_encode(['success' => false, 'error' => 'Not allowed']); exit;
    }
    $db->prepare("DELETE FROM stories WHERE id = ? AND user_id = ?")->execute([$storyId, $cu['id']]);
    echo json_encode(['success' => true, 'action' => 'deleted']); exit;
}

// Hide story — only owner can hide
if ($action === 'hide') {
    if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success' => false, 'error' => 'Invalid token']); exit; }
    $db->prepare("UPDATE stories SET is_hidden = 1 WHERE id = ? AND user_id = ?")->execute([$storyId, $cu['id']]);
    echo json_encode(['success' => true, 'action' => 'hidden']); exit;
}

// Unhide story — only owner can unhide
if ($action === 'unhide') {
    if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success' => false, 'error' => 'Invalid token']); exit; }
    $db->prepare("UPDATE stories SET is_hidden = 0 WHERE id = ? AND user_id = ?")->execute([$storyId, $cu['id']]);
    echo json_encode(['success' => true, 'action' => 'unhidden']); exit;
}

// Default: record view
try {
    $db->prepare("INSERT IGNORE INTO story_views (story_id, user_id) VALUES (?,?)")->execute([$storyId, $cu['id']]);
} catch (Exception $e) {}

echo json_encode(['success' => true]);
