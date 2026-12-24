<?php
require 'config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = $_POST['teacher_id'] ?? null;
    $subject_id = $_POST['subject_id'] ?? null;
    $cours = $_POST['cours'] ?? 0;
    $td = $_POST['td'] ?? 0;
    $tp = $_POST['tp'] ?? 0;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO teacher_subject_assignments 
                (teacher_id, subject_id, cours, td, tp) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$teacher_id, $subject_id, $cours, $td, $tp]);

        $_SESSION['success'] = "✅ Assignation réussie.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "❌ Erreur : " . $e->getMessage();
    }

    header("Location: form_assign_teacher.php");
    exit();
}
?>
