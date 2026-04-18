<?php
require 'includes/config.php';
$pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHARSET, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
echo "Users table:\n";
foreach ($pdo->query('DESCRIBE users') as $r) {
    echo $r['Field'] . ' ' . $r['Type'] . "\n";
}
echo "\nMessages table:\n";
foreach ($pdo->query('DESCRIBE messages') as $r) {
    echo $r['Field'] . ' ' . $r['Type'] . "\n";
}
