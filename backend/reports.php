<?php ob_start();

require_once __DIR__ . '/config.php';

if (!isAdmin()) { jsonResponse(false, 'Access denied.'); }

// ── Guard: admin only for all reports ────────────────────────
if (!isLoggedIn() || !isAdmin()) {
    jsonResponse(false, 'Access denied. Admins only.');
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'dashboard_summary': handleDashboardSummary(); break;
    case 'bookings_report':   handleBookingsReport();   break;
    case 'revenue_report':    handleRevenueReport();    break;
    case 'customers_report':  handleCustomersReport();  break;
    case 'services_report':   handleServicesReport();   break;
    case 'activity_report':   handleActivityReport();   break;
    case 'export_csv':        handleExportCSV();        break;
    default:                  jsonResponse(false, 'Invalid action.');
}


//  DASHBOARD SUMMARY
//  Single call that powers all admin dashboard stat cards.

function handleDashboardSummary(): void {
    $db = getDB();

    // ── Booking counts by status ─────────────────────────────
    $stmt = $db->query(
        'SELECT
            COUNT(*)                              AS total_bookings,
            SUM(status = "pending")               AS pending,
            SUM(status = "confirmed")             AS confirmed,
            SUM(status = "in_progress")           AS in_progress,
            SUM(status = "completed")             AS completed,
            SUM(status = "cancelled")             AS cancelled
         FROM bookings'
    );
    $bookingStats = $stmt->fetch();

    // ── Revenue totals ───────────────────────────────────────
    $stmt = $db->query(
        'SELECT
            COALESCE(SUM(CASE WHEN status = "successful" THEN amount END), 0) AS total_revenue,
            COALESCE(SUM(CASE WHEN status = "pending"    THEN amount END), 0) AS pending_revenue,
            COUNT(CASE  WHEN status = "successful" THEN 1 END)                AS paid_count,
            COUNT(CASE  WHEN status = "failed"     THEN 1 END)                AS failed_count
         FROM payments'
    );
    $revenueStats = $stmt->fetch();

    // ── Customer counts ──────────────────────────────────────
    $stmt = $db->query(
        'SELECT
            SUM(role = "customer")                         AS total_customers,
            SUM(role = "customer" AND is_active = 1)      AS active_customers,
            SUM(role = "admin")                           AS total_admins
         FROM users'
    );
    $customerStats = $stmt->fetch();

    // ── Top 3 services by booking count ─────────────────────
    $stmt = $db->query(
        'SELECT s.name, COUNT(b.booking_id) AS total_bookings
         FROM services s
         LEFT JOIN bookings b ON s.service_id = b.service_id
         GROUP BY s.service_id, s.name
         ORDER BY total_bookings DESC
         LIMIT 3'
    );
    $topServices = $stmt->fetchAll();

    // ── Bookings in last 7 days (for mini chart) ─────────────
    $stmt = $db->query(
        'SELECT DATE(booking_date) AS day, COUNT(*) AS count
         FROM bookings
         WHERE booking_date >= CURDATE() - INTERVAL 6 DAY
         GROUP BY DATE(booking_date)
         ORDER BY day ASC'
    );
    $weeklyBookings = $stmt->fetchAll();

    // ── Recent 5 bookings ────────────────────────────────────
    $stmt = $db->query(
        'SELECT b.booking_id, b.booking_date, b.booking_time, b.status,
                s.name AS service_name,
                u.full_name AS customer_name
         FROM bookings b
         JOIN services s ON b.service_id  = s.service_id
         JOIN users    u ON b.customer_id = u.user_id
         ORDER BY b.created_at DESC
         LIMIT 5'
    );
    $recentBookings = $stmt->fetchAll();

    jsonResponse(true, 'Dashboard summary retrieved.', [
        'bookings'        => $bookingStats,
        'revenue'         => $revenueStats,
        'customers'       => $customerStats,
        'top_services'    => $topServices,
        'weekly_bookings' => $weeklyBookings,
        'recent_bookings' => $recentBookings,
    ]);
}


//  BOOKINGS REPORT
//  Filterable by date range, status, service.

