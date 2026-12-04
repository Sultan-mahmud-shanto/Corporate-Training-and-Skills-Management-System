<?php
session_start();
require_once '../db.php';

// Allow from any origin (CORS) - usually helpful during development
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read JSON input or form data
    $input = json_decode(file_get_contents('php://input'), true);
    
    $email = $input['email'] ?? $_POST['email'] ?? '';
    $password = $input['password'] ?? $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        sendJson(['status' => 'error', 'message' => 'Please provide email and password'], 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Check approval status
        if (array_key_exists('approval_status', $user) && $user['role'] == 'employee') {
            if ($user['approval_status'] === 'pending') {
                sendJson(['status' => 'error', 'message' => 'Your account is pending admin approval. Please wait.'], 403);
            } else if ($user['approval_status'] === 'rejected') {
                sendJson(['status' => 'error', 'message' => 'Your registration request was rejected.'], 403);
            }
        }

        // Login successful
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];

        // Determine redirect page based on role
        $redirect = 'employee-portal.html';
        if ($user['role'] == 'admin') {
            $redirect = 'admin-dashboard.html';
        } else if ($user['role'] == 'hr') {
            $redirect = 'hr-dashboard.html';
        } else if ($user['role'] == 'trainer') {
            $redirect = 'trainer-dashboard.html';
        }

        sendJson([
            'status' => 'success', 
            'message' => 'Login successful', 
            'redirect' => $redirect,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'], 
                'role' => $user['role'],
                'email' => $user['email']
            ]
        ]);
    } else {
        // Invalid credentials
        sendJson(['status' => 'error', 'message' => 'Invalid email or password'], 401);
    }
} else {
    sendJson(['status' => 'error', 'message' => 'Invalid request method'], 405);
}
?>
