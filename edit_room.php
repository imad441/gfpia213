<?php
require 'config.php';
session_start();

// 🔐 Vérification de l'authentification (activez si nécessaire)
// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
//     header("HTTP/1.1 403 Forbidden");
//     die("Accès réservé aux administrateurs");
// }

// Vérifier si l'ID est présent dans l'URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: form_room.php?error=ID de salle invalide");
    exit();
}

$room_id = $_GET['id'];

// Récupérer les informations de la salle
try {
    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE room_id = ?");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$room) {
        header("Location: form_room.php?error=Salle non trouvée");
        exit();
    }
} catch (PDOException $e) {
    header("Location: form_room.php?error=" . urlencode($e->getMessage()));
    exit();
}

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $capacity = $_POST['capacity'];
    $room_type = $_POST['room_type'];
    $specialty = $_POST['specialty'] ?? null;

    try {
        $stmt = $pdo->prepare("UPDATE rooms SET name = ?, capacity = ?, room_type = ?, specialty = ? WHERE room_id = ?");
        $stmt->execute([$name, $capacity, $room_type, $specialty, $room_id]);

        header("Location: form_room.php?success=Salle mise à jour avec succès");
        exit();
    } catch (PDOException $e) {
        $error = "Erreur lors de la mise à jour : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier une Salle</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('your-background.jpg') no-repeat center center fixed;
            background-size: cover;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .container {
            background: rgba(255, 255, 255, 0.95);
            max-width: 900px;
            margin: 40px auto;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        h1 {
            text-align: center;
            color: #2c3e50;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: inline-block;
            width: 150px;
            font-weight: bold;
        }
        input[type="text"], input[type="number"], select {
            width: 60%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        button {
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            background-color: #2980b9;
            color: white;
            cursor: pointer;
            margin-right: 10px;
        }
        button:hover {
            background-color: #3498db;
        }
        .error {
            color: red;
            background-color: #ffebee;
            padding: 10px;
            border-left: 5px solid red;
            margin-bottom: 20px;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #2980b9;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Modifier la Salle</h1>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="name">Nom de la salle :</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($room['name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="capacity">Capacité :</label>
                <input type="number" id="capacity" name="capacity" min="1" value="<?php echo htmlspecialchars($room['capacity']); ?>" required>
            </div>
            <div class="form-group">
                <label for="room_type">Type de salle :</label>
                <select id="room_type" name="room_type" required>
                    <option value="Cours" <?php echo ($room['room_type'] === 'Cours') ? 'selected' : ''; ?>>Cours</option>
                    <option value="TD" <?php echo ($room['room_type'] === 'TD') ? 'selected' : ''; ?>>TD</option>
                    <option value="TP" <?php echo ($room['room_type'] === 'TP') ? 'selected' : ''; ?>>TP</option>
                </select>
            </div>
            <div class="form-group">
                <label for="specialty">Spécialité :</label>
                <input type="text" id="specialty" name="specialty" value="<?php echo htmlspecialchars($room['specialty'] ?? ''); ?>">
            </div>
            <div class="form-group" style="text-align:center;">
                <button type="submit">Mettre à jour</button>
                <a href="form_room.php" class="back-link">Retour à la liste</a>
            </div>
        </form>
    </div>
</body>
</html>