function handleBookingsReport(): void {
    $db = getDB();

    $date_from  = $_GET['date_from']  ?? '';
    $date_to    = $_GET['date_to']    ?? '';
    $status     = $_GET['status']     ?? '';
    $service_id = (int)($_GET['service_id'] ?? 0);

    $sql    = 'SELECT b.booking_id, b.booking_date, b.booking_time, b.status,
                      b.notes, b.created_at,
                      s.name  AS service_name, s.price,
                      u.full_name AS customer_name, u.email, u.phone,
                      p.status AS payment_status, p.amount, p.paid_at
               FROM bookings b
               JOIN services  s ON b.service_id  = s.service_id
               JOIN users     u ON b.customer_id = u.user_id
               LEFT JOIN payments p ON b.booking_id = p.booking_id
               WHERE 1=1';
    $params = [];

    if ($date_from) {
        $sql .= ' AND b.booking_date >= ?';
        $params[] = $date_from;
    }
    if ($date_to) {
        $sql .= ' AND b.booking_date <= ?';
        $params[] = $date_to;
    }
    if ($status) {
        $sql .= ' AND b.status = ?';
        $params[] = $status;
    }
    if ($service_id) {
        $sql .= ' AND b.service_id = ?';
        $params[] = $service_id;
    }

    $sql .= ' ORDER BY b.booking_date DESC, b.booking_time DESC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();

    // Aggregate summary for the filtered set
    $summary = [
        'total'       => count($bookings),
        'pending'     => count(array_filter($bookings, fn($b) => $b['status'] === 'pending')),
        'confirmed'   => count(array_filter($bookings, fn($b) => $b['status'] === 'confirmed')),
        'in_progress' => count(array_filter($bookings, fn($b) => $b['status'] === 'in_progress')),
        'completed'   => count(array_filter($bookings, fn($b) => $b['status'] === 'completed')),
        'cancelled'   => count(array_filter($bookings, fn($b) => $b['status'] === 'cancelled')),
    ];

    jsonResponse(true, 'Bookings report retrieved.', [
        'summary'  => $summary,
        'bookings' => $bookings
    ]);
}


//  REVENUE REPORT
//  Monthly breakdown + totals, filterable by date range.

function handleRevenueReport(): void {
    $db = getDB();

    $date_from = $_GET['date_from'] ?? date('Y-m-01', strtotime('-5 months'));
    $date_to   = $_GET['date_to']   ?? date('Y-m-d');

    // Monthly revenue breakdown
    $stmt = $db->prepare(
        'SELECT
            DATE_FORMAT(paid_at, "%Y-%m") AS month,
            COUNT(*)                       AS transactions,
            SUM(amount)                    AS revenue,
            SUM(status = "successful")     AS successful,
            SUM(status = "failed")         AS failed,
            SUM(status = "refunded")       AS refunded
         FROM payments
         WHERE DATE(paid_at) BETWEEN ? AND ?
         GROUP BY DATE_FORMAT(paid_at, "%Y-%m")
         ORDER BY month ASC'
    );
    $stmt->execute([$date_from, $date_to]);
    $monthly = $stmt->fetchAll();

    // Overall totals for the period
    $stmt = $db->prepare(
        'SELECT
            COALESCE(SUM(CASE WHEN status = "successful" THEN amount END), 0) AS total_revenue,
            COALESCE(SUM(CASE WHEN status = "refunded"   THEN amount END), 0) AS total_refunded,
            COUNT(CASE  WHEN status = "successful" THEN 1 END)                AS total_paid,
            COUNT(CASE  WHEN status = "failed"     THEN 1 END)                AS total_failed,
            COUNT(CASE  WHEN status = "refunded"   THEN 1 END)                AS total_refunded_count
         FROM payments
         WHERE DATE(COALESCE(paid_at, created_at)) BETWEEN ? AND ?'
    );
    $stmt->execute([$date_from, $date_to]);
    $totals = $stmt->fetch();

    // Revenue by service for the period
    $stmt = $db->prepare(
        'SELECT s.name AS service_name,
                COUNT(p.payment_id)  AS bookings_paid,
                SUM(p.amount)        AS revenue
         FROM payments p
         JOIN bookings b ON p.booking_id = b.booking_id
         JOIN services s ON b.service_id = s.service_id
         WHERE p.status = "successful"
           AND DATE(p.paid_at) BETWEEN ? AND ?
         GROUP BY s.service_id, s.name
         ORDER BY revenue DESC'
    );
    $stmt->execute([$date_from, $date_to]);
    $byService = $stmt->fetchAll();

    jsonResponse(true, 'Revenue report retrieved.', [
        'period'     => ['from' => $date_from, 'to' => $date_to],
        'totals'     => $totals,
        'monthly'    => $monthly,
        'by_service' => $byService,
    ]);
}


