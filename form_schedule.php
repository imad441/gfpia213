<?php
require 'config.php';

// Récupération des données depuis la BDD
try {
    $subjects = $pdo->query("SELECT subject_id, name, code FROM subjects ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $rooms = $pdo->query("SELECT room_id, name FROM rooms ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $groups = $pdo->query("SELECT group_id, name FROM groups ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $teachers = $pdo->query("SELECT teacher_id, first_name, last_name FROM teachers ORDER BY first_name, last_name")->fetchAll(PDO::FETCH_ASSOC);

    $schedules = $pdo->query("
        SELECT s.schedule_id,
               sub.name AS subject,
               r.name AS room,
               g.name AS grp,
               CONCAT(t.first_name, ' ', t.last_name) AS teacher,
               s.start_time, s.end_time,
               s.year, s.specialty
        FROM schedules s
        LEFT JOIN subjects sub ON s.subject_id = sub.subject_id
        LEFT JOIN rooms r ON s.room_id = r.room_id
        LEFT JOIN groups g ON s.group_id = g.group_id
        LEFT JOIN teachers t ON s.teacher_id = t.teacher_id
        ORDER BY s.start_time DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduSchedule Pro | Planification des cours</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --accent: #4cc9f0;
            --light: #f8f9fa;
            --dark: #212529;
            --success: #4ade80;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gradient: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            --shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --radius: 12px;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            color: var(--dark);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            background: var(--gradient);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .card {
            border: none;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
        }
        
        .card-header {
            background: var(--gradient);
            color: white;
            font-weight: 600;
            border: none;
            padding: 1rem 1.5rem;
        }
        
        .btn-primary {
            background: var(--gradient);
            border: none;
            border-radius: 50px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(76, 201, 240, 0.2);
        }
        
        .table {
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .table thead th {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 1rem;
            font-weight: 600;
        }
        
        .table tbody tr {
            transition: background-color 0.2s ease;
        }
        
        .table tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .badge-upcoming {
            background-color: rgba(76, 201, 240, 0.2);
            color: #0ea5e9;
        }
        
        .badge-ongoing {
            background-color: rgba(74, 222, 128, 0.2);
            color: #10b981;
        }
        
        .badge-completed {
            background-color: rgba(100, 116, 139, 0.2);
            color: #64748b;
        }
        
        .hero-section {
            background: var(--gradient);
            color: white;
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: "";
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }
        
        .stat-card {
            text-align: center;
            padding: 1.5rem;
            border-radius: var(--radius);
            background: white;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--gradient);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .stat-label {
            color: #64748b;
            font-weight: 600;
        }
        
        .floating-action-btn {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--gradient);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.3);
            z-index: 1000;
            transition: all 0.3s ease;
            border: none;
        }
        
        .floating-action-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 15px 30px rgba(67, 97, 238, 0.4);
        }
        
        .schedule-item {
            border-left: 4px solid var(--primary);
            padding: 1rem;
            margin-bottom: 1rem;
            background: white;
            border-radius: 0 var(--radius) var(--radius) 0;
            transition: all 0.3s ease;
        }
        
        .schedule-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow);
        }
        
        .schedule-time {
            font-weight: 600;
            color: var(--primary);
        }
        
        .schedule-subject {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .schedule-details {
            color: #64748b;
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .hero-section {
                padding: 1.5rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .floating-action-btn {
                bottom: 1rem;
                right: 1rem;
                width: 50px;
                height: 50px;
                font-size: 1.25rem;
            }
        }
        
        /* Animation for form submission */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .pulse {
            animation: pulse 0.5s ease-in-out;
        }
        
        .btn-danger {
            background: var(--danger);
            border: none;
            border-radius: 6px;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(239, 68, 68, 0.3);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-calendar-alt me-2"></i>EduSchedule Pro
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="#"><i class="fas fa-tachometer-alt me-1"></i> Tableau de bord</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="fas fa-calendar me-1"></i> Calendrier</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="fas fa-door-open me-1"></i> Salles</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="fas fa-chalkboard-teacher me-1"></i> Enseignants</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- Hero Section -->
        <div class="hero-section">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold">Planification des cours</h1>
                    <p class="lead mb-0">Créez et gérez facilement votre emploi du temps académique</p>
                </div>
                <div class="col-md-4 text-end">
                    <i class="fas fa-calendar-plus fa-4x opacity-75"></i>
                </div>
            </div>
        </div>

        <!-- Stats Section -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card shadow-sm">
                    <div class="stat-number"><?= count($schedules) ?></div>
                    <div class="stat-label">Cours planifiés</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card shadow-sm">
                    <div class="stat-number"><?= count($rooms) ?></div>
                    <div class="stat-label">Salles disponibles</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card shadow-sm">
                    <div class="stat-number"><?= count($teachers) ?></div>
                    <div class="stat-label">Enseignants</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card shadow-sm">
                    <div class="stat-number"><?= count($groups) ?></div>
                    <div class="stat-label">Groupes</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Form Section -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-plus-circle me-2"></i>Créer un nouveau cours</span>
                    </div>
                    <div class="card-body p-4">
                        <!-- Message succès ou erreur -->
                        <?php if (isset($_GET['success'])): ?>
                            <div class="alert alert-success d-flex align-items-center pulse" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <div><?= htmlspecialchars($_GET['success']) ?></div>
                            </div>
                        <?php elseif (isset($_GET['error'])): ?>
                            <div class="alert alert-danger d-flex align-items-center" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <div><?= htmlspecialchars($_GET['error']) ?></div>
                            </div>
                        <?php endif; ?>

                        <!-- Formulaire -->
                        <form method="POST" action="insert_schedule.php" id="scheduleForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Matière <span class="text-danger">*</span></label>
                                    <select name="subject_id" class="form-select" required>
                                        <option value="">-- Choisir une matière --</option>
                                        <?php foreach ($subjects as $s): ?>
                                            <option value="<?= $s['subject_id'] ?>">
                                                <?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['code']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Salle <span class="text-danger">*</span></label>
                                    <select name="room_id" class="form-select" required>
                                        <option value="">-- Choisir une salle --</option>
                                        <?php foreach ($rooms as $r): ?>
                                            <option value="<?= $r['room_id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Groupe <span class="text-danger">*</span></label>
                                    <select name="group_id" class="form-select" required>
                                        <option value="">-- Choisir un groupe --</option>
                                        <?php foreach ($groups as $g): ?>
                                            <option value="<?= $g['group_id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Enseignant <span class="text-danger">*</span></label>
                                    <select name="teacher_id" class="form-select" required>
                                        <option value="">-- Choisir un enseignant --</option>
                                        <?php foreach ($teachers as $t): ?>
                                            <option value="<?= $t['teacher_id'] ?>">
                                                <?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Début <span class="text-danger">*</span></label>
                                    <input type="datetime-local" name="start_time" class="form-control" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Fin <span class="text-danger">*</span></label>
                                    <input type="datetime-local" name="end_time" class="form-control" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Année universitaire <span class="text-danger">*</span></label>
                                    <input type="text" name="year" value="2025-2026" class="form-control" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Spécialité <span class="text-danger">*</span></label>
                                    <input type="text" name="specialty" value="Informatique" class="form-control" required>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                <button type="reset" class="btn btn-outline-secondary me-md-2">Réinitialiser</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Planifier le cours
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Schedule List -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-list-alt me-2"></i>Prochains cours</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="p-3 border-bottom">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control border-0" placeholder="Rechercher un cours..." id="searchInput">
                            </div>
                        </div>
                        
                        <div class="p-3" id="scheduleList">
                            <?php if (empty($schedules)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Aucun cours planifié pour le moment</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($schedules as $s): ?>
                                    <?php
                                    $startTime = new DateTime($s['start_time']);
                                    $endTime = new DateTime($s['end_time']);
                                    $now = new DateTime();
                                    $status = ($startTime > $now) ? 'upcoming' : (($endTime > $now) ? 'ongoing' : 'completed');
                                    $statusLabels = ['upcoming' => 'À venir', 'ongoing' => 'En cours', 'completed' => 'Terminé'];
                                    $badgeClasses = ['upcoming' => 'badge-upcoming', 'ongoing' => 'badge-ongoing', 'completed' => 'badge-completed'];
                                    ?>
                                    <div class="schedule-item">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <span class="schedule-time"><?= $startTime->format('H:i') ?> - <?= $endTime->format('H:i') ?></span>
                                            <span class="status-badge <?= $badgeClasses[$status] ?>"><?= $statusLabels[$status] ?></span>
                                        </div>
                                        <div class="schedule-subject"><?= htmlspecialchars($s['subject']) ?></div>
                                        <div class="schedule-details">
                                            <i class="fas fa-user-tie me-1"></i> <?= htmlspecialchars($s['teacher']) ?> • 
                                            <i class="fas fa-users me-1 ms-2"></i> <?= htmlspecialchars($s['grp']) ?> • 
                                            <i class="fas fa-door-open me-1 ms-2"></i> <?= htmlspecialchars($s['room']) ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Schedules Table -->
        <div class="card mt-4">
            <div class="card-header">
                <i class="fas fa-history me-2"></i>Derniers cours planifiés
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Matière</th>
                                <th>Salle</th>
                                <th>Groupe</th>
                                <th>Enseignant</th>
                                <th>Début</th>
                                <th>Fin</th>
                                <th>Année</th>
                                <th>Spécialité</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($schedules)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2"></i>
                                        <p>Aucun cours enregistré</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($schedules as $s): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($s['subject']) ?></td>
                                        <td><?= htmlspecialchars($s['room']) ?></td>
                                        <td><?= htmlspecialchars($s['grp']) ?></td>
                                        <td><?= htmlspecialchars($s['teacher']) ?></td>
                                        <td><?= htmlspecialchars($s['start_time']) ?></td>
                                        <td><?= htmlspecialchars($s['end_time']) ?></td>
                                        <td><?= htmlspecialchars($s['year']) ?></td>
                                        <td><?= htmlspecialchars($s['specialty']) ?></td>
                                        <td>
                                            <form method="POST" action="delete_schedule.php" onsubmit="return confirm('Voulez-vous vraiment supprimer ce cours ?');">
                                                <input type="hidden" name="schedule_id" value="<?= $s['schedule_id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash me-1"></i>Supprimer
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const scheduleItems = document.querySelectorAll('.schedule-item');
            
            scheduleItems.forEach(item => {
                const text = item.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });

        // Form submission enhancement
        document.getElementById('scheduleForm').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            // Add loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Planification...';
            submitBtn.disabled = true;
        });

        // Add animation to stat cards on scroll
        window.addEventListener('scroll', function() {
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                const cardTop = card.getBoundingClientRect().top;
                const windowHeight = window.innerHeight;
                
                if (cardTop < windowHeight - 100) {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }
            });
        });

        // Initial animation for stat cards
        document.querySelectorAll('.stat-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        });

        // Trigger initial animation
        window.dispatchEvent(new Event('scroll'));
    </script>
</body>
</html>
