<?php ob_start();

require_once __DIR__ . '/config.php';

// ── Guard: must be logged in for all booking actions ─────────
if (!isLoggedIn()) {
    jsonResponse(false, 'You must be logged in to perform this action.', [
        'redirect' => FRONTEND_URL . '/login.php'
    ]);
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create':        handleCreateBooking();        break;
    case 'cancel':        handleCancelBooking();        break;
    case 'reschedule':    handleRescheduleBooking();    break;
    case 'get_my':        handleGetMyBookings();        break;
    case 'get_one':       handleGetOneBooking();        break;
    case 'get_slots':     handleGetAvailableSlots();    break;
    case 'get_all':       handleGetAllBookings();        break; // admin
    case 'update_status': handleUpdateStatus();          break; // admin
    default:             jsonResponse(false, 'Invalid action.');
}


//  CREATE BOOKING  (UC AN-002)

function handleCreateBooking() {
    try {
        $db = getDB();

        // ── 1. Read POST fields (accept both naming styles) ──────
        $service_id   = (int)($_POST['service_id']   ?? 0);
        $booking_date = trim($_POST['booking_date']  ?? '');
        $booking_time = trim($_POST['booking_time']  ?? '');
        $notes        = trim($_POST['notes']         ?? '');
        $customer_id  = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
        $vehicle_id   = isset($_POST['vehicle_id']) && (int)$_POST['vehicle_id'] > 0
                        ? (int)$_POST['vehicle_id'] : null;

        // ── 2. Validate ──────────────────────────────────────────
        if (!$customer_id) {
            jsonResponse(false, 'Session expired. Please log in again.');
        }
        if (!$service_id) {
            jsonResponse(false, 'No service selected.');
        }
        if (!$booking_date) {
            jsonResponse(false, 'No booking date provided.');
        }
        if (!$booking_time) {
            jsonResponse(false, 'No booking time provided.');
        }

        if ($vehicle_id !== null) {
            $stmt = $db->prepare(
                'SELECT vehicle_id FROM vehicles
                 WHERE vehicle_id = ? AND user_id = ? LIMIT 1'
            );
            $stmt->execute([$vehicle_id, $customer_id]);
            if (!$stmt->fetch()) {
                jsonResponse(false, 'Selected vehicle was not found in your account.');
            }
        }

        // Validate date format YYYY-MM-DD
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date)) {
            jsonResponse(false, 'Invalid date format: ' . $booking_date);
        }

        // Date must not be in the past
        if (strtotime($booking_date) < strtotime('today')) {
            jsonResponse(false, 'Booking date cannot be in the past.');
        }

        // Normalise time to H:i:s  (accept H:i or H:i:s)
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $booking_time, $m)) {
            $booking_time = sprintf('%02d:%02d:00', $m[1], $m[2]);
        }

        // ── 3. Check service ─────────────────────────────────────
        $stmt = $db->prepare(
            'SELECT service_id, name, price FROM services
             WHERE service_id = ? AND is_available = 1 LIMIT 1'
        );
        $stmt->execute([$service_id]);
        $service = $stmt->fetch();
        if (!$service) {
            jsonResponse(false, 'Selected service is not available.');
        }

        // ── 4. Check slot availability ───────────────────────────
        $stmt = $db->prepare(
            'SELECT booking_id FROM bookings
             WHERE service_id = ? AND booking_date = ? AND booking_time = ?
             AND status != "cancelled" LIMIT 1'
        );
        $stmt->execute([$service_id, $booking_date, $booking_time]);
        if ($stmt->fetch()) {
            jsonResponse(false, 'This time slot is already booked. Please choose another.');
        }

        // ── 5. Insert booking ────────────────────────────────────
        $stmt = $db->prepare(
            'INSERT INTO bookings (customer_id, service_id, booking_date, booking_time, status, notes, vehicle_id)
             VALUES (?, ?, ?, ?, "pending", ?, ?)'
        );
        $stmt->execute([$customer_id, $service_id, $booking_date, $booking_time, $notes, $vehicle_id]);
        $booking_id = (int)$db->lastInsertId();

        if (!$booking_id) {
            jsonResponse(false, 'Failed to save booking. Please try again.');
        }

        // ── 6. Create pending payment record ────────────────────
        // Wrapped separately so a missing payments table gives a clear message
        try {
            $stmt = $db->prepare(
                'INSERT INTO payments (booking_id, amount, status, method)
                 VALUES (?, ?, "pending", "online")'
            );
            $stmt->execute([$booking_id, $service['price']]);
        } catch (PDOException $pe) {
            // Payments table may be missing — tell the user exactly what to do
            jsonResponse(false,
                'Booking was saved but the payments table is missing. ' .
                'Please run autonova_add_missing_tables.sql in phpMyAdmin, then try again. ' .
                'Error: ' . $pe->getMessage()
            );
        }

        // ── 7. Log activity (non-fatal if table missing) ─────────
        logBookingActivity($db, $customer_id, 'BOOKING_CREATED',
            'Booking #' . $booking_id . ' created for: ' . $service['name']);

        jsonResponse(true, 'Booking created successfully.', [
            'booking_id' => $booking_id,
            'amount'     => $service['price'],
        ]);

    } catch (PDOException $e) {
        error_log('handleCreateBooking PDO error: ' . $e->getMessage());
        jsonResponse(false, 'Database error: ' . $e->getMessage());
    } catch (Exception $e) {
        error_log('handleCreateBooking error: ' . $e->getMessage());
        jsonResponse(false, 'Server error: ' . $e->getMessage());
    }
}


