<?php
try {
    $conn = new PDO("pgsql:host=localhost;dbname=edu_scheduler_db", "db_user", "imdcreed");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Connexion réussie";
} catch (PDOException $e) {
    echo "Erreur de connexion : " . $e->getMessage();
}
?>
