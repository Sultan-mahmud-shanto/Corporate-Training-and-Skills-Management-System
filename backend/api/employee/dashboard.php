<?php
session_start();
require_once '../../db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

if (!isset($_SESSION['user_id'])) {
    sendJson(['status' => 'error', 'message' => 'Not authenticated'], 401);
}

$user_id = $_SESSION['user_id'];
$response = ['status' => 'success', 'data' => []];

try {
    // Get user info
    $stmt = $pdo->prepare("SELECT name, email, department FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $response['data']['user'] = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get personal progress overview
    $stmt = $pdo->prepare("SELECT 
        COUNT(id) as enrolled, 
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed 
        FROM enrollments WHERE employee_id = ?");
    $stmt->execute([$user_id]);
    $progress_overview = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $response['data']['overview'] = [
        'enrolled' => (int)$progress_overview['enrolled'],
        'completed' => (int)$progress_overview['completed'],
        'certificates' => (int)$progress_overview['completed'] // 1 cert per completed course
    ];

    // Overall completion (average progress)
    $stmt = $pdo->prepare("SELECT AVG(progress) as avg_progress FROM enrollments WHERE employee_id = ?");
    $stmt->execute([$user_id]);
    $avg = $stmt->fetch(PDO::FETCH_ASSOC);
    $response['data']['overview']['overall_completion'] = round($avg['avg_progress'] ?: 0);

    // Skills progress
    $stmt = $pdo->prepare("SELECT skill_name, progress FROM user_skills WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $response['data']['skills'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Assigned training modules
    $stmt = $pdo->prepare("
        SELECT e.progress, e.status, c.title, c.id as course_id 
        FROM enrollments e 
        JOIN courses c ON e.course_id = c.id 
        WHERE e.employee_id = ? AND e.status != 'completed'
        LIMIT 3
    ");
    $stmt->execute([$user_id]);
    $response['data']['assigned_modules'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Recent achievements
    $stmt = $pdo->prepare("
        SELECT a.title, a.icon_color, ua.earned_at 
        FROM user_achievements ua 
        JOIN achievements a ON ua.achievement_id = a.id 
        WHERE ua.user_id = ? 
        ORDER BY ua.earned_at DESC LIMIT 3
    ");
    $stmt->execute([$user_id]);
    $response['data']['achievements'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // This week's progress
    $stmt = $pdo->prepare("SELECT learning_hours, modules_completed, assessments_passed FROM user_weekly_stats WHERE user_id = ? ORDER BY week_start DESC LIMIT 1");
    $stmt->execute([$user_id]);
    $weekly = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$weekly) {
        $weekly = ['learning_hours' => 0, 'modules_completed' => 0, 'assessments_passed' => 0];
    }
    $response['data']['weekly_stats'] = $weekly;

    sendJson($response);
} catch (PDOException $e) {
    sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
