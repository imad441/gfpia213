<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = $_POST['name'] ?? '';
    $code = $_POST['code'] ?? '';
    $specialite = $_POST['specialite'] ?? null;
    $annee = $_POST['annee'] ?? null;
    $coefficient = $_POST['coefficient'] ?? null;
    $charge_horaire_s1 = $_POST['charge_horaire_s1'] ?? null;
    $charge_horaire_s2 = $_POST['charge_horaire_s2'] ?? null;

    if (!empty($name) && !empty($code)) {
        try {
            $sql = "INSERT INTO subjects (name, code, specialite, annee, coefficient, charge_horaire_s1, charge_horaire_s2) 
                    VALUES (:name, :code, :specialite, :annee, :coefficient, :s1, :s2)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':code' => $code,
                ':specialite' => $specialite,
                ':annee' => $annee,
                ':coefficient' => $coefficient,
                ':s1' => $charge_horaire_s1,
                ':s2' => $charge_horaire_s2
            ]);

            header("Location: form_subject.php?success=Matière ajoutée avec succès");
            exit();
        } catch (PDOException $e) {
            header("Location: form_subject.php?error=Erreur lors de l'ajout : " . urlencode($e->getMessage()));
            exit();
        }
    } else {
        header("Location: form_subject.php?error=Nom et Code sont obligatoires");
        exit();
    }
} else {
    header("Location: form_subject.php?error=Requête invalide");
    exit();
}
