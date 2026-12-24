<?php
require 'config.php';
session_start();

//if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
 //   header("HTTP/1.1 403 Forbidden");
   // die("Accès réservé aux administrateurs");
//}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"]);
    $capacity = (int)$_POST["capacity"];

    // Validation
    if (empty($name)) {
        header("Location: form_room.php?error=Le nom de la salle est requis");
        exit();
    }
    if ($capacity <= 0) {
        header("Location: form_room.php?error=La capacité doit être supérieure à 0");
        exit();
    }

    try {
        $sql = "INSERT INTO rooms (name, capacity) VALUES (?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $capacity]);
        
        header("Location: form_room.php?success=Salle ajoutée avec succès");
        exit();
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            header("Location: form_room.php?error=Une salle avec ce nom existe déjà");
        } else {
            header("Location: form_room.php?error=" . urlencode($e->getMessage()));
        }
        exit();
    }
} else {
    header("Location: form_room.php");
    exit();
}
?>
