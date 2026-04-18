<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode([]); exit; }

$q  = trim($_GET['q'] ?? '');
if (strlen($q) < 2) { echo json_encode([]); exit; }

$db   = getDB();
$like = '%' . $q . '%';

// Search users
$stmt = $db->prepare("SELECT id, full_name, username, slug, avatar_path, initials, avatar_color FROM users WHERE (full_name LIKE ? OR username LIKE ?) AND is_active=1 LIMIT 5");
$stmt->execute([$like, $like]);
$users = $stmt->fetchAll();

// Search posts
$pstmt = $db->prepare("
    SELECT p.id, p.slug, p.title, p.content, p.images, u.full_name, u.username, u.slug AS user_slug, u.avatar_path, u.initials, u.avatar_color
    FROM posts p JOIN users u ON u.id = p.user_id
    WHERE (p.title LIKE ? OR p.content LIKE ?) AND p.is_private=0 AND p.is_draft=0
    ORDER BY p.created_at DESC LIMIT 5
");
$pstmt->execute([$like, $like]);
$posts = $pstmt->fetchAll();

// Combine results with type
$results = [];
foreach ($users as $u) {
    $results[] = array_merge($u, ['type' => 'user']);
}
foreach ($posts as $p) {
    $results[] = array_merge($p, ['type' => 'post']);
}

echo json_encode($results);
