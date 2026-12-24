<?php
require 'config.php';
session_start();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation des données
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $role = 'student'; // Par défaut

    // Validation
    if (empty($full_name)) {
        $errors[] = "Le nom complet est requis";
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Une adresse email valide est requise";
    }

    if (empty($username) || strlen($username) < 4) {
        $errors[] = "Un nom d'utilisateur d'au moins 4 caractères est requis";
    }

    if (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères";
    }

    if ($password !== $password_confirm) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }

    // Vérifier si l'email ou le username existe déjà
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username]);
            
            if ($stmt->fetchColumn() > 0) {
                $errors[] = "L'email ou le nom d'utilisateur existe déjà";
            }
        } catch (PDOException $e) {
            $errors[] = "Erreur de base de données: " . $e->getMessage();
        }
    }

    // Si pas d'erreurs, créer le compte
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, username, password, role) 
                                  VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$full_name, $email, $username, $hashed_password, $role]);
            
            $success = true;
            
            // Connecter automatiquement l'utilisateur
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $username;
            $_SESSION['user_role'] = $role;
            
            // Redirection après 3 secondes
            header("Refresh: 3; url=dashboard.php");
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de la création du compte: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Système de Gestion Éducative</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        .register-container {
            max-width: 600px;
            margin: 5rem auto;
            padding: 2.5rem;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            background: white;
        }
        .form-icon {
            color: var(--primary-color);
            font-size: 1.5rem;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-container">
            <h2 class="text-center mb-4">
                <i class="fas fa-user-plus form-icon"></i>Créer un compte
            </h2>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <p>Inscription réussie ! Vous allez être redirigé vers votre tableau de bord.</p>
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="register.php">
                    <div class="mb-3">
                        <label for="full_name" class="form-label">
                            <i class="fas fa-user form-icon"></i>Nom complet
                        </label>
                        <input type="text" class="form-control" id="full_name" name="full_name" 
                               value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope form-icon"></i>Email
                        </label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">
                            <i class="fas fa-at form-icon"></i>Nom d'utilisateur
                        </label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock form-icon"></i>Mot de passe (8 caractères minimum)
                        </label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="progress mt-2" style="height: 5px;">
                            <div id="password-strength-bar" class="progress-bar" role="progressbar"></div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password_confirm" class="form-label">
                            <i class="fas fa-check-circle form-icon"></i>Confirmer le mot de passe
                        </label>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus me-2"></i>S'inscrire
                        </button>
                    </div>
                </form>
                
                <div class="text-center mt-4">
                    <p>Déjà un compte ? <a href="index.php">Connectez-vous ici</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/zxcvbn/4.4.2/zxcvbn.js"></script>
    <script>
        // Vérification de la force du mot de passe
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strength = zxcvbn(password);
            const bar = document.getElementById('password-strength-bar');
            
            // Mettre à jour la barre de progression
            const width = (strength.score + 1) * 25;
            bar.style.width = width + '%';
            
            // Changer la couleur selon la force
            switch(strength.score) {
                case 0:
                case 1:
                    bar.className = 'progress-bar bg-danger';
                    break;
                case 2:
                    bar.className = 'progress-bar bg-warning';
                    break;
                case 3:
                    bar.className = 'progress-bar bg-info';
                    break;
                case 4:
                    bar.className = 'progress-bar bg-success';
                    break;
            }
        });
    </script>
</body>
</html>
