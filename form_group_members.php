<?php
require 'config.php';
session_start();

// Vérification de la connexion et des permissions
if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit();
}

// Vérification des permissions
// $allowed_roles = ['admin', 'teacher'];
// if (!in_array($_SESSION['role'] ?? '', $allowed_roles)) {
//     header("HTTP/1.1 403 Forbidden");
//     die("Accès réservé aux administrateurs et enseignants");
// }

// Fonctions adaptées à votre structure de base de données
function getGroups($pdo) {
    try {
        $stmt = $pdo->query("SELECT group_id as id, name FROM groups ORDER BY name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des groupes: " . $e->getMessage());
        return [];
    }
}

function getStudents($pdo) {
    try {
        $stmt = $pdo->query("SELECT user_id as id, full_name as name FROM users WHERE role = 'student' ORDER BY full_name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des étudiants: " . $e->getMessage());
        return [];
    }
}

function getGroupMembers($pdo, $group_id) {
    try {
        $stmt = $pdo->prepare("SELECT u.user_id as id, u.full_name as name
                              FROM group_members gm
                              JOIN users u ON gm.user_id = u.user_id
                              WHERE gm.group_id = ?");
        $stmt->execute([$group_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des membres: " . $e->getMessage());
        return [];
    }
}

// Traitement des formulaires
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // AJOUT D'UN MEMBRE
    if (isset($_POST['add_member'])) {
        $group_id = filter_input(INPUT_POST, 'group_id', FILTER_VALIDATE_INT);
        $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

        if (!$group_id || !$user_id) {
            $_SESSION['error'] = "Données invalides";
            header("Location: form_group_members.php");
            exit();
        }

        try {
            // Vérifier si l'utilisateur est déjà dans le groupe
            $check = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?");
            $check->execute([$group_id, $user_id]);

            if ($check->fetchColumn() > 0) {
                $_SESSION['error'] = "L'étudiant est déjà dans ce groupe";
                header("Location: form_group_members.php");
                exit();
            }

            // Ajouter l'association
            $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
            $stmt->execute([$group_id, $user_id]);

            $_SESSION['success'] = "Étudiant ajouté au groupe avec succès";
            header("Location: form_group_members.php");
            exit();
        } catch (PDOException $e) {
            error_log("Erreur d'ajout de membre: " . $e->getMessage());
            $_SESSION['error'] = "Une erreur s'est produite lors de l'ajout";
            header("Location: form_group_members.php");
            exit();
        }
    }

    // SUPPRESSION D'UN MEMBRE
    elseif (isset($_POST['delete_member'])) {
        $group_id = filter_input(INPUT_POST, 'group_id', FILTER_VALIDATE_INT);
        $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

        if (!$group_id || !$user_id) {
            $_SESSION['error'] = "Données invalides";
            header("Location: form_group_members.php");
            exit();
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
            $stmt->execute([$group_id, $user_id]);

            if ($stmt->rowCount() > 0) {
                $_SESSION['success'] = "Étudiant retiré du groupe avec succès";
            } else {
                $_SESSION['error'] = "Aucun étudiant trouvé avec ces identifiants";
            }
            header("Location: form_group_members.php");
            exit();
        } catch (PDOException $e) {
            error_log("Erreur de suppression de membre: " . $e->getMessage());
            $_SESSION['error'] = "Une erreur s'est produite lors de la suppression";
            header("Location: form_group_members.php");
            exit();
        }
    }

    // MISE À JOUR D'UN MEMBRE
    elseif (isset($_POST['update_member'])) {
        $old_group_id = filter_input(INPUT_POST, 'old_group_id', FILTER_VALIDATE_INT);
        $new_group_id = filter_input(INPUT_POST, 'new_group_id', FILTER_VALIDATE_INT);
        $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

        if (!$old_group_id || !$new_group_id || !$user_id) {
            $_SESSION['error'] = "Données invalides";
            header("Location: form_group_members.php");
            exit();
        }

        try {
            // Vérifier si l'utilisateur existe dans l'ancien groupe
            $check = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?");
            $check->execute([$old_group_id, $user_id]);

            if ($check->fetchColumn() == 0) {
                $_SESSION['error'] = "L'étudiant n'est pas dans le groupe spécifié";
                header("Location: form_group_members.php");
                exit();
            }

            // Vérifier si l'utilisateur est déjà dans le nouveau groupe
            $check_new = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?");
            $check_new->execute([$new_group_id, $user_id]);

            if ($check_new->fetchColumn() > 0) {
                $_SESSION['error'] = "L'étudiant est déjà dans le groupe de destination";
                header("Location: form_group_members.php");
                exit();
            }

            // Mettre à jour le groupe
            $stmt = $pdo->prepare("UPDATE group_members SET group_id = ? WHERE group_id = ? AND user_id = ?");
            $stmt->execute([$new_group_id, $old_group_id, $user_id]);

            $_SESSION['success'] = "Groupe de l'étudiant mis à jour avec succès";
            header("Location: form_group_members.php");
            exit();
        } catch (PDOException $e) {
            error_log("Erreur de mise à jour de membre: " . $e->getMessage());
            $_SESSION['error'] = "Une erreur s'est produite lors de la mise à jour";
            header("Location: form_group_members.php");
            exit();
        }
    }
}

// Récupération des données pour l'affichage
$groups = getGroups($pdo);
$students = getStudents($pdo);
$current_members = isset($_GET['view_group']) ? getGroupMembers($pdo, (int)$_GET['view_group']) : [];
$selected_group = isset($_GET['view_group']) ? (int)$_GET['view_group'] : null;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des membres de groupe - Edu-Scheduler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #1cc88a;
            --dark-bg: #1e1e2f;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f8f9fc;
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

        .table-hover tbody tr:hover {
            background-color: rgba(78, 115, 223, 0.05);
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

        .alert {
            border-radius: 8px;
            border: none;
        }

        .form-select, .form-control {
            border-radius: 6px;
            padding: 10px;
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
                        <span class="badge bg-info"><?= ucfirst($_SESSION['role'] ?? 'utilisateur') ?></span>
                    </div>

                    <ul class="nav flex-column px-2">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="form_user.php">
                                <i class="fas fa-users-cog"></i> Gestion Utilisateurs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="form_group.php">
                                <i class="fas fa-users"></i> Gestion Groupes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="form_group_members.php">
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
                    <h1 class="h2">Gestion des membres de groupe</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="dashboard.php" class="btn btn-sm btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                    </div>
                </div>

                <!-- Messages d'alerte -->
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($_SESSION['error']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($_SESSION['success']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <div class="row">
                    <!-- Formulaire d'ajout -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-user-plus me-2"></i>Ajouter un étudiant à un groupe</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="add_member" value="1">
                                    <div class="mb-3">
                                        <label class="form-label">Groupe</label>
                                        <select name="group_id" class="form-select" required>
                                            <option value="">Sélectionnez un groupe</option>
                                            <?php foreach ($groups as $group): ?>
                                                <option value="<?= $group['id'] ?>"><?= htmlspecialchars($group['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Étudiant</label>
                                        <select name="user_id" class="form-select" required>
                                            <option value="">Sélectionnez un étudiant</option>
                                            <?php foreach ($students as $student): ?>
                                                <option value="<?= $student['id'] ?>">
                                                    <?= htmlspecialchars($student['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-plus-circle me-1"></i> Ajouter
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Formulaire de retrait -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-user-minus me-2"></i>Retirer un étudiant d'un groupe</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="delete_member" value="1">
                                    <div class="mb-3">
                                        <label class="form-label">Groupe</label>
                                        <select name="group_id" class="form-select" required>
                                            <option value="">Sélectionnez un groupe</option>
                                            <?php foreach ($groups as $group): ?>
                                                <option value="<?= $group['id'] ?>"><?= htmlspecialchars($group['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Étudiant</label>
                                        <select name="user_id" class="form-select" required>
                                            <option value="">Sélectionnez un étudiant</option>
                                            <?php foreach ($students as $student): ?>
                                                <option value="<?= $student['id'] ?>">
                                                    <?= htmlspecialchars($student['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-danger w-100">
                                        <i class="fas fa-trash-alt me-1"></i> Retirer
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Formulaire de changement -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-exchange-alt me-2"></i>Changer un étudiant de groupe</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="update_member" value="1">
                                    <div class="mb-3">
                                        <label class="form-label">Ancien Groupe</label>
                                        <select name="old_group_id" class="form-select" required>
                                            <option value="">Sélectionnez un groupe</option>
                                            <?php foreach ($groups as $group): ?>
                                                <option value="<?= $group['id'] ?>"><?= htmlspecialchars($group['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Nouveau Groupe</label>
                                        <select name="new_group_id" class="form-select" required>
                                            <option value="">Sélectionnez un groupe</option>
                                            <?php foreach ($groups as $group): ?>
                                                <option value="<?= $group['id'] ?>"><?= htmlspecialchars($group['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Étudiant</label>
                                        <select name="user_id" class="form-select" required>
                                            <option value="">Sélectionnez un étudiant</option>
                                            <?php foreach ($students as $student): ?>
                                                <option value="<?= $student['id'] ?>">
                                                    <?= htmlspecialchars($student['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-sync-alt me-1"></i> Mettre à jour
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Liste des membres -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-list me-2"></i>Membres actuels d'un groupe</h5>
                            </div>
                            <div class="card-body">
                                <form method="GET" action="form_group_members.php" class="mb-3">
                                    <div class="mb-3">
                                        <label class="form-label">Sélectionnez un groupe</label>
                                        <select name="view_group" class="form-select" onchange="this.form.submit()">
                                            <option value="">Sélectionnez un groupe</option>
                                            <?php foreach ($groups as $group): ?>
                                                <option value="<?= $group['id'] ?>" <?= $selected_group === $group['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($group['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </form>

                                <?php if (!empty($current_members)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Nom complet</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($current_members as $member): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($member['name']) ?></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-outline-danger"
                                                                    data-bs-toggle="tooltip"
                                                                    title="Retirer du groupe"
                                                                    onclick="confirmRemove(<?= $selected_group ?>, <?= $member['id'] ?>, '<?= htmlspecialchars($member['name']) ?>')">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php elseif ($selected_group): ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i> Aucun membre dans ce groupe.
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-secondary">
                                        <i class="fas fa-arrow-up me-2"></i> Sélectionnez un groupe pour voir ses membres.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Formulaire caché pour suppression rapide -->
    <form id="quickRemoveForm" method="POST" style="display: none;">
        <input type="hidden" name="delete_member" value="1">
        <input type="hidden" id="remove_group_id" name="group_id">
        <input type="hidden" id="remove_user_id" name="user_id">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Activation des tooltips Bootstrap
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })

        // Confirmation de suppression
        function confirmRemove(groupId, userId, userName) {
            if (confirm(`Êtes-vous sûr de vouloir retirer ${userName} de ce groupe ?`)) {
                document.getElementById('remove_group_id').value = groupId;
                document.getElementById('remove_user_id').value = userId;
                document.getElementById('quickRemoveForm').submit();
            }
        }

        // Focus sur le premier champ des formulaires
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                const firstInput = form.querySelector('select, input');
                if (firstInput) {
                    firstInput.focus();
                }
            });
        });
    </script>
</body>
</html>
