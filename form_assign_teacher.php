<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'config.php';
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit();
}

// Charger enseignants
try {
    $teachers = $pdo->query("SELECT teacher_id, first_name, last_name FROM teachers ORDER BY last_name, first_name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur DB (teachers): " . $e->getMessage());
}

// Charger matières
try {
    $subjects = $pdo->query("SELECT subject_id, name, code FROM subjects ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur DB (subjects): " . $e->getMessage());
}

// Vérifier les assignations existantes pour éviter les doublons
$existing_assignments = [];
try {
    $stmt = $pdo->query("SELECT teacher_id, subject_id FROM teacher_subjects");
    $existing_assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // La table n'existe peut-être pas encore, on continue
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = $_POST['teacher_id'] ?? '';
    $subject_id = $_POST['subject_id'] ?? '';
    $cours = $_POST['cours'] ?? 0;
    $td = $_POST['td'] ?? 0;
    $tp = $_POST['tp'] ?? 0;

    // Validation
    $errors = [];
    
    if (empty($teacher_id)) {
        $errors[] = "Veuillez sélectionner un enseignant";
    }
    
    if (empty($subject_id)) {
        $errors[] = "Veuillez sélectionner une matière";
    }
    
    // Vérifier si l'assignation existe déjà
    foreach ($existing_assignments as $assignment) {
        if ($assignment['teacher_id'] == $teacher_id && $assignment['subject_id'] == $subject_id) {
            $errors[] = "Cette assignation existe déjà";
            break;
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO teacher_subjects (teacher_id, subject_id, cours, td, tp) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$teacher_id, $subject_id, $cours, $td, $tp]);
            
            $success_message = "Assignation créée avec succès !";
            // Réinitialiser le formulaire
            $_POST = [];
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de l'assignation : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Assigner Enseignant-Matière | Edu-Scheduler</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, sans-serif;
            padding: 20px;
        }

        .form-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
        }

        .form-header {
            background: linear-gradient(135deg, var(--primary-color), #667eea);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .form-header h1 {
            font-weight: 700;
            margin: 0;
            font-size: 2.2rem;
        }

        .form-header .subtitle {
            opacity: 0.9;
            margin-top: 10px;
        }

        .form-body {
            padding: 40px;
        }

        .form-section {
            margin-bottom: 30px;
            padding: 25px;
            background: #f8f9fc;
            border-radius: 15px;
            border-left: 4px solid var(--primary-color);
        }

        .form-section h5 {
            color: var(--primary-color);
            margin-bottom: 20px;
            font-weight: 600;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 2px solid #e3e6f0;
            border-radius: 10px;
            padding: 12px 15px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
            transform: translateY(-2px);
        }

        .hours-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .hour-input {
            text-align: center;
        }

        .hour-input label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark-color);
        }

        .hour-input input {
            text-align: center;
            font-weight: 600;
        }

        .cours-input { border-left: 4px solid var(--primary-color); }
        .td-input { border-left: 4px solid var(--warning-color); }
        .tp-input { border-left: 4px solid var(--success-color); }

        .btn-submit {
            background: linear-gradient(135deg, var(--success-color), #20c997);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 20px;
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(28, 200, 138, 0.3);
        }

        .btn-back {
            background: transparent;
            color: var(--dark-color);
            border: 2px solid #e3e6f0;
            padding: 10px 20px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 25px;
        }

        .teacher-card, .subject-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border: 2px solid transparent;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .teacher-card:hover, .subject-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .teacher-card.selected, .subject-card.selected {
            border-color: var(--success-color);
            background: #f8fff9;
        }

        .stats-preview {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-top: 20px;
            text-align: center;
        }

        .total-hours {
            font-size: 2rem;
            font-weight: 700;
            margin: 10px 0;
        }

        @media (max-width: 768px) {
            .form-body {
                padding: 20px;
            }
            
            .hours-grid {
                grid-template-columns: 1fr;
            }
            
            .form-header h1 {
                font-size: 1.8rem;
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
    <div class="form-container">
        <div class="glass-card animate__animated animate__fadeInUp">
            <!-- Header -->
            <div class="form-header">
                <h1><i class="fas fa-link me-2"></i>Assigner Enseignant-Matière</h1>
                <p class="subtitle">Créez une nouvelle association entre un enseignant et une matière</p>
            </div>

            <!-- Messages -->
            <div class="form-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i>Erreurs</h5>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <h5><i class="fas fa-check-circle me-2"></i>Succès</h5>
                        <?= htmlspecialchars($success_message) ?>
                        <div class="mt-3">
                            <a href="view_teacher_subjects.php" class="btn btn-sm btn-light me-2">
                                <i class="fas fa-list me-1"></i>Voir les assignations
                            </a>
                            <a href="form_assign_teacher.php" class="btn btn-sm btn-outline-light">
                                <i class="fas fa-plus me-1"></i>Nouvelle assignation
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="assignmentForm">
                    <!-- Section Enseignant -->
                    <div class="form-section fade-in">
                        <h5><i class="fas fa-chalkboard-teacher me-2"></i>Sélection de l'Enseignant</h5>
                        <div class="mb-3">
                            <label class="form-label">Enseignant *</label>
                            <select name="teacher_id" class="form-select" required id="teacherSelect">
                                <option value="">-- Choisir un enseignant --</option>
                                <?php foreach ($teachers as $t): ?>
                                    <option value="<?= htmlspecialchars($t['teacher_id']) ?>" 
                                        <?= ($_POST['teacher_id'] ?? '') == $t['teacher_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($t['last_name'] . " " . $t['first_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Section Matière -->
                    <div class="form-section fade-in" style="animation-delay: 0.1s">
                        <h5><i class="fas fa-book me-2"></i>Sélection de la Matière</h5>
                        <div class="mb-3">
                            <label class="form-label">Matière *</label>
                            <select name="subject_id" class="form-select" required id="subjectSelect">
                                <option value="">-- Choisir une matière --</option>
                                <?php foreach ($subjects as $s): ?>
                                    <option value="<?= htmlspecialchars($s['subject_id']) ?>" 
                                        <?= ($_POST['subject_id'] ?? '') == $s['subject_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['code']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Section Volumes Horaires -->
                    <div class="form-section fade-in" style="animation-delay: 0.2s">
                        <h5><i class="fas fa-clock me-2"></i>Volumes Horaires</h5>
                        <div class="hours-grid">
                            <div class="hour-input cours-input">
                                <label><i class="fas fa-chalkboard text-primary me-1"></i>Cours (CM)</label>
                                <input type="number" name="cours" class="form-control" min="0" max="100" 
                                       value="<?= htmlspecialchars($_POST['cours'] ?? '0') ?>" 
                                       onchange="updateTotalHours()">
                            </div>
                            <div class="hour-input td-input">
                                <label><i class="fas fa-users text-warning me-1"></i>TD</label>
                                <input type="number" name="td" class="form-control" min="0" max="100" 
                                       value="<?= htmlspecialchars($_POST['td'] ?? '0') ?>" 
                                       onchange="updateTotalHours()">
                            </div>
                            <div class="hour-input tp-input">
                                <label><i class="fas fa-flask text-success me-1"></i>TP</label>
                                <input type="number" name="tp" class="form-control" min="0" max="100" 
                                       value="<?= htmlspecialchars($_POST['tp'] ?? '0') ?>" 
                                       onchange="updateTotalHours()">
                            </div>
                        </div>
                        
                        <!-- Aperçu du total -->
                        <div class="stats-preview">
                            <small>Total d'heures assignées</small>
                            <div class="total-hours" id="totalHours">0h</div>
                            <small>Cours + TD + TP</small>
                        </div>
                    </div>

                    <!-- Boutons -->
                    <div class="d-flex gap-3 mt-4">
                        <a href="view_teacher_subjects.php" class="btn btn-back">
                            <i class="fas fa-arrow-left me-2"></i>Retour
                        </a>
                        <button type="submit" class="btn btn-submit flex-grow-1">
                            <i class="fas fa-link me-2"></i>Créer l'Assignation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateTotalHours() {
            const cours = parseInt(document.querySelector('input[name="cours"]').value) || 0;
            const td = parseInt(document.querySelector('input[name="td"]').value) || 0;
            const tp = parseInt(document.querySelector('input[name="tp"]').value) || 0;
            const total = cours + td + tp;
            document.getElementById('totalHours').textContent = total + 'h';
        }

        // Calcul initial
        updateTotalHours();

        // Validation en temps réel
        document.getElementById('assignmentForm').addEventListener('submit', function(e) {
            const teacher = document.getElementById('teacherSelect').value;
            const subject = document.getElementById('subjectSelect').value;
            const total = parseInt(document.getElementById('totalHours').textContent);
            
            if (!teacher || !subject) {
                e.preventDefault();
                alert('Veuillez sélectionner un enseignant et une matière');
                return;
            }
            
            if (total === 0) {
                if (!confirm('Le total d\'heures est de 0. Voulez-vous continuer ?')) {
                    e.preventDefault();
                }
            }
        });

        // Animation des sélections
        document.querySelectorAll('.form-select').forEach(select => {
            select.addEventListener('change', function() {
                this.style.transform = 'scale(1.02)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 200);
            });
        });
    </script>
</body>
</html>

