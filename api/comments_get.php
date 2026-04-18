<?php
/**
 * SocialWave – Get Comments (paginated, with replies count, like status)
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['comments' => [], 'has_more' => false]); exit; }

$cu     = currentUser();
$db     = getDB();
$postId = (int)($_GET['post_id'] ?? 0);
$offset = (int)($_GET['offset'] ?? 0);
$limit  = 10;

if (!$postId) { echo json_encode(['comments' => [], 'has_more' => false]); exit; }

// Check post owner
$postStmt = $db->prepare("SELECT user_id FROM posts WHERE id=? LIMIT 1");
$postStmt->execute([$postId]);
$postRow = $postStmt->fetch();
$isPostOwner = $postRow && $postRow['user_id'] == $cu['id'];

// Get top-level comments
$stmt = $db->prepare("
    SELECT c.*, u.username, u.full_name, u.avatar_path, u.initials, u.avatar_color,
           (SELECT COUNT(*) FROM comments r WHERE r.parent_id = c.id AND r.is_hidden = 0) AS reply_count,
           (SELECT COUNT(*) FROM likes l WHERE l.comment_id = c.id) AS like_count,
           (SELECT COUNT(*) FROM likes l WHERE l.comment_id = c.id AND l.user_id = ?) AS user_liked
    FROM comments c
    JOIN users u ON u.id = c.user_id
    WHERE c.post_id = ? AND c.parent_id IS NULL
    ORDER BY c.created_at ASC
    LIMIT ? OFFSET ?
");
$stmt->execute([$cu['id'], $postId, $limit + 1, $offset]);
$rows = $stmt->fetchAll();

$hasMore = count($rows) > $limit;
if ($hasMore) array_pop($rows);

$comments = [];
foreach ($rows as $c) {
    $comments[] = [
        'id'           => (int)$c['id'],
        'post_id'      => $postId,
        'content'      => $c['content'],
        'full_name'    => $c['full_name'],
        'username'     => $c['username'],
        'avatar_path'  => $c['avatar_path'],
        'initials'     => $c['initials'],
        'avatar_color' => $c['avatar_color'],
        'time_ago'     => timeAgo($c['created_at']),
        'reply_count'  => (int)$c['reply_count'],
        'like_count'   => (int)$c['like_count'],
        'user_liked'   => (bool)$c['user_liked'],
        'is_own'       => $c['user_id'] == $cu['id'],
        'is_post_owner'=> $isPostOwner,
        'is_hidden'    => (bool)$c['is_hidden'],
    ];
}

echo json_encode([
    'comments'    => $comments,
    'has_more'    => $hasMore,
    'next_offset' => $offset + $limit,
]);
