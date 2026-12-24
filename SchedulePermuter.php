<?php
// check_tables_detailed.php
$host = 'localhost';
$dbname = 'edu_scheduler_db';
$username = 'db_user';
$password = trim(file_get_contents('/etc/edu-scheduler.pass')); // Remplacez par le mot de passe qui a fonctionné

try {
    $pdo = new PDO("pgsql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Connexion à la base de données réussie!<br><br>";
    
    // Vérifier les tables existantes
    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' ORDER BY table_name");
    $tables = $stmt->fetchAll();
    
    if (empty($tables)) {
        echo "❌ Aucune table trouvée dans la base de données.<br>";
        echo "Les tables nécessaires doivent être créées.<br>";
    } else {
        echo "📋 Tables existantes (" . count($tables) . "):<br>";
        
        foreach ($tables as $table) {
            $tableName = $table['table_name'];
            echo "<br><h3>🔍 Table: <strong>$tableName</strong></h3>";
            
            // 1. Afficher la structure des colonnes
            echo "<h4>Structure:</h4>";
            $columnsStmt = $pdo->prepare("
                SELECT 
                    column_name,
                    data_type,
                    is_nullable,
                    column_default
                FROM information_schema.columns 
                WHERE table_schema = 'public' AND table_name = ?
                ORDER BY ordinal_position
            ");
            $columnsStmt->execute([$tableName]);
            $columns = $columnsStmt->fetchAll();
            
            echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
            echo "<tr><th>Colonne</th><th>Type</th><th>Nullable</th><th>Valeur par défaut</th></tr>";
            foreach ($columns as $column) {
                echo "<tr>";
                echo "<td><strong>" . $column['column_name'] . "</strong></td>";
                echo "<td>" . $column['data_type'] . "</td>";
                echo "<td>" . $column['is_nullable'] . "</td>";
                echo "<td>" . ($column['column_default'] ?: 'NULL') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // 2. Afficher le nombre d'enregistrements
            $countStmt = $pdo->query("SELECT COUNT(*) as count FROM $tableName");
            $count = $countStmt->fetch(PDO::FETCH_ASSOC);
            echo "<p>Nombre d'enregistrements: <strong>" . $count['count'] . "</strong></p>";
            
            // 3. Afficher les données (limité à 10 enregistrements pour éviter les surcharges)
            if ($count['count'] > 0) {
                echo "<h4>Donnees (premiers " . min(10, $count['count']) . " enregistrements):</h4>";
                $dataStmt = $pdo->query("SELECT * FROM $tableName LIMIT 10");
                $data = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($data)) {
                    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
                    echo "<tr>";
                    // En-têtes
                    foreach (array_keys($data[0]) as $columnName) {
                        echo "<th><strong>$columnName</strong></th>";
                    }
                    echo "</tr>";
                    
                    // Données
                    foreach ($data as $row) {
                        echo "<tr>";
                        foreach ($row as $value) {
                            echo "<td>" . ($value === null ? 'NULL' : htmlspecialchars($value)) . "</td>";
                        }
                        echo "</tr>";
                    }
                    echo "</table>";
                    
                }
            } else {
                echo "<p style='color: orange;'>Aucune donnée dans cette table</p>";
            }
            
            echo "<hr>";
        }
    }
    
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "<br>";
}
?>
