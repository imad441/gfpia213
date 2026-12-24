<?php
require 'config.php';

try {
    $sql = "
        DROP TABLE IF EXISTS group_members CASCADE;
        DROP TABLE IF EXISTS schedules CASCADE;
        DROP TABLE IF EXISTS groups CASCADE;
        DROP TABLE IF EXISTS rooms CASCADE;
        DROP TABLE IF EXISTS subjects CASCADE;
        DROP TABLE IF EXISTS users CASCADE;
    ";
    $pdo->exec($sql);
    echo "Toutes les tables ont été supprimées avec succès.";
} catch (PDOException $e) {
    echo "Erreur : " . $e->getMessage();
}
?>