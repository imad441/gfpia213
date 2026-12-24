<?php
// delete_schedule.php
require 'config.php';
session_start();

// Check if user is authorized (optional but recommended)
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Validate request method and parameters
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['schedule_id'])) {
    $_SESSION['error'] = 'Invalid request.';
    header('Location: form_schedule.php');
    exit;
}

$schedule_id = (int)$_POST['schedule_id'];

if ($schedule_id <= 0) {
    $_SESSION['error'] = 'Invalid schedule ID.';
    header('Location: form_schedule.php');
    exit;
}

try {
    // Prepare DELETE statement to prevent SQL injection :cite[7]
    $stmt = $pdo->prepare("DELETE FROM schedules WHERE schedule_id = ?");
    $stmt->execute([$schedule_id]);
    
    // Check if a row was actually deleted
    if ($stmt->rowCount() > 0) {
        $_SESSION['success'] = 'Schedule deleted successfully.';
    } else {
        $_SESSION['error'] = 'Schedule not found or already deleted.';
    }
    
} catch (PDOException $e) {
    error_log("Delete schedule error: " . $e->getMessage());
    $_SESSION['error'] = 'Database error: Could not delete schedule.';
}

// Redirect back to the schedule form
header('Location: form_schedule.php');
exit;
?>
