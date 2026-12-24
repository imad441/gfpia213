<?php
require 'config.php';
session_start();

// Check if user is logged in
//if (!isset($_SESSION['username'])) {
  //  header("Location: login.php");
   // exit();
//}

// Fetch groups from database
$groups = [];
try {
    $stmt = $pdo->query("SELECT * FROM groups ORDER BY year, specialty, name");
    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Erreur lors de la récupération des groupes: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Groupes</title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            color: #fff;
            background: #000;
            padding: 40px;
        }

        #bg-video {
            position: fixed;
            top: 0;
            left: 0;
            min-width: 100vw;
            min-height: 100vh;
            object-fit: cover;
            z-index: -1;
            filter: brightness(0.4);
        }

        nav {
            background-color: rgba(0, 0, 0, 0.8);
            padding: 15px 30px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        nav a {
            color: #ffffff;
            text-decoration: none;
            margin: 0 15px;
            font-weight: bold;
            transition: color 0.3s ease;
        }

        nav a:hover {
            color: #ffd700;
        }

        .container {
            background-color: rgba(255, 255, 255, 0.05);
            padding: 30px;
            border-radius: 10px;
            max-width: 1000px;
            margin: auto;
            backdrop-filter: blur(8px);
        }

        h1 {
            text-align: center;
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        th {
            background-color: rgba(255, 215, 0, 0.2);
            font-weight: bold;
        }

        tr:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn-edit {
            background-color: #3498db;
            color: white;
        }

        .btn-edit:hover {
            background-color: #2980b9;
        }

        .btn-delete {
            background-color: #e74c3c;
            color: white;
        }

        .btn-delete:hover {
            background-color: #c0392b;
        }

        .error {
            background-color: #ff4444;
            color: #fff;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .success {
            background-color: #4CAF50;
            color: #fff;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>

<video autoplay muted loop id="bg-video">
    <source src="assets/videos/bg-loop.mp4" type="video/mp4">
    Votre navigateur ne supporte pas la vidéo HTML5.
</video>

<nav>
    <a href="dashboard.php">Accueil</a>
    <a href="form_group.php">Ajouter Groupe</a>
    <a href="logout.php">Déconnexion</a>
    <a href="form_group_members.php">membre de chaque groupe</a>
</nav>

<div class="container">
    <h1>Liste des Groupes</h1>

    <?php if (isset($_GET['success'])): ?>
        <div class="success"><?php echo htmlspecialchars(urldecode($_GET['success'])); ?></div>
    <?php endif; ?>

    <?php if (isset($errorMessage)): ?>
        <div class="error"><?php echo htmlspecialchars($errorMessage); ?></div>
    <?php endif; ?>

    <?php if (count($groups) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Année</th>
                    <th>Spécialité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($groups as $group): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($group['name']); ?></td>
                        <td><?php echo htmlspecialchars($group['year']); ?></td>
                        <td><?php echo htmlspecialchars($group['specialty']); ?></td>
                        <td class="actions">
                            <a href="edit_group.php?id=<?php echo $group['id']; ?>" class="btn btn-edit">Modifier</a>
                            <a href="delete_group.php?id=<?php echo $group['id']; ?>" class="btn btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce groupe?');">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Aucun groupe trouvé.</p>
    <?php endif; ?>
</div>
</body>
</html>
