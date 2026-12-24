<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require('/var/www/html/config.php');;
 // utile si tu ajoutes PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\IOFactory;

if (isset($_POST['import'])) {
    $table = $_POST['table'];
    $file = $_FILES['file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        die("❌ Erreur de téléchargement du fichier.");
    }

    $tmpName = $file['tmp_name'];
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);

    // Lecture du fichier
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

    echo "✅ Import terminé avec succès pour la table : $table";
}
?>
