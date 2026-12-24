<?php
require 'config.php';
session_start();

 //if (!isset($_SESSION['user_id'])) {
    // header("HTTP/1.1 403 Forbidden");
     //die("Accès non autorisé");
 //}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["group_id"])) {
    $group_id = (int)$_POST["group_id"];

    try {
        // Vérifier si le groupe a des membres
        $check = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE group_id = ?");
        $check->execute([$group_id]);
        
        if ($check->fetchColumn() > 0) {
            header("Location: form_group.php?error=Impossible de supprimer: le groupe contient des membres");
            exit();
        }

        // Suppression
        $delete = $pdo->prepare("DELETE FROM groups WHERE group_id = ?");
        $delete->execute([$group_id]);
        
        header("Location: form_group.php?success=Groupe supprimé avec succès");
        exit();
    } catch (PDOException $e) {
        header("Location: form_group.php?error=" . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: form_group.php");
    exit();
}
?>
