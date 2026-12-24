<?php
require 'config.php';
//session_start();

// Gérer les erreurs
$errorMessage = isset($_GET['error']) ? urldecode($_GET['error']) : '';
?>

<?php
require 'config.php';
session_start();

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?error=' . urlencode('Veuillez vous connecter pour accéder à cette page'));
    exit();
}

// Gérer les erreurs et les succès
$errorMessage = isset($_GET['error']) ? urldecode($_GET['error']) : '';
$successMessage = isset($_GET['success']) ? urldecode($_GET['success']) : '';

// Récupérer les spécialités depuis la base de données (exemple)
$specialties = ['RT', 'ESE', 'IB', 'INS', 'AUTRE'];
?>

<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Groupe | Système de Gestion</title>
    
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
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --card-bg: rgba(30, 41, 59, 0.7);
            --nav-bg: rgba(15, 23, 42, 0.9);
            --input-bg: #1e293b;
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
            max-width: 1200px;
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

        .form-container {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            padding: 40px;
            border-radius: 20px;
            max-width: 650px;
            margin: 30px auto;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
        }

        .form-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
        }

        .form-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .form-header h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 2.2rem;
            margin-bottom: 10px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .form-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        .form-group {
            margin-bottom: 25px;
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

        input[type="text"], select {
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

        input[type="text"]:focus, select:focus {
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
            margin-top: 20px;
            width: 100%;
            padding: 16px;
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
            
            .form-container {
                padding: 25px;
                margin: 20px;
            }
            
            .form-header h2 {
                font-size: 1.8rem;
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
        <a href="form_group.php" class="active"><i class="fas fa-plus-circle"></i> Ajouter Groupe</a>
        <a href="group_list.php"><i class="fas fa-users"></i> Liste des Groupes</a>
    </div>
    
    <div class="user-info">
        <div class="user-avatar">
            <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
        </div>
        <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
        <a href="logout.php" style="margin-left: 15px;" title="Déconnexion"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</nav>

<!-- Form Container -->
<div class="form-container">
    <div class="form-header">
        <h2><i class="fas fa-users-cog"></i> Nouveau Groupe</h2>
        <p>Créez un nouveau groupe d'étudiants en remplissant les informations ci-dessous</p>
    </div>

    <form method="POST" action="insert_group.php" id="groupForm">
        <div class="form-group">
            <label for="name"><i class="fas fa-font"></i> Nom du groupe :</label>
            <input type="text" id="name" name="name" required placeholder="Ex: Groupe A">
            <span class="input-icon"><i class="fas fa-tag"></i></span>
        </div>

        <div class="form-group">
            <label for="year"><i class="fas fa-calendar-alt"></i> Année :</label>
            <select id="year" name="year" required>
                <option value="" disabled selected>Sélectionnez une année</option>
                <option value="1A">1ère Année (1A)</option>
                <option value="2A">2ème Année (2A)</option>
                <option value="3A">3ème Année (3A)</option>
                <option value="4A">4ème Année (4A)</option>
                <option value="5A">5ème Année (5A)</option>
            </select>
            <span class="input-icon"><i class="fas fa-chevron-down"></i></span>
        </div>

        <div class="form-group">
            <label for="specialty"><i class="fas fa-graduation-cap"></i> Spécialité :</label>
            <select id="specialty" name="specialty" required>
                <option value="" disabled selected>Sélectionnez une spécialité</option>
                <?php foreach ($specialties as $specialty): ?>
                    <option value="<?php echo $specialty; ?>"><?php echo $specialty; ?></option>
                <?php endforeach; ?>
            </select>
            <span class="input-icon"><i class="fas fa-chevron-down"></i></span>
        </div>

        <button type="submit" class="submit-btn">
            <i class="fas fa-plus-circle"></i> Créer le Groupe
        </button>
    </form>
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
    document.getElementById('groupForm').addEventListener('submit', function(e) {
        const nameInput = document.getElementById('name');
        const yearSelect = document.getElementById('year');
        const specialtySelect = document.getElementById('specialty');
        
        let isValid = true;
        
        if (!nameInput.value.trim()) {
            highlightError(nameInput);
            isValid = false;
        }
        
        if (!yearSelect.value) {
            highlightError(yearSelect);
            isValid = false;
        }
        
        if (!specialtySelect.value) {
            highlightError(specialtySelect);
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
            showNotification('Veuillez remplir tous les champs obligatoires', 'error');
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
