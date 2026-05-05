<?php ob_start();

require_once __DIR__ . '/config.php';

// ── Guard: must be logged in ─────────────────────────────────
if (!isLoggedIn()) {
    jsonResponse(false, 'You must be logged in to perform this action.', [
        'redirect' => FRONTEND_URL . '/login.php'
    ]);
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'process': handleProcessPayment(); break;
    case 'verify':  handleVerifyPayment();  break;
    case 'get_my':  handleGetMyPayments();  break;
    case 'get_one': handleGetOnePayment();  break;
    case 'get_all': handleGetAllPayments(); break;
    case 'refund':  handleRefund();         break;
    default:        jsonResponse(false, 'Invalid action.');
}


function handleProcessPayment(): void {
    $db         = getDB();
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $method     = trim($_POST['method']      ?? 'online');
    $customer_id = (int)$_SESSION['user_id'];

    // ── 1. Validate method ───────────────────────────────────
    $validMethods = ['credit_card', 'debit_card', 'cash', 'online'];
    if (!in_array($method, $validMethods, true)) {
        jsonResponse(false, 'Invalid payment method.');
    }

    if (!$booking_id) {
        jsonResponse(false, 'Booking ID is required.');
    }

    // ── 2. Load the booking ──────────────────────────────────
    $stmt = $db->prepare(
        'SELECT b.booking_id, b.customer_id, b.status AS booking_status,
                s.name AS service_name, s.price
         FROM bookings b
         JOIN services s ON b.service_id = s.service_id
         WHERE b.booking_id = ? LIMIT 1'
    );
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        jsonResponse(false, 'Booking not found.');
    }

    // Customers can only pay for their own bookings
    if (!isAdmin() && (int)$booking['customer_id'] !== $customer_id) {
        jsonResponse(false, 'Access denied.');
    }

    // Cannot pay for a cancelled booking
    if ($booking['booking_status'] === 'cancelled') {
        jsonResponse(false, 'Cannot process payment for a cancelled booking.');
    }

    // ── 3. Load the payment record ───────────────────────────
    $stmt = $db->prepare(
        'SELECT payment_id, amount, status FROM payments
         WHERE booking_id = ? LIMIT 1'
    );
    $stmt->execute([$booking_id]);
    $payment = $stmt->fetch();

    if (!$payment) {
        jsonResponse(false, 'No payment record found for this booking.');
    }

    if ($payment['status'] === 'successful') {
        jsonResponse(false, 'This booking has already been paid.');
    }

    // ── 4. Card validation (if card payment) ─────────────────
    if (in_array($method, ['credit_card', 'debit_card'], true)) {
        $card_number = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
        $card_expiry = trim($_POST['card_expiry'] ?? '');
        $card_cvv    = trim($_POST['card_cvv']    ?? '');
        $card_name   = trim($_POST['card_name']   ?? '');

        if (empty($card_number) || empty($card_expiry) ||
            empty($card_cvv)    || empty($card_name)) {
            jsonResponse(false, 'All card details are required.');
        }

        if (!preg_match('/^\d{13,19}$/', $card_number)) {
            jsonResponse(false, 'Invalid card number format.');
        }

        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $card_expiry)) {
            jsonResponse(false, 'Card expiry must be in MM/YY format.');
        }

        // Check card is not expired
        [$expMonth, $expYear] = explode('/', $card_expiry);
        $expTimestamp = mktime(0, 0, 0, (int)$expMonth + 1, 1,
                               (int)('20' . $expYear));
        if ($expTimestamp < time()) {
            jsonResponse(false, 'Your card has expired.');
        }

        if (!preg_match('/^\d{3,4}$/', $card_cvv)) {
            jsonResponse(false, 'CVV must be 3 or 4 digits.');
        }
    }

    // ── 5. Simulate gateway call ──────────────────────────────
    //  Replace this block with real Stripe/PayPal API call.
    //  Returns: ['success' => bool, 'transaction_ref' => string]
    $gatewayResult = simulateGateway($payment['amount'], $method);

    // ── 6. Update payment record ─────────────────────────────
    if ($gatewayResult['success']) {
        $stmt = $db->prepare(
            'UPDATE payments
             SET status = "successful",
                 method = ?,
                 transaction_ref = ?,
                 paid_at = NOW()
             WHERE payment_id = ?'
        );
        $stmt->execute([$method, $gatewayResult['transaction_ref'],
                        $payment['payment_id']]);

        // Confirm the booking
        $stmt = $db->prepare(
            'UPDATE bookings SET status = "confirmed" WHERE booking_id = ?'
        );
        $stmt->execute([$booking_id]);

        // Add progress entry
        addProgressEntry($db, $booking_id, (int)$_SESSION['user_id'],
            'Payment Received',
            "Payment of $" . number_format($payment['amount'], 2) .
            " confirmed via {$method}. Booking is now confirmed.");

        logPaymentActivity($db, $customer_id, 'PAYMENT_SUCCESS',
            "Payment successful for booking #{$booking_id}. " .
            "Ref: {$gatewayResult['transaction_ref']}.");

        jsonResponse(true, 'Payment successful! Your booking is confirmed.', [
            'transaction_ref' => $gatewayResult['transaction_ref'],
            'amount'          => $payment['amount'],
            'redirect'        => FRONTEND_URL .
                '/customer/payment_success.php?booking_id=' . $booking_id
        ]);

    } else {
        // Mark payment as failed
        $stmt = $db->prepare(
            'UPDATE payments SET status = "failed", method = ?
             WHERE payment_id = ?'
        );
        $stmt->execute([$method, $payment['payment_id']]);

        logPaymentActivity($db, $customer_id, 'PAYMENT_FAILED',
            "Payment failed for booking #{$booking_id}.");

        jsonResponse(false, 'Payment failed. Please check your details and try again.');
    }
}


