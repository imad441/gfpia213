<?php
require 'config.php';
session_start();
// In your dashboard.php, add:

// Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit();
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.html');
    exit();
}

// Récupération du rôle de l'utilisateur
$isAdmin = ($_SESSION['role'] === 'admin');
$isTeacher = ($_SESSION['role'] === 'teacher');

// Fonction pour compter les éléments dans une table (sécurisée)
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
    try {
        $result = $pdo->query("SELECT 1 FROM $table LIMIT 1");
        $existing_tables[] = $table;
    } catch (PDOException $e) {
        $missing_tables[] = $table;
    }
}

// Récupération de la liste des tables (méthode compatible PostgreSQL)
$all_tables = [];
try {
    // Pour PostgreSQL
    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'");
    $all_tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des tables: " . $e->getMessage());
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
        }

        .btn-logout {
            background-color: #e74a3b;
            color: white;
        }

        .btn-logout:hover {
            background-color: #c82333;
            color: white;
        }

        .btn-group-list {
            background-color: #17a2b8;
            color: white;
        }

        .btn-group-list:hover {
            background-color: #138496;
            color: white;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: var(--light-bg);
            overflow-x: hidden;
        }

        body::before {
            content: "";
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
        }

        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 5px;
            margin: 5px 0;
            transition: all 0.3s;
            padding: 10px 15px;
        }

        .sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .sidebar .nav-link.active {
            background: var(--primary-color);
            color: white;
        }

        /* Main Content */
        .main-content {
            background-color: white;
            min-height: 100vh;
            padding: 20px;
            box-shadow: -5px 0 15px rgba(0,0,0,0.05);
        }

        /* Cards */
        .stat-card {
            border-left: 4px solid;
            transition: all 0.3s;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        /* Flip Cards */
        .flip-card {
            perspective: 1000px;
            height: 200px;
            margin-bottom: 20px;
        }

        .flip-card-inner {
            position: relative;
            width: 100%;
            height: 100%;
            transition: transform 0.6s;
            transform-style: preserve-3d;
            border-radius: 15px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .flip-card:hover .flip-card-inner {
            transform: rotateY(180deg);
        }

        .flip-card-front, .flip-card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            border-radius: 15px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .flip-card-front {
            background: white;
            color: var(--dark-bg);
        }

        .flip-card-back {
            background: var(--primary-color);
            color: white;
            transform: rotateY(180deg);
        }

        .flip-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        /* Badges */
        .badge-admin {
            background-color: #e74a3b;
        }

        .badge-teacher {
            background-color: #36b9cc;
        }

        /* Buttons */
        .btn-inscription {
            background-color: #6c757d;
            color: white;
        }

        .btn-schedule {
            background-color: #f6c23e;
            color: #212529;
        }

        .btn-teacher {
            background-color: #36b9cc;
            color: white;
            font-weight: bold;
            border: 2px solid #1a7a8c;
        }

        .btn-teacher-dashboard {
            background-color: #1cc88a;
            color: white;
        }

        .btn-subject {
            background-color: #9b59b6;
            color: white;
        }

        .error-message {
            color: #e74a3b;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .debug-panel {
            background-color: #f8f9fc;
            border: 1px solid #e3e6f0;
            border-radius: 5px;
            padding: 15px;
            margin-top: 20px;
        }

        /* Amélioration de l'accessibilité */
        @media (prefers-reduced-motion: reduce) {
            .flip-card-inner, .sidebar .nav-link, .stat-card {
                transition: none;
            }
        }

        .cursor-normal {
            cursor: auto;
        }
    </style>
</head>
<body class="cursor-normal">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse p-0">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4 py-3">
                        <h4 class="text-white">Edu-Scheduler</h4>
                        <?php if ($isAdmin): ?>
                            <span class="badge bg-danger">ADMIN</span>
                        <?php elseif ($isTeacher): ?>
                            <span class="badge bg-info">ENSEIGNANT</span>
                        <?php endif; ?>
                    </div>

                    <ul class="nav flex-column px-2">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>

                        <!-- Nouveau: Liste des Groupes -->
                        <li class="nav-item">
                            <a class="nav-link" href="group_list.php">
                                <i class="fas fa-list"></i> Liste des Groupes
                            </a>
                        </li>

                        <!-- Gestion Utilisateurs -->
                        <li class="nav-item">
                            <a class="nav-link" href="form_user.php">
                                <i class="fas fa-users-cog"></i> Gestion Utilisateurs
                            </a>
                        </li>

                        <!-- Ajouter Utilisateur -->
                        <li class="nav-item">
                            <a class="nav-link" href="form_user.php?action=add">
                                <i class="fas fa-user-plus"></i> Ajouter Utilisateur
                            </a>
                        </li>

                        <!-- Enseignants - TOUJOURS VISIBLE -->
                        <li class="nav-item">
                            <a class="nav-link" href="list_teachers.php">
                                <i class="fas fa-chalkboard-teacher"></i> Liste Enseignants
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="form_teacher.php">
                                <i class="fas fa-user-tie"></i> Gestion Enseignants
                            </a>
                        </li>

                        <!-- Matières -->
                        <li class="nav-item">
                            <a class="nav-link" href="form_subject.php">
                                <i class="fas fa-book"></i> Gestion Matières
                            </a>
                        </li>

                        <!-- Groupes -->
                        <li class="nav-item">
                            <a class="nav-link" href="form_group.php">
                                <i class="fas fa-users"></i> Gestion Groupes
                            </a>
                        </li>

                        <!-- Salles -->
                        <li class="nav-item">
                            <a class="nav-link" href="form_room.php">
                                <i class="fas fa-door-open"></i> Gestion Salles
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="form_group_members.php">
                                <i class="fas fa-user-friends"></i> Gestion membres du groupe
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pdf_tools.php">
                                <i class="fas fa-file-pdf"></i> Outils PDF
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Tableau de bord</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-sm btn-outline-secondary me-2" onclick="location.reload()">
                            <i class="fas fa-sync-alt"></i> Actualiser
                        </button>

                        <!-- Nouveau bouton: Liste des Groupes -->
                        <a href="group_list.php" class="btn btn-sm btn-group-list me-2">
                            <i class="fas fa-list"></i> Liste des Groupes
                        </a>

                        <a href="form_schedule.php" class="btn btn-sm btn-schedule me-2">
                            <i class="fas fa-calendar-plus"></i> Nouveau cours
                        </a>

                        <!-- BOUTON ENSEIGNANT - TOUJOURS VISIBLE -->
                        <a href="form_teacher.php" class="btn btn-sm btn-teacher me-2">
                            <i class="fas fa-chalkboard-teacher"></i> Gestion enseignants
                        </a>

                        <!-- BOUTON MATIÈRES -->
                        <a href="form_subject.php" class="btn btn-sm btn-subject me-2">
                            <i class="fas fa-book"></i> Gestion matières
                        </a>

                        <a href="register.php" class="btn btn-sm btn-inscription me-2">
                            <i class="fas fa-user-plus"></i> Nouvelle inscription
                        </a>

                        <a href="form_group_members.php" class="btn btn-sm btn-primary me-2">
                            <i class="fas fa-users"></i> Membres de groupe
                        </a>

                        <a href="?logout=1" class="btn btn-sm btn-logout">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </div>
                </div>

                <!-- Messages d'erreur -->
                <?php if (!empty($missing_tables)): ?>
                <div class="alert alert-warning">
                    <h5><i class="fas fa-exclamation-triangle"></i> Tables manquantes</h5>
                    <p>Les tables suivantes n'existent pas dans la base de données :</p>
                    <ul>
                        <?php foreach ($missing_tables as $table): ?>
                            <li><code><?= htmlspecialchars($table) ?></code></li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="mb-0">Veuillez exécuter le script SQL de création de la base de données.</p>
                </div>
                <?php endif; ?>

                <!-- Cartes interactives -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-4">
                        <div class="flip-card">
                            <div class="flip-card-inner">
                                <div class="flip-card-front">
                                    <i class="fas fa-users text-primary"></i>
                                    <h5>Utilisateurs</h5>
                                    <small>Gestion des comptes</small>
                                    <?php if (in_array('users', $missing_tables)): ?>
                                        <div class="error-message">Table manquante</div>
                                    <?php endif; ?>
                                </div>
                                <div class="flip-card-back">
                                    <a href="form_user.php" class="btn btn-light btn-sm">Gérer</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 mb-4">
                        <div class="flip-card">
                            <div class="flip-card-inner">
                                <div class="flip-card-front">
                                    <i class="fas fa-users text-success"></i>
                                    <h5>Groupes</h5>
                                    <small>Classes et étudiants</small>
                                    <?php if (in_array('groups', $missing_tables)): ?>
                                        <div class="error-message">Table manquante</div>
                                    <?php endif; ?>
                                </div>
                                <div class="flip-card-back">
                                    <a href="form_group.php" class="btn btn-light btn-sm">Gérer</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Nouvelle carte: Liste des Groupes -->
                    <div class="col-md-3 mb-4">
                        <div class="flip-card">
                            <div class="flip-card-inner">
                                <div class="flip-card-front">
                                    <i class="fas fa-list text-info"></i>
                                    <h5>Liste Groupes</h5>
                                    <small>Voir tous les groupes</small>
                                </div>
                                <div class="flip-card-back">
                                    <a href="group_list.php" class="btn btn-light btn-sm">Voir la liste</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 mb-4">
                        <div class="flip-card">
                            <div class="flip-card-inner">
                                <div class="flip-card-front">
                                    <i class="fas fa-door-open text-info"></i>
                                    <h5>Salles</h5>
                                    <small>Locaux disponibles</small>
                                    <?php if (in_array('rooms', $missing_tables)): ?>
                                        <div class="error-message">Table manquante</div>
                                    <?php endif; ?>
                                </div>
                                <div class="flip-card-back">
                                    <a href="form_room.php" class="btn btn-light btn-sm">Gérer</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 mb-4">
                        <div class="flip-card">
                            <div class="flip-card-inner">
                                <div class="flip-card-front">
                                    <i class="fas fa-calendar-alt text-warning"></i>
                                    <h5>Planning</h5>
                                    <small>Emploi du temps</small>
                                    <?php if (in_array('schedules', $missing_tables)): ?>
                                        <div class="error-message">Table manquante</div>
                                    <?php endif; ?>
                                </div>
                                <div class="flip-card-back">
                                    <a href="form_schedule.php" class="btn btn-light btn-sm">Gérer</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CARTE ENSEIGNANT - TOUJOURS VISIBLE -->
                    <div class="col-md-3 mb-4">
                        <div class="flip-card">
                            <div class="flip-card-inner">
                                <div class="flip-card-front">
                                    <i class="fas fa-chalkboard-teacher text-danger"></i>
                                    <h5>Enseignants</h5>
                                    <small>Gestion des professeurs</small>
                                    <?php if (in_array('teachers', $missing_tables)): ?>
                                        <div class="error-message">Table manquante</div>
                                    <?php endif; ?>
                                </div>
                                <div class="flip-card-back">
                                    <a href="form_teacher.php" class="btn btn-light btn-sm">Gérer</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CARTE MATIÈRES -->
                    <div class="col-md-3 mb-4">
                        <div class="flip-card">
                            <div class="flip-card-inner">
                                <div class="flip-card-front">
                                    <i class="fas fa-book text-purple"></i>
                                    <h5>Matières</h5>
                                    <small>Gestion des cours</small>
                                    <?php if (in_array('subjects', $missing_tables)): ?>
                                        <div class="error-message">Table manquante</div>
                                    <?php endif; ?>
                                </div>
                                <div class="flip-card-back">
                                    <a href="form_subject.php" class="btn btn-light btn-sm">Gérer</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CARTE MEMBRES DE GROUPE -->
                    <div class="col-md-3 mb-4">
                        <div class="flip-card">
                            <div class="flip-card-inner">
                                <div class="flip-card-front">
                                    <i class="fas fa-user-friends text-primary"></i>
                                    <h5>Membres Groupe</h5>
                                    <small>Gestion des membres</small>
                                    <?php if (in_array('group_members', $missing_tables)): ?>
                                        <div class="error-message">Table manquante</div>
                                    <?php endif; ?>
                                </div>
                                <div class="flip-card-back">
                                    <a href="form_group_members.php" class="btn btn-light btn-sm">Gérer</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistiques -->
                <div class="row mb-4">
                    <?php foreach ($stats as $stat): ?>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-left-<?= $stat['color'] ?> shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-<?= $stat['color'] ?> text-uppercase mb-1">
                                            <?= htmlspecialchars($stat['title']) ?></div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= htmlspecialchars($stat['value']) ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-<?= $stat['icon'] ?> fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                                <a href="<?= htmlspecialchars($stat['link']) ?>" class="stretched-link"></a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Panel de débogage -->
                <div class="debug-panel">
                    <h5><i class="fas fa-bug"></i> Informations de débogage</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Tables de base de données</h6>
                            <ul class="list-group">
                                <?php
                                if (!empty($all_tables)) {
                                    foreach ($all_tables as $table) {
                                        echo "<li class='list-group-item'>" . htmlspecialchars($table) . "</li>";
                                    }
                                } else {
                                    echo "<li class='list-group-item text-danger'>Erreur lors de la récupération des tables</li>";
                                }
                                ?>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Statut des fonctionnalités</h6>
                            <ul class="list-group">
                                <li class="list-group-item <?= file_exists('form_user.php') ? 'text-success' : 'text-danger' ?>">
                                    Gestion Utilisateurs: <?= file_exists('form_user.php') ? 'Disponible' : 'Fichier manquant' ?>
                                </li>
                                <li class="list-group-item <?= file_exists('form_group.php') ? 'text-success' : 'text-danger' ?>">
                                    Gestion Groupes: <?= file_exists('form_group.php') ? 'Disponible' : 'Fichier manquant' ?>
                                </li>
                                <li class="list-group-item <?= file_exists('form_room.php') ? 'text-success' : 'text-danger' ?>">
                                    Gestion Salles: <?= file_exists('form_room.php') ? 'Disponible' : 'Fichier manquant' ?>
                                </li>
                                <li class="list-group-item <?= file_exists('group_list.php') ? 'text-success' : 'text-danger' ?>">
                                    Liste Groupes: <?= file_exists('group_list.php') ? 'Disponible' : 'Fichier manquant' ?>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
