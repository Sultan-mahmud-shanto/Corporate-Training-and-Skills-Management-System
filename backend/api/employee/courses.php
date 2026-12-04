<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if (!isset($_SESSION['user_id'])) {
    sendJson(['status' => 'error', 'message' => 'Not authenticated'], 401);
}

$user_id = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'all';

try {
    $stmt = $pdo->prepare("
        SELECT e.progress, e.status as enrollment_status, e.enrolled_at, c.id, c.title, c.description, c.created_at
        FROM enrollments e 
        JOIN courses c ON e.course_id = c.id 
        WHERE e.employee_id = ?
    ");
    $stmt->execute([$user_id]);
    $all_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stats = [
        'total' => count($all_courses),
        'in_progress' => 0,
        'completed' => 0,
        'overdue' => 0 
    ];

    $filtered_courses = [];

    foreach ($all_courses as &$course) {
        $is_overdue = (strtotime($course['enrolled_at']) < strtotime('-30 days')) && ($course['enrollment_status'] !== 'completed');
        $course['is_overdue'] = $is_overdue;

        if ($course['enrollment_status'] === 'completed') {
            $stats['completed']++;
        } else if ($course['enrollment_status'] === 'in_progress') {
            $stats['in_progress']++;
        }
        
        if ($is_overdue) {
            $stats['overdue']++;
        }

        // Apply filter
        $include = false;
        if ($filter === 'all') {
            $include = true;
        } else if ($filter === 'completed' && $course['enrollment_status'] === 'completed') {
            $include = true;
        } else if ($filter === 'in_progress' && $course['enrollment_status'] === 'in_progress') {
            $include = true;
        } else if ($filter === 'overdue' && $is_overdue) {
            $include = true;
        }

        if ($include) {
            $filtered_courses[] = $course;
        }
    }

    sendJson(['status' => 'success', 'data' => ['courses' => $filtered_courses, 'stats' => $stats]]);
} catch (PDOException $e) {
    sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
