<?php
/**
 * SocialWave – Get Replies for a Comment
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['replies' => []]); exit; }

$cu        = currentUser();
$db        = getDB();
$commentId = (int)($_GET['comment_id'] ?? 0);

if (!$commentId) { echo json_encode(['replies' => []]); exit; }

// Get post owner via parent comment
$postStmt = $db->prepare("SELECT p.user_id, c.post_id FROM comments c JOIN posts p ON p.id = c.post_id WHERE c.id = ? LIMIT 1");
$postStmt->execute([$commentId]);
$postRow = $postStmt->fetch();
$isPostOwner = $postRow && $postRow['user_id'] == $cu['id'];
$postId = $postRow ? $postRow['post_id'] : 0;

$stmt = $db->prepare("
    SELECT c.*, u.username, u.full_name, u.avatar_path, u.initials, u.avatar_color,
           (SELECT COUNT(*) FROM likes l WHERE l.comment_id = c.id) AS like_count,
           (SELECT COUNT(*) FROM likes l WHERE l.comment_id = c.id AND l.user_id = ?) AS user_liked
    FROM comments c
    JOIN users u ON u.id = c.user_id
    WHERE c.parent_id = ? AND c.is_hidden = 0
    ORDER BY c.created_at ASC
");
$stmt->execute([$cu['id'], $commentId]);
$rows = $stmt->fetchAll();

$replies = [];
foreach ($rows as $c) {
    $replies[] = [
        'id'           => (int)$c['id'],
        'post_id'      => (int)$postId,
        'content'      => $c['content'],
        'full_name'    => $c['full_name'],
        'username'     => $c['username'],
        'avatar_path'  => $c['avatar_path'],
        'initials'     => $c['initials'],
        'avatar_color' => $c['avatar_color'],
        'time_ago'     => timeAgo($c['created_at']),
        'like_count'   => (int)$c['like_count'],
        'user_liked'   => (bool)$c['user_liked'],
        'is_own'       => $c['user_id'] == $cu['id'],
        'is_post_owner'=> $isPostOwner,
        'is_hidden'    => (bool)$c['is_hidden'],
    ];
}

echo json_encode(['replies' => $replies]);
