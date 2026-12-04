<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

// Optional: check if admin
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
//     sendJson(['status' => 'error', 'message' => 'Unauthorized'], 403);
// }

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get all users
    $stmt = $pdo->query("SELECT id, name, email, role, department, created_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll();
    sendJson(['status' => 'success', 'data' => $users]);
} 
else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create new user
    $input = json_decode(file_get_contents('php://input'), true);
    
    $name = $input['name'] ?? $_POST['name'] ?? '';
    $email = $input['email'] ?? $_POST['email'] ?? '';
    $password = $input['password'] ?? $_POST['password'] ?? '';
    $role = $input['role'] ?? $_POST['role'] ?? 'employee';
    $department = $input['department'] ?? $_POST['department'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        sendJson(['status' => 'error', 'message' => 'Missing required fields'], 400);
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, department) VALUES (:name, :email, :password, :role, :department)");
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $hashedPassword,
            'role' => $role,
            'department' => $department
        ]);
        
        sendJson(['status' => 'success', 'message' => 'User created successfully', 'id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            sendJson(['status' => 'error', 'message' => 'Email already exists'], 409);
        }
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? null;
    }
    
    if (!$id) {
        sendJson(['status' => 'error', 'message' => 'User ID is required'], 400);
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        sendJson(['status' => 'success', 'message' => 'User deleted successfully']);
    } catch (PDOException $e) {
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
} else {
    sendJson(['status' => 'error', 'message' => 'Method not allowed'], 405);
}
?>
