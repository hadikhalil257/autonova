<?php ob_start();
// ============================================================
//  AUTONOVA — Services Handler

//  Handles: get_all, get_one, create, update, delete, toggle
// ============================================================

require_once __DIR__ . '/config.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_all':      handleGetAll();      break;
    case 'get_one':      handleGetOne();      break;
    case 'create':       handleCreate();      break;
    case 'update':       handleUpdate();      break;
    case 'delete':       handleDelete();      break;
    case 'toggle':       handleToggle();      break;
    case 'update_price': handleUpdatePrice(); break;
    default:             jsonResponse(false, 'Invalid action.');
}

// ============================================================
//  GET ALL SERVICES  (public — customers browse, UC AN-002)
// ============================================================
function handleGetAll(): void {
    $db = getDB();

    // Customers only see available services;
    // admins see everything including disabled ones.
    $adminView = isLoggedIn() && isAdmin();

    $sql    = 'SELECT service_id, name, description, price,
                      duration_min, is_available, created_at
               FROM services';
    $params = [];

    if (!$adminView) {
        $sql    .= ' WHERE is_available = 1';
    }

    // Optional search by name
    $search = trim($_GET['search'] ?? '');
    if ($search) {
        $sql    .= ($adminView ? ' WHERE' : ' AND') . ' name LIKE ?';
        $params[] = '%' . $search . '%';
    }

    $sql .= ' ORDER BY name ASC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $services = $stmt->fetchAll();

    jsonResponse(true, 'Services retrieved.', ['services' => $services]);
}

// ============================================================
//  GET ONE SERVICE
// ============================================================
function handleGetOne(): void {
    $db         = getDB();
    $service_id = (int)($_GET['service_id'] ?? 0);

    if (!$service_id) {
        jsonResponse(false, 'Service ID is required.');
    }

    $stmt = $db->prepare(
        'SELECT service_id, name, description, price,
                duration_min, is_available, created_at, updated_at
         FROM services WHERE service_id = ? LIMIT 1'
    );
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();

    if (!$service) {
        jsonResponse(false, 'Service not found.');
    }

    // Customers cannot view disabled services
    if (!isAdmin() && !$service['is_available']) {
        jsonResponse(false, 'Service not found.');
    }

    // Booking count for this service (admin insight)
    $stats = [];
    if (isAdmin()) {
        $stmt = $db->prepare(
            'SELECT
                COUNT(*)                                          AS total_bookings,
                SUM(status = "completed")                        AS completed,
                SUM(status = "cancelled")                        AS cancelled,
                SUM(status IN ("pending","confirmed","in_progress")) AS active
             FROM bookings WHERE service_id = ?'
        );
        $stmt->execute([$service_id]);
        $stats = $stmt->fetch();
    }

    jsonResponse(true, 'Service retrieved.', [
        'service' => $service,
        'stats'   => $stats
    ]);
}

// ============================================================
//  CREATE SERVICE  (admin only — UC AN-006)
// ============================================================
function handleCreate(): void {
    requireAdmin();
    $db = getDB();

    // ── 1. Input ─────────────────────────────────────────────
    $name         = trim($_POST['name']         ?? '');
    $description  = trim($_POST['description']  ?? '');
    $price        = $_POST['price']             ?? '';
    $duration_min = (int)($_POST['duration_min'] ?? 60);

    // ── 2. Validate ──────────────────────────────────────────
    if (empty($name)) {
        jsonResponse(false, 'Service name is required.');
    }

    if (!is_numeric($price) || (float)$price < 0) {
        jsonResponse(false, 'Price must be a positive number.');
    }

    if ($duration_min <= 0) {
        jsonResponse(false, 'Duration must be greater than 0 minutes.');
    }

    // Prevent duplicate service names
    $stmt = $db->prepare(
        'SELECT service_id FROM services WHERE name = ? LIMIT 1'
    );
    $stmt->execute([$name]);
    if ($stmt->fetch()) {
        jsonResponse(false, "A service named \"{$name}\" already exists.");
    }

    // ── 3. Insert ────────────────────────────────────────────
    $stmt = $db->prepare(
        'INSERT INTO services (name, description, price, duration_min, is_available)
         VALUES (?, ?, ?, ?, 1)'
    );
    $stmt->execute([$name, $description, (float)$price, $duration_min]);
    $service_id = (int)$db->lastInsertId();

    logServiceActivity($db, 'SERVICE_CREATED',
        "Service #{$service_id} \"{$name}\" created by admin.");

    jsonResponse(true, "Service \"{$name}\" created successfully.", [
        'service_id' => $service_id
    ]);
}