//  VERIFY PAYMENT  (re-check status, e.g. after redirect)

function handleVerifyPayment(): void {
    $db         = getDB();
    $booking_id = (int)($_GET['booking_id'] ?? 0);

    if (!$booking_id) {
        jsonResponse(false, 'Booking ID is required.');
    }

    $stmt = $db->prepare(
        'SELECT p.payment_id, p.amount, p.status, p.method,
                p.transaction_ref, p.paid_at,
                b.status AS booking_status,
                b.customer_id,
                s.name   AS service_name
         FROM payments p
         JOIN bookings b ON p.booking_id = b.booking_id
         JOIN services s ON b.service_id = s.service_id
         WHERE p.booking_id = ? LIMIT 1'
    );
    $stmt->execute([$booking_id]);
    $payment = $stmt->fetch();

    if (!$payment) {
        jsonResponse(false, 'Payment record not found.');
    }

    if (!isAdmin() && (int)$payment['customer_id'] !== (int)$_SESSION['user_id']) {
        jsonResponse(false, 'Access denied.');
    }

    jsonResponse(true, 'Payment status retrieved.', ['payment' => $payment]);
}


//  GET MY PAYMENTS  (customer payment history)

function handleGetMyPayments(): void {
    $db          = getDB();
    $customer_id = (int)$_SESSION['user_id'];

    $stmt = $db->prepare(
        'SELECT p.payment_id, p.amount, p.status AS payment_status,
                p.method, p.transaction_ref, p.paid_at, p.created_at,
                b.booking_id, b.booking_date, b.booking_time,
                b.status AS booking_status,
                s.name   AS service_name
         FROM payments p
         JOIN bookings b ON p.booking_id  = b.booking_id
         JOIN services s ON b.service_id  = s.service_id
         WHERE b.customer_id = ?
         ORDER BY p.created_at DESC'
    );
    $stmt->execute([$customer_id]);
    $payments = $stmt->fetchAll();

    jsonResponse(true, 'Payment history retrieved.', ['payments' => $payments]);
}


//  GET ONE PAYMENT  (detail view)