//  CANCEL BOOKING  (customer cancels their own)

function handleCancelBooking() {
    $db          = getDB();
    $booking_id  = (int)($_POST['booking_id'] ?? 0);
    $customer_id = (int)$_SESSION['user_id'];

    if (!$booking_id) {
        jsonResponse(false, 'Booking ID is required.');
    }

    // Fetch booking — customers can only cancel their own
    $stmt = $db->prepare(
        'SELECT booking_id, status, customer_id FROM bookings
         WHERE booking_id = ? LIMIT 1'
    );
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        jsonResponse(false, 'Booking not found.');
    }

    // Non-admins can only cancel their own bookings
    if (!isAdmin() && (int)$booking['customer_id'] !== $customer_id) {
        jsonResponse(false, 'You are not authorised to cancel this booking.');
    }

    // Cannot cancel a completed booking
    if ($booking['status'] === 'completed') {
        jsonResponse(false, 'A completed booking cannot be cancelled.');
    }

    if ($booking['status'] === 'cancelled') {
        jsonResponse(false, 'This booking is already cancelled.');
    }

    $cancel_reason = trim($_POST['cancel_reason'] ?? '');

    // Update status + reason
    $stmt = $db->prepare(
        'UPDATE bookings SET status = "cancelled", cancel_reason = ? WHERE booking_id = ?'
    );
    $stmt->execute([$cancel_reason ?: null, $booking_id]);

    logBookingActivity($db, $customer_id, 'BOOKING_CANCELLED',
        "Booking #{$booking_id} cancelled." . ($cancel_reason ? " Reason: {$cancel_reason}" : ''));

    jsonResponse(true, 'Booking cancelled successfully.');
}


//  RESCHEDULE BOOKING

function handleRescheduleBooking() {
    $db          = getDB();
    $booking_id  = (int)($_POST['booking_id']    ?? 0);
    $new_date    = trim($_POST['new_date']        ?? '');
    $new_time    = trim($_POST['new_time']        ?? '');
    $customer_id = (int)$_SESSION['user_id'];

    if (!$booking_id) jsonResponse(false, 'Booking ID required.');
    if (!$new_date)   jsonResponse(false, 'New date required.');
    if (!$new_time)   jsonResponse(false, 'New time required.');

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $new_date))
        jsonResponse(false, 'Invalid date format.');
    if (strtotime($new_date) < strtotime('today'))
        jsonResponse(false, 'Date cannot be in the past.');

    // Normalise time
    if (preg_match('/^(\d{1,2}):(\d{2})$/', $new_time, $m))
        $new_time = sprintf('%02d:%02d:00', $m[1], $m[2]);

    // Load booking
    $stmt = $db->prepare(
        'SELECT booking_id, service_id, booking_date, booking_time, status, customer_id
         FROM bookings WHERE booking_id = ? LIMIT 1'
    );
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();
    if (!$booking) jsonResponse(false, 'Booking not found.');

    if (!isAdmin() && (int)$booking['customer_id'] !== $customer_id)
        jsonResponse(false, 'Not authorised.');

    if (!in_array($booking['status'], ['pending','confirmed']))
        jsonResponse(false, 'Only pending or confirmed bookings can be rescheduled.');

    // Check new slot availability (exclude current booking)
    $stmt = $db->prepare(
        'SELECT booking_id FROM bookings
         WHERE service_id = ? AND booking_date = ? AND booking_time = ?
         AND status != "cancelled" AND booking_id != ? LIMIT 1'
    );
    $stmt->execute([$booking['service_id'], $new_date, $new_time, $booking_id]);
    if ($stmt->fetch()) jsonResponse(false, 'This time slot is already taken. Please choose another.');

    // Save old date/time, update to new
    $db->prepare(
        'UPDATE bookings
         SET booking_date = ?, booking_time = ?,
             rescheduled_from_date = ?, rescheduled_from_time = ?
         WHERE booking_id = ?'
    )->execute([$new_date, $new_time,
                $booking['booking_date'], $booking['booking_time'],
                $booking_id]);

    logBookingActivity($db, $customer_id, 'BOOKING_RESCHEDULED',
        "Booking #{$booking_id} rescheduled to {$new_date} {$new_time}.");

    jsonResponse(true, 'Booking rescheduled successfully.', [
        'new_date' => $new_date,
        'new_time' => $new_time,
    ]);
}


