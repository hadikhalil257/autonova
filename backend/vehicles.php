<?php
// ============================================================
//  AUTONOVA — Vehicles Backend

// ============================================================
require_once __DIR__ . '/config.php';
if (!isLoggedIn()) jsonResponse(false, 'Not logged in.');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_my':    handleGetMy();    break;
    case 'create':    handleCreate();   break;
    case 'update':    handleUpdate();   break;
    case 'delete':    handleDelete();   break;
    default:          jsonResponse(false, 'Invalid action.');
}

// ── GET ALL VEHICLES FOR CURRENT USER ────────────────────────
function handleGetMy(): void {
    $db   = getDB();
    $uid  = (int)$_SESSION['user_id'];
    $stmt = $db->prepare(
        'SELECT vehicle_id, nickname, make, model, year, plate, color, notes, created_at
         FROM vehicles WHERE user_id = ? ORDER BY created_at DESC'
    );
    $stmt->execute([$uid]);
    jsonResponse(true, 'Vehicles retrieved.', ['vehicles' => $stmt->fetchAll()]);
}

// ── CREATE ────────────────────────────────────────────────────
function handleCreate(): void {
    $db       = getDB();
    $uid      = (int)$_SESSION['user_id'];
    $make     = trim($_POST['make']     ?? '');
    $model    = trim($_POST['model']    ?? '');
    $year     = (int)($_POST['year']    ?? 0);
    $nickname = trim($_POST['nickname'] ?? '');
    $plate    = trim($_POST['plate']    ?? '');
    $color    = trim($_POST['color']    ?? '');
    $notes    = trim($_POST['notes']    ?? '');

    if (!$make || !$model || !$year) {
        jsonResponse(false, 'Make, model, and year are required.');
    }
    $currentYear = (int)date('Y');
    if ($year < 1900 || $year > $currentYear + 1) {
        jsonResponse(false, "Year must be between 1900 and " . ($currentYear + 1) . ".");
    }

    // Limit to 5 vehicles per user
    $count = $db->prepare('SELECT COUNT(*) FROM vehicles WHERE user_id = ?');
    $count->execute([$uid]);
    if ((int)$count->fetchColumn() >= 5) {
        jsonResponse(false, 'You can save up to 5 vehicles. Please delete one first.');
    }

    $stmt = $db->prepare(
        'INSERT INTO vehicles (user_id, nickname, make, model, year, plate, color, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$uid, $nickname ?: null, $make, $model, $year,
                    $plate ?: null, $color ?: null, $notes ?: null]);

    $id = (int)$db->lastInsertId();
    logActivity($db, $uid, 'VEHICLE_ADDED', "Vehicle #{$id} added: {$year} {$make} {$model}.");
    jsonResponse(true, 'Vehicle saved.', ['vehicle_id' => $id]);
}

// ── UPDATE ────────────────────────────────────────────────────
function handleUpdate(): void {
    $db         = getDB();
    $uid        = (int)$_SESSION['user_id'];
    $vehicleId  = (int)($_POST['vehicle_id'] ?? 0);
    $make       = trim($_POST['make']     ?? '');
    $model      = trim($_POST['model']    ?? '');
    $year       = (int)($_POST['year']    ?? 0);
    $nickname   = trim($_POST['nickname'] ?? '');
    $plate      = trim($_POST['plate']    ?? '');
    $color      = trim($_POST['color']    ?? '');
    $notes      = trim($_POST['notes']    ?? '');

    if (!$vehicleId || !$make || !$model || !$year) {
        jsonResponse(false, 'Vehicle ID, make, model, and year are required.');
    }

    // Ensure belongs to this user
    $check = $db->prepare('SELECT vehicle_id FROM vehicles WHERE vehicle_id = ? AND user_id = ?');
    $check->execute([$vehicleId, $uid]);
    if (!$check->fetch()) jsonResponse(false, 'Vehicle not found.');

    $db->prepare(
        'UPDATE vehicles SET nickname=?, make=?, model=?, year=?, plate=?, color=?, notes=?
         WHERE vehicle_id = ? AND user_id = ?'
    )->execute([$nickname ?: null, $make, $model, $year,
                $plate ?: null, $color ?: null, $notes ?: null,
                $vehicleId, $uid]);

    jsonResponse(true, 'Vehicle updated.');
}

// ── DELETE ────────────────────────────────────────────────────
function handleDelete(): void {
    $db        = getDB();
    $uid       = (int)$_SESSION['user_id'];
    $vehicleId = (int)($_POST['vehicle_id'] ?? 0);

    if (!$vehicleId) jsonResponse(false, 'Vehicle ID required.');

    $stmt = $db->prepare('DELETE FROM vehicles WHERE vehicle_id = ? AND user_id = ?');
    $stmt->execute([$vehicleId, $uid]);
    if (!$stmt->rowCount()) jsonResponse(false, 'Vehicle not found.');

    jsonResponse(true, 'Vehicle removed.');
}

// ── ACTIVITY LOG HELPER ───────────────────────────────────────
function logActivity(PDO $db, int $userId, string $action, string $desc): void {
    try {
        $db->prepare(
            'INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?,?,?,?)'
        )->execute([$userId, $action, $desc, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Exception $e) { /* non-fatal */ }
}
