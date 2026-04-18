<?php
session_start();
$input = json_decode(file_get_contents('php://input'), true);
$pass = $input['password'] ?? '';

// Password: "chetan1982"
if ($pass === 'chetan1982') {
    $_SESSION['admin_logged_in'] = true;
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid password']);
}
?>