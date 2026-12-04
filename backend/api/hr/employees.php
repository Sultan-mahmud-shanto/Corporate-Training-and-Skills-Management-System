<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS enrollments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        course_id INT NOT NULL,
        assigned_by INT NOT NULL,
        status VARCHAR(50) DEFAULT 'assigned',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY emp_course (employee_id, course_id)
    )");
} catch(PDOException $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get all employees and their assigned courses
    $stmt = $pdo->query("
        SELECT u.id, u.name, u.email, u.department, 
        GROUP_CONCAT(c.title SEPARATOR ', ') as assigned_courses
        FROM users u 
        LEFT JOIN enrollments e ON u.id = e.employee_id
        LEFT JOIN courses c ON e.course_id = c.id
        WHERE u.role = 'employee'
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $employees = $stmt->fetchAll();
    sendJson(['status' => 'success', 'data' => $employees]);
} else {
    sendJson(['status' => 'error', 'message' => 'Method not allowed'], 405);
}
?>
