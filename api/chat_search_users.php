<?php
/**
 * SocialWave API – Search Users for Chat
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');

if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

$query = trim($_GET['q'] ?? '');
if (empty($query)) { echo json_encode(['success'=>true, 'users'=>[]]); exit; }

$cu = currentUser();
$db = getDB();

$stmt = $db->prepare("SELECT id, full_name, username, slug, avatar_path, initials, avatar_color FROM users WHERE (full_name LIKE ? OR username LIKE ?) AND id != ? LIMIT 10");
$searchTerm = '%' . $query . '%';
$stmt->execute([$searchTerm, $searchTerm, $cu['id']]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success'=>true, 'users'=>$users]);
