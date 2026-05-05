<?php ob_start();


require_once __DIR__ . '/config.php';

// ── Guard: must be logged in ─────────────────────────────────
if (!isLoggedIn()) {
    jsonResponse(false, 'You must be logged in.', [
        'redirect' => FRONTEND_URL . '/login.php'
    ]);
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get':          handleGetProgress();  break;
    case 'add_entry':    handleAddEntry();     break;
    case 'delete_entry': handleDeleteEntry();  break;
    case 'get_timeline': handleGetTimeline();  break;
    default:             jsonResponse(false, 'Invalid action.');
}


//  GET PROGRESS  (full list for a booking)

function handleGetProgress(): void {
    $db         = getDB();
    $booking_id = (int)($_GET['booking_id'] ?? 0);

    if (!$booking_id) {
        jsonResponse(false, 'Booking ID is required.');
    }

    // Load booking to verify ownership
    $booking = fetchBooking($db, $booking_id);

    if (!$booking) {
        jsonResponse(false, 'Booking not found.');
    }

    // Customers can only view their own booking progress
    if (!isAdmin() && (int)$booking['customer_id'] !== (int)$_SESSION['user_id']) {
        jsonResponse(false, 'Access denied.');
    }

    $stmt = $db->prepare(
        'SELECT sp.progress_id,
                sp.status_label,
                sp.description,
                sp.created_at,
                u.full_name  AS updated_by,
                u.role       AS updater_role
         FROM service_progress sp
         JOIN users u ON sp.updated_by = u.user_id
         WHERE sp.booking_id = ?
         ORDER BY sp.created_at ASC'
    );
    $stmt->execute([$booking_id]);
    $entries = $stmt->fetchAll();

    jsonResponse(true, 'Progress entries retrieved.', [
        'booking_id'     => $booking_id,
        'booking_status' => $booking['status'],
        'service_name'   => $booking['service_name'],
        'booking_date'   => $booking['booking_date'],
        'booking_time'   => $booking['booking_time'],
        'entries'        => $entries
    ]);
}


//  GET TIMELINE  (customer-facing clean view — UC AN-004)
//  Returns progress steps with a visual stage indicator.

function handleGetTimeline(): void {
    $db         = getDB();
    $booking_id = (int)($_GET['booking_id'] ?? 0);

    if (!$booking_id) {
        jsonResponse(false, 'Booking ID is required.');
    }

    $booking = fetchBooking($db, $booking_id);

    if (!$booking) {
        jsonResponse(false, 'Booking not found.');
    }

    // Customers can only view their own
    if (!isAdmin() && (int)$booking['customer_id'] !== (int)$_SESSION['user_id']) {
        jsonResponse(false, 'Access denied.');
    }

    // Map booking status to a numbered stage for the frontend progress bar
    $stageMap = [
        'pending'     => 1,
        'confirmed'   => 2,
        'in_progress' => 3,
        'completed'   => 4,
        'cancelled'   => 0,
    ];

    $currentStage = $stageMap[$booking['status']] ?? 1;

    // All defined stages for the progress tracker UI
    $stages = [
        ['stage' => 1, 'label' => 'Booking Received',  'icon' => 'calendar'],
        ['stage' => 2, 'label' => 'Booking Confirmed',  'icon' => 'check-circle'],
        ['stage' => 3, 'label' => 'Service In Progress','icon' => 'wrench'],
        ['stage' => 4, 'label' => 'Service Completed',  'icon' => 'flag'],
    ];

    // Mark each stage as done / active / upcoming
    foreach ($stages as &$stage) {
        if ($booking['status'] === 'cancelled') {
            $stage['state'] = 'cancelled';
        } elseif ($stage['stage'] < $currentStage) {
            $stage['state'] = 'done';
        } elseif ($stage['stage'] === $currentStage) {
            $stage['state'] = 'active';
        } else {
            $stage['state'] = 'upcoming';
        }
    }
    unset($stage);

    // Fetch progress log entries
    $stmt = $db->prepare(
        'SELECT sp.status_label, sp.description, sp.created_at,
                u.full_name AS updated_by
         FROM service_progress sp
         JOIN users u ON sp.updated_by = u.user_id
         WHERE sp.booking_id = ?
         ORDER BY sp.created_at ASC'
    );
    $stmt->execute([$booking_id]);
    $log = $stmt->fetchAll();

    jsonResponse(true, 'Timeline retrieved.', [
        'booking' => [
            'booking_id'   => $booking_id,
            'service_name' => $booking['service_name'],
            'booking_date' => $booking['booking_date'],
            'booking_time' => $booking['booking_time'],
            'status'       => $booking['status'],
            'current_stage'=> $currentStage,
        ],
        'stages'   => $stages,
        'log'      => $log
    ]);
}


