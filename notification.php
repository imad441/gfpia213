<?php
require 'config.php';
session_start();
// Si c'est une requête GET, rediriger vers la page d'accueil
$host = "localhost";
$dbname = "edu_scheduler_db";
$user = "db_user";
$password = trim(file_get_contents('/etc/edu-scheduler.pass')); // Remplace par ton mot de passe PostgreSQL

// Le reste pour gérer les requêtes POST
header('Content-Type: application/json');

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
try {
    $pdo = new PDO("pgsql:host=$host;dbname=$dbname", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die("Erreur connexion PostgreSQL : " . $e->getMessage());
}

// Simule un utilisateur connecté (normalement ça vient d'une session ou login)
$user_email = "nouvel.utilisateur@example.com";
$user_name = "Nouveau Membre";

// Vérifie si l’utilisateur existe
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
$stmt->execute(['email' => $user_email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    // Insère un nouvel utilisateur
    $insert = $pdo->prepare("INSERT INTO users (name, email, visited_notifications) VALUES (:name, :email, FALSE)");
    $insert->execute([
        'name' => $user_name,
        'email' => $user_email
    ]);

    $user = [
        'name' => $user_name,
        'email' => $user_email,
        'visited_notifications' => false
$    ];
}

// Si l’utilisateur n’a jamais visité la page notifications
if (!$user['visited_notifications']) {
    // Envoi de mail
    $subject = "Bienvenue dans vos notifications";
    $message = "
    Bonjour {$user['name']},

    Vous venez d’accéder pour la première fois à la page des notifications.
    Vous recevrez désormais des alertes par e-mail quand il y aura une nouveauté.

    Cordialement,
    L’équipe Support
    ";
    $headers = "From: support@tonsite.com\r\n" .
               "Reply-To: support@tonsite.com\r\n" .
               "X-Mailer: PHP/" . phpversion();

    if (mail($user['email'], $subject, $message, $headers)) {
        echo "✅ Mail envoyé à {$user['email']}<br>";
    } else {
        echo "❌ Erreur lors de l’envoi du mail.<br>";
    }

    // Mise à jour pour marquer comme "déjà visité"
    $update = $pdo->prepare("UPDATE users SET visited_notifications = TRUE WHERE email = :email");
    $update->execute(['email' => $user['email']]);
} else {
    echo "Bienvenue de retour dans vos notifications, {$user['name']} !";
}
?>

