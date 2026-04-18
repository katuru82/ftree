<?php
session_start();
header('Content-Type: application/json');
echo json_encode(['authenticated' => !empty($_SESSION['admin_logged_in'])]);
?>