<?php
require 'config.php';
session_start();

// Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit();
}

// Récupération du rôle de l'utilisateur
$isAdmin = ($_SESSION['role'] === 'admin');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Edu-Scheduler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #1cc88a;
            --teacher-color: #36b9cc; /* Nouvelle couleur pour les enseignants */
        }
        .sidebar {
            background: linear-gradient(180deg, var(--primary-color) 0%, #224abe 100%);
        }
        .card {
            transition: transform 0.3s;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .badge-admin {
            background-color: #e74a3b;
        }
        .badge-teacher {
            background-color: var(--teacher-color);
        }
        .btn-inscription {
            background-color: #6c757d;
            color: white;
            border: none;
        }
        .btn-inscription:hover {
            background-color: #5a6268;
            color: white;
        }
        .teacher-card {
            border-left: 0.25rem solid var(--teacher-color);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse bg-primary text-white p-0" style="min-height: 100vh;">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white">Edu-Scheduler</h4>
                        <?php if ($isAdmin): ?>
                            <span class="badge badge-admin">ADMIN</span>
                        <?php endif; ?>
                    </div>
                    <ul class="nav flex-column">
                        <!-- Menu existant... -->
                        
                        <!-- Nouveau menu pour les enseignants -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="teachersDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-chalkboard-teacher"></i> Enseignants
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="form_teacher.php">Ajouter enseignant</a></li>
                                <li><a class="dropdown-item" href="list_teachers.php">Liste des enseignants</a></li>
                                <?php if ($isAdmin): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="delete_teacher.php">Supprimer enseignant</a></li>
                                <?php endif; ?>
                            </ul>
                        </li>
                        
                        <!-- Reste du menu existant... -->
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <!-- En-tête existant... -->

                <!-- Statistiques -->
                <div class="row mb-4">
                    <?php
                    // Fonction pour compter les éléments
                    function countItems($pdo, $table) {
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
                            return $stmt->fetchColumn();
                        } catch (PDOException $e) {
                            return 0;
                        }
                    }

                    $stats = [
                        ['title' => 'Utilisateurs', 'value' => countItems($pdo, 'users'), 'icon' => 'users', 'color' => 'primary', 'link' => 'form_user.php'],
                        ['title' => 'Enseignants', 'value' => countItems($pdo, 'teachers'), 'icon' => 'chalkboard-teacher', 'color' => 'info', 'link' => 'list_teachers.php'],
                        ['title' => 'Groupes', 'value' => countItems($pdo, 'groups'), 'icon' => 'user-friends', 'color' => 'success', 'link' => 'form_group.php'],
                        ['title' => 'Salles', 'value' => countItems($pdo, 'rooms'), 'icon' => 'building', 'color' => 'warning', 'link' => 'form_room.php'],
                        ['title' => 'Cours', 'value' => countItems($pdo, 'schedules'), 'icon' => 'calendar-alt', 'color' => 'secondary', 'link' => 'form_schedule.php']
                    ];

                    foreach ($stats as $stat): ?>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-<?= $stat['color'] ?> shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-<?= $stat['color'] ?> text-uppercase mb-1">
                                            <?= $stat['title'] ?></div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stat['value'] ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-<?= $stat['icon'] ?> fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                                <a href="<?= $stat['link'] ?>" class="stretched-link"></a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Nouvelle section pour les enseignants -->
                <div class="row">
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow teacher-card">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-info">
                                    <i class="fas fa-chalkboard-teacher mr-2"></i>Derniers enseignants ajoutés
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php
                                $teachers = $pdo->query("SELECT * FROM teachers ORDER BY teacher_id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
                                if ($teachers): ?>
                                    <div class="list-group">
                                        <?php foreach ($teachers as $teacher): ?>
                                        <a href="#" class="list-group-item list-group-item-action">
                                            <?= htmlspecialchars($teacher['first_name'].' '.$teacher['last_name']) ?>
                                            <span class="badge bg-info float-end">
                                                <?= htmlspecialchars($teacher['email']) ?>
                                            </span>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">Aucun enseignant enregistré</p>
                                <?php endif; ?>
                                <a href="form_teacher.php" class="btn btn-info btn-sm mt-3">
                                    <i class="fas fa-plus"></i> Ajouter enseignant
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Section existante pour les groupes... -->
                </div>

                <!-- Sections existantes pour les cours et inscriptions... -->
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Active les tooltips et popovers
        document.addEventListener('DOMContentLoaded', function() {
            // Gestion des dropdowns
            var dropdownElements = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
            dropdownElements.map(function (dropdownToggleEl) {
                return new bootstrap.Dropdown(dropdownToggleEl);
            });

            // Actualisation automatique toutes les 60 secondes
            setTimeout(function() {
                location.reload();
            }, 60000);
        });
    </script>
</body>
</html>
