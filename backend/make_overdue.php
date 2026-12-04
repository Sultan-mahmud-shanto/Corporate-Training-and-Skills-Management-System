<?php
require_once 'db.php';
try {
    $stmt = $pdo->prepare("UPDATE enrollments SET enrolled_at = DATE_SUB(NOW(), INTERVAL 40 DAY) WHERE course_id = 1");
    $stmt->execute();
    echo "Successfully updated to overdue\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
