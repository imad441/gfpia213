<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'config.php'; // connexion PDO : $pdo

// --- Récupérer la liste des enseignants
$teachers = $pdo->query("SELECT teacher_id, first_name, last_name FROM teachers ORDER BY last_name")->fetchAll(PDO::FETCH_ASSOC);

// --- Récupérer la liste des salles
$rooms = $pdo->query("SELECT room_id, name, capacity, room_type FROM rooms ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// --- Traitement du formulaire
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id  = $_POST['teacher_id'] ?? null;
    $room_id     = $_POST['room_id'] ?? null;
    $day_of_week = $_POST['day_of_week'] ?? null;
    $start_time  = $_POST['start_time'] ?? null;
    $end_time    = $_POST['end_time'] ?? null;
    $schedule    = $_POST['schedule'] ?? '';

    if ($teacher_id && $room_id && $day_of_week && $start_time && $end_time) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO teacher_room_assignments (teacher_id, room_id, day_of_week, start_time, end_time, schedule)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$teacher_id, $room_id, $day_of_week, $start_time, $end_time, $schedule]);
            $message = "✅ Assignation ajoutée avec succès !";
        } catch (PDOException $e) {
            $message = "❌ Erreur : " . $e->getMessage();
        }
    } else {
        $message = "⚠️ Merci de remplir tous les champs.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Assigner un enseignant à une salle</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        form { max-width: 500px; margin: auto; padding: 20px; border: 1px solid #ccc; border-radius: 8px; }
        label { display: block; margin-top: 10px; font-weight: bold; }
        select, input, textarea { width: 100%; padding: 6px; margin-top: 5px; }
        button { margin-top: 15px; padding: 10px; width: 100%; background: #007BFF; color: white; border: none; border-radius: 5px; }
        button:hover { background: #0056b3; cursor: pointer; }
        .message { text-align: center; margin-bottom: 15px; font-weight: bold; }
    </style>
</head>
<body>

<h2 style="text-align:center;">📝 Assigner un enseignant à une salle</h2>

<?php if ($message): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<form method="post">
    <label>👨‍🏫 Enseignant :</label>
    <select name="teacher_id" required>
        <option value="">-- Choisir --</option>
        <?php foreach ($teachers as $t): ?>
            <option value="<?= $t['teacher_id'] ?>">
                <?= htmlspecialchars($t['last_name'] . " " . $t['first_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>🏫 Salle :</label>
    <select name="room_id" required>
        <option value="">-- Choisir --</option>
        <?php foreach ($rooms as $r): ?>
            <option value="<?= $r['room_id'] ?>">
                <?= htmlspecialchars($r['name']) ?> (<?= $r['room_type'] ?>, <?= $r['capacity'] ?> places)
            </option>
        <?php endforeach; ?>
    </select>

    <label>📅 Jour de la semaine :</label>
    <select name="day_of_week" required>
        <option value="">-- Choisir --</option>
        <option>Monday</option>
        <option>Tuesday</option>
        <option>Wednesday</option>
        <option>Thursday</option>
        <option>Friday</option>
        <option>Saturday</option>
        <option>Sunday</option>
    </select>

    <label>🕘 Heure de début :</label>
    <input type="time" name="start_time" required>

    <label>🕔 Heure de fin :</label>
    <input type="time" name="end_time" required>

    <label>📖 Description / Module (optionnel) :</label>
    <textarea name="schedule" rows="3"></textarea>

    <button type="submit">✅ Assigner</button>
</form>

</body>
</html>