//  CUSTOMERS REPORT

function handleCustomersReport(): void {
    $db = getDB();

    // All customers with booking + spend summary
    $stmt = $db->query(
        'SELECT u.user_id, u.full_name, u.email, u.phone,
                u.profile_picture, u.role, u.is_active, u.created_at,
                COUNT(b.booking_id)                               AS total_bookings,
                SUM(b.status = "completed")                       AS completed_bookings,
                SUM(b.status = "cancelled")                       AS cancelled_bookings,
                COALESCE(SUM(
                    CASE WHEN p.status = "successful" THEN p.amount END
                ), 0)                                             AS total_spent
         FROM users u
         LEFT JOIN bookings b ON u.user_id   = b.customer_id
         LEFT JOIN payments p ON b.booking_id = p.booking_id
         WHERE u.role = "customer"
         GROUP BY u.user_id
         ORDER BY u.is_active DESC, total_spent DESC'
    );
    $customers = $stmt->fetchAll();

    // New customers per month (last 6 months)
    $stmt = $db->query(
        'SELECT DATE_FORMAT(created_at, "%Y-%m") AS month,
                COUNT(*) AS new_customers
         FROM users
         WHERE role = "customer"
           AND created_at >= NOW() - INTERVAL 6 MONTH
         GROUP BY DATE_FORMAT(created_at, "%Y-%m")
         ORDER BY month ASC'
    );
    $growth = $stmt->fetchAll();

    jsonResponse(true, 'Customers report retrieved.', [
        'summary' => [
            'total'    => count($customers),
            'active'   => count(array_filter($customers, fn($c) => $c['is_active'])),
            'inactive' => count(array_filter($customers, fn($c) => !$c['is_active'])),
        ],
        'customers' => $customers,
        'growth'    => $growth,
    ]);
}


//  SERVICES REPORT

function handleServicesReport(): void {
    $db = getDB();

    $stmt = $db->query(
        'SELECT s.service_id, s.name, s.price, s.duration_min, s.is_available,
                COUNT(b.booking_id)               AS total_bookings,
                SUM(b.status = "completed")        AS completed,
                SUM(b.status = "cancelled")        AS cancelled,
                SUM(b.status = "in_progress")      AS in_progress,
                COALESCE(SUM(
                    CASE WHEN p.status = "successful" THEN p.amount END
                ), 0)                              AS total_revenue
         FROM services s
         LEFT JOIN bookings b ON s.service_id  = b.service_id
         LEFT JOIN payments p ON b.booking_id  = p.booking_id
         GROUP BY s.service_id
         ORDER BY total_bookings DESC'
    );
    $services = $stmt->fetchAll();

    jsonResponse(true, 'Services report retrieved.', [
        'summary' => [
            'total'     => count($services),
            'available' => count(array_filter($services, fn($s) => $s['is_available'])),
            'disabled'  => count(array_filter($services, fn($s) => !$s['is_available'])),
        ],
        'services' => $services,
    ]);
}


//  ACTIVITY REPORT  (system log viewer)

