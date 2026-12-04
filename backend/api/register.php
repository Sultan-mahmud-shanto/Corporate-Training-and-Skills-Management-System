<?php
session_start();
require_once '../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read JSON input or form data
    $input = json_decode(file_get_contents('php://input'), true);
    
    $name = $input['name'] ?? $_POST['name'] ?? '';
    $email = $input['email'] ?? $_POST['email'] ?? '';
    $password = $input['password'] ?? $_POST['password'] ?? '';
    $department = $input['department'] ?? $_POST['department'] ?? '';

    // Validate inputs
    if (empty($name) || empty($email) || empty($password)) {
        sendJson(['status' => 'error', 'message' => 'Please fill all required fields'], 400);
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    if ($stmt->fetch()) {
        sendJson(['status' => 'error', 'message' => 'Email is already registered. Please login.'], 409);
    }

    // Hash the password for security
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    try {
        // Insert new employee
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, department) VALUES (:name, :email, :password, 'employee', :department)");
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $hashedPassword,
            'department' => $department
        ]);
        
        sendJson(['status' => 'success', 'message' => 'Registration successful! Redirecting to login...']);
    } catch (PDOException $e) {
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
} else {
    sendJson(['status' => 'error', 'message' => 'Invalid request method'], 405);
}
?>
