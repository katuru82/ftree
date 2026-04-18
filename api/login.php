<?php
session_start();
$input = json_decode(file_get_contents('php://input'), true);
$pass = $input['password'] ?? '';

// Password: "dfwa94290"
if ($pass === 'dfwa94290') {
    $_SESSION['admin_logged_in'] = true;
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid password']);
}
?>