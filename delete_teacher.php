<?php
require 'config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if (isset($_GET['id'])) {
    $teacher_id = (int)$_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM teachers WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
        
        header("Location: list_teachers.php?success=Enseignant+supprimé+avec+succès");
        exit();
    } catch (PDOException $e) {
        header("Location: list_teachers.php?error=" . urlencode("Erreur lors de la suppression: " . $e->getMessage()));
        exit();
    }
} else {
    header("Location: list_teachers.php?error=ID+non+spécifié");
    exit();
}
