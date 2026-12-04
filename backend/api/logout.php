<?php
session_start();
require_once '../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

// Unset all of the session variables
$_SESSION = array();

// Destroy the session
if (session_id() != "" || isset($_COOKIE[session_name()]))
    setcookie(session_name(), '', time() - 2592000, '/');

session_destroy();

sendJson(['status' => 'success', 'message' => 'Logged out successfully']);
?>
