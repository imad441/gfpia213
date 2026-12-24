<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require('/var/www/html/config.php');
use PhpOffice\PhpSpreadsheet\IOFactory;

if (isset($_POST['import'])) {
    $table = $_POST['table'];
    $file = $_FILES['file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        die("❌ Erreur de téléchargement du fichier.");
    }

    $tmpName = $file['tmp_name'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    try {
        if ($extension === 'csv') {
            $handle = fopen($tmpName, "r");
            $headers = fgetcsv($handle, 1000, ",");

            $placeholders = implode(',', array_fill(0, count($headers), '?'));
            $columns = implode(',', $headers);
            $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
            $stmt = $pdo->prepare($sql);

            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                $stmt->execute($data);
            }
            fclose($handle);
        } elseif ($extension === 'xlsx') {
            $spreadsheet = IOFactory::load($tmpName);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
            $headers = array_shift($rows);

            $placeholders = implode(',', array_fill(0, count($headers), '?'));
            $columns = implode(',', $headers);
            $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
            $stmt = $pdo->prepare($sql);

            foreach ($rows as $row) {
                $stmt->execute($row);
            }
        } else {
            die("❌ Format non pris en charge : $extension (accepte .csv, .xlsx)");
        }

        echo "<p style='color:green'>✅ Import terminé avec succès pour la table : <b>$table</b></p>";
    } catch (Exception $e) {
        echo "<p style='color:red'>❌ Erreur lors de l’import : " . $e->getMessage() . "</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>📤 Importer des données</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
        }
        form {
            border: 1px solid #ddd;
            padding: 20px;
            width: 400px;
            border-radius: 10px;
        }
        button {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>

    <h2>📥 Importer un fichier CSV/XLSX dans la base de données</h2>

    <form method="POST" enctype="multipart/form-data">
        <label>Nom de la table :</label><br>
        <input type="text" name="table" placeholder="ex: subjects" required><br><br>

        <label>Fichier à importer (.csv ou .xlsx) :</label><br>
        <input type="file" name="file" accept=".csv,.xlsx" required><br><br>

        <button type="submit" name="import">Importer</button>
    </form>

    <p><a href="dashboard.php">⬅ Retour au Dashboard</a></p>
</body>
</html>