//  GET MY BOOKINGS  (customer views their own list)

function handleGetMyBookings() {
    $db          = getDB();
    $customer_id = (int)$_SESSION['user_id'];

    $stmt = $db->prepare(
        'SELECT b.booking_id, b.service_id, b.booking_date, b.booking_time, b.status, b.notes,
                b.rescheduled_from_date, b.rescheduled_from_time,
                s.name  AS service_name,  s.price,
                p.status AS payment_status, p.paid_at,
                IF(r.review_id IS NOT NULL, 1, 0) AS has_review,
                r.rating AS review_rating,
                v.year AS v_year, v.make AS v_make, v.model AS v_model, v.nickname AS v_nickname
         FROM bookings b
         JOIN services s ON b.service_id  = s.service_id
         LEFT JOIN payments p  ON p.booking_id  = b.booking_id
         LEFT JOIN reviews  r  ON r.booking_id  = b.booking_id
         LEFT JOIN vehicles v  ON b.vehicle_id  = v.vehicle_id
         WHERE b.customer_id = ?
         ORDER BY b.booking_date DESC, b.booking_time DESC'
    );
    $stmt->execute([$customer_id]);
    $bookings = $stmt->fetchAll();

    jsonResponse(true, 'Bookings retrieved.', ['bookings' => $bookings]);
}


//  GET ONE BOOKING  (detail view)

function handleGetOneBooking() {
    $db         = getDB();
    $booking_id = (int)($_GET['booking_id'] ?? 0);

    if (!$booking_id) {
        jsonResponse(false, 'Booking ID is required.');
    }

    $stmt = $db->prepare(
        'SELECT b.*, s.name AS service_name, s.price, s.duration_min,
                u.full_name AS customer_name, u.email AS customer_email,
                p.status AS payment_status, p.amount, p.paid_at, p.transaction_ref,
                v.year AS v_year, v.make AS v_make, v.model AS v_model, v.nickname AS v_nickname
         FROM bookings b
         JOIN services  s ON b.service_id  = s.service_id
         JOIN users     u ON b.customer_id = u.user_id
         LEFT JOIN payments p ON b.booking_id = p.booking_id
         LEFT JOIN vehicles v ON b.vehicle_id = v.vehicle_id
         WHERE b.booking_id = ? LIMIT 1'
    );
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        jsonResponse(false, 'Booking not found.');
    }

    // Customers can only view their own
    if (!isAdmin() && (int)$booking['customer_id'] !== (int)$_SESSION['user_id']) {
        jsonResponse(false, 'Access denied.');
    }

    // Fetch progress timeline
    $stmt = $db->prepare(
        'SELECT sp.status_label, sp.description, sp.created_at,
                u.full_name AS updated_by
         FROM service_progress sp
         JOIN users u ON sp.updated_by = u.user_id
         WHERE sp.booking_id = ?
         ORDER BY sp.created_at ASC'
    );
    $stmt->execute([$booking_id]);
    $progress = $stmt->fetchAll();

    jsonResponse(true, 'Booking details retrieved.', [
        'booking'  => $booking,
        'progress' => $progress
    ]);
}


//  GET AVAILABLE SLOTS  (for date picker on booking form)

