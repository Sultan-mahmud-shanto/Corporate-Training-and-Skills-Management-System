<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if (!isset($_SESSION['user_id'])) {
    sendJson(['status' => 'error', 'message' => 'Not authenticated'], 401);
}

// In case the role is not strict, we use the user_id. 
// Assuming logged in user is a trainer.
$trainer_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT c.id as course_id, c.title as course_title, 
               e.id as enrollment_id, e.progress, e.status as enrollment_status, e.enrolled_at,
               u.id as student_id, u.name as student_name, u.email as student_email
        FROM courses c
        JOIN enrollments e ON c.id = e.course_id
        JOIN users u ON e.employee_id = u.id
        WHERE c.trainer_id = ?
        ORDER BY c.title ASC, u.name ASC
    ");
    $stmt->execute([$trainer_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $courses = [];
    $total_students = 0;
    $student_ids = [];
    $needs_attention = 0;
    $total_progress = 0;
    $enrollment_count = 0;
    $total_pending_evals = 0;

    foreach ($results as $row) {
        $course_id = $row['course_id'];
        
        if (!isset($courses[$course_id])) {
            $courses[$course_id] = [
                'id' => $course_id,
                'title' => $row['course_title'],
                'students' => []
            ];
        }
        
        $student_id = $row['student_id'];
        if (!in_array($student_id, $student_ids)) {
            $student_ids[] = $student_id;
            $total_students++;
        }
        
        $progress = (int)$row['progress'];
        $total_progress += $progress;
        $enrollment_count++;
        
        $status_label = 'On Track';
        $status_color = 'blue';
        if ($progress < 50 && strtotime($row['enrolled_at']) < strtotime('-7 days')) {
            $status_label = 'Needs Attention';
            $status_color = 'yellow';
            $needs_attention++;
        } else if ($row['enrollment_status'] === 'completed' || $progress >= 90) {
            $status_label = 'Excellent';
            $status_color = 'green';
        }
        
        // Dummy pending evaluations logic for UI display
        $pending_count = ($student_id % 3); 
        $total_pending_evals += $pending_count;
        
        $initials = strtoupper(substr(explode(' ', $row['student_name'])[0], 0, 1) . substr(explode(' ', $row['student_name'])[1] ?? '', 0, 1));
        
        $courses[$course_id]['students'][] = [
            'id' => $student_id,
            'name' => $row['student_name'],
            'email' => $row['student_email'],
            'initials' => $initials,
            'progress' => $progress,
            'status_label' => $status_label,
            'status_color' => $status_color,
            'enrolled_at' => $row['enrolled_at'],
            'pending_evals' => $pending_count
        ];
    }
    
    $courses_list = array_values($courses);
    
    $avg_progress = $enrollment_count > 0 ? round($total_progress / $enrollment_count) : 0;
    
    $stats = [
        'total_students' => $total_students,
        'needs_attention' => $needs_attention,
        'pending_evals' => $total_pending_evals,
        'avg_progress' => $avg_progress
    ];

    sendJson(['status' => 'success', 'data' => ['courses' => $courses_list, 'stats' => $stats]]);
} catch (PDOException $e) {
    sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
