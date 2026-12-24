<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require('/var/www/html/config.php');;
 // utile si tu ajoutes PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\IOFactory;

if (!isset($_GET['table'])) {
    die("❌ Aucune table spécifiée !");
}

$table = $_GET['table'];
$filename = "{$table}_export_" . date("Y-m-d") . ".csv";

// Vérifier si la table existe
$check = $pdo->query("SELECT to_regclass('public.$table')")->fetchColumn();
if (!$check) die("❌ Table introuvable : $table");

// Récupérer les données
$stmt = $pdo->query("SELECT * FROM $table");

// En-têtes HTTP pour CSV
header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"$filename\"");

$output = fopen('php://output', 'w');

// En-tête (colonnes)
$columns = array_keys($stmt->fetch(PDO::FETCH_ASSOC));
fputcsv($output, $columns);

// Réexécuter pour écrire les lignes
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row);
}

fclose($output);
exit;
?>
