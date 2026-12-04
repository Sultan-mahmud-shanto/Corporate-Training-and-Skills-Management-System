<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

// Ensure enrollments table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS enrollments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        course_id INT NOT NULL,
        assigned_by INT NOT NULL,
        status VARCHAR(50) DEFAULT 'assigned',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY emp_course (employee_id, course_id),
        FOREIGN KEY (employee_id) REFERENCES users(id),
        FOREIGN KEY (course_id) REFERENCES courses(id)
    )");
} catch(PDOException $e) {
    // Ignore if table exists or foreign keys fail due to missing tables (shouldn't happen)
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $employee_id = $input['employee_id'] ?? null;
    $course_id = $input['course_id'] ?? null;
    $assigned_by = $_SESSION['user_id'] ?? null;
    
    if (!$employee_id || !$course_id) {
        sendJson(['status' => 'error', 'message' => 'Missing employee_id or course_id'], 400);
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO enrollments (employee_id, course_id) VALUES (:employee_id, :course_id)");
        $stmt->execute([
            'employee_id' => $employee_id,
            'course_id' => $course_id
        ]);
        
        sendJson(['status' => 'success', 'message' => 'Course assigned successfully']);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            sendJson(['status' => 'error', 'message' => 'Employee is already enrolled in this course'], 400);
        }
        sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
} else {
    sendJson(['status' => 'error', 'message' => 'Method not allowed'], 405);
}
?>
