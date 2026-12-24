<?php
require 'config.php';
session_start();

// Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit();
}

// Récupération de la page courante
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Déconnexion
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.html');
    exit();
}

// Récupération du rôle de l'utilisateur
//$role = $_SESSION['role'] ?? null;
$isAdmin = ($_SESSION['role'] === 'admin');
$isTeacher = ($_SESSION['role'] === 'teacher');


/**
 * Fonction pour compter les éléments dans une table (sécurisée)
 */
function countItems($pdo, $table) {
    // Liste blanche des tables autorisées
    $allowedTables = ['users', 'groups', 'rooms', 'schedules', 'teachers', 'subjects', 'group_members'];

    if (!in_array($table, $allowedTables)) {
         error_log("Tentative d'accès à une table non autorisée: $table");
        return 0;
    }

    try {
        // Utilisation d'une requête préparée pour éviter les injections SQL
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table");
        $stmt->execute();
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Erreur de comptage pour la table $table: " . $e->getMessage());
        return 0;
    }
}

/**
 * Vérifie si une table existe dans la base de données
 */
function tableExists($pdo, $tableName) {
    try {
        // Pour PostgreSQL
        $stmt = $pdo->prepare("
            SELECT EXISTS (
                SELECT FROM information_schema.tables 
                WHERE table_schema = 'public' 
                AND table_name = ?
            )
        ");
        $stmt->execute([$tableName]);
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Erreur vérification table $tableName: " . $e->getMessage());
        return false;
    }
}

/**
 * Récupère la liste de toutes les tables
 */
function getAllTables($pdo) {
    try {
        $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' ORDER BY table_name");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Erreur récupération tables: " . $e->getMessage());
        return [];
    }
}

// Récupération des statistiques
$stats = [
    ['title' => 'Utilisateurs', 'value' => countItems($pdo, 'users'), 'icon' => 'users', 'color' => 'primary', 'link' => 'form_user.php'],
    ['title' => 'Groupes', 'value' => countItems($pdo, 'groups'), 'icon' => 'user-friends', 'color' => 'success', 'link' => 'form_group.php'],
    ['title' => 'Salles', 'value' => countItems($pdo, 'rooms'), 'icon' => 'building', 'color' => 'info', 'link' => 'form_room.php'],
    ['title' => 'Cours', 'value' => countItems($pdo, 'schedules'), 'icon' => 'calendar-alt', 'color' => 'warning', 'link' => 'form_schedule.php'],
    ['title' => 'Enseignants', 'value' => countItems($pdo, 'teachers'), 'icon' => 'chalkboard-teacher', 'color' => 'danger', 'link' => 'form_teacher.php'],
    ['title' => 'Matières', 'value' => countItems($pdo, 'subjects'), 'icon' => 'book', 'color' => 'purple', 'link' => 'form_subject.php'],
    ['title' => 'Membres Groupe', 'value' => countItems($pdo, 'group_members'), 'icon' => 'user-friends', 'color' => 'secondary', 'link' => 'form_group_members.php']
];

// Vérification des tables
$tables = ['users', 'groups', 'rooms', 'schedules', 'teachers', 'subjects', 'group_members'];
$missing_tables = [];
$existing_tables = [];

foreach ($tables as $table) {
    if (tableExists($pdo, $table)) {
        $existing_tables[] = $table;
    } else {
        $missing_tables[] = $table;
    }
}

// Récupération de la liste des tables
$all_tables = getAllTables($pdo);

// Messages de notification
$notifications = [];
if (!empty($missing_tables)) {
    $notifications[] = [
        'type' => 'warning',
        'message' => count($missing_tables) . ' table(s) manquante(s) dans la base de données',
        'details' => $missing_tables
    ];
}

// Vérification des fichiers importants
$required_files = ['form_user.php', 'form_group.php', 'form_room.php', 'group_list.php'];
$missing_files = [];
foreach ($required_files as $file) {
    if (!file_exists($file)) {
        $missing_files[] = $file;
    }
}

if (!empty($missing_files)) {
    $notifications[] = [
        'type' => 'danger',
        'message' => count($missing_files) . ' fichier(s) important(s) manquant(s)',
        'details' => $missing_files
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Edu-Scheduler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #1cc88a;
            --dark-bg: #1e1e2f;
            --light-bg: #f8f9fc;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --info-color: #36b9cc;
            --success-color: #1cc88a;
        }

        .btn-logout {
            background-color: var(--danger-color);
            color: white;
            border: none;
        }

        .btn-logout:hover {
            background-color: #c82333;
            color: white;
        }

        .btn-group-list {
            background-color: var(--info-color);
            color: white;
            border: none;
        }

        .btn-group-list:hover {
            background-color: #138496;
            color: white;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            overflow-x: hidden;
        }

        .gradient-bg {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(120deg, #fdfbfb 0%, #ebedee 100%);
            z-index: -2;
            opacity: 0.7;
        }

        /* Sidebar */
        .sidebar {
            background: linear-gradient(180deg, var(--dark-bg) 0%, #2a2a3a 100%);
            color: white;
            transition: all 0.3s;
            min-height: 100vh;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 5px;
            margin: 3px 0;
            transition: all 0.3s;
            padding: 12px 15px;
            font-size: 0.9rem;
        }

        .sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            transform: translateX(3px);
        }

        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        .sidebar .nav-link.active {
            background: var(--primary-color);
            color: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        /* Main Content */
        .main-content {
            background-color: white;
            min-height: 100vh;
            padding: 20px;
            box-shadow: -5px 0 15px rgba(0,0,0,0.03);
        }

        /* Cards */
        .stat-card {
            border-left: 4px solid;
            transition: all 0.3s ease;
            height: 100%;
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        /* Flip Cards */
        .flip-card {
            perspective: 1000px;
            height: 140px;
            margin-bottom: 20px;
        }

        .flip-card-inner {
            position: relative;
            width: 100%;
            height: 100%;
            transition: transform 0.6s;
            transform-style: preserve-3d;
            border-radius: 10px;
            box-shadow: 0 3px 6px rgba(0,0,0,0.1);
        }

        .flip-card:hover .flip-card-inner {
            transform: rotateY(180deg);
        }

        .flip-card-front, .flip-card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 15px;
        }

        .flip-card-front {
            background: white;
            color: var(--dark-bg);
            border: 1px solid #e3e6f0;
        }

        .flip-card-back {
            background: var(--primary-color);
            color: white;
            transform: rotateY(180deg);
        }

        .flip-card i {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        /* Badges */
        .badge-admin {
            background-color: var(--danger-color);
        }

        .badge-teacher {
            background-color: var(--info-color);
        }

        /* Buttons */
        .btn-inscription {
            background-color: #6c757d;
            color: white;
            border: none;
        }

        .btn-schedule {
            background-color: var(--warning-color);
            color: #212529;
            border: none;
        }

        .btn-teacher {
            background-color: var(--info-color);
            color: white;
            font-weight: 600;
            border: none;
        }

        .btn-subject {
            background-color: #9b59b6;
            color: white;
            border: none;
        }

        .error-message {
            color: var(--danger-color);
            font-size: 0.8rem;
            margin-top: 5px;
        }

        .debug-panel {
            background-color: #f8f9fc;
            border: 1px solid #e3e6f0;
            border-radius: 8px;
            padding: 20px;
            margin-top: 30px;
        }

        .notification-alert {
            border-left: 4px solid;
            margin-bottom: 15px;
        }

        .user-welcome {
            background: linear-gradient(45deg, var(--primary-color), var(--info-color));
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
            }
            .flip-card {
                height: 120px;
            }
            .flip-card i {
                font-size: 1.5rem;
            }
        }

        /* Animation pour les cartes */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        /* Amélioration de l'accessibilité */
        @media (prefers-reduced-motion: reduce) {
            .flip-card-inner, .sidebar .nav-link, .stat-card, .fade-in {
                transition: none;
                animation: none;
            }
        }

        .cursor-normal {
            cursor: auto;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
    </style>
</head>
<body class="cursor-normal">
    <div class="gradient-bg"></div>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar p-0">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4 py-3 border-bottom border-secondary">
                        <h4 class="text-white mb-2">Edu-Scheduler</h4>
                        <div>
                            <?php if ($isAdmin): ?>
                                <span class="badge bg-danger">ADMINISTRATEUR</span>
                            <?php elseif ($isTeacher): ?>
                                <span class="badge bg-info">ENSEIGNANT</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">UTILISATEUR</span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted"><?= htmlspecialchars($_SESSION['username'] ?? 'Utilisateur') ?></small>
                    </div>

                    <ul class="nav flex-column px-2">
                        <li class="nav-item">
                            <a class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>" href="?page=dashboard">
                                <i class="fas fa-tachometer-alt"></i> Tableau de bord
                            </a>
                        </li>

                        <!-- Navigation dynamique -->
                        <li class="nav-item">
                            <a class="nav-link <?= $page === 'teacher' ? 'active' : '' ?>" href="?page=teacher">
                                <i class="fas fa-chalkboard-teacher"></i> Teacher Subjects
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $page === 'assign' ? 'active' : '' ?>" href="?page=assign">
                                <i class="fas fa-door-open"></i> Assign Room
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $page === 'schedule' ? 'active' : '' ?>" href="?page=schedule">
                                <i class="fas fa-calendar-alt"></i> Scheduler
                            </a>
                        </li>

                        <li class="nav-item mt-3">
                            <small class="text-muted px-3">GESTION</small>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="group_list.php">
                                <i class="fas fa-list"></i> Liste des Groupes
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="form_user.php">
                                <i class="fas fa-users-cog"></i> Utilisateurs
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="form_teacher.php">
                                <i class="fas fa-user-tie"></i> Enseignants
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="form_subject.php">
                                <i class="fas fa-book"></i> Matières
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="form_group.php">
                                <i class="fas fa-users"></i> Groupes
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="form_room.php">
                                <i class="fas fa-door-open"></i> Salles
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="form_group_members.php">
                                <i class="fas fa-user-friends"></i> Membres de groupe
                            </a>
                        </li>

                        <li class="nav-item mt-3">
                            <small class="text-muted px-3">OUTILS</small>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-file-chat"></i> chat bot educatif inteligent 
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="register.php">
                                <i class="fas fa-user-plus"></i> Nouvelle inscription
                            </a>
                        </li>
                    </ul>

                    <div class="px-3 mt-4">
                        <a href="?logout=1" class="btn btn-logout btn-sm w-100">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 main-content fade-in">
                <!-- En-tête -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <div>
                        <h1 class="h2 mb-1">
                            <?php
                            $pageTitles = [
                                'dashboard' => 'Tableau de bord',
                                'teacher' => 'Teacher Subjects',
                                'assign' => 'Assign Room',
                                'schedule' => 'Scheduler'
                            ];
                            echo $pageTitles[$page] ?? 'Tableau de bord';
                            ?>
                        </h1>
                        <p class="text-muted mb-0">Bienvenue, <?= htmlspecialchars($_SESSION['username'] ?? 'Utilisateur') ?>!</p>
                    </div>
                    
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button class="btn btn-sm btn-outline-secondary" onclick="location.reload()" title="Actualiser">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                            
                            <a href="group_list.php" class="btn btn-sm btn-group-list" title="Liste des groupes">
                                <i class="fas fa-list"></i>
                            </a>
                            
                            <a href="form_schedule.php" class="btn btn-sm btn-schedule" title="Nouveau cours">
                                <i class="fas fa-calendar-plus"></i>
                            </a>
                            
                            <a href="form_teacher.php" class="btn btn-sm btn-teacher" title="Gestion enseignants">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Notifications -->
                <?php if (!empty($notifications)): ?>
                    <div class="row mb-4">
                        <div class="col-12">
                            <?php foreach ($notifications as $notification): ?>
                                <div class="alert alert-<?= $notification['type'] ?> notification-alert">
                                    <h6><i class="fas fa-exclamation-triangle"></i> <?= $notification['message'] ?></h6>
                                    <?php if (!empty($notification['details'])): ?>
                                        <ul class="mb-0">
                                            <?php foreach ($notification['details'] as $detail): ?>
                                                <li><code><?= htmlspecialchars($detail) ?></code></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Contenu dynamique -->
                <?php if ($page === 'dashboard'): ?>
                    <!-- Cartes interactives -->
                    <div class="row mb-4">
                        <?php foreach ($stats as $index => $stat): ?>
                        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                            <div class="flip-card">
                                <div class="flip-card-inner">
                                    <div class="flip-card-front">
                                        <i class="fas fa-<?= $stat['icon'] ?> text-<?= $stat['color'] ?>"></i>
                                        <h6 class="mb-1"><?= htmlspecialchars($stat['title']) ?></h6>
                                        <h4 class="mb-0"><?= htmlspecialchars($stat['value']) ?></h4>
                                        <?php if (in_array(strtolower($stat['title']), array_map('strtolower', $missing_tables))): ?>
                                            <small class="error-message">Table manquante</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flip-card-back">
                                        <p class="small mb-2">Gérer les <?= htmlspecialchars($stat['title']) ?></p>
                                        <a href="<?= htmlspecialchars($stat['link']) ?>" class="btn btn-light btn-sm">
                                            <i class="fas fa-cog"></i> Accéder
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Statistiques détaillées -->
                    <div class="stats-grid">
                        <?php foreach ($stats as $stat): ?>
                        <div class="card stat-card border-left-<?= $stat['color'] ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-sm font-weight-bold text-<?= $stat['color'] ?> text-uppercase">
                                            <?= htmlspecialchars($stat['title']) ?>
                                        </div>
                                        <div class="h4 font-weight-bold mb-0"><?= htmlspecialchars($stat['value']) ?></div>
                                    </div>
                                    <div class="text-<?= $stat['color'] ?> opacity-50">
                                        <i class="fas fa-<?= $stat['icon'] ?> fa-2x"></i>
                                    </div>
                                </div>
                                <a href="<?= htmlspecialchars($stat['link']) ?>" class="stretched-link"></a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Panel de débogage -->
                    <div class="debug-panel">
                        <h5><i class="fas fa-bug"></i> Informations système</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Base de données (<?= count($all_tables) ?> tables)</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm table-striped">
                                        <thead>
                                            <tr>
                                                <th>Table</th>
                                                <th>Statut</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($tables as $table): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($table) ?></td>
                                                <td>
                                                    <?php if (in_array($table, $existing_tables)): ?>
                                                        <span class="badge bg-success">OK</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Manquante</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6>Fichiers système</h6>
                                <ul class="list-group">
                                    <?php foreach ($required_files as $file): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?= htmlspecialchars($file) ?>
                                        <span class="badge bg-<?= file_exists($file) ? 'success' : 'danger' ?>">
                                            <?= file_exists($file) ? '✓' : '✗' ?>
                                        </span>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Contenu des autres pages -->
                    <div class="card">
                        <div class="card-body">
                            <?php
                            $pageFiles = [
                                'teacher' => 'view_teacher_subjects.php',
                                'assign' => 'form_assign_teacher_room.php',
                                'schedule' => 'manage_scheduler.php'
                            ];
                            
                            if (isset($pageFiles[$page]) && file_exists($pageFiles[$page])) {
                                include $pageFiles[$page];
                            } else {
                                echo '<div class="text-center py-5">';
                                echo '<i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>';
                                echo '<h4>Page non trouvée</h4>';
                                echo '<p class="text-muted">Le contenu demandé n\'est pas disponible.</p>';
                                echo '<a href="?page=dashboard" class="btn btn-primary">Retour au tableau de bord</a>';
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Améliorations JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Gestion des tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Auto-dismiss des alertes après 10 secondes
            setTimeout(function() {
                var alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    var bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 10000);

            // Animation au scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = "1";
                        entry.target.style.transform = "translateY(0)";
                    }
                });
            }, observerOptions);

            // Observer les cartes
            document.querySelectorAll('.flip-card, .stat-card').forEach(function(card) {
                card.style.opacity = "0";
                card.style.transform = "translateY(20px)";
                card.style.transition = "opacity 0.6s ease, transform 0.6s ease";
                observer.observe(card);
            });
        });

        // Fonction pour confirmer la déconnexion
        function confirmLogout() {
            return confirm('Êtes-vous sûr de vouloir vous déconnecter ?');
        }

        // Ajouter la confirmation aux liens de déconnexion
        document.querySelectorAll('a[href*="logout"]').forEach(function(link) {
            link.addEventListener('click', function(e) {
                if (!confirmLogout()) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
