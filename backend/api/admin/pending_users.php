<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

// Ensure admin
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
//     sendJson(['status' => 'error', 'message' => 'Unauthorized'], 403);
// }

// Auto-migrate table if needed
try {
    // Check if column exists by trying to select it
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'approval_status'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE users ADD COLUMN approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'");
        // Auto-approve existing non-employee users
        $pdo->exec("UPDATE users SET approval_status = 'approved' WHERE role != 'employee'");
        // Optionally approve all existing employees so we don't break existing mock data
        $pdo->exec("UPDATE users SET approval_status = 'approved' WHERE id <= 4");
    }
} catch (PDOException $e) {
    // Ignore migration errors
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->prepare("SELECT id, name, email, department, created_at FROM users WHERE role = 'employee' AND approval_status = 'pending' ORDER BY created_at DESC");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        sendJson(['status' => 'success', 'data' => $users]);
    } catch (PDOException $e) {
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
} else {
    sendJson(['status' => 'error', 'message' => 'Method not allowed'], 405);
}
?>
