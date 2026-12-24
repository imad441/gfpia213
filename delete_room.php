<?php
require 'config.php';
session_start();

 //if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    // header("HTTP/1.1 403 Forbidden");
     //die("Accès réservé aux administrateurs");
 //}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["room_id"])) {
    $room_id = (int)$_POST["room_id"];

    try {
        // Vérifier si la salle est utilisée dans des emplois du temps
        $check = $pdo->prepare("SELECT COUNT(*) FROM schedules WHERE room_id = ?");
        $check->execute([$room_id]);
        
        if ($check->fetchColumn() > 0) {
            header("Location: form_room.php?error=Impossible de supprimer: la salle est utilisée dans des emplois du temps");
            exit();
        }

        // Suppression
        $delete = $pdo->prepare("DELETE FROM rooms WHERE room_id = ?");
        $delete->execute([$room_id]);
        
        header("Location: form_room.php?success=Salle supprimée avec succès");
        exit();
    } catch (PDOException $e) {
        header("Location: form_room.php?error=" . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: form_room.php");
    exit();
}
?>
