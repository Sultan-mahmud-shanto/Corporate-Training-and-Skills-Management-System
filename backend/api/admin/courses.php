<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            trainer_id INT NOT NULL,
            status VARCHAR(50) DEFAULT 'draft',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (trainer_id) REFERENCES users(id) ON DELETE CASCADE
        )");
    } catch(PDOException $e) {}

    try {
        $stmt = $pdo->query("SELECT c.*, u.name as trainer_name FROM courses c JOIN users u ON c.trainer_id = u.id ORDER BY c.created_at DESC");
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        sendJson(['status' => 'success', 'data' => $courses]);
    } catch (PDOException $e) {
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $title = $input['title'] ?? '';
    $description = $input['description'] ?? '';
    $trainer_id = $input['trainer_id'] ?? 0;
    
    if (empty($title) || empty($trainer_id)) {
        sendJson(['status' => 'error', 'message' => 'Title and trainer are required'], 400);
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            trainer_id INT NOT NULL,
            status VARCHAR(50) DEFAULT 'draft',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (trainer_id) REFERENCES users(id) ON DELETE CASCADE
        )");
    } catch(PDOException $e) {}

    try {
        $stmt = $pdo->prepare("INSERT INTO courses (title, description, trainer_id, status) VALUES (?, ?, ?, 'published')");
        $stmt->execute([$title, $description, $trainer_id]);
        
        sendJson(['status' => 'success', 'message' => 'Module added successfully', 'id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    $course_id = $input['id'] ?? null;

    if (!$course_id) {
        sendJson(['status' => 'error', 'message' => 'Course ID is required'], 400);
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = :id");
        $stmt->execute(['id' => $course_id]);
        
        if ($stmt->rowCount() > 0) {
            sendJson(['status' => 'success', 'message' => 'Course deleted successfully']);
        } else {
            sendJson(['status' => 'error', 'message' => 'Course not found'], 404);
        }
    } catch (PDOException $e) {
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
} else {
    sendJson(['status' => 'error', 'message' => 'Method not allowed'], 405);
}
?>
