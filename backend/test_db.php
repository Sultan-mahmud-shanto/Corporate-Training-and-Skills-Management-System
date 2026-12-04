<?php
require_once 'db.php';

try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables: \n" . implode(", ", $tables) . "\n\n";

    if (in_array('user_skills', $tables)) {
        $stmt = $pdo->query("SELECT * FROM user_skills LIMIT 5");
        $skills = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "user_skills:\n" . print_r($skills, true) . "\n\n";
    }

    if (in_array('user_weekly_stats', $tables)) {
        $stmt = $pdo->query("SELECT * FROM user_weekly_stats LIMIT 5");
        $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "user_weekly_stats:\n" . print_r($stats, true) . "\n\n";
    }

    if (in_array('achievements', $tables)) {
        $stmt = $pdo->query("SELECT * FROM achievements LIMIT 5");
        $ach = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "achievements:\n" . print_r($ach, true) . "\n\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
