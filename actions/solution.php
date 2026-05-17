<?php
// actions/solution.php
session_start();
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $complaint_id = $_POST['complaint_id'];
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    
    if (!empty($title) && !empty($content)) {
        $stmt = $pdo->prepare("INSERT INTO solutions (complaint_id, posted_by, title, content) VALUES (?, ?, ?, ?)");
        $stmt->execute([$complaint_id, $user_id, $title, $content]);
        
        // Update complaint status to resolved
        $stmt = $pdo->prepare("UPDATE complaints SET status = 'resolved' WHERE id = ?");
        $stmt->execute([$complaint_id]);
        
        logActivity($pdo, $user_id, 'posted_solution', $_SERVER['REMOTE_ADDR'] ?? null);
        
        // Notify owner
        $stmt = $pdo->prepare("SELECT user_id FROM complaints WHERE id = ?");
        $stmt->execute([$complaint_id]);
        $owner = $stmt->fetchColumn();
        if ($owner && $owner != $user_id) {
            createNotification($pdo, $owner, 'solution', $complaint_id, $_SESSION['full_name'] . " resolved your complaint with a solution.");
        }
    }
    
    header("Location: ../complaint_detail.php?id=" . $complaint_id);
    exit;
}
?>
