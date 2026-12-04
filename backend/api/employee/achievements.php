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
    // Badges Earned This Month
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as this_month 
        FROM user_achievements 
        WHERE user_id = ? AND MONTH(earned_at) = MONTH(CURRENT_DATE()) AND YEAR(earned_at) = YEAR(CURRENT_DATE())
    ");
    $stmt->execute([$user_id]);
    $badges_this_month = $stmt->fetch(PDO::FETCH_ASSOC)['this_month'];

    // Total Certificates (completed courses)
    $stmt = $pdo->prepare("SELECT COUNT(*) as certs FROM enrollments WHERE employee_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $certificates = $stmt->fetch(PDO::FETCH_ASSOC)['certs'];

    // Completion Rate (average progress)
    $stmt = $pdo->prepare("SELECT AVG(progress) as completion_rate FROM enrollments WHERE employee_id = ?");
    $stmt->execute([$user_id]);
    $completion_rate_res = $stmt->fetch(PDO::FETCH_ASSOC);
    $completion_rate = $completion_rate_res['completion_rate'] ? round($completion_rate_res['completion_rate']) : 0;

    $response['data']['stats'] = [
        'badges_this_month' => (int)$badges_this_month,
        'certificates' => (int)$certificates,
        'completion_rate' => $completion_rate
    ];

    // Earned Badges
    $stmt = $pdo->prepare("
        SELECT a.id, a.title, a.description, a.icon_color, ua.earned_at 
        FROM user_achievements ua
        JOIN achievements a ON ua.achievement_id = a.id
        WHERE ua.user_id = ?
        ORDER BY ua.earned_at DESC
    ");
    $stmt->execute([$user_id]);
    $earned_badges = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $response['data']['earned'] = $earned_badges;

    // Locked Badges (all achievements NOT earned by this user)
    $stmt = $pdo->prepare("
        SELECT id, title, description, icon_color 
        FROM achievements 
        WHERE id NOT IN (SELECT achievement_id FROM user_achievements WHERE user_id = ?)
    ");
    $stmt->execute([$user_id]);
    $locked_badges = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $response['data']['locked'] = $locked_badges;

    // Summary counts
    $response['data']['unlocked_count'] = count($earned_badges);
    $response['data']['total_count'] = count($earned_badges) + count($locked_badges);

    sendJson($response);
} catch (PDOException $e) {
    sendJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
