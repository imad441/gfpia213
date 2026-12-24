<?php
require 'config.php';
session_start();

// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
//     header("HTTP/1.1 403 Forbidden");
//     die("Accès réservé aux administrateurs");
// }

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération des données du formulaire
    $username = trim($_POST["username"]);
    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $role = $_POST["role"];
    $password = $_POST["password"];
    $current_year = $_POST["current_year"];
    $specialty = $_POST["specialty"];
    $group_id = !empty($_POST["group_id"]) ? $_POST["group_id"] : null;
    
    // La filière est fixée à "Electrique"
    $field = "Electrique";

    // Validation
    $errors = [];
    if (strlen($username) < 3) $errors[] = "Le nom d'utilisateur doit avoir au moins 3 caractères";
    if (strlen($password) < 8) $errors[] = "Le mot de passe doit avoir au moins 8 caractères";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide";
    if (!in_array($role, ['student', 'teacher', 'admin', 'user'])) $errors[] = "Rôle invalide";
    if (!in_array($current_year, ['1A', '2A', '3A', '4A', '5A', ''])) $errors[] = "Année invalide";
    if (!in_array($specialty, ['RT', 'ESE', ''])) $errors[] = "Spécialité invalide";

    if (!empty($errors)) {
        header("Location: form_user.php?error=" . urlencode(implode(" | ", $errors)));
        exit();
    }

    try {
        // Vérifier si l'email ou le username existe déjà
        $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? OR username = ?");
        $check->execute([$email, $username]);

        if ($check->fetchColumn() > 0) {
            header("Location: form_user.php?error=Un utilisateur avec cet email ou nom d'utilisateur existe déjà");
            exit();
        }

        // Hachage du mot de passe
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insertion dans la table users
        $sql = "INSERT INTO users (username, full_name, email, role, password, current_year, field, specialty)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $username, 
            $full_name, 
            $email, 
            $role, 
            $hashed_password,
            $current_year,
            $field,
            $specialty
        ]);

        $user_id = $pdo->lastInsertId();

        // Insertion dans group_members si un groupe est sélectionné
        if ($group_id) {
            $sql_group = "INSERT INTO group_members (user_id, group_id) VALUES (?, ?)";
            $stmt_group = $pdo->prepare($sql_group);
            $stmt_group->execute([$user_id, $group_id]);
        }

        header("Location: form_user.php?success=Utilisateur créé avec succès");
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