function handleGetAvailableSlots() {
    $db         = getDB();
    $service_id = (int)($_GET['service_id'] ?? 0);
    // Accept both 'date' and 'booking_date' for compatibility
    $date       = trim($_GET['date'] ?? $_GET['booking_date'] ?? '');

    if (!$service_id || !$date) {
        jsonResponse(false, 'Service ID and date are required.');
    }

    // Validate date format (YYYY-MM-DD)
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        jsonResponse(false, 'Invalid date format. Use YYYY-MM-DD.');
    }

    // No slots on Sundays (day 0)
    if (date('w', strtotime($date)) == 0) {
        jsonResponse(true, 'No slots on Sundays.', ['slots' => []]);
    }

    // Generate all slots 08:00 – 17:00 every 30 min
    $allSlots = [];
    for ($h = 8; $h <= 17; $h++) {
        foreach (['00', '30'] as $m) {
            if ($h === 17 && $m === '30') break;
            $allSlots[] = sprintf('%02d:%s:00', $h, $m);
        }
    }

    // Find already-booked slots for this service + date
    $stmt = $db->prepare(
        'SELECT booking_time FROM bookings
         WHERE service_id = ? AND booking_date = ?
         AND status NOT IN ("cancelled")'
    );
    $stmt->execute([$service_id, $date]);
    $booked = array_column($stmt->fetchAll(), 'booking_time');

    // Build response array: [{time, available}]
    $slots = array_map(function($t) use ($booked) {
        return [
            'time'      => $t,
            'available' => !in_array($t, $booked),
        ];
    }, $allSlots);

    jsonResponse(true, 'Slots retrieved.', ['slots' => $slots]);
}


//  GET ALL BOOKINGS  (admin only — UC AN-005)

function handleGetAllBookings() {
    if (!isAdmin()) {
        jsonResponse(false, 'Access denied. Admins only.');
    }

    $db = getDB();

    // Optional filters via GET
    $status = $_GET['status'] ?? '';
    $date   = $_GET['date']   ?? '';

    $sql    = 'SELECT b.booking_id, b.customer_id, b.booking_date, b.booking_time, b.status,
                      b.cancel_reason, b.assigned_staff_id,
                      s.name  AS service_name, s.price,
                      u.full_name AS customer_name, u.email,
                      p.status AS payment_status,
                      v.year AS v_year, v.make AS v_make, v.model AS v_model, v.nickname AS v_nickname,
                      st.full_name AS staff_name
               FROM bookings b
               JOIN services  s  ON b.service_id  = s.service_id
               JOIN users     u  ON b.customer_id = u.user_id
               LEFT JOIN payments p  ON b.booking_id = p.booking_id
               LEFT JOIN vehicles v  ON b.vehicle_id = v.vehicle_id
               LEFT JOIN staff    st ON b.assigned_staff_id = st.staff_id
               WHERE 1=1';
    $params = [];

    if ($status) {
        $sql    .= ' AND b.status = ?';
        $params[] = $status;
    }
    if ($date) {
        $sql    .= ' AND b.booking_date = ?';
        $params[] = $date;
    }

    $sql .= ' ORDER BY b.booking_date DESC, b.booking_time DESC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();

    jsonResponse(true, 'All bookings retrieved.', ['bookings' => $bookings]);
}


//  UPDATE BOOKING STATUS  (admin only — UC AN-005)

function handleUpdateStatus() {
    if (!isAdmin()) {
        jsonResponse(false, 'Access denied. Admins only.');
    }

    $db         = getDB();
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $new_status = trim($_POST['status']      ?? '');
    $validStatuses = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];

    if (!$booking_id || !in_array($new_status, $validStatuses, true)) {
        jsonResponse(false, 'Valid booking ID and status are required.');
    }

    $stmt = $db->prepare(
        'UPDATE bookings SET status = ? WHERE booking_id = ?'
    );
    $stmt->execute([$new_status, $booking_id]);

    // If admin confirms booking, also update payment status to confirmed
    if ($new_status === 'confirmed') {
        $stmt = $db->prepare(
            'UPDATE payments SET status = "successful", paid_at = NOW()
             WHERE booking_id = ? AND status = "pending"'
        );
        $stmt->execute([$booking_id]);
    }

    // Add a progress entry for the status change
    $stmt = $db->prepare(
        'INSERT INTO service_progress (booking_id, updated_by, status_label, description)
         VALUES (?, ?, ?, ?)'
    );
    $label = 'Status updated to: ' . strtoupper($new_status);
    $stmt->execute([$booking_id, $_SESSION['user_id'], $label,
        'Status changed by admin.']);

    logBookingActivity($db, (int)$_SESSION['user_id'], 'BOOKING_UPDATED',
        "Booking #{$booking_id} status changed to {$new_status}.");

    jsonResponse(true, 'Booking status updated successfully.');
}


//  HELPER — activity log shorthand for this file

function logBookingActivity(PDO $db, int $userId, string $action,
                             string $desc) {
    try {
        $stmt = $db->prepare(
            'INSERT INTO activity_logs (user_id, action, description, ip_address)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $action, $desc,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    } catch (PDOException $e) {
        error_log('Log failed: ' . $e->getMessage());
    }
}
