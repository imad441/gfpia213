<?php
require 'config.php';
session_start();

// Activer l'affichage des erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Vérification des permissions (décommentez si nécessaire)
// if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'teacher'])) {
//     header("HTTP/1.1 403 Forbidden");
//     die("Accès réservé aux administrateurs et enseignants");
// }

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validation des données
    $group_id = filter_input(INPUT_POST, 'group_id', FILTER_VALIDATE_INT);
    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

    if (!$group_id || !$user_id) {
        $_SESSION['error'] = "Identifiants invalides";
        header("Location: form_group_members.php");
        exit();
    }

    try {
        // Vérifier si l'association existe
        $check = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?");
        $check->execute([$group_id, $user_id]);

        if ($check->fetchColumn() == 0) {
            $_SESSION['error'] = "Cette association n'existe pas";
            header("Location: form_group_members.php");
            exit();
        }

        // Suppression
        $stmt = $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$group_id, $user_id]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['success'] = "Membre retiré du groupe avec succès";
        } else {
            $_SESSION['error'] = "Aucun membre n'a été retiré";
        }
        
        header("Location: form_group_members.php");
        exit();

    } catch (PDOException $e) {
        error_log("Erreur suppression membre: " . $e->getMessage());
        $_SESSION['error'] = "Erreur lors de la suppression: " . $e->getMessage();
        header("Location: form_group_members.php");
        exit();
    }
} else {
    // Redirection si accès direct
    $_SESSION['error'] = "Méthode non autorisée";
    header("Location: form_group_members.php");
    exit();
}
?>

