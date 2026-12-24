<?php
// manage_scheduler.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Emplois du Temps</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f4f6f9; }
        header { background: #007BFF; color: white; padding: 15px; text-align: center; }
        nav { background: #333; display: flex; justify-content: center; }
        nav a {
            color: white; padding: 14px 20px; display: block; text-decoration: none;
        }
        nav a:hover { background: #575757; }
        iframe {
            width: 100%;
            height: calc(100vh - 100px);
            border: none;
        }
    </style>
</head>
<body>

<header>
    <h1>📅 Gestion des Emplois du Temps</h1>
    <p>Tableau de bord pour gérer et visualiser les assignations</p>
</header>

<nav>
    <a href="form_assign_teacher_room.php" target="contentFrame">➕ Nouvelle Assignation</a>
    <a href="view_teacher_room_assignments.php" target="contentFrame">👨‍🏫 Vue par Enseignant</a>
    <a href="view_room_assignments.php" target="contentFrame">🏫 Vue par Salle</a>
</nav>

<iframe name="contentFrame" src="form_assign_teacher_room.php"></iframe>

</body>
</html>
