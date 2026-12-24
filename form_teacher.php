<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require 'config.php';
//session_start();

// Gestion des requêtes POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_teacher'])) {
        // Ajout d'un nouvel enseignant
        $data = [
            'first_name' => trim($_POST['first_name']),
            'last_name' => trim($_POST['last_name']),
            'email' => trim($_POST['email']),
            'specialty' => trim($_POST['specialty']),
            'user_id' => !empty($_POST['user_id']) ? $_POST['user_id'] : null,
            'cours' => (int)($_POST['cours'] ?? 0),
            'td' => (int)($_POST['td'] ?? 0),
            'tp' => (int)($_POST['tp'] ?? 0)
        ];

        try {
            // Syntaxe PostgreSQL pour INSERT
            $columns = implode(', ', array_keys($data));
            $placeholders = implode(', ', array_fill(0, count($data), '?'));
            $stmt = $pdo->prepare("INSERT INTO teachers ($columns) VALUES ($placeholders)");
            $stmt->execute(array_values($data));
            header("Location: form_teacher.php?success=Enseignant ajouté");
            exit();
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    } elseif (isset($_POST['update_teacher'])) {
        // Mise à jour d'un enseignant existant
        $data = [
            'first_name' => trim($_POST['first_name']),
            'last_name' => trim($_POST['last_name']),
            'email' => trim($_POST['email']),
            'specialty' => trim($_POST['specialty']),
            'user_id' => !empty($_POST['user_id']) ? $_POST['user_id'] : null,
            'cours' => (int)($_POST['cours'] ?? 0),
            'td' => (int)($_POST['td'] ?? 0),
            'tp' => (int)($_POST['tp'] ?? 0),
            'teacher_id' => $_POST['teacher_id']
        ];

        try {
            // Syntaxe PostgreSQL pour UPDATE
            $updates = [];
            foreach ($data as $key => $value) {
                if ($key !== 'teacher_id') {
                    $updates[] = "$key = ?";
                }
            }
            $values = array_values($data);
            $values[] = $data['teacher_id']; // Pour le WHERE
            
            $stmt = $pdo->prepare("UPDATE teachers SET " . implode(', ', $updates) . " WHERE teacher_id = ?");
            $stmt->execute($values);
            header("Location: form_teacher.php?success=Enseignant modifié");
            exit();
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    } elseif (isset($_POST['delete_teacher'])) {
        // Suppression d'un enseignant
        $teacher_id = $_POST['teacher_id'];

        try {
            $stmt = $pdo->prepare("DELETE FROM teachers WHERE teacher_id = ?");
            $stmt->execute([$teacher_id]);
            header("Location: form_teacher.php?success=Enseignant supprimé");
            exit();
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// Récupération des enseignants et utilisateurs disponibles
try {
    $teachers = $pdo->query("
        SELECT t.*, u.username 
        FROM teachers t 
        LEFT JOIN users u ON t.user_id = u.user_id 
        ORDER BY t.last_name, t.first_name
    ")->fetchAll();

    $available_users = $pdo->query("
        SELECT user_id, username 
        FROM users 
        WHERE role = 'teacher' 
        AND user_id NOT IN (
            SELECT user_id FROM teachers WHERE user_id IS NOT NULL
        )
    ")->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur de base de données: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduManager Pro | Gestion des Enseignants</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4e73df;
            --secondary: #6f42c1;
            --success: #1cc88a;
            --info: #36b9cc;
            --warning: #f6c23e;
            --danger: #e74a3b;
            --light: #f8f9fc;
            --dark: #5a5c69;
            --gradient-primary: linear-gradient(180deg, #4e73df 10%, #224abe 100%);
            --gradient-success: linear-gradient(180deg, #1cc88a 10%, #13855c 100%);
            --gradient-warning: linear-gradient(180deg, #f6c23e 10%, #dda20a 100%);
            --gradient-danger: linear-gradient(180deg, #e74a3b 10%, #be2617 100%);
            --shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            color: #4a4a4a;
        }

        .navbar-brand {
            font-weight: 700;
            letter-spacing: 1px;
            color: var(--primary) !important;
        }

        .sidebar {
            background: var(--gradient-primary);
            color: white;
            height: 100vh;
            position: fixed;
            box-shadow: var(--shadow);
            transition: all 0.3s;
        }

        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-left: 3px solid transparent;
            padding: 0.8rem 1rem;
            margin: 0.2rem 0;
            transition: all 0.3s;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-left: 3px solid white;
        }

        .sidebar .nav-link i {
            width: 25px;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s;
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: var(--shadow);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 2rem rgba(58, 59, 69, 0.25);
        }

        .card-header {
            background: var(--gradient-primary);
            color: white;
            border-radius: 10px 10px 0 0 !important;
            padding: 1rem 1.5rem;
        }

        .teacher-card {
            transition: all 0.3s;
            border-left: 4px solid var(--primary);
            overflow: hidden;
        }

        .teacher-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .teacher-card .card-header {
            background: var(--gradient-primary);
            padding: 0.8rem;
        }

        .teacher-image {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .badge-hours {
            min-width: 60px;
            font-size: 0.8rem;
            padding: 0.5rem;
            border-radius: 20px;
        }

        .stats-card {
            text-align: center;
            padding: 1.5rem;
            color: white;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .stats-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            opacity: 0.9;
        }

        .stats-card h2 {
            font-size: 2rem;
            margin: 0;
        }

        .stats-card p {
            margin: 0;
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .stats-1 { background: var(--gradient-primary); }
        .stats-2 { background: var(--gradient-success); }
        .stats-3 { background: var(--gradient-warning); }
        .stats-4 { background: var(--gradient-danger); }

        .btn-primary {
            background: var(--gradient-primary);
            border: none;
        }

        .btn-success {
            background: var(--gradient-success);
            border: none;
        }

        .btn-warning {
            background: var(--gradient-warning);
            border: none;
        }

        .btn-danger {
            background: var(--gradient-danger);
            border: none;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
        }

        .animated-border {
            position: relative;
        }

        .animated-border::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .animated-border:focus::after {
            width: 100%;
        }

        .floating-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--gradient-primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 5px 20px rgba(78, 115, 223, 0.4);
            z-index: 1000;
            transition: all 0.3s;
        }

        .floating-btn:hover {
            transform: scale(1.1) rotate(90deg);
            box-shadow: 0 8px 25px rgba(78, 115, 223, 0.6);
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            padding-left: 40px;
            border-radius: 20px;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 12px;
            color: #aaa;
        }

        /* Animation d'entrée */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-in {
            animation: fadeIn 0.6s ease forwards;
        }

        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 80px;
                text-align: center;
            }
            .sidebar .nav-link span {
                display: none;
            }
            .main-content {
                margin-left: 80px;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-graduation-cap me-2"></i>EduManager Pro
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i> Administrateur
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i>Paramètres</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar d-none d-md-block p-0">
                <div class="p-4 text-center">
                    <h5 class="text-white mb-0">Navigation</h5>
                </div>
                <hr class="mt-0 mb-2 mx-4 bg-white">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="#">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <span>Enseignants</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-users"></i>
                            <span>Étudiants</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-book"></i>
                            <span>Cours</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Emploi du temps</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-chart-bar"></i>
                            <span>Statistiques</span>
                        </a>
                    </li>
                    <li class="nav-item mt-4">
                        <a class="nav-link" href="#">
                            <i class="fas fa-cog"></i>
                            <span>Paramètres</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0"><i class="fas fa-chalkboard-teacher me-2"></i>Gestion des Enseignants</h2>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" placeholder="Rechercher un enseignant...">
                    </div>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show animate-in">
                        <?= htmlspecialchars($_GET['success']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show animate-in">
                        <?= htmlspecialchars($error) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4 animate-in delay-1">
                        <div class="stats-card stats-1">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <h2><?= count($teachers) ?></h2>
                            <p>Enseignants</p>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4 animate-in delay-2">
                        <div class="stats-card stats-2">
                            <i class="fas fa-book-open"></i>
                            <h2><?= array_sum(array_column($teachers, 'cours')) ?></h2>
                            <p>Heures de Cours</p>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4 animate-in delay-3">
                        <div class="stats-card stats-3">
                            <i class="fas fa-link"></i>
                            <h2><?= count(array_filter($teachers, function($t) { return !empty($t['user_id']); })) ?></h2>
                            <p>Comptes Liés</p>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4 animate-in delay-4">
                        <div class="stats-card stats-4">
                            <i class="fas fa-graduation-cap"></i>
                            <h2><?= count(array_unique(array_column($teachers, 'specialty'))) ?></h2>
                            <p>Spécialités</p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card mb-4 animate-in">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Liste des Enseignants</h5>
                                <span class="badge bg-light text-dark"><?= count($teachers) ?> au total</span>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php if (!empty($teachers)): ?>
                                        <?php foreach ($teachers as $teacher): ?>
                                        <div class="col-md-6 mb-4">
                                            <div class="card teacher-card h-100">
                                                <div class="card-header d-flex justify-content-between align-items-center">
                                                    <h6 class="mb-0 text-white"><?= htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']) ?></h6>
                                                    <span class="badge bg-<?= $teacher['username'] ? 'light' : 'warning' ?> text-dark">
                                                        <?= $teacher['username'] ?: 'Non lié' ?>
                                                    </span>
                                                </div>
                                                <div class="card-body text-center">
                                                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($teacher['first_name'] . ' ' . $teacher['last_name']) ?>&background=4e73df&color=fff&size=80" 
                                                         class="teacher-image mb-3" alt="Photo enseignant">
                                                    <p class="card-text mb-2">
                                                        <i class="fas fa-envelope me-2"></i> <?= htmlspecialchars($teacher['email']) ?>
                                                    </p>
                                                    <p class="card-text mb-3">
                                                        <i class="fas fa-tag me-2"></i> <?= htmlspecialchars($teacher['specialty']) ?>
                                                    </p>
                                                    <div class="d-flex justify-content-around mb-3">
                                                        <span class="badge bg-warning text-dark badge-hours">
                                                            <i class="fas fa-chalkboard"></i> <?= (int)$teacher['cours'] ?>h
                                                        </span>
                                                        <span class="badge bg-info text-dark badge-hours">
                                                            <i class="fas fa-users"></i> <?= (int)$teacher['td'] ?>h
                                                        </span>
                                                        <span class="badge bg-success text-dark badge-hours">
                                                            <i class="fas fa-flask"></i> <?= (int)$teacher['tp'] ?>h
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="card-footer bg-white d-flex justify-content-between">
                                                    <button class="btn btn-sm btn-outline-primary edit-btn"
                                                            data-teacher-id="<?= $teacher['teacher_id'] ?>"
                                                            data-first-name="<?= htmlspecialchars($teacher['first_name']) ?>"
                                                            data-last-name="<?= htmlspecialchars($teacher['last_name']) ?>"
                                                            data-email="<?= htmlspecialchars($teacher['email']) ?>"
                                                            data-specialty="<?= htmlspecialchars($teacher['specialty']) ?>"
                                                            data-user-id="<?= $teacher['user_id'] ?>"
                                                            data-cours="<?= $teacher['cours'] ?>"
                                                            data-td="<?= $teacher['td'] ?>"
                                                            data-tp="<?= $teacher['tp'] ?>">
                                                        <i class="fas fa-edit"></i> Modifier
                                                    </button>
                                                    <form method="post" class="d-inline">
                                                        <input type="hidden" name="teacher_id" value="<?= $teacher['teacher_id'] ?>">
                                                        <button type="submit" name="delete_teacher" class="btn btn-sm btn-outline-danger"
                                                                onclick="return confirm('Confirmer la suppression?')">
                                                            <i class="fas fa-trash"></i> Supprimer
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="col-12">
                                            <div class="alert alert-info text-center">
                                                <i class="fas fa-info-circle me-2"></i> Aucun enseignant trouvé.
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card shadow animate-in delay-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i> Ajouter/Modifier</h5>
                            </div>
                            <div class="card-body">
                                <form method="post" id="teacherForm">
                                    <input type="hidden" name="teacher_id" id="formTeacherId">
                                    <input type="hidden" name="add_teacher" id="formAction" value="1">

                                    <div class="mb-3">
                                        <label class="form-label">Prénom</label>
                                        <input type="text" name="first_name" class="form-control animated-border" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Nom</label>
                                        <input type="text" name="last_name" class="form-control animated-border" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control animated-border" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Spécialité</label>
                                        <input type="text" name="specialty" class="form-control animated-border" required>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-4">
                                            <label class="form-label">Cours (h)</label>
                                            <input type="number" name="cours" class="form-control animated-border" min="0" value="0">
                                        </div>
                                        <div class="col-4">
                                            <label class="form-label">TD (h)</label>
                                            <input type="number" name="td" class="form-control animated-border" min="0" value="0">
                                        </div>
                                        <div class="col-4">
                                            <label class="form-label">TP (h)</label>
                                            <input type="number" name="tp" class="form-control animated-border" min="0" value="0">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Lier à un compte</label>
                                        <select name="user_id" class="form-select animated-border">
                                            <option value="">-- Sélectionner --</option>
                                            <?php foreach ($available_users as $user): ?>
                                                <option value="<?= $user['user_id'] ?>"><?= htmlspecialchars($user['username']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i> Enregistrer
                                        </button>
                                        <button type="button" id="cancelEdit" class="btn btn-outline-secondary" style="display:none;">
                                            <i class="fas fa-times me-2"></i> Annuler
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Action Button -->
    <a href="#" class="floating-btn" data-bs-toggle="modal" data-bs-target="#quickAddModal">
        <i class="fas fa-plus"></i>
    </a>

    <!-- Quick Add Modal -->
    <div class="modal fade" id="quickAddModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Ajout Rapide</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="quickAddForm">
                        <div class="mb-3">
                            <label class="form-label">Nom complet</label>
                            <input type="text" class="form-control" placeholder="Prénom et Nom">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" placeholder="email@exemple.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Spécialité</label>
                            <select class="form-select">
                                <option>Informatique</option>
                                <option>Mathématiques</option>
                                <option>Physique</option>
                                <option>Chimie</option>
                                <option>Langues</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary">Ajouter</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const form = document.getElementById('teacherForm');
                form.elements['teacher_id'].value = this.dataset.teacherId;
                form.elements['first_name'].value = this.dataset.firstName;
                form.elements['last_name'].value = this.dataset.lastName;
                form.elements['email'].value = this.dataset.email;
                form.elements['specialty'].value = this.dataset.specialty;
                form.elements['user_id'].value = this.dataset.userId || '';
                form.elements['cours'].value = this.dataset.cours;
                form.elements['td'].value = this.dataset.td;
                form.elements['tp'].value = this.dataset.tp;

                document.getElementById('formAction').name = 'update_teacher';
                document.getElementById('cancelEdit').style.display = 'block';

                // Animation de défilement
                window.scrollTo({ top: 0, behavior: 'smooth' });
                
                // Animation du formulaire
                form.classList.remove('animate-in');
                setTimeout(() => {
                    form.classList.add('animate-in');
                }, 10);
            });
        });

        document.getElementById('cancelEdit').addEventListener('click', function() {
            const form = document.getElementById('teacherForm');
            form.reset();
            form.elements['teacher_id'].value = '';
            document.getElementById('formAction').name = 'add_teacher';
            this.style.display = 'none';
            
            // Animation du formulaire
            form.classList.remove('animate-in');
            setTimeout(() => {
                form.classList.add('animate-in');
            }, 10);
        });

        // Animation au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.animate-in').forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>
