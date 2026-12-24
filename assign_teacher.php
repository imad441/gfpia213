<?php
require 'config.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $teacher_id = $_POST['teacher_id'];
    $subject_id = $_POST['subject_id'];
    $cours = $_POST['cours'] ?? 0;
    $td = $_POST['td'] ?? 0;
    $tp = $_POST['tp'] ?? 0;

    // Vérifier si déjà existant
    $stmt = $pdo->prepare("SELECT 1 FROM teacher_subjects WHERE teacher_id = ? AND subject_id = ?");
    $stmt->execute([$teacher_id, $subject_id]);

    if ($stmt->fetch()) {
        echo "⚠️ Cet enseignant est déjà assigné à cette matière.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id, cours, td, tp) 
                               VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$teacher_id, $subject_id, $cours, $td, $tp])) {
            echo "✅ L'enseignant a bien été assigné à la matière.";
        } else {
            echo "❌ Erreur lors de l'assignation.";
        }
    }
}
?>
