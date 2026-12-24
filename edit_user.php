<?php
require 'config.php';
session_start();

// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
//     header("Location: login.php");
//     exit();
// }

$user_id = $_GET['id'] ?? null;

if (!$user_id) {
    header("Location: form_user.php?error=ID utilisateur manquant");
    exit();
}

try {
    // Récupérer les données de l'utilisateur
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        header("Location: form_user.php?error=Utilisateur non trouvé");
        exit();
    }

    // Récupérer le groupe de l'utilisateur
    $stmt_group = $pdo->prepare("SELECT group_id FROM group_members WHERE user_id = ?");
    $stmt_group->execute([$user_id]);
    $user_group = $stmt_group->fetch(PDO::FETCH_ASSOC);
    $current_group_id = $user_group['group_id'] ?? null;

    // Traitement du formulaire
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username']);
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        $current_year = $_POST['current_year'];
        $specialty = $_POST['specialty'];
        $new_group_id = !empty($_POST['group_id']) ? $_POST['group_id'] : null;

        // Validation
        $errors = [];
        if (strlen($username) < 3) $errors[] = "Nom d'utilisateur trop court";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide";
        if (!in_array($role, ['student', 'teacher', 'admin', 'user'])) $errors[] = "Rôle invalide";
        if (!in_array($current_year, ['1A', '2A', '3A', '4A', '5A', ''])) $errors[] = "Année invalide";
        if (!in_array($specialty, ['RT', 'ESE', ''])) $errors[] = "Spécialité invalide";

        if (empty($errors)) {
            // Mise à jour de l'utilisateur
            $sql = "UPDATE users SET 
                    username = ?,
                    full_name = ?,
                    email = ?,
                    role = ?,
                    current_year = ?,
                    specialty = ?
                    WHERE user_id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $username,
                $full_name,
                $email,
                $role,
                $current_year,
                $specialty,
                $user_id
            ]);

            // Gestion du groupe
            if ($current_group_id != $new_group_id) {
                // Supprimer l'ancienne association
                $pdo->prepare("DELETE FROM group_members WHERE user_id = ?")->execute([$user_id]);
                
                // Ajouter la nouvelle si sélectionnée
                if ($new_group_id) {
                    $pdo->prepare("INSERT INTO group_members (user_id, group_id) VALUES (?, ?)")
                        ->execute([$user_id, $new_group_id]);
                }
            }

            header("Location: form_user.php?success=Utilisateur mis à jour avec succès");
            exit();
        }
    }

} catch (PDOException $e) {
    header("Location: form_user.php?error=" . urlencode($e->getMessage()));
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Modifier l'utilisateur</title>
    <style>
        /* Reprendre le même style que form_user.php */
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: inline-block;
            width: 150px;
        }
        input, select {
            padding: 8px;
            width: 250px;
        }
    </style>
</head>
<body>
    <h1>Modifier l'utilisateur</h1>

    <?php if (!empty($errors)): ?>
        <div style="color: red;">
            <?php foreach ($errors as $error): ?>
                <p><?= htmlspecialchars($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label for="username">Nom d'utilisateur:</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
        </div>

        <div class="form-group">
            <label for="full_name">Nom complet:</label>
            <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>">
        </div>

        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>

        <div class="form-group">
            <label for="role">Rôle:</label>
            <select id="role" name="role" required>
                <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>Utilisateur</option>
                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                <option value="teacher" <?= $user['role'] === 'teacher' ? 'selected' : '' ?>>Enseignant</option>
                <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Étudiant</option>
            </select>
        </div>

        <div class="form-group">
            <label for="current_year">Année courante:</label>
            <select id="current_year" name="current_year">
                <option value="">-- Sélectionner --</option>
                <option value="1A" <?= $user['current_year'] === '1A' ? 'selected' : '' ?>>1ère Année</option>
                <option value="2A" <?= $user['current_year'] === '2A' ? 'selected' : '' ?>>2ème Année</option>
                <option value="3A" <?= $user['current_year'] === '3A' ? 'selected' : '' ?>>3ème Année</option>
                <option value="4A" <?= $user['current_year'] === '4A' ? 'selected' : '' ?>>4ème Année</option>
                <option value="5A" <?= $user['current_year'] === '5A' ? 'selected' : '' ?>>5ème Année</option>
            </select>
        </div>

        <div class="form-group">
            <label for="specialty">Spécialité:</label>
            <select id="specialty" name="specialty">
                <option value="">-- Sélectionner --</option>
                <option value="RT" <?= $user['specialty'] === 'RT' ? 'selected' : '' ?>>Réseaux et Télécoms (RT)</option>
                <option value="ESE" <?= $user['specialty'] === 'ESE' ? 'selected' : '' ?>>Énergie et Systèmes Électriques (ESE)</option>
            </select>
        </div>

        <div class="form-group">
            <label for="group_id">Groupe:</label>
            <select id="group_id" name="group_id">
                <option value="">-- Aucun groupe --</option>
                <?php
                $groups = $pdo->query("SELECT group_id, name FROM groups ORDER BY name");
                while ($group = $groups->fetch(PDO::FETCH_ASSOC)):
                ?>
                    <option value="<?= $group['group_id'] ?>" <?= $current_group_id == $group['group_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($group['name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <button type="submit">Enregistrer</button>
            <a href="form_user.php">Annuler</a>
        </div>
    </form>
</body>
</html>
