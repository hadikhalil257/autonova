<?php ob_start();
// ============================================================
//  AUTONOVA — Reviews & Ratings Backend

//  Actions: submit, get_my, get_by_service, get_all (admin),
//           approve, reject, delete (admin), get_stats
// ============================================================
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'submit':          handleSubmit();        break;
    case 'get_my':          handleGetMy();         break;
    case 'get_by_service':  handleGetByService();  break;
    case 'get_all':         handleGetAll();        break;  // admin
    case 'approve':         handleApprove();       break;  // admin
    case 'reject':          handleReject();        break;  // admin
    case 'delete':          handleDelete();        break;  // admin
    case 'get_stats':       handleGetStats();      break;  // public
    case 'can_review':      handleCanReview();     break;
    default:                jsonResponse(false, 'Invalid action.');
}

// ── SUBMIT REVIEW ────────────────────────────────────────────
function handleSubmit() {
    if (!isLoggedIn()) jsonResponse(false, 'Please log in.');
    $db          = getDB();
    $customer_id = (int)$_SESSION['user_id'];
    $booking_id  = (int)($_POST['booking_id'] ?? 0);
    $rating      = (int)($_POST['rating']     ?? 0);
    $comment     = trim($_POST['comment']     ?? '');

    if (!$booking_id) jsonResponse(false, 'Booking ID required.');
    if ($rating < 1 || $rating > 5) jsonResponse(false, 'Rating must be 1–5 stars.');

    // Verify booking belongs to customer and is completed
    $stmt = $db->prepare(
        'SELECT b.booking_id, b.service_id, b.status, s.name AS service_name
         FROM bookings b
         JOIN services s ON s.service_id = b.service_id
         WHERE b.booking_id = ? AND b.customer_id = ? LIMIT 1'
    );
    $stmt->execute([$booking_id, $customer_id]);
    $booking = $stmt->fetch();
    if (!$booking) jsonResponse(false, 'Booking not found.');
    if ($booking['status'] !== 'completed') jsonResponse(false, 'You can only review completed bookings.');

    // Check not already reviewed
    $stmt = $db->prepare('SELECT review_id FROM reviews WHERE booking_id = ? LIMIT 1');
    $stmt->execute([$booking_id]);
    if ($stmt->fetch()) jsonResponse(false, 'You have already reviewed this booking.');

    $stmt = $db->prepare(
        'INSERT INTO reviews (booking_id, customer_id, service_id, rating, comment, status)
         VALUES (?, ?, ?, ?, ?, "pending")'
    );
    $stmt->execute([$booking_id, $customer_id, $booking['service_id'], $rating, $comment ?: null]);

    // Notify all admins
    $customer_name = $_SESSION['full_name'] ?? $_SESSION['name'] ?? 'A customer';
    $stars = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
    $admins = $db->query('SELECT user_id FROM users WHERE role = "admin" AND is_active = 1')
                 ->fetchAll(PDO::FETCH_COLUMN);
    try {
        $notifStmt = $db->prepare(
            'INSERT INTO notifications (user_id, type, title, message, link)
             VALUES (?, "system", ?, ?, "?section=reviews")'
        );
        foreach ($admins as $aid) {
            $notifStmt->execute([
                $aid,
                '⭐ New Review',
                $customer_name . ' left a ' . $stars . ' review for ' . $booking['service_name'] . '. Pending approval.'
            ]);
        }
    } catch (PDOException $e) {
        error_log('Review notification failed: ' . $e->getMessage());
    }

    jsonResponse(true, 'Review submitted. It will appear after approval. Thank you!');
}

// ── GET MY REVIEWS ───────────────────────────────────────────
function handleGetMy() {
    if (!isLoggedIn()) jsonResponse(false, 'Please log in.');
    $db = getDB();
    $stmt = $db->prepare(
        'SELECT r.*, s.name AS service_name, b.booking_date
         FROM reviews r
         JOIN services s ON r.service_id = s.service_id
         JOIN bookings b ON r.booking_id = b.booking_id
         WHERE r.customer_id = ?
         ORDER BY r.created_at DESC'
    );
    $stmt->execute([(int)$_SESSION['user_id']]);
    jsonResponse(true, 'OK', ['reviews' => $stmt->fetchAll()]);
}

// ── GET BY SERVICE (public — approved only) ──────────────────
function handleGetByService() {
    $db         = getDB();
    $service_id = (int)($_GET['service_id'] ?? 0);
    if (!$service_id) jsonResponse(false, 'Service ID required.');

    $stmt = $db->prepare(
        'SELECT r.rating, r.comment, r.created_at,
                u.full_name AS reviewer_name
         FROM reviews r
         JOIN users u ON r.customer_id = u.user_id
         WHERE r.service_id = ? AND r.status = "approved"
         ORDER BY r.created_at DESC
         LIMIT 20'
    );
    $stmt->execute([$service_id]);
    jsonResponse(true, 'OK', ['reviews' => $stmt->fetchAll()]);
}

