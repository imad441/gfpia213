<?php
require 'config.php';

// Récupération des données du formulaire
$subject_id = $_POST['subject_id'] ?? null;
$room_id    = $_POST['room_id'] ?? null;
$group_id   = $_POST['group_id'] ?? null;
$teacher_id = !empty($_POST['teacher_id']) ? $_POST['teacher_id'] : null;
$year       = $_POST['year'] ?? null; // Format "2025-2026"
$specialty  = $_POST['specialty'] ?? null;
$start_time = $_POST['start_time'] ?? null;
$end_time   = $_POST['end_time'] ?? null;

try {
    // Vérifier si les champs obligatoires sont présents
    if (!$subject_id || !$room_id || !$group_id || !$year || !$specialty || !$start_time || !$end_time) {
        throw new Exception("Champs obligatoires manquants.");
    }

    // Vérifier que l'heure de fin est après l'heure de début
    if (strtotime($end_time) <= strtotime($start_time)) {
        throw new Exception("L'heure de fin doit être supérieure à l'heure de début.");
    }

    // Vérification des conflits de planning (chevauchement salle)
    $stmt = $pdo->prepare("
        SELECT 1 FROM schedules
        WHERE room_id = :room_id
        AND start_time < :end_time
        AND end_time > :start_time
        LIMIT 1
    ");
    $stmt->execute([
        ':room_id'    => $room_id,
        ':start_time' => $start_time,
        ':end_time'   => $end_time
    ]);

    if ($stmt->rowCount() > 0) {
        header("Location: form_schedule.php?error=La+salle+est+occupée+pendant+cette+plage+horaire");
        exit;
    }

    // Insertion du nouveau cours
    $stmt = $pdo->prepare("
        INSERT INTO schedules
        (subject_id, room_id, group_id, teacher_id, year, specialty, start_time, end_time)
        VALUES (:subject_id, :room_id, :group_id, :teacher_id, :year, :specialty, :start_time, :end_time)
    ");
    $stmt->execute([
        ':subject_id' => $subject_id,
        ':room_id'    => $room_id,
        ':group_id'   => $group_id,
        ':teacher_id' => $teacher_id,
        ':year'       => $year,
        ':specialty'  => $specialty,
        ':start_time' => $start_time,
        ':end_time'   => $end_time
    ]);

    header("Location: form_schedule.php?success=Cours+ajouté+avec+succès");
    exit;
} catch (Exception $e) {
    error_log("Erreur insertion: " . $e->getMessage());
    header("Location: form_schedule.php?error=" . urlencode($e->getMessage()));
    exit;
} catch (PDOException $e) {
    error_log("Erreur PDO: " . $e->getMessage());
    header("Location: form_schedule.php?error=Erreur+BDD");
    exit;
}
    // ⚠️ Vérification si le groupe est déjà pris
$stmt = $pdo->prepare("
    SELECT 1 FROM schedules
    WHERE group_id = :group_id
    AND start_time < :end_time
    AND end_time > :start_time
    LIMIT 1
");
$stmt->execute([
    ':group_id'   => $group_id,
    ':start_time' => $start_time,
    ':end_time'   => $end_time
]);
if ($stmt->rowCount() > 0) {
    header("Location: form_schedule.php?error=Ce+groupe+a+déjà+un+cours+pendant+cette+plage");
    exit;
}

// ⚠️ Vérification si le prof est déjà pris
if ($teacher_id) {
    $stmt = $pdo->prepare("
        SELECT 1 FROM schedules
        WHERE teacher_id = :teacher_id
        AND start_time < :end_time
        AND end_time > :start_time
        LIMIT 1
    ");
    $stmt->execute([
        ':teacher_id' => $teacher_id,
        ':start_time' => $start_time,
        ':end_time'   => $end_time
    ]);
    if ($stmt->rowCount() > 0) {
        header("Location: form_schedule.php?error=Cet+enseignant+a+déjà+un+cours+pendant+cette+plage");
        exit;
    }
}

