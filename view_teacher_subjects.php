<?php
require 'config.php';
session_start();

try {
    $stmt = $pdo->query("
        SELECT t.teacher_id, t.first_name, t.last_name,
               s.subject_id, s.name AS subject_name, s.code,
               ts.cours, ts.td, ts.tp
        FROM teacher_subjects ts
        JOIN teachers t ON ts.teacher_id = t.teacher_id
        JOIN subjects s ON ts.subject_id = s.subject_id
        ORDER BY t.last_name, s.name
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("❌ Erreur DB : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Assignations Enseignants-Matières | Edu-Scheduler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --success-color: #1cc88a;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --dark-color: #5a5c69;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', system-ui, sans-serif;
            min-height: 100vh;
            padding: 20px;
        }

        .container-fluid {
            max-width: 1400px;
        }

        .header-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .header-card .card-body {
            padding: 30px;
            color: white;
            position: relative;
        }

        .header-card h1 {
            font-weight: 700;
            margin-bottom: 10px;
            font-size: 2.5rem;
        }

        .header-card .subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .stats-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            border: none;
            transition: all 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .table-header {
            background: linear-gradient(135deg, var(--primary-color), #667eea);
            color: white;
            padding: 20px 25px;
        }

        .table-header h3 {
            margin: 0;
            font-weight: 600;
        }

        .custom-table {
            width: 100%;
            margin: 0;
        }

        .custom-table thead {
            background: #f8f9fc;
        }

        .custom-table th {
            border: none;
            padding: 15px 20px;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e3e6f0;
        }

        .custom-table td {
            border: none;
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }

        .custom-table tbody tr {
            transition: all 0.3s ease;
        }

        .custom-table tbody tr:hover {
            background: #f8f9ff;
            transform: scale(1.01);
        }

        .teacher-badge {
            background: linear-gradient(135deg, var(--primary-color), #667eea);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .subject-badge {
            background: linear-gradient(135deg, var(--success-color), #20c997);
            color: white;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
        }

        .hours-badge {
            background: #f8f9fc;
            border: 1px solid #e3e6f0;
            padding: 5px 10px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.8rem;
            min-width: 50px;
            display: inline-block;
            text-align: center;
        }

        .hours-badge.cours { border-left: 4px solid var(--primary-color); }
        .hours-badge.td { border-left: 4px solid var(--warning-color); }
        .hours-badge.tp { border-left: 4px solid var(--success-color); }

        .btn-action {
            padding: 8px 15px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-delete {
            background: linear-gradient(135deg, var(--danger-color), #e53e3e);
            color: white;
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #c53030, #e53e3e);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 74, 59, 0.3);
        }

        .btn-add {
            background: linear-gradient(135deg, var(--success-color), #20c997);
            color: white;
            padding: 12px 25px;
            border-radius: 12px;
            font-weight: 600;
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(28, 200, 138, 0.3);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-item {
            background: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 10px 0;
        }

        .stat-label {
            color: var(--dark-color);
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--dark-color);
        }

        .empty-state i {
            font-size: 4rem;
            color: #d1d3e2;
            margin-bottom: 20px;
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 40px;
        }

        @media (max-width: 768px) {
            .container-fluid {
                padding: 10px;
            }
            
            .header-card h1 {
                font-size: 2rem;
            }
            
            .custom-table {
                font-size: 0.9rem;
            }
            
            .btn-action {
                padding: 6px 12px;
                font-size: 0.8rem;
            }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- Header -->
        <div class="card header-card animate__animated animate__fadeInDown">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1><i class="fas fa-chalkboard-teacher me-3"></i>Assignations Enseignants-Matières</h1>
                        <p class="subtitle">Gérez les matières assignées à chaque enseignant et leurs volumes horaires</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <a href="form_assign_teacher_subject.php" class="btn btn-add">
                            <i class="fas fa-plus-circle"></i> Nouvelle Assignation
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-item animate__animated animate__fadeInLeft">
                <i class="fas fa-users fa-2x text-primary"></i>
                <div class="stat-value"><?= count($rows) ?></div>
                <div class="stat-label">Assignations totales</div>
            </div>
            <div class="stat-item animate__animated animate__fadeInUp">
                <i class="fas fa-book fa-2x text-success"></i>
                <div class="stat-value">
                    <?= count(array_unique(array_column($rows, 'teacher_id'))) ?>
                </div>
                <div class="stat-label">Enseignants actifs</div>
            </div>
            <div class="stat-item animate__animated animate__fadeInUp">
                <i class="fas fa-graduation-cap fa-2x text-warning"></i>
                <div class="stat-value">
                    <?= count(array_unique(array_column($rows, 'subject_id'))) ?>
                </div>
                <div class="stat-label">Matières assignées</div>
            </div>
            <div class="stat-item animate__animated animate__fadeInRight">
                <i class="fas fa-clock fa-2x text-danger"></i>
                <div class="stat-value">
                    <?= array_sum(array_column($rows, 'cours')) + array_sum(array_column($rows, 'td')) + array_sum(array_column($rows, 'tp')) ?>
                </div>
                <div class="stat-label">Heures totales</div>
            </div>
        </div>

        <!-- Loading Spinner -->
        <div class="loading-spinner" id="loadingSpinner">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;"></div>
            <p class="mt-3">Chargement des données...</p>
        </div>

        <!-- Table Container -->
        <div class="table-container animate__animated animate__fadeInUp" id="tableContainer">
            <div class="table-header">
                <h3><i class="fas fa-list me-2"></i>Liste des Assignations</h3>
            </div>
            
            <?php if (empty($rows)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h4>Aucune assignation trouvée</h4>
                    <p>Commencez par créer votre première assignation enseignant-matière</p>
                    <a href="form_assign_teacher_subject.php" class="btn btn-add mt-3">
                        <i class="fas fa-plus-circle"></i> Créer une assignation
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Enseignant</th>
                                <th>Matière</th>
                                <th>Code</th>
                                <th><i class="fas fa-chalkboard"></i> Cours</th>
                                <th><i class="fas fa-users"></i> TD</th>
                                <th><i class="fas fa-flask"></i> TP</th>
                                <th>Total Heures</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $index => $row): ?>
                            <tr class="fade-in" style="animation-delay: <?= $index * 0.1 ?>s">
                                <td>
                                    <span class="teacher-badge">
                                        <i class="fas fa-user-tie me-2"></i>
                                        <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="subject-badge">
                                        <?= htmlspecialchars($row['subject_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <code><?= htmlspecialchars($row['code']) ?></code>
                                </td>
                                <td>
                                    <span class="hours-badge cours">
                                        <?= htmlspecialchars($row['cours']) ?>h
                                    </span>
                                </td>
                                <td>
                                    <span class="hours-badge td">
                                        <?= htmlspecialchars($row['td']) ?>h
                                    </span>
                                </td>
                                <td>
                                    <span class="hours-badge tp">
                                        <?= htmlspecialchars($row['tp']) ?>h
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-primary">
                                        <?= $row['cours'] + $row['td'] + $row['tp'] ?>h
                                    </strong>
                                </td>
                                <td>
                                    <a class="btn btn-action btn-delete"
                                       href="delete_teacher_subject.php?teacher_id=<?= $row['teacher_id'] ?>&subject_id=<?= $row['subject_id'] ?>"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette assignation ?');"
                                       title="Supprimer l'assignation">
                                        <i class="fas fa-trash"></i> Supprimer
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="stats-card">
                    <div class="card-body">
                        <h5><i class="fas fa-bolt text-warning me-2"></i>Actions Rapides</h5>
                        <div class="d-grid gap-2 mt-3">
                            <a href="form_assign_teacher_subject.php" class="btn btn-primary">
                                <i class="fas fa-link me-2"></i>Nouvelle Assignation
                            </a>
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Retour au Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stats-card">
                    <div class="card-body">
                        <h5><i class="fas fa-chart-pie text-success me-2"></i>Statistiques</h5>
                        <div class="mt-3">
                            <small class="text-muted">Assignations par type d'enseignement</small>
                            <div class="progress mt-2" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: 40%"></div>
                                <div class="progress-bar bg-warning" style="width: 35%"></div>
                                <div class="progress-bar bg-success" style="width: 25%"></div>
                            </div>
                            <div class="d-flex justify-content-between mt-2">
                                <small><i class="fas fa-circle text-primary me-1"></i> Cours</small>
                                <small><i class="fas fa-circle text-warning me-1"></i> TD</small>
                                <small><i class="fas fa-circle text-success me-1"></i> TP</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simulation du chargement
        document.addEventListener('DOMContentLoaded', function() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const tableContainer = document.getElementById('tableContainer');
            
            // Afficher le spinner pendant 1 seconde pour l'effet
            loadingSpinner.style.display = 'block';
            tableContainer.style.display = 'none';
            
            setTimeout(() => {
                loadingSpinner.style.display = 'none';
                tableContainer.style.display = 'block';
            }, 1000);
        });

        // Confirmation de suppression améliorée
        document.querySelectorAll('.btn-delete').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('Êtes-vous sûr de vouloir supprimer cette assignation ? Cette action est irréversible.')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
