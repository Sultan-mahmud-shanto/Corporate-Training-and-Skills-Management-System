<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if (!isset($_SESSION['user_id'])) {
    sendJson(['status' => 'error', 'message' => 'Unauthorized'], 401);
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $contact_id = $_GET['contact_id'] ?? null;
    if (!$contact_id) {
        sendJson(['status' => 'error', 'message' => 'Contact ID is required'], 400);
    }

    $stmt = $pdo->prepare("
        SELECT id, sender_id, receiver_id, message_body, sent_at 
        FROM messages 
        WHERE (sender_id = :user_id AND receiver_id = :contact_id) 
           OR (sender_id = :contact_id2 AND receiver_id = :user_id2)
        ORDER BY sent_at ASC
    ");
    $stmt->execute([
        'user_id' => $user_id, 'contact_id' => $contact_id,
        'contact_id2' => $contact_id, 'user_id2' => $user_id
    ]);
    $messages = $stmt->fetchAll();
    
    // mark messages as read
    $updateStmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = :user_id AND sender_id = :contact_id AND is_read = 0");
    $updateStmt->execute(['user_id' => $user_id, 'contact_id' => $contact_id]);

    sendJson(['status' => 'success', 'data' => $messages, 'current_user_id' => $user_id]);
} 
else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $receiver_id = $input['receiver_id'] ?? null;
    $message_body = $input['message_body'] ?? '';

    if (!$receiver_id || empty($message_body)) {
        sendJson(['status' => 'error', 'message' => 'Missing fields'], 400);
    }

    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message_body) VALUES (:sender_id, :receiver_id, :message_body)");
    $stmt->execute([
        'sender_id' => $user_id,
        'receiver_id' => $receiver_id,
        'message_body' => $message_body
    ]);

    sendJson(['status' => 'success', 'message' => 'Sent']);
} else {
    sendJson(['status' => 'error', 'message' => 'Method not allowed'], 405);
}
?>
