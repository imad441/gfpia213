<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'config.php'; // connexion PDO

try {
    $sql = "
        SELECT tra.id,
               t.first_name,
               t.last_name,
               r.name AS room_name,
               r.room_type,
               r.capacity,
               tra.day_of_week,
               tra.start_time,
               tra.end_time,
               tra.schedule,
               tra.assigned_date
        FROM teacher_room_assignments tra
        JOIN teachers t ON tra.teacher_id = t.teacher_id
        JOIN rooms r ON tra.room_id = r.room_id
        ORDER BY tra.day_of_week, tra.start_time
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
    <title>Liste des Assignations</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
        th { background-color: #007BFF; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        tr:hover { background-color: #ddd; }
        .btn { padding: 5px 10px; border-radius: 5px; text-decoration: none; color: white; }
        .btn-danger { background-color: #dc3545; }
        .btn-danger:hover { background-color: #a71d2a; }
    </style>
</head>
<body>

<h2 style="text-align:center;">📋 Liste des Assignations Enseignant - Salle</h2>

<?php if (count($assignments) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Enseignant</th>
                <th>Salle</th>
                <th>Jour</th>
                <th>Début</th>
                <th>Fin</th>
                <th>Module / Description</th>
                <th>Date d'assignation</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($assignments as $a): ?>
                <tr>
                    <td><?= $a['id'] ?></td>
                    <td><?= htmlspecialchars($a['last_name'] . " " . $a['first_name']) ?></td>
                    <td><?= htmlspecialchars($a['room_name']) ?> (<?= $a['room_type'] ?> - <?= $a['capacity'] ?> places)</td>
                    <td><?= htmlspecialchars($a['day_of_week']) ?></td>
                    <td><?= htmlspecialchars($a['start_time']) ?></td>
                    <td><?= htmlspecialchars($a['end_time']) ?></td>
                    <td><?= htmlspecialchars($a['schedule']) ?></td>
                    <td><?= htmlspecialchars($a['assigned_date']) ?></td>
                    <td>
                        <a href="delete_teacher_room_assignment.php?id=<?= $a['id'] ?>" class="btn btn-danger" onclick="return confirm('Supprimer cette assignation ?');">🗑 Supprimer</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p style="text-align:center;">⚠️ Aucune assignation trouvée.</p>
<?php endif; ?>

</body>
</html>
