<?php
require_once 'config/db.php';
session_start();

// Mock a student user (ID 5)
$userId = 5;

$query = "
    SELECT c.id, c.user_id, c.is_anonymous
    FROM complaints c
    WHERE (c.is_anonymous = 0 OR c.user_id = :uid)
";

$stmt = $pdo->prepare($query);
$stmt->execute(['uid' => $userId]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Results for User ID $userId:\n";
print_r($results);
?>