//  ADD PROGRESS ENTRY  (admin only)

function handleAddEntry(): void {
    requireAdmin();
    $db = getDB();

    $booking_id  = (int)($_POST['booking_id']   ?? 0);
    $status_label = trim($_POST['status_label'] ?? '');
    $description  = trim($_POST['description']  ?? '');
    $new_status   = trim($_POST['booking_status'] ?? ''); // optionally update booking status

    if (!$booking_id || empty($status_label)) {
        jsonResponse(false, 'Booking ID and status label are required.');
    }

    $booking = fetchBooking($db, $booking_id);
    if (!$booking) {
        jsonResponse(false, 'Booking not found.');
    }

    if ($booking['status'] === 'cancelled') {
        jsonResponse(false, 'Cannot add progress to a cancelled booking.');
    }

    if ($booking['status'] === 'completed') {
        jsonResponse(false, 'Cannot add progress to an already completed booking.');
    }

    // Insert the progress entry
    $stmt = $db->prepare(
        'INSERT INTO service_progress
         (booking_id, updated_by, status_label, description)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        $booking_id,
        (int)$_SESSION['user_id'],
        $status_label,
        $description
    ]);
    $progress_id = (int)$db->lastInsertId();

    // Optionally update the booking status at the same time
    $validStatuses = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];
    if ($new_status && in_array($new_status, $validStatuses, true)) {
        $db->prepare('UPDATE bookings SET status = ? WHERE booking_id = ?')
           ->execute([$new_status, $booking_id]);
    }

    logProgressActivity($db, 'PROGRESS_ADDED',
        "Progress entry #{$progress_id} added to booking #{$booking_id}: \"{$status_label}\".");

    jsonResponse(true, 'Progress entry added successfully.', [
        'progress_id' => $progress_id
    ]);
}


//  DELETE PROGRESS ENTRY  (admin only)

function handleDeleteEntry(): void {
    requireAdmin();
    $db          = getDB();
    $progress_id = (int)($_POST['progress_id'] ?? 0);

    if (!$progress_id) {
        jsonResponse(false, 'Progress entry ID is required.');
    }

    $stmt = $db->prepare(
        'SELECT progress_id, booking_id, status_label
         FROM service_progress WHERE progress_id = ? LIMIT 1'
    );
    $stmt->execute([$progress_id]);
    $entry = $stmt->fetch();

    if (!$entry) {
        jsonResponse(false, 'Progress entry not found.');
    }

    $db->prepare('DELETE FROM service_progress WHERE progress_id = ?')
       ->execute([$progress_id]);

    logProgressActivity($db, 'PROGRESS_DELETED',
        "Progress entry #{$progress_id} deleted from booking #{$entry['booking_id']}.");

    jsonResponse(true, 'Progress entry deleted successfully.');
}


//  HELPERS


// Fetch a booking with its service name — used by multiple actions
function fetchBooking(PDO $db, int $booking_id): array|false {
    $stmt = $db->prepare(
        'SELECT b.booking_id, b.customer_id, b.status,
                b.booking_date, b.booking_time,
                s.name AS service_name
         FROM bookings b
         JOIN services s ON b.service_id = s.service_id
         WHERE b.booking_id = ? LIMIT 1'
    );
    $stmt->execute([$booking_id]);
    return $stmt->fetch();
}

function requireAdmin(): void {
    if (!isLoggedIn() || !isAdmin()) {
        jsonResponse(false, 'Access denied. Admins only.');
    }
}

function logProgressActivity(PDO $db, string $action, string $desc): void {
    try {
        $stmt = $db->prepare(
            'INSERT INTO activity_logs (user_id, action, description, ip_address)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            (int)$_SESSION['user_id'],
            $action,
            $desc,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (PDOException $e) {
        error_log('Log failed: ' . $e->getMessage());
    }
}
