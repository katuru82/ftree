<?php
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!isset($_FILES['db_file'])) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded']);
    exit;
}

$file = $_FILES['db_file'];
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);

if ($ext !== 'db' && $ext !== 'sqlite') {
    echo json_encode(['success' => false, 'error' => 'Invalid file type. Must be .db or .sqlite']);
    exit;
}

$target = __DIR__ . '/../data/family_tree.db';

if (move_uploaded_file($file['tmp_name'], $target)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file']);
}
?>