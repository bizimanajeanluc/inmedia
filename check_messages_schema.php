<?php
require_once __DIR__ . '/includes/config.php';
$db = getDB();
$stmt = $db->query("DESCRIBE messages");
foreach ($stmt->fetchAll() as $row) {
    echo $row['Field'] . " (" . $row['Type'] . ")\n";
}
