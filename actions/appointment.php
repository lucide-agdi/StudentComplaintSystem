<?php
// actions/appointment.php
session_start();
require_once '../config/db.php';
require_once '../includes/helpers.php';

// Only admins and moderators can set appointments
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'moderator'])) {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_id = $_SESSION['user_id'];
    $complaint_id = $_POST['complaint_id'];
    $appointment_date = $_POST['appointment_date'];
    $meeting_type = $_POST['meeting_type'];
    
    if (!empty($appointment_date) && !empty($meeting_type)) {
        // Find the student who submitted the complaint
        $stmt = $pdo->prepare("SELECT user_id FROM complaints WHERE id = ?");
        $stmt->execute([$complaint_id]);
        $student_id = $stmt->fetchColumn();
        
        if ($student_id) {
            // Insert the appointment
            $stmt = $pdo->prepare("INSERT INTO appointments (complaint_id, user_id, admin_user_id, appointment_date, meeting_type, status) VALUES (?, ?, ?, ?, ?, 'confirmed')");
            $stmt->execute([$complaint_id, $student_id, $admin_id, $appointment_date, $meeting_type]);
            
            // Update complaint status to in_progress
            $stmt = $pdo->prepare("UPDATE complaints SET status = 'in_progress' WHERE id = ?");
            $stmt->execute([$complaint_id]);
            
            logActivity($pdo, $admin_id, 'set_appointment', $_SERVER['REMOTE_ADDR'] ?? null);
            
            // Notify the student
            createNotification($pdo, $student_id, 'appointment', $complaint_id, "Administration has scheduled an appointment; your complaint is now in progress.");
        }
    }
    
    header("Location: ../complaint_detail.php?id=" . $complaint_id);
    exit;
}
?>
