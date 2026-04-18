<?php
require 'includes/config.php';
$pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHARSET, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$cuId = 1;
$conversationStmt = $pdo->prepare('SELECT * FROM conversations WHERE user1_id = ? OR user2_id = ? ORDER BY updated_at DESC');
$conversationStmt->execute([$cuId, $cuId]);
$conv = $conversationStmt->fetch();
var_dump($conv);
if ($conv) {
  $other = ($conv['user1_id']==$cuId ? $conv['user2_id'] : $conv['user1_id']);
  $unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND (recipient_id = ? OR receiver_id = ?) AND is_read = 0');
  $unreadStmt->execute([$other, $cuId, $cuId]);
  echo 'unread: '.$unreadStmt->fetchColumn()."\n";
}