// ── GET ALL (admin) ──────────────────────────────────────────
function handleGetAll() {
    if (!isAdmin()) jsonResponse(false, 'Admin only.');
    $db     = getDB();
    $status = $_GET['status'] ?? 'all';

    $sql = 'SELECT r.*, s.name AS service_name,
                   u.full_name AS reviewer_name, u.email AS reviewer_email,
                   b.booking_date
            FROM reviews r
            JOIN services s ON r.service_id = s.service_id
            JOIN users    u ON r.customer_id = u.user_id
            JOIN bookings b ON r.booking_id  = b.booking_id';
    $params = [];
    if ($status !== 'all') { $sql .= ' WHERE r.status = ?'; $params[] = $status; }
    $sql .= ' ORDER BY r.created_at DESC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    jsonResponse(true, 'OK', ['reviews' => $stmt->fetchAll()]);
}

// ── APPROVE ──────────────────────────────────────────────────
function handleApprove() {
    if (!isAdmin()) jsonResponse(false, 'Admin only.');
    $db = getDB();
    $id = (int)($_POST['review_id'] ?? 0);
    if (!$id) jsonResponse(false, 'Review ID required.');
    $db->prepare('UPDATE reviews SET status="approved" WHERE review_id=?')->execute([$id]);
    jsonResponse(true, 'Review approved and published.');
}

// ── REJECT ───────────────────────────────────────────────────
function handleReject() {
    if (!isAdmin()) jsonResponse(false, 'Admin only.');
    $db = getDB();
    $id = (int)($_POST['review_id'] ?? 0);
    if (!$id) jsonResponse(false, 'Review ID required.');
    $db->prepare('UPDATE reviews SET status="rejected" WHERE review_id=?')->execute([$id]);
    jsonResponse(true, 'Review rejected.');
}

// ── DELETE ───────────────────────────────────────────────────
function handleDelete() {
    if (!isAdmin()) jsonResponse(false, 'Admin only.');
    $db = getDB();
    $id = (int)($_POST['review_id'] ?? 0);
    if (!$id) jsonResponse(false, 'Review ID required.');
    $db->prepare('DELETE FROM reviews WHERE review_id=?')->execute([$id]);
    jsonResponse(true, 'Review deleted.');
}

// ── GET STATS (public — for index.php + service_detail.php) ──
function handleGetStats() {
    $db         = getDB();
    $service_id = (int)($_GET['service_id'] ?? 0);
    $sql = 'SELECT COUNT(*) AS total,
                   ROUND(AVG(rating),1) AS avg_rating,
                   SUM(rating=5) AS five, SUM(rating=4) AS four,
                   SUM(rating=3) AS three, SUM(rating=2) AS two,
                   SUM(rating=1) AS one
            FROM reviews WHERE status="approved"';
    $params = [];
    if ($service_id) { $sql .= ' AND service_id=?'; $params[] = $service_id; }
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $stats = $stmt->fetch();

    // Recent approved reviews for homepage
    $recent = [];
    if (!$service_id) {
        $stmt2 = $db->prepare(
            'SELECT r.rating, r.comment, r.created_at,
                    u.full_name AS reviewer_name,
                    s.name AS service_name
             FROM reviews r
             JOIN users    u ON r.customer_id = u.user_id
             JOIN services s ON r.service_id  = s.service_id
             WHERE r.status = "approved" AND r.comment IS NOT NULL AND r.comment != ""
             ORDER BY r.created_at DESC LIMIT 6'
        );
        $stmt2->execute();
        $recent = $stmt2->fetchAll();
    }

    jsonResponse(true, 'OK', ['stats' => $stats, 'recent' => $recent]);
}

// ── CAN REVIEW ───────────────────────────────────────────────
function handleCanReview() {
    if (!isLoggedIn()) jsonResponse(true, 'OK', ['can_review' => false, 'reviewable' => []]);
    $db = getDB();
    $uid = (int)$_SESSION['user_id'];
    $stmt = $db->prepare(
        'SELECT b.booking_id, b.service_id, b.booking_date, s.name AS service_name
         FROM bookings b
         JOIN services s ON b.service_id = s.service_id
         LEFT JOIN reviews r ON r.booking_id = b.booking_id
         WHERE b.customer_id = ? AND b.status = "completed" AND r.review_id IS NULL
         ORDER BY b.booking_date DESC'
    );
    $stmt->execute([$uid]);
    $reviewable = $stmt->fetchAll();
    jsonResponse(true, 'OK', ['reviewable' => $reviewable]);
}
