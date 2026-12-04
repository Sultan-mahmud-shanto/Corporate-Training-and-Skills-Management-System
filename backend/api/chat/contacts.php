<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if (!isset($_SESSION['user_id'])) {
    sendJson(['status' => 'error', 'message' => 'Unauthorized'], 401);
}

$user_id = $_SESSION['user_id'];

// Get all users except current user
$stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE id != :user_id ORDER BY name ASC");
$stmt->execute(['user_id' => $user_id]);
$users = $stmt->fetchAll();

foreach ($users as &$user) {
    $contact_id = $user['id'];
    $msgStmt = $pdo->prepare("
        SELECT message_body, sent_at 
        FROM messages 
        WHERE (sender_id = :user_id AND receiver_id = :contact_id) 
           OR (sender_id = :contact_id2 AND receiver_id = :user_id2)
        ORDER BY sent_at DESC LIMIT 1
    ");
    $msgStmt->execute([
        'user_id' => $user_id, 'contact_id' => $contact_id,
        'contact_id2' => $contact_id, 'user_id2' => $user_id
    ]);
    $latest = $msgStmt->fetch();
    $user['latest_message'] = $latest ? $latest['message_body'] : '';
    $user['latest_time'] = $latest ? $latest['sent_at'] : '';
}

// Sort by latest message time
usort($users, function($a, $b) {
    return strtotime($b['latest_time'] ?: '1970-01-01') - strtotime($a['latest_time'] ?: '1970-01-01');
});

sendJson(['status' => 'success', 'data' => $users]);
?>
