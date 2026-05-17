<?php
// actions/vote.php
session_start();
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $solution_id = $_POST['solution_id'];
    $vote_type = $_POST['vote']; // 'up' or 'down'
    
    // In a full implementation, we should track user votes in a separate table (e.g., solution_votes)
    // to prevent multiple votes per user. For simplicity based on schema, we'll just increment here.
    
    // Check complaint_id to redirect back
    $stmt = $pdo->prepare("SELECT complaint_id FROM solutions WHERE id = ?");
    $stmt->execute([$solution_id]);
    $complaint_id = $stmt->fetchColumn();
    
    if ($complaint_id) {
        if ($vote_type === 'up') {
            $stmt = $pdo->prepare("UPDATE solutions SET upvotes_count = upvotes_count + 1 WHERE id = ?");
            $stmt->execute([$solution_id]);
            logActivity($pdo, $user_id, 'upvoted_solution', $_SERVER['REMOTE_ADDR'] ?? null);
        } elseif ($vote_type === 'down') {
            $stmt = $pdo->prepare("UPDATE solutions SET downvotes_count = downvotes_count + 1 WHERE id = ?");
            $stmt->execute([$solution_id]);
            logActivity($pdo, $user_id, 'downvoted_solution', $_SERVER['REMOTE_ADDR'] ?? null);
        }
        
        header("Location: ../complaint_detail.php?id=" . $complaint_id);
        exit;
    }
}
header('Location: ../index.php');
?>
