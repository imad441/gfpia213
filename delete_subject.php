<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['subject_id'])) {
    $subject_id = $_POST['subject_id'];

    try {
        $sql = "DELETE FROM subjects WHERE subject_id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $subject_id]);

        header("Location: form_subject.php?success=Matière supprimée avec succès");
        exit();
    } catch (PDOException $e) {
        header("Location: form_subject.php?error=Erreur lors de la suppression : " . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: form_subject.php?error=Requête invalide");
    exit();
}