function handleGetOnePayment(): void {
    $db         = getDB();
    $payment_id = (int)($_GET['payment_id'] ?? 0);

    if (!$payment_id) {
        jsonResponse(false, 'Payment ID is required.');
    }

    $stmt = $db->prepare(
        'SELECT p.*, b.customer_id, b.booking_date, b.booking_time,
                b.status AS booking_status,
                s.name   AS service_name,
                u.full_name AS customer_name, u.email
         FROM payments p
         JOIN bookings b ON p.booking_id = b.booking_id
         JOIN services s ON b.service_id = s.service_id
         JOIN users    u ON b.customer_id = u.user_id
         WHERE p.payment_id = ? LIMIT 1'
    );
    $stmt->execute([$payment_id]);
    $payment = $stmt->fetch();

    if (!$payment) {
        jsonResponse(false, 'Payment not found.');
    }

    // Customers can only view their own
    if (!isAdmin() && (int)$payment['customer_id'] !== (int)$_SESSION['user_id']) {
        jsonResponse(false, 'Access denied.');
    }

    jsonResponse(true, 'Payment details retrieved.', ['payment' => $payment]);
}


//  GET ALL PAYMENTS  (admin only — for reports UC AN-007)

function handleGetAllPayments(): void {
    if (!isAdmin()) {
        jsonResponse(false, 'Access denied. Admins only.');
    }

    $db = getDB();

    // Optional filters
    $status     = $_GET['status']     ?? '';
    $date_from  = $_GET['date_from']  ?? '';
    $date_to    = $_GET['date_to']    ?? '';

    $sql    = 'SELECT p.payment_id, p.amount, p.status AS payment_status,
                      p.method, p.transaction_ref, p.paid_at,
                      b.booking_id, b.booking_date,
                      s.name AS service_name,
                      u.full_name AS customer_name, u.email
               FROM payments p
               JOIN bookings b ON p.booking_id  = b.booking_id
               JOIN services s ON b.service_id  = s.service_id
               JOIN users    u ON b.customer_id = u.user_id
               WHERE 1=1';
    $params = [];

    if ($status) {
        $sql     .= ' AND p.status = ?';
        $params[] = $status;
    }
    if ($date_from) {
        $sql     .= ' AND DATE(p.paid_at) >= ?';
        $params[] = $date_from;
    }
    if ($date_to) {
        $sql     .= ' AND DATE(p.paid_at) <= ?';
        $params[] = $date_to;
    }

    $sql .= ' ORDER BY p.created_at DESC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $payments = $stmt->fetchAll();

    // Summary totals for dashboard
    $totalRevenue  = array_sum(array_column(
        array_filter($payments, fn($p) => $p['payment_status'] === 'successful'),
        'amount'
    ));
    $totalFailed   = count(array_filter($payments,
        fn($p) => $p['payment_status'] === 'failed'));
    $totalPending  = count(array_filter($payments,
        fn($p) => $p['payment_status'] === 'pending'));

    jsonResponse(true, 'All payments retrieved.', [
        'payments'      => $payments,
        'summary'       => [
            'total_revenue'  => round($totalRevenue, 2),
            'total_failed'   => $totalFailed,
            'total_pending'  => $totalPending,
            'total_records'  => count($payments),
        ]
    ]);
}


//  REFUND  (admin only)

