<?php
require 'config.php';
session_start();

// 🔐 Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?error=' . urlencode('Veuillez vous connecter pour accéder à cette page'));
    exit();
}

// Gérer les messages de succès ou d'erreur
$successMessage = isset($_GET['success']) ? urldecode($_GET['success']) : '';
$errorMessage = isset($_GET['error']) ? urldecode($_GET['error']) : '';

// Récupérer la liste des salles
$rooms = [];
try {
    $stmt = $pdo->query("SELECT * FROM rooms ORDER BY name");
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Erreur lors de la récupération des salles: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Salles | Système de Réservation</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Orbitron:wght@400;500;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #06b6d4;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --dark: #1e293b;
            --darker: #0f172a;
            --light: #f1f5f9;
            --gray: #94a3b8;
            --transition: all 0.3s ease;
        }

        [data-theme="light"] {
            --bg-primary: #f8fafc;
            --bg-secondary: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --card-bg: #ffffff;
            --nav-bg: rgba(255, 255, 255, 0.9);
            --input-bg: #ffffff;
            --table-border: #e2e8f0;
            --table-hover: #f1f5f9;
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --card-bg: rgba(30, 41, 59, 0.7);
            --nav-bg: rgba(15, 23, 42, 0.9);
            --input-bg: #1e293b;
            --table-border: #334155;
            --table-hover: rgba(30, 41, 59, 0.5);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
            transition: var(--transition);
        }

        #bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            opacity: 0.7;
        }

        .particles-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        }

        .theme-toggle {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            transition: var(--transition);
        }

        .theme-toggle:hover {
            transform: rotate(30deg) scale(1.1);
        }

        .notification-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 350px;
        }

        .notification {
            padding: 15px 20px;
            margin-bottom: 15px;
            border-radius: 12px;
            color: white;
            display: flex;
            align-items: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
            transform: translateX(100%);
            opacity: 0;
            animation: slideIn 0.5s forwards, fadeOut 0.5s forwards 3s;
        }

        .notification.error {
            background: var(--danger);
        }

        .notification.success {
            background: var(--success);
        }

        .notification i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        @keyframes slideIn {
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes fadeOut {
            to {
                opacity: 0;
            }
        }

        nav {
            background: var(--nav-bg);
            backdrop-filter: blur(10px);
            padding: 18px 30px;
            border-radius: 16px;
            margin: 20px auto;
            max-width: 1400px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
        }

        .nav-links {
            display: flex;
            gap: 20px;
        }

        nav a {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 10px;
            transition: var(--transition);
            position: relative;
        }

        nav a:not(.user-info):hover {
            color: var(--primary);
        }

        nav a:not(.user-info)::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: var(--transition);
            transform: translateX(-50%);
        }

        nav a:not(.user-info):hover::after {
            width: 70%;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--card-bg);
            padding: 8px 16px;
            border-radius: 50px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .card {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
        }

        .card-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .card-header h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 2rem;
            margin-bottom: 10px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .card-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
            color: var(--text-primary);
            display: flex;
            align-items: center;
        }

        label i {
            margin-right: 10px;
            color: var(--primary);
        }

        input[type="text"], input[type="number"], select {
            width: 100%;
            padding: 15px 20px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            background: var(--input-bg);
            color: var(--text-primary);
            border: 2px solid transparent;
            transition: var(--transition);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        input[type="text"]:focus, input[type="number"]:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 5px 15px rgba(99, 102, 241, 0.1);
        }

        .input-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }

        .submit-btn {
            margin-top: 10px;
            padding: 16px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 25px rgba(79, 70, 229, 0.4);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transform: translateX(-100%);
        }

        .submit-btn:hover::after {
            animation: shine 1.5s infinite;
        }

        @keyframes shine {
            100% {
                transform: translateX(100%);
            }
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: var(--card-bg);
            border-radius: 12px;
            overflow: hidden;
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid var(--table-border);
        }

        th {
            background: var(--primary);
            color: white;
            font-weight: 600;
            position: sticky;
            top: 0;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover {
            background-color: var(--table-hover);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-edit {
            background: var(--success);
            color: white;
        }

        .btn-delete {
            background: var(--danger);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-secondary);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: var(--gray);
        }

        .floating-elements {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .floating-element {
            position: absolute;
            border-radius: 50%;
            opacity: 0.3;
            animation: float 15s infinite linear;
        }

        @keyframes float {
            0% {
                transform: translate(0, 0) rotate(0deg);
            }
            50% {
                transform: translate(20px, 50px) rotate(180deg);
            }
            100% {
                transform: translate(0, 0) rotate(360deg);
            }
        }

        @media (max-width: 1024px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            nav {
                flex-direction: column;
                gap: 15px;
                padding: 15px;
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .card {
                padding: 20px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<!-- Animated Background -->
<canvas id="bg-animation"></canvas>
<div class="particles-container" id="particles-js"></div>

<!-- Floating Elements -->
<div class="floating-elements">
    <div class="floating-element" style="width: 100px; height: 100px; background: var(--primary); top: 10%; left: 5%; animation-delay: 0s;"></div>
    <div class="floating-element" style="width: 150px; height: 150px; background: var(--secondary); top: 60%; left: 80%; animation-delay: -5s;"></div>
    <div class="floating-element" style="width: 80px; height: 80px; background: var(--warning); top: 30%; left: 70%; animation-delay: -10s;"></div>
</div>

<!-- Theme Toggle -->
<div class="theme-toggle" id="theme-toggle">
    <i class="fas fa-moon"></i>
</div>

<!-- Notifications -->
<div class="notification-container">
    <?php if ($errorMessage): ?>
        <div class="notification error">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($errorMessage); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($successMessage): ?>
        <div class="notification success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo htmlspecialchars($successMessage); ?></span>
        </div>
    <?php endif; ?>
</div>

<!-- Navigation Bar -->
<nav>
    <div class="nav-links">
        <a href="dashboard.php"><i class="fas fa-home"></i> Accueil</a>
        <a href="form_group.php"><i class="fas fa-users"></i> Groupes</a>
        <a href="form_room.php" class="active"><i class="fas fa-door-open"></i> Salles</a>
        <a href="reservations.php"><i class="fas fa-calendar-check"></i> Réservations</a>
        <a href="reports.php"><i class="fas fa-chart-bar"></i> Statistiques</a>
    </div>
    
    <div class="user-info">
        <div class="user-avatar">
            <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
        </div>
        <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
        <a href="logout.php" style="margin-left: 15px;" title="Déconnexion"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</nav>

<div class="container">
    <!-- Formulaire d'ajout de salle -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-plus-circle"></i> Ajouter une Salle</h2>
            <p>Renseignez les informations de la nouvelle salle</p>
        </div>

        <form action="insert_room.php" method="POST" id="roomForm">
            <div class="form-grid">
                <div class="form-group">
                    <label for="name"><i class="fas fa-door-open"></i> Nom de la salle :</label>
                    <input type="text" id="name" name="name" required placeholder="Ex: Salle A101">
                    <span class="input-icon"><i class="fas fa-tag"></i></span>
                </div>

                <div class="form-group">
                    <label for="capacity"><i class="fas fa-users"></i> Capacité :</label>
                    <input type="number" id="capacity" name="capacity" min="1" required placeholder="Ex: 30">
                    <span class="input-icon"><i class="fas fa-user-plus"></i></span>
                </div>

                <div class="form-group">
                    <label for="room_type"><i class="fas fa-layer-group"></i> Type de salle :</label>
                    <select id="room_type" name="room_type" required>
                        <option value="" disabled selected>Sélectionnez un type</option>
                        <option value="Cours">Cours</option>
                        <option value="TD">TD</option>
                        <option value="TP">TP</option>
                        <option value="Amphithéâtre">Amphithéâtre</option>
                        <option value="Laboratoire">Laboratoire</option>
                    </select>
                    <span class="input-icon"><i class="fas fa-chevron-down"></i></span>
                </div>

                <div class="form-group">
                    <label for="specialty"><i class="fas fa-graduation-cap"></i> Spécialité :</label>
                    <input type="text" id="specialty" name="specialty" placeholder="Optionnel (Ex: Informatique)">
                    <span class="input-icon"><i class="fas fa-book"></i></span>
                </div>
            </div>

            <button type="submit" class="submit-btn">
                <i class="fas fa-plus"></i> Ajouter la Salle
            </button>
        </form>
    </div>

    <!-- Liste des salles -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> Liste des Salles</h2>
            <p>Gérez l'ensemble des salles disponibles</p>
        </div>

        <div class="table-container">
            <?php if (count($rooms) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Capacité</th>
                            <th>Type</th>
                            <th>Spécialité</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rooms as $room): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($room['room_id']); ?></td>
                                <td><?php echo htmlspecialchars($room['name']); ?></td>
                                <td><?php echo htmlspecialchars($room['capacity']); ?></td>
                                <td>
                                    <span class="badge" style="background: <?php 
                                        switch($room['room_type']) {
                                            case 'Cours': echo '#6366f1'; break;
                                            case 'TD': echo '#10b981'; break;
                                            case 'TP': echo '#f59e0b'; break;
                                            default: echo '#94a3b8';
                                        }
                                    ?>; color: white; padding: 5px 10px; border-radius: 20px; font-size: 0.8rem;">
                                        <?php echo htmlspecialchars($room['room_type'] ?? 'N/A'); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($room['specialty'] ?? ''); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit_room.php?id=<?php echo htmlspecialchars($room['room_id']); ?>" class="btn btn-edit">
                                            <i class="fas fa-edit"></i> Modifier
                                        </a>
                                        <form method="post" action="delete_room.php" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette salle ?');">
                                            <input type="hidden" name="room_id" value="<?php echo htmlspecialchars($room['room_id']); ?>">
                                            <button type="submit" class="btn btn-delete">
                                                <i class="fas fa-trash"></i> Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-door-closed"></i>
                    <h3>Aucune salle enregistrée</h3>
                    <p>Commencez par ajouter une salle en utilisant le formulaire ci-dessus.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- JavaScript Libraries -->
<script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>

<script>
    // Theme Toggle
    const themeToggle = document.getElementById('theme-toggle');
    const themeIcon = themeToggle.querySelector('i');
    
    themeToggle.addEventListener('click', () => {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        
        document.documentElement.setAttribute('data-theme', newTheme);
        themeIcon.className = newTheme === 'dark' ? 'fas fa-moon' : 'fas fa-sun';
        
        // Save theme preference to localStorage
        localStorage.setItem('theme', newTheme);
    });
    
    // Check for saved theme preference
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        document.documentElement.setAttribute('data-theme', savedTheme);
        themeIcon.className = savedTheme === 'dark' ? 'fas fa-moon' : 'fas fa-sun';
    }
    
    // Particles.js Configuration
    particlesJS('particles-js', {
        particles: {
            number: { value: 80, density: { enable: true, value_area: 800 } },
            color: { value: "#6366f1" },
            shape: { type: "circle" },
            opacity: { value: 0.5, random: true },
            size: { value: 3, random: true },
            line_linked: {
                enable: true,
                distance: 150,
                color: "#6366f1",
                opacity: 0.4,
                width: 1
            },
            move: {
                enable: true,
                speed: 2,
                direction: "none",
                random: true,
                straight: false,
                out_mode: "out",
                bounce: false
            }
        },
        interactivity: {
            detect_on: "canvas",
            events: {
                onhover: { enable: true, mode: "grab" },
                onclick: { enable: true, mode: "push" },
                resize: true
            }
        },
        retina_detect: true
    });
    
    // Canvas Animation
    const canvas = document.getElementById('bg-animation');
    const ctx = canvas.getContext('2d');
    
    function resizeCanvas() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    
    window.addEventListener('resize', resizeCanvas);
    resizeCanvas();
    
    // Simple gradient animation for canvas
    let gradientOffset = 0;
    function animateCanvas() {
        gradientOffset += 0.2;
        
        const gradient = ctx.createLinearGradient(0, 0, canvas.width, canvas.height);
        gradient.addColorStop(0, `hsl(${240 + gradientOffset % 360}, 50%, 8%)`);
        gradient.addColorStop(1, `hsl(${280 + gradientOffset % 360}, 50%, 12%)`);
        
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        
        requestAnimationFrame(animateCanvas);
    }
    
    animateCanvas();
    
    // Form validation
    document.getElementById('roomForm').addEventListener('submit', function(e) {
        const nameInput = document.getElementById('name');
        const capacityInput = document.getElementById('capacity');
        const typeSelect = document.getElementById('room_type');
        
        let isValid = true;
        
        if (!nameInput.value.trim()) {
            highlightError(nameInput);
            isValid = false;
        }
        
        if (!capacityInput.value || capacityInput.value < 1) {
            highlightError(capacityInput);
            isValid = false;
        }
        
        if (!typeSelect.value) {
            highlightError(typeSelect);
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
            showNotification('Veuillez remplir tous les champs obligatoires correctement', 'error');
        }
    });
    
    function highlightError(element) {
        element.style.borderColor = '#ef4444';
        setTimeout(() => {
            element.style.borderColor = '';
        }, 3000);
    }
    
    function showNotification(message, type) {
        const notificationContainer = document.querySelector('.notification-container');
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'check-circle'}"></i>
            <span>${message}</span>
        `;
        
        notificationContainer.appendChild(notification);
        
        // Remove notification after animation completes
        setTimeout(() => {
            notification.remove();
        }, 3500);
    }
</script>

</body>
</html>
