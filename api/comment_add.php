<?php
/**
 * SocialWave – Add Comment (returns comment object for JS rendering)
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['success' => false, 'redirect' => BASE_URL . '/login.php']); exit; }

$data     = json_decode(file_get_contents('php://input'), true);
$postId   = (int)($data['post_id'] ?? 0);
$content  = trim($data['content'] ?? '');
$parentId = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;

if (!verifyCsrf($data['csrf'] ?? '')) { echo json_encode(['success' => false, 'error' => 'Security check failed.']); exit; }
if (!$postId || !$content) { echo json_encode(['success' => false, 'error' => 'Missing data.']); exit; }
if (mb_strlen($content) > 2000) { echo json_encode(['success' => false, 'error' => 'Comment too long.']); exit; }

$cu = currentUser();
$db = getDB();

// Check comments not closed
$check = $db->prepare("SELECT comments_closed, close_comments, user_id FROM posts WHERE id=? LIMIT 1");
$check->execute([$postId]);
$p = $check->fetch();
if (!$p) { echo json_encode(['success' => false, 'error' => 'Post not found.']); exit; }
$closed = (!empty($p['comments_closed']) || !empty($p['close_comments'])) ? 1 : 0;
if ($closed) { echo json_encode(['success' => false, 'error' => 'Comments are closed.']); exit; }

$stmt = $db->prepare("INSERT INTO comments (post_id, user_id, parent_id, content) VALUES (?,?,?,?)");
$stmt->execute([$postId, $cu['id'], $parentId, $content]);
$newId = (int)$db->lastInsertId();

// Build notification
if (!$parentId && $p['user_id'] != $cu['id']) {
    $nStmt = $db->prepare("INSERT INTO notifications (user_id, from_user_id, type, reference_id, reference_type) VALUES (?,?,?,?,?)");
    $nStmt->execute([$p['user_id'], $cu['id'], 'comment', $newId, 'comment']);
}

// Return comment data for JS
$isPostOwner = $p['user_id'] == $cu['id'];
echo json_encode([
    'success' => true,
    'comment' => [
        'id'           => $newId,
        'post_id'      => $postId,
        'content'      => $content,
        'full_name'    => $cu['full_name'],
        'username'     => $cu['username'],
        'avatar_path'  => $cu['avatar_path'],
        'initials'     => $cu['initials'],
        'avatar_color' => $cu['avatar_color'],
        'time_ago'     => 'just now',
        'reply_count'  => 0,
        'like_count'   => 0,
        'user_liked'   => false,
        'is_own'       => true,
        'is_post_owner'=> $isPostOwner,
        'is_hidden'    => false,
    ]
]);
