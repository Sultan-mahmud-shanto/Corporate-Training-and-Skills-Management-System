<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if (!isset($_SESSION['user_id'])) {
    sendJson(['status' => 'error', 'message' => 'Not authenticated'], 401);
}

$user_id = $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$course_id) {
    sendJson(['status' => 'error', 'message' => 'Course ID required'], 400);
}

$response = ['status' => 'success', 'data' => []];

try {
    // Get course details
    $stmt = $pdo->prepare("
        SELECT c.*, e.progress, e.status as enrollment_status 
        FROM courses c 
        JOIN enrollments e ON c.id = e.course_id 
        WHERE c.id = ? AND e.employee_id = ?
    ");
    $stmt->execute([$course_id, $user_id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$course) {
        sendJson(['status' => 'error', 'message' => 'Course not found or not enrolled'], 404);
    }

    $response['data']['course'] = $course;

    // Get lessons for this course
    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY order_index ASC");
    $stmt->execute([$course_id]);
    $response['data']['lessons'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    sendJson($response);
} catch (PDOException $e) {
    sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
