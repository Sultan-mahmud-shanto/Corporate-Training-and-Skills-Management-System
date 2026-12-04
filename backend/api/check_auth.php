<?php
session_start();
require_once '../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if (isset($_SESSION['user_id'])) {
    sendJson([
        'status' => 'success',
        'authenticated' => true,
        'user' => [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'role' => $_SESSION['user_role']
        ]
    ]);
} else {
    sendJson([
        'status' => 'error',
        'authenticated' => false,
        'message' => 'Not authenticated'
    ], 401);
}
?>
