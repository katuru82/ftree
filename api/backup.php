<?php
session_start();
if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    die('Unauthorized');
}

$file = __DIR__ . '/../data/family_tree.db';

if (file_exists($file)) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="family_tree_backup_' . date('Y-m-d_H-i-s') . '.db"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
} else {
    die("Database file not found.");
}
?>