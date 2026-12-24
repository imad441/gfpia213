<?php
require 'config.php';
session_start();

// Vérification des permissions (décommenter si nécessaire)
// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
//     header("HTTP/1.1 403 Forbidden");
//     die("Accès réservé aux administrateurs");
// }

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération des données
    $name = trim($_POST["name"]);
    $year = $_POST["year"];
    $specialty = $_POST["specialty"];
    $details = trim($_POST["details"] ?? null);

    // Validation
    $errors = [];
    
    if (strlen($name) < 2) {
        $errors[] = "Le nom du groupe doit contenir au moins 2 caractères";
    }
    
    if (!in_array($year, ['1A', '2A', '3A', '4A', '5A'])) {
        $errors[] = "Année invalide";
    }
    
    if (!in_array($specialty, ['RT', 'IB', 'INS', 'ESE'])) {
        $errors[] = "Spécialité invalide";
    }

    if (!empty($errors)) {
        header("Location: form_group.php?error=" . urlencode(implode(" | ", $errors)));
        exit();
    }

    try {
        // Vérification de l'unicité
        $check = $pdo->prepare("SELECT COUNT(*) FROM groups WHERE name = ? AND year = ? AND specialty = ?");
        $check->execute([$name, $year, $specialty]);

        if ($check->fetchColumn() > 0) {
            header("Location: form_group.php?error=Un groupe avec ce nom existe déjà pour cette année et spécialité");
            exit();
        }

        // Insertion
        $sql = "INSERT INTO groups (name, year, specialty, details) 
                VALUES (?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $year, $specialty, $details]);

        header("Location: form_group.php?success=Groupe créé avec succès");
        exit();

    } catch (PDOException $e) {
        header("Location: form_group.php?error=" . urlencode("Erreur: " . $e->getMessage()));
        exit();
    }
} else {
    header("Location: form_group.php");
    exit();
}
?>
