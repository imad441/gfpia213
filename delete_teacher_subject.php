<?php
require 'config.php';
session_start();

if (isset($_GET['teacher_id']) && isset($_GET['subject_id'])) {
    $teacher_id = $_GET['teacher_id'];
    $subject_id = $_GET['subject_id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ? AND subject_id = ?");
        $stmt->execute([$teacher_id, $subject_id]);
        header("Location: view_teacher_subjects.php?msg=deleted");
        exit;
    } catch (PDOException $e) {
        die("❌ Erreur DB : " . $e->getMessage());
    }
} else {
    header("Location: view_teacher_subjects.php");
    exit;
}

