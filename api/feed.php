<?php
/**
 * SocialWave – Infinite Scroll Feed API
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['html' => '', 'has_more' => false]); exit; }

$cu     = currentUser();
$db     = getDB();
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;

$stmt = $db->prepare("
    SELECT p.*, u.username, u.full_name, u.slug AS user_slug, u.avatar_path, u.initials, u.avatar_color
    FROM posts p JOIN users u ON u.id = p.user_id
    WHERE p.is_draft = 0 AND (p.is_private = 0 OR p.user_id = ?)
    ORDER BY p.created_at DESC LIMIT ? OFFSET ?
");
$stmt->execute([$cu['id'], $limit + 1, $offset]);
$posts = $stmt->fetchAll();

$hasMore = count($posts) > $limit;
if ($hasMore) array_pop($posts);

if (empty($posts)) { echo json_encode(['html' => '', 'has_more' => false]); exit; }

ob_start();
foreach ($posts as $post) {
    include __DIR__ . '/../includes/post_card.php';
}
$html = ob_get_clean();

echo json_encode(['html' => $html, 'has_more' => $hasMore]);
