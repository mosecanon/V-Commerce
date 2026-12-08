<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/helpers.php';
require_once __DIR__ . '/../../inc/sms.php';
require_once __DIR__ . '/../../inc/mailer.php';

if (!isset($_SESSION['uid']) || empty($_SESSION['uid'])) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

$method = $_SERVER['REQUEST_METHOD'];

// ==========================================
// 1. GET: Fetch Events for FullCalendar
// ==========================================
if ($method === 'GET') {
    $start = $_GET['start'] ?? date('Y-m-01 00:00:00');
    $end   = $_GET['end'] ?? date('Y-m-t 23:59:59');

    try {
        $stmt = $pdo->prepare("
            SELECT e.*, u.name as creator_name 
            FROM calendar_events e
            LEFT JOIN users u ON e.user_id = u.id
            WHERE e.tenant_id = ? 
              AND e.start_time >= ? 
              AND e.start_time <= ?
            ORDER BY e.start_time ASC
        ");
        $stmt->execute([$tenant_id, $start, $end]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $events = [];
        foreach ($rows as $r) {
            $events[] = [
                'id'          => $r['id'],
                'title'       => $r['title'],
                'start'       => $r['start_time'],
                'end'         => $r['end_time'],
                'backgroundColor' => $r['color'] ?: '#0d6efd',
                'borderColor' => $r['color'] ?: '#0d6efd',
                'textColor'   => '#ffffff',
                'extendedProps' => [
                    'description'           => $r['description'],
                    'location'              => $r['location'],
                    'reminder_channel'      => $r['reminder_channel'],
                    'reminder_lead_minutes' => (int)$r['reminder_lead_minutes'],
                    'reminder_sent'         => (int)$r['reminder_sent'],
                    'attendees'             => $r['attendees'],
                    'creator_name'          => $r['creator_name'],
                    'can_edit'              => ($r['user_id'] == $user_id || isSuperAdmin())
                ]
            ];
        }

        echo json_encode($events);
        exit;
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 2. POST: Create, Update, Delete, Reschedule
// ==========================================
if ($method === 'POST') {
    $action = $_POST['action'] ?? 'create';

    // ---------------- Create Event ----------------
    if ($action === 'create') {
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location    = trim($_POST['location'] ?? '');
        $start_time  = trim($_POST['start_time'] ?? '');
        $end_time    = trim($_POST['end_time'] ?? '');
        $color       = trim($_POST['color'] ?? '#0d6efd');
        $reminder_ch = trim($_POST['reminder_channel'] ?? 'none');
        $lead_min    = (int)($_POST['reminder_lead_minutes'] ?? 15);
        $attendees   = trim($_POST['attendees'] ?? '');

        if (empty($title)) {
            echo json_encode(['success' => false, 'message' => 'Meeting / Event title is required.']);
            exit;
        }
        if (empty($start_time)) {
            echo json_encode(['success' => false, 'message' => 'Start date and time is required.']);
            exit;
        }
        if (empty($end_time)) {
            $end_time = date('Y-m-d H:i:s', strtotime($start_time . ' + 1 hour'));
        }

        try {
            $stmt = $pdo->prepare("
                INSERT INTO calendar_events 
                (tenant_id, user_id, title, description, location, start_time, end_time, color, reminder_channel, reminder_lead_minutes, reminder_sent, attendees, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, NOW())
            ");
            $stmt->execute([
                $tenant_id, $user_id, $title, $description, $location, 
                $start_time, $end_time, $color, $reminder_ch, $lead_min, $attendees
            ]);
            $eventId = $pdo->lastInsertId();

            echo json_encode([
                'success' => true,
                'message' => 'Meeting scheduled successfully with reminder set.',
                'event_id' => $eventId
            ]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    // ---------------- Update Event ----------------
    if ($action === 'update') {
        $eventId     = (int)($_POST['id'] ?? 0);
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location    = trim($_POST['location'] ?? '');
        $start_time  = trim($_POST['start_time'] ?? '');
        $end_time    = trim($_POST['end_time'] ?? '');
        $color       = trim($_POST['color'] ?? '#0d6efd');
        $reminder_ch = trim($_POST['reminder_channel'] ?? 'none');
        $lead_min    = (int)($_POST['reminder_lead_minutes'] ?? 15);
        $attendees   = trim($_POST['attendees'] ?? '');

        if ($eventId <= 0 || empty($title) || empty($start_time)) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("
                UPDATE calendar_events 
                SET title = ?, description = ?, location = ?, start_time = ?, end_time = ?, color = ?, 
                    reminder_channel = ?, reminder_lead_minutes = ?, attendees = ?, reminder_sent = 0
                WHERE id = ? AND tenant_id = ?
            ");
            $stmt->execute([
                $title, $description, $location, $start_time, $end_time, $color,
                $reminder_ch, $lead_min, $attendees, $eventId, $tenant_id
            ]);

            echo json_encode(['success' => true, 'message' => 'Event updated successfully.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    // ---------------- Drag & Drop Reschedule ----------------
    if ($action === 'reschedule') {
        $eventId    = (int)($_POST['id'] ?? 0);
        $start_time = trim($_POST['start_time'] ?? '');
        $end_time   = trim($_POST['end_time'] ?? '');

        if ($eventId <= 0 || empty($start_time)) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("
                UPDATE calendar_events 
                SET start_time = ?, end_time = ?, reminder_sent = 0
                WHERE id = ? AND tenant_id = ?
            ");
            $stmt->execute([$start_time, $end_time, $eventId, $tenant_id]);

            echo json_encode(['success' => true, 'message' => 'Event rescheduled.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            exit;
        }
    }

    // ---------------- Delete Event ----------------
    if ($action === 'delete') {
        $eventId = (int)($_POST['id'] ?? 0);

        if ($eventId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid event ID.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM calendar_events WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$eventId, $tenant_id]);

            echo json_encode(['success' => true, 'message' => 'Meeting cancelled and removed from calendar.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
