<?php
require 'config.php';
session_start();

// Vérification de l'authentification et des permissions
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

// Vérification des permissions (seuls admin et teacher peuvent gérer les users)
//$allowed_roles = ['admin', 'teacher'];
//if (!in_array($_SESSION['role'], $allowed_roles)) {
  //  header("HTTP/1.1 403 Forbidden");
    //die("Accès réservé aux administrateurs et enseignants");
//}

// Génération d'un token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Récupération des groupes pour les selects
try {
    $groups_stmt = $pdo->query("SELECT group_id, name FROM groups ORDER BY name");
    $groups = $groups_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors du chargement des groupes: " . $e->getMessage());
    $groups = [];
}

// Récupération des utilisateurs avec leurs groupes
try {
    $users_stmt = $pdo->query("
        SELECT u.user_id, u.username, u.email, u.role, u.current_year, u.specialty,
               g.name as group_name, g.group_id
        FROM users u
        LEFT JOIN group_members gm ON u.user_id = gm.user_id
        LEFT JOIN groups g ON gm.group_id = g.group_id
        ORDER BY u.username
    ");
    $users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors du chargement des utilisateurs: " . $e->getMessage());
    $users = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des utilisateurs - Edu-Scheduler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #1cc88a;
            --dark-bg: #1e1e2f;
            --light-bg: #f8f9fc;
        }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: var(--light-bg);
            color: #333;
            min-height: 100vh;
        }
        
        .sidebar {
            background: linear-gradient(180deg, var(--dark-bg) 0%, #2a2a3a 100%);
            color: white;
            min-height: 100vh;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 5px;
            margin: 5px 0;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .main-content {
            padding: 20px;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .table th {
            background-color: #f8f9fa;
            border-top: none;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border: none;
        }
        
        .btn-danger {
            background-color: #e74a3b;
            border: none;
        }
        
        .btn-success {
            background-color: var(--secondary-color);
            border: none;
        }
        
        .alert {
            border-radius: 8px;
            border: none;
        }
        
        .theme-toggle {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--primary-color);
            color: white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .badge-role {
            font-size: 0.8em;
            padding: 0.35em 0.65em;
        }
        
        .badge-admin {
            background-color: #e74a3b;
        }
        
        .badge-teacher {
            background-color: #36b9cc;
        }
        
        .badge-student {
            background-color: #1cc88a;
        }
        
        .badge-user {
            background-color: #6c757d;
        }
        
        .action-buttons .btn {
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse p-0">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4 py-3">
                        <h4 class="text-white">Edu-Scheduler</h4>
                        <span class="badge bg-info"><?= ucfirst($_SESSION['role']) ?></span>
                    </div>

                    <ul class="nav flex-column px-2">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="form_user.php">
                                <i class="fas fa-users-cog"></i> Gestion Utilisateurs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="form_group.php">
                                <i class="fas fa-users"></i> Gestion Groupes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="form_group_members.php">
                                <i class="fas fa-user-friends"></i> Membres de groupe
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="form_teacher.php">
                                <i class="fas fa-chalkboard-teacher"></i> Gestion Enseignants
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="form_subject.php">
                                <i class="fas fa-book"></i> Gestion Matières
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="form_room.php">
                                <i class="fas fa-door-open"></i> Gestion Salles
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="form_schedule.php">
                                <i class="fas fa-calendar-alt"></i> Planning
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="?logout=1">
                                <i class="fas fa-sign-out-alt"></i> Déconnexion
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Gestion des utilisateurs</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="dashboard.php" class="btn btn-sm btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                    </div>
                </div>

                <!-- Messages d'alerte -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($_GET['success']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($_GET['error']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Formulaire d'ajout -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-user-plus me-2"></i>Ajouter un utilisateur</h5>
                    </div>
                    <div class="card-body">
                        <form action="insert_user.php" method="POST" id="userForm">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Nom d'utilisateur *</label>
                                        <input type="text" class="form-control" id="username" name="username" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Mot de passe *</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                        <div class="form-text">Minimum 8 caractères avec lettres et chiffres</div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="role" class="form-label">Rôle *</label>
                                        <select class="form-select" id="role" name="role" required>
                                            <option value="">-- Sélectionner --</option>
                                            <option value="user">Utilisateur</option>
                                            <option value="admin">Administrateur</option>
                                            <option value="teacher">Enseignant</option>
                                            <option value="student">Étudiant</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="current_year" class="form-label">Année courante</label>
                                        <select class="form-select" id="current_year" name="current_year">
                                            <option value="">-- Sélectionner --</option>
                                            <option value="1A">1ère Année</option>
                                            <option value="2A">2ème Année</option>
                                            <option value="3A">3ème Année</option>
                                            <option value="4A">4ème Année</option>
                                            <option value="5A">5ème Année</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="specialty" class="form-label">Spécialité</label>
                                        <select class="form-select" id="specialty" name="specialty">
                                            <option value="">-- Sélectionner --</option>
                                            <option value="RT">Réseaux et Télécommunications (RT)</option>
                                            <option value="ESE">Électronique des Systèmes Embarqués (ESE)</option>
                                            <option value="INS">Informatique et Systèmes (INS)</option>
                                            <option value="IB">Informatique et Business (IB)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="group_id" class="form-label">Groupe</label>
                                        <select class="form-select" id="group_id" name="group_id">
                                            <option value="">-- Aucun groupe --</option>
                                            <?php foreach ($groups as $group): ?>
                                                <option value="<?= htmlspecialchars($group['group_id']) ?>">
                                                    <?= htmlspecialchars($group['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-plus-circle me-1"></i> Ajouter l'utilisateur
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Liste des utilisateurs -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-users me-2"></i>Liste des utilisateurs</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($users)): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nom d'utilisateur</th>
                                            <th>Email</th>
                                            <th>Rôle</th>
                                            <th>Année</th>
                                            <th>Spécialité</th>
                                            <th>Groupe</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($user['user_id']) ?></td>
                                                <td><?= htmlspecialchars($user['username']) ?></td>
                                                <td><?= htmlspecialchars($user['email']) ?></td>
                                                <td>
                                                    <span class="badge badge-role badge-<?= $user['role'] ?>">
                                                        <?= htmlspecialchars($user['role']) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($user['current_year'] ?? 'N/A') ?></td>
                                                <td><?= htmlspecialchars($user['specialty'] ?? 'N/A') ?></td>
                                                <td><?= htmlspecialchars($user['group_name'] ?? 'Aucun') ?></td>
                                                <td class="action-buttons">
                                                    <a href="edit_user.php?id=<?= htmlspecialchars($user['user_id']) ?>" 
                                                       class="btn btn-sm btn-primary" title="Modifier">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form method="post" action="delete_user.php" style="display:inline;"
                                                          onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                        <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['user_id']) ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Supprimer">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i> Aucun utilisateur enregistré.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Bouton de changement de thème -->
    <button class="theme-toggle" onclick="toggleTheme()">
        <i class="fas fa-moon"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fonction pour basculer entre les thèmes clair/sombre
        function toggleTheme() {
            document.body.classList.toggle("dark-mode");
            localStorage.setItem("theme", document.body.classList.contains("dark-mode") ? "dark" : "light");
            
            // Changer l'icône
            const icon = document.querySelector('.theme-toggle i');
            if (document.body.classList.contains("dark-mode")) {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            } else {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
            }
        }
        
        // Appliquer le thème sauvegardé au chargement
        window.addEventListener('DOMContentLoaded', (event) => {
            if (localStorage.getItem("theme") === "dark") {
                document.body.classList.add("dark-mode");
                const icon = document.querySelector('.theme-toggle i');
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            }
            
            // Validation du formulaire
            document.getElementById('userForm').addEventListener('submit', function(e) {
                const password = document.getElementById('password').value;
                if (password.length < 8 || !/(?=.*[a-zA-Z])(?=.*[0-9])/.test(password)) {
                    e.preventDefault();
                    alert('Le mot de passe doit contenir au moins 8 caractères avec des lettres et des chiffres');
                    return false;
                }
            });
            
            // Afficher/masquer les champs en fonction du rôle
            document.getElementById('role').addEventListener('change', function() {
                const role = this.value;
                const yearField = document.getElementById('current_year');
                const specialtyField = document.getElementById('specialty');
                const groupField = document.getElementById('group_id');
                
                if (role === 'student') {
                    yearField.setAttribute('required', 'required');
                    specialtyField.setAttribute('required', 'required');
                } else {
                    yearField.removeAttribute('required');
                    specialtyField.removeAttribute('required');
                }
            });
        });
    </script>
</body>
</html>
