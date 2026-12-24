<?php
require 'config.php';
session_start();

 //if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    // header("HTTP/1.1 403 Forbidden");
     //die("Accès réservé aux administrateurs");
 //}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["user_id"])) {
    $user_id = (int)$_POST["user_id"];

    // Empêcher l'auto-suppression
    if ($user_id == $_SESSION['user_id']) {
        header("Location: form_user.php?error=Vous ne pouvez pas supprimer votre propre compte");
        exit();
    }

    try {
        // Vérifier si l'utilisateur a des dépendances
        $check_members = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE user_id = ?");
        $check_members->execute([$user_id]);
        
        if ($check_members->fetchColumn() > 0) {
            header("Location: form_user.php?error=Impossible de supprimer: l'utilisateur appartient à des groupes");
            exit();
        }

        // Suppression
        $delete = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $delete->execute([$user_id]);
        
        header("Location: form_user.php?success=Utilisateur supprimé avec succès");
        exit();
    } catch (PDOException $e) {
        header("Location: form_user.php?error=" . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: form_user.php");
    exit();
}
?>
