<?php
// Affichage des erreurs pour debug (à enlever en prod)
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'config.php';
//session_start();

// Récupération des matières pour les graphiques
$statsData = [];
try {
    $statsSql = "SELECT specialite, COUNT(*) as count FROM subjects GROUP BY specialite";
    $statsStmt = $pdo->query($statsSql);
    $statsData = $statsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $statsData = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduMatière | Gestion Avancée</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f7f7f7; }
        header { background: #2c3e50; color: #fff; padding: 15px; }
        header .logo { font-size: 20px; font-weight: bold; }
        .container { padding: 20px; }
        .dashboard { display: flex; gap: 20px; margin-bottom: 20px; }
        .stat-card { flex: 1; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); text-align: center; }
        .stat-card .number { font-size: 24px; font-weight: bold; margin-top: 10px; }
        .grid-container { display: grid; grid-template-columns: 1fr 2fr; gap: 20px; }
        .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table th, table td { border: 1px solid #ddd; padding: 8px; text-align: center; }
        table th { background: #f0f0f0; }
        button { background: #3498db; color: #fff; border: none; padding: 8px 12px; border-radius: 5px; cursor: pointer; }
        button:hover { background: #2980b9; }
        .action-btn.delete-btn { background: #e74c3c; }
        .action-btn.delete-btn:hover { background: #c0392b; }
        .chart-container { margin-top: 30px; background: #fff; padding: 20px; border-radius: 10px; }
        footer { text-align: center; padding: 15px; background: #2c3e50; color: #fff; margin-top: 30px; }
    </style>
</head>
<body>
<header>
    <div class="logo"><i class="fas fa-graduation-cap"></i> EduMatière</div>
</header>

<div class="container">
    <h1>Gestion Avancée des Matières</h1>

    <div class="dashboard">
        <div class="stat-card">
            <i class="fas fa-book"></i>
            <h3>Total des Matières</h3>
            <?php
            try {
                $countSql = "SELECT COUNT(*) as total FROM subjects";
                $countStmt = $pdo->query($countSql);
                $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
                echo '<div class="number">'.$total.'</div>';
            } catch (PDOException $e) {
                echo '<div class="number">0</div>';
            }
            ?>
        </div>
        <div class="stat-card">
            <i class="fas fa-star"></i>
            <h3>Spécialités Uniques</h3>
            <?php
            try {
                $specialitesSql = "SELECT COUNT(DISTINCT specialite) as specialites FROM subjects";
                $specialitesStmt = $pdo->query($specialitesSql);
                $specialites = $specialitesStmt->fetch(PDO::FETCH_ASSOC)['specialites'];
                echo '<div class="number">'.$specialites.'</div>';
            } catch (PDOException $e) {
                echo '<div class="number">0</div>';
            }
            ?>
        </div>
        <div class="stat-card">
            <i class="fas fa-calendar-alt"></i>
            <h3>Années Scolaires</h3>
            <?php
            try {
                $anneesSql = "SELECT COUNT(DISTINCT annee) as annees FROM subjects";
                $anneesStmt = $pdo->query($anneesSql);
                $annees = $anneesStmt->fetch(PDO::FETCH_ASSOC)['annees'];
                echo '<div class="number">'.$annees.'</div>';
            } catch (PDOException $e) {
                echo '<div class="number">0</div>';
            }
            ?>
        </div>
    </div>

    <div class="grid-container">
        <!-- Formulaire d'ajout -->
        <div class="card">
            <h2>Ajouter une Nouvelle Matière</h2>
            <form action="insert_subject.php" method="POST">
                <input type="text" name="name" placeholder="Nom de la matière" required><br><br>
                <input type="text" name="code" placeholder="Code" required><br><br>
                <input type="text" name="specialite" placeholder="Spécialité"><br><br>
                <input type="text" name="annee" placeholder="Année"><br><br>
                <input type="number" step="0.1" name="coefficient" placeholder="Coefficient"><br><br>
                <input type="number" name="charge_horaire_s1" placeholder="Heures S1"><br><br>
                <input type="number" name="charge_horaire_s2" placeholder="Heures S2"><br><br>
                <button type="submit"><i class="fas fa-plus-circle"></i> Ajouter</button>
            </form>
        </div>

        <!-- Liste des matières -->
        <div class="card">
            <h2>Liste des Matières</h2>
            <table>
                <thead>
                <tr>
                    <th>ID</th><th>Nom</th><th>Code</th><th>Spécialité</th>
                    <th>Année</th><th>Coeff.</th><th>Heures S1</th><th>Heures S2</th><th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php
                try {
                    $sql = "SELECT * FROM subjects ORDER BY name";
                    $stmt = $pdo->query($sql);

                    if ($stmt->rowCount() > 0) {
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            echo "<tr>
                                    <td>".htmlspecialchars($row['subject_id'])."</td>
                                    <td>".htmlspecialchars($row['name'])."</td>
                                    <td>".htmlspecialchars($row['code'])."</td>
                                    <td>".htmlspecialchars($row['specialite'] ?? 'N/A')."</td>
                                    <td>".htmlspecialchars($row['annee'] ?? 'N/A')."</td>
                                    <td>".htmlspecialchars($row['coefficient'] ?? '0')."</td>
                                    <td>".htmlspecialchars($row['charge_horaire_s1'] ?? '0')."</td>
                                    <td>".htmlspecialchars($row['charge_horaire_s2'] ?? '0')."</td>
                                    <td>
                                        <form method='post' action='delete_subject.php'
                                              onsubmit='return confirm(\"Supprimer cette matière ?\");'>
                                            <input type='hidden' name='subject_id' value='".htmlspecialchars($row['subject_id'])."'>
                                            <button type='submit' class='action-btn delete-btn'>
                                                <i class='fas fa-trash'></i> Supprimer
                                            </button>
                                        </form>
                                    </td>
                                  </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='9'>Aucune matière enregistrée</td></tr>";
                    }
                } catch (PDOException $e) {
                    echo "<tr><td colspan='9'>Erreur : ".htmlspecialchars($e->getMessage())."</td></tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Graphique -->
    <div class="chart-container">
        <h2>Répartition des Matières par Spécialité</h2>
        <canvas id="specialiteChart"></canvas>
    </div>
</div>

<footer>
    <p>EduMatière &copy; 2023 - Système de Gestion Pédagogique</p>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('specialiteChart').getContext('2d');
    const specialites = <?php echo json_encode(array_column($statsData, 'specialite')); ?>;
    const counts = <?php echo json_encode(array_column($statsData, 'count')); ?>;

    if (specialites.length > 0) {
        const chart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: specialites,
                datasets: [{
                    data: counts,
                    backgroundColor: ['#3498db','#e74c3c','#2ecc71','#f1c40f','#9b59b6']
                }]
            },
            options: { responsive: true }
        });
    } else {
        ctx.fillStyle = '#999';
        ctx.font = '16px Arial';
        ctx.textAlign = 'center';
        ctx.fillText('Aucune donnée disponible', ctx.canvas.width/2, ctx.canvas.height/2);
    }
});
</script>
</body>
</html>