function handleActivityReport(): void {
    $db = getDB();

    $action_filter = $_GET['action_filter'] ?? '';
    $date_from     = $_GET['date_from']     ?? '';
    $date_to       = $_GET['date_to']       ?? '';
    $user_id       = (int)($_GET['user_id'] ?? 0);
    $limit         = min((int)($_GET['limit'] ?? 50), 200); // cap at 200

    $sql    = 'SELECT al.log_id, al.action, al.description,
                      al.ip_address, al.created_at,
                      u.full_name AS user_name, u.role
               FROM activity_logs al
               LEFT JOIN users u ON al.user_id = u.user_id
               WHERE 1=1';
    $params = [];

    if ($action_filter) {
        $sql .= ' AND al.action LIKE ?';
        $params[] = '%' . $action_filter . '%';
    }
    if ($date_from) {
        $sql .= ' AND DATE(al.created_at) >= ?';
        $params[] = $date_from;
    }
    if ($date_to) {
        $sql .= ' AND DATE(al.created_at) <= ?';
        $params[] = $date_to;
    }
    if ($user_id) {
        $sql .= ' AND al.user_id = ?';
        $params[] = $user_id;
    }

    $sql .= ' ORDER BY al.created_at DESC LIMIT ' . $limit;

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();

    // Action frequency breakdown
    $stmt = $db->query(
        'SELECT action, COUNT(*) AS count
         FROM activity_logs
         GROUP BY action
         ORDER BY count DESC'
    );
    $frequency = $stmt->fetchAll();

    jsonResponse(true, 'Activity report retrieved.', [
        'logs'      => $logs,
        'frequency' => $frequency,
        'count'     => count($logs),
    ]);
}

// ============================================================
//  EXPORT CSV
//  Streams a CSV file for bookings or payments report.
// ============================================================
function handleExportCSV(): void {
    $type      = $_GET['type']      ?? 'bookings';
    $date_from = $_GET['date_from'] ?? '';
    $date_to   = $_GET['date_to']   ?? '';
    $db        = getDB();

    $filename = 'autonova_' . $type . '_' . date('Y-m-d') . '.csv';

    // Stream headers
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');

    if ($type === 'bookings') {
        fputcsv($out, [
            'Booking ID','Customer','Email','Phone',
            'Service','Price','Date','Time',
            'Status','Payment Status','Paid At','Notes'
        ]);

        $sql    = 'SELECT b.booking_id,
                          u.full_name, u.email, u.phone,
                          s.name AS service, s.price,
                          b.booking_date, b.booking_time, b.status,
                          p.status AS payment_status, p.paid_at, b.notes
                   FROM bookings b
                   JOIN services  s ON b.service_id  = s.service_id
                   JOIN users     u ON b.customer_id = u.user_id
                   LEFT JOIN payments p ON b.booking_id = p.booking_id
                   WHERE 1=1';
        $params = [];

        if ($date_from) { $sql .= ' AND b.booking_date >= ?'; $params[] = $date_from; }
        if ($date_to)   { $sql .= ' AND b.booking_date <= ?'; $params[] = $date_to;   }

        $sql .= ' ORDER BY b.booking_date DESC';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        while ($row = $stmt->fetch()) {
            fputcsv($out, array_values($row));
        }

    } elseif ($type === 'revenue') {
        fputcsv($out, [
            'Payment ID','Customer','Email',
            'Service','Amount','Method',
            'Status','Transaction Ref','Paid At'
        ]);

        $sql    = 'SELECT p.payment_id,
                          u.full_name, u.email,
                          s.name, p.amount, p.method,
                          p.status, p.transaction_ref, p.paid_at
                   FROM payments p
                   JOIN bookings b ON p.booking_id  = b.booking_id
                   JOIN services s ON b.service_id  = s.service_id
                   JOIN users    u ON b.customer_id = u.user_id
                   WHERE 1=1';
        $params = [];

        if ($date_from) { $sql .= ' AND DATE(p.paid_at) >= ?'; $params[] = $date_from; }
        if ($date_to)   { $sql .= ' AND DATE(p.paid_at) <= ?'; $params[] = $date_to;   }

        $sql .= ' ORDER BY p.paid_at DESC';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        while ($row = $stmt->fetch()) {
            fputcsv($out, array_values($row));
        }
    }

    fclose($out);
    exit;
}