// ============================================================
//  UPDATE SERVICE  (admin only — UC AN-006)
// ============================================================
function handleUpdate(): void {
    requireAdmin();
    $db = getDB();

    $service_id   = (int)($_POST['service_id']   ?? 0);
    $name         = trim($_POST['name']          ?? '');
    $description  = trim($_POST['description']   ?? '');
    $price        = $_POST['price']              ?? '';
    $duration_min = (int)($_POST['duration_min'] ?? 0);

    if (!$service_id) {
        jsonResponse(false, 'Service ID is required.');
    }

    // Load existing service
    $stmt = $db->prepare(
        'SELECT service_id, name FROM services WHERE service_id = ? LIMIT 1'
    );
    $stmt->execute([$service_id]);
    $existing = $stmt->fetch();

    if (!$existing) {
        jsonResponse(false, 'Service not found.');
    }

    // Build dynamic update — only update fields that are provided
    $fields = [];
    $params = [];

    if (!empty($name)) {
        // Check name uniqueness (excluding current service)
        $stmt = $db->prepare(
            'SELECT service_id FROM services
             WHERE name = ? AND service_id != ? LIMIT 1'
        );
        $stmt->execute([$name, $service_id]);
        if ($stmt->fetch()) {
            jsonResponse(false, "A service named \"{$name}\" already exists.");
        }
        $fields[] = 'name = ?';
        $params[] = $name;
    }

    if ($description !== '') {
        $fields[] = 'description = ?';
        $params[] = $description;
    }

    if ($price !== '' && is_numeric($price) && (float)$price >= 0) {
        $fields[] = 'price = ?';
        $params[] = (float)$price;
    } elseif ($price !== '') {
        jsonResponse(false, 'Price must be a positive number.');
    }

    if ($duration_min > 0) {
        $fields[] = 'duration_min = ?';
        $params[] = $duration_min;
    }

    if (empty($fields)) {
        jsonResponse(false, 'No valid fields provided to update.');
    }

    $params[] = $service_id;
    $sql      = 'UPDATE services SET ' . implode(', ', $fields) .
                ' WHERE service_id = ?';

    $db->prepare($sql)->execute($params);

    logServiceActivity($db, 'SERVICE_UPDATED',
        "Service #{$service_id} \"{$existing['name']}\" updated by admin.");

    jsonResponse(true, 'Service updated successfully.');
}

// ============================================================
//  DELETE SERVICE  (admin only)
//  Soft-check: block deletion if active bookings exist.
// ============================================================
function handleDelete(): void {
    requireAdmin();
    $db         = getDB();
    $service_id = (int)($_POST['service_id'] ?? 0);

    if (!$service_id) {
        jsonResponse(false, 'Service ID is required.');
    }

    $stmt = $db->prepare(
        'SELECT service_id, name FROM services WHERE service_id = ? LIMIT 1'
    );
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();

    if (!$service) {
        jsonResponse(false, 'Service not found.');
    }

    // Block deletion if active bookings reference this service
    $stmt = $db->prepare(
        'SELECT COUNT(*) AS cnt FROM bookings
         WHERE service_id = ?
         AND status IN ("pending","confirmed","in_progress")'
    );
    $stmt->execute([$service_id]);
    $row = $stmt->fetch();

    if ((int)$row['cnt'] > 0) {
        jsonResponse(false,
            "Cannot delete \"{$service['name']}\" — it has {$row['cnt']} active booking(s). " .
            'Disable it instead.');
    }

    $db->prepare('DELETE FROM services WHERE service_id = ?')
       ->execute([$service_id]);

    logServiceActivity($db, 'SERVICE_DELETED',
        "Service #{$service_id} \"{$service['name']}\" deleted by admin.");

    jsonResponse(true, "Service \"{$service['name']}\" deleted successfully.");
}

// ============================================================
//  TOGGLE AVAILABILITY  (admin only — enable / disable)
// ============================================================
function handleToggle(): void {
    requireAdmin();
    $db         = getDB();
    $service_id = (int)($_POST['service_id'] ?? 0);

    if (!$service_id) {
        jsonResponse(false, 'Service ID is required.');
    }

    $stmt = $db->prepare(
        'SELECT service_id, name, is_available FROM services
         WHERE service_id = ? LIMIT 1'
    );
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();

    if (!$service) {
        jsonResponse(false, 'Service not found.');
    }

    $newState = $service['is_available'] ? 0 : 1;
    $label    = $newState ? 'enabled' : 'disabled';

    $db->prepare('UPDATE services SET is_available = ? WHERE service_id = ?')
       ->execute([$newState, $service_id]);

    logServiceActivity($db, 'SERVICE_TOGGLED',
        "Service #{$service_id} \"{$service['name']}\" {$label} by admin.");

    jsonResponse(true, "Service \"{$service['name']}\" {$label} successfully.", [
        'is_available' => $newState
    ]);
}

// ============================================================
//  HELPERS
// ============================================================
function requireAdmin(): void {
    if (!isLoggedIn() || !isAdmin()) {
        jsonResponse(false, 'Access denied. Admins only.');
    }
}

// ── Update price only (Set Service Pricing use case) ─────────
function handleUpdatePrice(): void {
    if (!isAdmin()) jsonResponse(false, 'Unauthorised.');
    $db    = getDB();
    $id    = (int)($_POST['service_id'] ?? 0);
    $price = (float)($_POST['price']    ?? -1);
    if (!$id || $price < 0) jsonResponse(false, 'Invalid service ID or price.');
    $db->prepare('UPDATE services SET price = ? WHERE service_id = ?')->execute([$price, $id]);
    logServiceActivity($db, 'SERVICE_PRICE_UPDATED', "Price set to \${$price} for service #{$id}");
    jsonResponse(true, 'Price updated.', ['price' => $price]);
}

function logServiceActivity(PDO $db, string $action, string $desc): void {
    try {
        $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        $stmt   = $db->prepare(
            'INSERT INTO activity_logs (user_id, action, description, ip_address)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $action, $desc,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    } catch (PDOException $e) {
        error_log('Log failed: ' . $e->getMessage());
    }
}
