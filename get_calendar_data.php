<?php
require 'config.php';
header('Content-Type: application/json');

// Enable CORS for cross-origin requests
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

session_start();

// Check if user is logged in (uncomment if needed)
// if (!isset($_SESSION['username'])) {
//     http_response_code(401);
//     echo json_encode(['error' => 'Non authentifié']);
//     exit();
// }

try {
    $action = $_GET['action'] ?? 'get_events';

    switch ($action) {
        case 'get_events':
            getCalendarEvents($pdo);
            break;
        
        case 'get_group_schedule':
            getGroupSchedule($pdo);
            break;
        
        case 'add_event':
            addCalendarEvent($pdo);
            break;
        
        case 'update_event':
            updateCalendarEvent($pdo);
            break;
        
        case 'delete_event':
            deleteCalendarEvent($pdo);
            break;
        
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Action non valide']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}

function getCalendarEvents($pdo) {
    $groupId = $_GET['group_id'] ?? null;
    $start = $_GET['start'] ?? date('Y-m-01');
    $end = $_GET['end'] ?? date('Y-m-t');
    
    $sql = "SELECT 
                ce.id,
                ce.title,
                ce.description,
                ce.start_date as start,
                ce.end_date as end,
                ce.location,
                ce.event_type,
                ce.group_id,
                g.name as group_name,
                ce.color,
                ce.all_day
            FROM calendar_events ce
            LEFT JOIN groups g ON ce.group_id = g.id
            WHERE ce.start_date BETWEEN ? AND ?";
    
    $params = [$start, $end];
    
    if ($groupId) {
        $sql .= " AND ce.group_id = ?";
        $params[] = $groupId;
    }
    
    $sql .= " ORDER BY ce.start_date, ce.start_time";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format events for FullCalendar
    $formattedEvents = array_map(function($event) {
        return [
            'id' => $event['id'],
            'title' => $event['title'],
            'start' => $event['all_day'] ? $event['start'] : $event['start'] . 'T' . ($event['start_time'] ?? '00:00:00'),
            'end' => $event['all_day'] ? $event['end'] : $event['end'] . 'T' . ($event['end_time'] ?? '23:59:59'),
            'description' => $event['description'],
            'location' => $event['location'],
            'type' => $event['event_type'],
            'groupId' => $event['group_id'],
            'groupName' => $event['group_name'],
            'color' => $event['color'] ?? getEventColor($event['event_type']),
            'allDay' => (bool)$event['all_day'],
            'extendedProps' => [
                'groupName' => $event['group_name'],
                'location' => $event['location'],
                'description' => $event['description']
            ]
        ];
    }, $events);
    
    echo json_encode($formattedEvents);
}

function getGroupSchedule($pdo) {
    $groupId = $_GET['group_id'] ?? null;
    
    if (!$groupId) {
        http_response_code(400);
        echo json_encode(['error' => 'ID groupe manquant']);
        return;
    }
    
    $sql = "SELECT 
                cs.id,
                cs.group_id,
                cs.day_of_week,
                cs.start_time,
                cs.end_time,
                cs.subject,
                cs.teacher,
                cs.location,
                g.name as group_name
            FROM class_schedule cs
            LEFT JOIN groups g ON cs.group_id = g.id
            WHERE cs.group_id = ?
            ORDER BY cs.day_of_week, cs.start_time";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$groupId]);
    $schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($schedule);
}

function addCalendarEvent($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Données invalides']);
        return;
    }
    
    $required = ['title', 'start_date', 'group_id'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Champ requis manquant: $field"]);
            return;
        }
    }
    
    $sql = "INSERT INTO calendar_events 
            (title, description, start_date, end_date, start_time, end_time, location, event_type, group_id, color, all_day, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $input['title'],
        $input['description'] ?? '',
        $input['start_date'],
        $input['end_date'] ?? $input['start_date'],
        $input['start_time'] ?? '00:00:00',
        $input['end_time'] ?? '23:59:59',
        $input['location'] ?? '',
        $input['event_type'] ?? 'general',
        $input['group_id'],
        $input['color'] ?? getEventColor($input['event_type'] ?? 'general'),
        $input['all_day'] ?? 1
    ]);
    
    $eventId = $pdo->lastInsertId();
    
    // Récupérer l'événement créé
    $stmt = $pdo->prepare("SELECT * FROM calendar_events WHERE id = ?");
    $stmt->execute([$eventId]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Événement créé avec succès',
        'event' => $event
    ]);
}

function updateCalendarEvent($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $eventId = $_GET['id'] ?? $input['id'] ?? null;
    
    if (!$eventId) {
        http_response_code(400);
        echo json_encode(['error' => 'ID événement manquant']);
        return;
    }
    
    $allowedFields = ['title', 'description', 'start_date', 'end_date', 'start_time', 'end_time', 'location', 'event_type', 'color', 'all_day'];
    $updates = [];
    $params = [];
    
    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $updates[] = "$field = ?";
            $params[] = $input[$field];
        }
    }
    
    if (empty($updates)) {
        http_response_code(400);
        echo json_encode(['error' => 'Aucune donnée à mettre à jour']);
        return;
    }
    
    $params[] = $eventId;
    $sql = "UPDATE calendar_events SET " . implode(', ', $updates) . " WHERE id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    echo json_encode([
        'success' => true,
        'message' => 'Événement mis à jour avec succès'
    ]);
}

function deleteCalendarEvent($pdo) {
    $eventId = $_GET['id'] ?? null;
    
    if (!$eventId) {
        http_response_code(400);
        echo json_encode(['error' => 'ID événement manquant']);
        return;
    }
    
    $stmt = $pdo->prepare("DELETE FROM calendar_events WHERE id = ?");
    $stmt->execute([$eventId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Événement supprimé avec succès'
    ]);
}

function getEventColor($eventType) {
    $colors = [
        'cours' => '#3498db',
        'td' => '#2ecc71',
        'tp' => '#e74c3c',
        'examen' => '#f39c12',
        'reunion' => '#9b59b6',
        'projet' => '#1abc9c',
        'general' => '#95a5a6'
    ];
    
    return $colors[$eventType] ?? '#95a5a6';
}

// Fonction pour créer les tables si elles n'existent pas
function createCalendarTables($pdo) {
    $sql = [
        "CREATE TABLE IF NOT EXISTS calendar_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            start_date DATE NOT NULL,
            end_date DATE,
            start_time TIME,
            end_time TIME,
            location VARCHAR(255),
            event_type ENUM('cours', 'td', 'tp', 'examen', 'reunion', 'projet', 'general') DEFAULT 'general',
            group_id INT,
            color VARCHAR(7),
            all_day BOOLEAN DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE CASCADE
        )",
        
        "CREATE TABLE IF NOT EXISTS class_schedule (
            id INT AUTO_INCREMENT PRIMARY KEY,
            group_id INT NOT NULL,
            day_of_week ENUM('1', '2', '3', '4', '5', '6', '7') NOT NULL COMMENT '1=Lundi, 7=Dimanche',
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            subject VARCHAR(255) NOT NULL,
            teacher VARCHAR(255),
            location VARCHAR(255),
            FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE CASCADE
        )"
    ];
    
    foreach ($sql as $query) {
        $pdo->exec($query);
    }
}

// Décommentez la ligne suivante pour créer les tables automatiquement
// createCalendarTables($pdo);
