<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $trainer_id = $_SESSION['user_id'] ?? null;
    
    if ($trainer_id) {
        $stmt = $pdo->prepare("SELECT c.*, u.name as trainer_name FROM courses c JOIN users u ON c.trainer_id = u.id WHERE c.trainer_id = :trainer_id ORDER BY c.created_at DESC");
        $stmt->execute(['trainer_id' => $trainer_id]);
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $courses = [];
    }
    
    sendJson(['status' => 'success', 'data' => $courses]);
}
else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create new course
    $input = json_decode(file_get_contents('php://input'), true);
    
    $title = $input['title'] ?? $_POST['title'] ?? '';
    $description = $input['description'] ?? $_POST['description'] ?? '';
    $trainer_id = $input['trainer_id'] ?? $_POST['trainer_id'] ?? ($_SESSION['user_id'] ?? null);
    $status = $input['status'] ?? $_POST['status'] ?? 'draft';

    if (empty($title) || empty($trainer_id)) {
        sendJson(['status' => 'error', 'message' => 'Missing title or trainer_id'], 400);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO courses (title, description, trainer_id, status) VALUES (:title, :description, :trainer_id, :status)");
        $stmt->execute([
            'title' => $title,
            'description' => $description,
            'trainer_id' => $trainer_id,
            'status' => $status
        ]);
        
        sendJson(['status' => 'success', 'message' => 'Course created successfully', 'id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
}
else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    $course_id = $input['id'] ?? null;
    $trainer_id = $_SESSION['user_id'] ?? null;

    if (!$course_id) {
        sendJson(['status' => 'error', 'message' => 'Course ID is required'], 400);
    }

    try {
        // Only allow deleting if the course belongs to this trainer (or admin, but here we assume trainer)
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = :id AND trainer_id = :trainer_id");
        $stmt->execute([
            'id' => $course_id,
            'trainer_id' => $trainer_id
        ]);
        
        if ($stmt->rowCount() > 0) {
            sendJson(['status' => 'success', 'message' => 'Course deleted successfully']);
        } else {
            sendJson(['status' => 'error', 'message' => 'Course not found or unauthorized'], 404);
        }
    } catch (PDOException $e) {
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
} else {
    sendJson(['status' => 'error', 'message' => 'Method not allowed'], 405);
}
?>
