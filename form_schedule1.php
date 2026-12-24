<?php
require 'config.php';

// Nom du fichier exporté
$filename = "subjects_export_" . date("Y-m-d") . ".csv";

// Headers HTTP pour forcer le téléchargement
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

// Ouvrir la sortie en mode "écriture CSV"
$output = fopen('php://output', 'w');

// Récupérer les données
$stmt = $pdo->query("SELECT * FROM subjects");

// Écrire l'en-tête (noms des colonnes)
$columns = array_keys($stmt->fetch(PDO::FETCH_ASSOC));
fputcsv($output, $columns);

// Réexécuter la requête pour écrire toutes les lignes
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row);
}

fclose($output);
exit;






<a href="export.php" class="btn">📥 Exporter Subjects en CSV</a>




<?php
require 'config.php';

if (isset($_POST['import'])) {
    if ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($fileTmp, "r");

        // Lire l'en-tête
        $headers = fgetcsv($handle, 1000, ",");

        // Lire chaque ligne et insérer
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $stmt = $pdo->prepare("INSERT INTO subjects (name, code, specialite, coefficient) VALUES (?, ?, ?, ?)");
            $stmt->execute([$data[0], $data[1], $data[2], $data[3]]);
        }

        fclose($handle);
        echo "<p style='color:green'>✅ Import terminé avec succès !</p>";
    } else {
        echo "<p style='color:red'>❌ Erreur lors de l'upload du fichier.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Importer CSV</title>
</head>
<body>
  <h2>📤 Importer un CSV dans Subjects</h2>
  <form method="post" enctype="multipart/form-data">
      <input type="file" name="csv_file" accept=".csv" required>
      <button type="submit" name="import">Importer</button>
  </form>
  <p><a href="dashboard.php">⬅ Retour au Dashboard</a></p>
</body>
</html>

