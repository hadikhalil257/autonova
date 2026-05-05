<?php
// ============================================================
//  AUTONOVA — Staff / Technician Backend

//  Actions: get_all, get_one, create, update, toggle, delete,
//           assign (assign staff to booking)
// ============================================================
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    jsonResponse(false, 'Access denied. Admins only.');
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_all':  handleGetAll();  break;
    case 'get_one':  handleGetOne();  break;
    case 'create':   handleCreate();  break;
    case 'update':   handleUpdate();  break;
    case 'toggle':   handleToggle();  break;
    case 'delete':   handleDelete();  break;
    case 'assign':   handleAssign();  break;
    default:         jsonResponse(false, 'Invalid action.');
}

// ── GET ALL ──────────────────────────────────────────────────
function handleGetAll() {
    $db         = getDB();
    $activeOnly = ($_GET['active_only'] ?? '0') === '1';

    $sql = 'SELECT st.*,
                   COUNT(b.booking_id)                                                          AS total_assignments,
                   COALESCE(SUM(b.status = "completed"), 0)                                   AS completed_jobs,
                   COALESCE(SUM(b.status IN ("confirmed","in_progress")), 0)                 AS active_jobs,
                   COALESCE(SUM(b.status = "cancelled"), 0)                                   AS cancelled_jobs
            FROM staff st
            LEFT JOIN bookings b ON b.assigned_staff_id = st.staff_id AND b.status != "cancelled"';
    if ($activeOnly) $sql .= ' WHERE st.is_active = 1';
    $sql .= ' GROUP BY st.staff_id ORDER BY st.full_name ASC';

    $stmt = $db->query($sql);
    jsonResponse(true, 'OK', ['staff' => $stmt->fetchAll()]);
}

// ── GET ONE ──────────────────────────────────────────────────
function handleGetOne() {
    $db = getDB();
    $id = (int)($_GET['staff_id'] ?? 0);
    if (!$id) jsonResponse(false, 'Staff ID required.');

    $stmt = $db->prepare('SELECT * FROM staff WHERE staff_id = ? LIMIT 1');
    $stmt->execute([$id]);
    $member = $stmt->fetch();
    if (!$member) jsonResponse(false, 'Staff member not found.');

    // Recent assignments
    $stmt2 = $db->prepare(
        'SELECT b.booking_id, b.booking_date, b.booking_time, b.status,
                s.name AS service_name,
                u.full_name AS customer_name
         FROM bookings b
         JOIN services s ON b.service_id  = s.service_id
         JOIN users    u ON b.customer_id = u.user_id
         WHERE b.assigned_staff_id = ?
         ORDER BY b.booking_date DESC, b.booking_time DESC
         LIMIT 10'
    );
    $stmt2->execute([$id]);
    jsonResponse(true, 'OK', ['staff' => $member, 'assignments' => $stmt2->fetchAll()]);
}

// ── CREATE ───────────────────────────────────────────────────
function handleCreate() {
    if (!isAdmin()) jsonResponse(false, 'Admin only.');
    $db         = getDB();
    $full_name  = trim($_POST['full_name']  ?? '');
    $email      = trim($_POST['email']      ?? '');
    $phone      = trim($_POST['phone']      ?? '');
    $speciality = trim($_POST['speciality'] ?? '');
    $bio        = trim($_POST['bio']        ?? '');

    if (!$full_name) jsonResponse(false, 'Name is required.');

    // Check email uniqueness
    if ($email) {
        $stmt = $db->prepare('SELECT staff_id FROM staff WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) jsonResponse(false, 'A staff member with this email already exists.');
    }

    $stmt = $db->prepare(
        'INSERT INTO staff (full_name, email, phone, speciality, bio)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$full_name, $email ?: null, $phone ?: null, $speciality ?: null, $bio ?: null]);
    $id = (int)$db->lastInsertId();

    jsonResponse(true, 'Staff member added.', ['staff_id' => $id]);
}

// ── UPDATE ───────────────────────────────────────────────────
function handleUpdate() {
    if (!isAdmin()) jsonResponse(false, 'Admin only.');
    $db         = getDB();
    $id         = (int)($_POST['staff_id']  ?? 0);
    $full_name  = trim($_POST['full_name']  ?? '');
    $email      = trim($_POST['email']      ?? '');
    $phone      = trim($_POST['phone']      ?? '');
    $speciality = trim($_POST['speciality'] ?? '');
    $bio        = trim($_POST['bio']        ?? '');

    if (!$id)        jsonResponse(false, 'Staff ID required.');
    if (!$full_name) jsonResponse(false, 'Name is required.');

    if ($email) {
        $stmt = $db->prepare('SELECT staff_id FROM staff WHERE email = ? AND staff_id != ? LIMIT 1');
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()) jsonResponse(false, 'Email already in use by another staff member.');
    }

    $db->prepare(
        'UPDATE staff SET full_name=?, email=?, phone=?, speciality=?, bio=?
         WHERE staff_id=?'
    )->execute([$full_name, $email ?: null, $phone ?: null, $speciality ?: null, $bio ?: null, $id]);

    jsonResponse(true, 'Staff member updated.');
}

// ── TOGGLE ACTIVE ────────────────────────────────────────────
function handleToggle() {
    if (!isAdmin()) jsonResponse(false, 'Admin only.');
    $db = getDB();
    $id = (int)($_POST['staff_id'] ?? 0);
    if (!$id) jsonResponse(false, 'Staff ID required.');
    $db->prepare('UPDATE staff SET is_active = NOT is_active WHERE staff_id = ?')->execute([$id]);
    jsonResponse(true, 'Status toggled.');
}

// ── DELETE ───────────────────────────────────────────────────
function handleDelete() {
    if (!isAdmin()) jsonResponse(false, 'Admin only.');
    $db = getDB();
    $id = (int)($_POST['staff_id'] ?? 0);
    if (!$id) jsonResponse(false, 'Staff ID required.');

    // Unassign from any bookings first
    $db->prepare('UPDATE bookings SET assigned_staff_id = NULL WHERE assigned_staff_id = ?')->execute([$id]);
    $db->prepare('DELETE FROM staff WHERE staff_id = ?')->execute([$id]);
    jsonResponse(true, 'Staff member removed.');
}

// ── ASSIGN STAFF TO BOOKING ──────────────────────────────────
function handleAssign() {
    if (!isAdmin()) jsonResponse(false, 'Admin only.');
    $db         = getDB();
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $staff_id   = isset($_POST['staff_id']) && (int)$_POST['staff_id'] > 0
                  ? (int)$_POST['staff_id'] : null;

    if (!$booking_id) jsonResponse(false, 'Booking ID required.');

    if ($staff_id) {
        $stmt = $db->prepare('SELECT staff_id FROM staff WHERE staff_id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$staff_id]);
        if (!$stmt->fetch()) jsonResponse(false, 'Staff member not found or inactive.');
    }

    $db->prepare('UPDATE bookings SET assigned_staff_id = ? WHERE booking_id = ?')
       ->execute([$staff_id, $booking_id]);

    jsonResponse(true, $staff_id ? 'Technician assigned.' : 'Technician unassigned.');
}
