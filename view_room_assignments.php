<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'config.php'; // connexion PDO

try {
    $sql = "
        SELECT r.name AS room_name,
               r.room_type,
               r.capacity,
               t.first_name,
               t.last_name,
               tra.day_of_week,
               tra.start_time,
               tra.end_time,
               tra.schedule,
               tra.assigned_date
        FROM teacher_room_assignments tra
        JOIN teachers t ON tra.teacher_id = t.teacher_id
        JOIN rooms r ON tra.room_id = r.room_id
        ORDER BY r.name, tra.day_of_week, tra.start_time
    ";
    $stmt = $pdo->query($sql);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("❌ Erreur DB : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Assignations par Salle</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { text-align: center; color: #007BFF; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
        th { background-color: #007BFF; color: white; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        tr:hover { background-color: #f1f1f1; }
    </style>
</head>
<body>

<h2>📌 Assignations par Salle</h2>

<?php if (count($assignments) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Salle</th>
                <th>Type</th>
                <th>Capacité</th>
                <th>Enseignant</th>
                <th>Jour</th>
                <th>Début</th>
                <th>Fin</th>
                <th>Module / Description</th>
                <th>Date d'assignation</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($assignments as $a): ?>
                <tr>
                    <td><?= htmlspecialchars($a['room_name']) ?></td>
                    <td><?= htmlspecialchars($a['room_type']) ?></td>
                    <td><?= htmlspecialchars($a['capacity']) ?></td>
                    <td><?= htmlspecialchars($a['last_name'] . " " . $a['first_name']) ?></td>
                    <td><?= htmlspecialchars($a['day_of_week']) ?></td>
                    <td><?= htmlspecialchars($a['start_time']) ?></td>
                    <td><?= htmlspecialchars($a['end_time']) ?></td>
                    <td><?= htmlspecialchars($a['schedule']) ?></td>
                    <td><?= htmlspecialchars($a['assigned_date']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p style="text-align:center;">⚠️ Aucune assignation trouvée.</p>
<?php endif; ?>

</body>
</html>

