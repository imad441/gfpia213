<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// view_teacher_subjects.php - ADAPTÉ À VOTRE STRUCTURE
require __DIR__ . '/config.php';
// Obtenir les statistiques
$stats = get_teacher_stats_complete($pdo);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques enseignants | Edu-Scheduler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary: #4e73df;
            --success: #1cc88a;
            --warning: #f6c23e;
            --danger: #e74a3b;
        }
        
        body {
            background: #f8f9fc;
            padding: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .teacher-row {
            border-left: 4px solid var(--primary);
            margin-bottom: 15px;
            padding: 15px;
            background: white;
            border-radius: 8px;
        }
        
        .progress-thin {
            height: 10px;
            border-radius: 5px;
        }
        
        .badge-hour {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- En-tête -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-chalkboard-teacher"></i> Statistiques enseignants</h1>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
        
        <!-- Résumé global -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <i class="fas fa-users fa-2x text-primary mb-3"></i>
                    <h3><?= count($stats) ?></h3>
                    <p class="text-muted">Enseignants</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <i class="fas fa-book fa-2x text-success mb-3"></i>
                    <h3><?= array_sum(array_column($stats, 'nombre_matieres')) ?></h3>
                    <p class="text-muted">Matières totales</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <i class="fas fa-clock fa-2x text-warning mb-3"></i>
                    <h3><?= round(array_sum(array_column($stats, 'total_heures_assignees')), 1) ?>h</h3>
                    <p class="text-muted">Heures assignées</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <i class="fas fa-chart-line fa-2x text-danger mb-3"></i>
                    <h3><?= round(array_sum(array_column($stats, 'nombre_cours_planifies')) / max(count($stats), 1), 1) ?></h3>
                    <p class="text-muted">Cours/enseignant</p>
                </div>
            </div>
        </div>
        
        <!-- Détail par enseignant -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list"></i> Détail par enseignant
                    <span class="badge bg-primary float-end"><?= count($stats) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($stats)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-3x mb-3"></i>
                        <h4>Aucune donnée</h4>
                        <p>Ajoutez des enseignants et assignez des matières</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Enseignant</th>
                                    <th>Spécialité</th>
                                    <th>Matières</th>
                                    <th>Heures assignées</th>
                                    <th>Cours planifiés</th>
                                    <th>Heures réelles</th>
                                    <th>Taux réalisation</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats as $teacher): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']) ?></strong>
                                            <br>
                                            <small class="text-muted"><?= htmlspecialchars($teacher['email']) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?= htmlspecialchars($teacher['specialty'] ?: 'Non défini') ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?= $teacher['nombre_matieres'] ?></span>
                                            <?php if ($teacher['liste_matieres']): ?>
                                                <br><small class="text-muted"><?= htmlspecialchars(substr($teacher['liste_matieres'], 0, 50)) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge-hour bg-primary">
                                                <?= round($teacher['total_heures_assignees'], 1) ?>h
                                            </span>
                                            <br>
                                            <small class="text-muted">
                                              C:<?= (int)$teacher['cours'] ?>h |
                                             TD:<?= (int)$teacher['td'] ?>h |
                                             TP:<?= (int)$teacher['tp'] ?>h
                                            </small>

                                        </td>
                                        <td>
                                            <span class="badge-hour bg-<?= 
                                                $teacher['nombre_cours_planifies'] > 10 ? 'success' : 
                                                ($teacher['nombre_cours_planifies'] > 0 ? 'warning' : 'danger')
                                            ?>">
                                                <?= $teacher['nombre_cours_planifies'] ?> cours
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge-hour bg-dark">
                                                <?= round($teacher['heures_enseignees_reelles'], 1) ?>h
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                              $total = (float)$teacher['total_heures_assignees'];
                                              $reel  = (float)$teacher['heures_enseignees_reelles'];
                                              $taux  = $total > 0 ? ($reel / $total) * 100 : 0;
                                              $color = $taux > 75 ? 'success' : ($taux > 50 ? 'warning' : 'danger');
                                            ?>
                                            <div class="progress progress-thin">
                                                <div class="progress-bar bg-<?= $color ?>" 
                                                     style="width: <?= min($taux, 100) ?>%">
                                                </div>
                                            </div>
                                            <small><?= round($taux, 1) ?>%</small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>                    
                    <!-- Graphique -->
                    <div class="mt-4">
                        <h5>Répartition des heures par enseignant</h5>
                        <canvas id="teacherChart"></canvas>
                    </div>
                    
                    <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const ctx = document.getElementById('teacherChart').getContext('2d');
                        const teachers = <?= json_encode(array_map(
                            fn($t) => $t['first_name'] . ' ' . $t['last_name'], 
                            $stats
                        )) ?>;
                        const assigned = <?= json_encode(array_column($stats, 'total_heures_assignees')) ?>;
                        const actual = <?= json_encode(array_column($stats, 'heures_enseignees_reelles')) ?>;
                        
                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: teachers,
                                datasets: [
                                    {
                                        label: 'Heures assignées',
                                        data: assigned,
                                        backgroundColor: 'rgba(54, 162, 235, 0.7)'
                                    },
                                    {
                                        label: 'Heures enseignées',
                                        data: actual,
                                        backgroundColor: 'rgba(255, 99, 132, 0.7)'
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        title: {
                                            display: true,
                                            text: 'Heures'
                                        }
                                    },
                                    x: {
                                        ticks: {
                                            maxRotation: 45,
                                            minRotation: 45
                                        }
                                    }
                                }
                            }
                        });
                    });
                    </script>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Export -->
        <div class="mt-4 text-center">
            <button class="btn btn-success" onclick="exportToCSV()">
                <i class="fas fa-download"></i> Exporter en CSV
            </button>
            <button class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Imprimer
            </button>
        </div>
    </div>
    
    <script>
    function exportToCSV() {
        const data = <?= json_encode($stats) ?>;
        if (data.length === 0) {
            alert('Aucune donnée à exporter');
            return;
        }
        
        // Headers
        const headers = ['Prénom', 'Nom', 'Email', 'Spécialité', 'Matières', 'Heures assignées',
