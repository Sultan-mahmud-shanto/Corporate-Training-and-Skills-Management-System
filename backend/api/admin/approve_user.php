<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

// Ensure admin
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
//     sendJson(['status' => 'error', 'message' => 'Unauthorized'], 403);
// }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $user_id = $input['user_id'] ?? 0;
    $action = $input['action'] ?? '';

    if (!$user_id || !in_array($action, ['approve', 'reject'])) {
        sendJson(['status' => 'error', 'message' => 'Invalid parameters'], 400);
    }

    $status = ($action === 'approve') ? 'approved' : 'rejected';

    try {
        $stmt = $pdo->prepare("UPDATE users SET approval_status = :status WHERE id = :id AND role = 'employee'");
        $stmt->execute([
            'status' => $status,
            'id' => $user_id
        ]);
        
        if ($stmt->rowCount() > 0) {
            sendJson(['status' => 'success', 'message' => "User successfully {$status}"]);
        } else {
            sendJson(['status' => 'error', 'message' => 'User not found or already processed'], 404);
        }
    } catch (PDOException $e) {
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
} else {
    sendJson(['status' => 'error', 'message' => 'Method not allowed'], 405);
}
?>
