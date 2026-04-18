<?php
$db_dir = __DIR__ . '/../data';
if (!is_dir($db_dir)) {
    mkdir($db_dir, 0777, true);
}

$db_path = $db_dir . '/family_tree.db';
$pdo = new PDO('sqlite:' . $db_path);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
?>