function handleRefund(): void {
    if (!isLoggedIn()) {
        jsonResponse(false, 'Please log in.');
    }

    $db          = getDB();
    $payment_id  = (int)($_POST['payment_id'] ?? 0);
    $user_id     = (int)$_SESSION['user_id'];
    $is_admin    = isAdmin();

    if (!$payment_id) {
        jsonResponse(false, 'Payment ID is required.');
    }

    // Customers can only request refunds on their own payments
    $stmt = $db->prepare(
        'SELECT p.payment_id, p.booking_id, p.status, p.amount, b.customer_id
         FROM payments p
         JOIN bookings b ON b.booking_id = p.booking_id
         WHERE p.payment_id = ? LIMIT 1'
    );
    $stmt->execute([$payment_id]);
    $payment = $stmt->fetch();

    if (!$payment) {
        jsonResponse(false, 'Payment not found.');
    }

    if (!$is_admin && (int)$payment['customer_id'] !== $user_id) {
        jsonResponse(false, 'You are not authorised to request a refund for this payment.');
    }

    // Admin can approve refund_requested; customers can only request on successful payments
    if ($is_admin) {
        if (!in_array($payment['status'], ['successful', 'refund_requested'])) {
            jsonResponse(false, 'Only successful or refund-requested payments can be refunded.');
        }
    } else {
        if ($payment['status'] !== 'successful') {
            jsonResponse(false, 'Only successful payments can be refunded.');
        }
    }

    if ($is_admin) {
        // Admin: immediately process refund
        $db->prepare('UPDATE payments SET status = "refunded" WHERE payment_id = ?')
           ->execute([$payment_id]);
        $db->prepare('UPDATE bookings SET status = "cancelled" WHERE booking_id = ?')
           ->execute([$payment['booking_id']]);

        addProgressEntry($db, (int)$payment['booking_id'], $user_id,
            'Refund Issued',
            '$' . number_format($payment['amount'], 2) . ' refunded by admin.');

        logPaymentActivity($db, $user_id, 'PAYMENT_REFUNDED',
            "Payment #{$payment_id} refunded. Booking #{$payment['booking_id']} cancelled.");

        jsonResponse(true, 'Refund processed and booking cancelled successfully.');
    } else {
        // Customer: mark as refund_requested — admin reviews it
        $db->prepare('UPDATE payments SET status = "refund_requested" WHERE payment_id = ?')
           ->execute([$payment_id]);

        logPaymentActivity($db, $user_id, 'REFUND_REQUESTED',
            "Customer requested refund for Payment #{$payment_id}.");

        // Notify all admin accounts
        $customer_name = $_SESSION['full_name'] ?? $_SESSION['name'] ?? 'A customer';
        $admins = $db->query('SELECT user_id FROM users WHERE role = "admin" AND is_active = 1')
                     ->fetchAll(PDO::FETCH_COLUMN);
        try {
            $notifStmt = $db->prepare(
                'INSERT INTO notifications (user_id, type, title, message, link)
                 VALUES (?, "payment", ?, ?, "?section=payments")'
            );
            foreach ($admins as $admin_uid) {
                $notifStmt->execute([
                    $admin_uid,
                    '💳 Refund Request',
                    $customer_name . ' has requested a refund of $' . number_format($payment['amount'], 2) . ' for payment #' . $payment_id . '.'
                ]);
            }
        } catch (PDOException $e) {
            error_log('Refund notification failed: ' . $e->getMessage());
        }

        jsonResponse(true, 'Refund request submitted. We will review it within 1–3 business days.');
    }
}


//  HELPER — Simulate payment gateway
//  Replace this with Stripe/PayPal SDK in production.

function simulateGateway(float $amount, string $method): array {
    // Cash and online-transfer methods always succeed immediately
    // Card payments also succeed in this test environment (replace with real SDK for production)
    $success = true;
    return [
        'success'         => $success,
        'transaction_ref' => 'TXN-' . strtoupper(bin2hex(random_bytes(6))),
    ];
}


//  HELPER — Insert into service_progress

function addProgressEntry(PDO $db, int $bookingId, int $updatedBy,
                           string $label, string $desc = ''): void {
    try {
        $stmt = $db->prepare(
            'INSERT INTO service_progress
             (booking_id, updated_by, status_label, description)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$bookingId, $updatedBy, $label, $desc]);
    } catch (PDOException $e) {
        error_log('Progress entry failed: ' . $e->getMessage());
    }
}


//  HELPER — Activity log for payments

function logPaymentActivity(PDO $db, int $userId, string $action,
                             string $desc): void {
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
