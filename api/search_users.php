<?php
/**
 * API: Search Users (for chat)
 * Returns list of users matching search query
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireLogin();

$cu = currentUser();
$db = getDB();
$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
  exit(json_encode([]));
}

$search = $db->prepare("
  SELECT id, full_name, username, slug, avatar_color, initials
  FROM users
  WHERE (full_name LIKE ? OR username LIKE ?)
  AND id != ?
  LIMIT 20
");

$search->execute(["%$q%", "%$q%", $cu['id']]);
$results = $search->fetchAll();

header('Content-Type: application/json');
echo json_encode($results);
