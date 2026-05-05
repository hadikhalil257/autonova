<?php

require_once __DIR__ . '/config.php';

if (!isLoggedIn() || !isAdmin() || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit('Not found');
}

header('Content-Type: text/html; charset=utf-8');
echo '<pre style="font-family:monospace;font-size:13px;padding:20px;background:#0d1117;color:#cbd5e1">';

echo "=== AUTONOVA BOOKING DEBUG ===\n\n";

// 1. PHP version
echo "PHP version:  " . PHP_VERSION . "\n";
echo "Session ID:   " . session_id() . "\n";
echo "Logged in:    " . (isLoggedIn() ? 'YES (user_id=' . $_SESSION['user_id'] . ')' : 'NO - not logged in') . "\n\n";

// 2. DB connection
try {
    $db = getDB();
    echo "DB connect:   OK\n";
} catch (Exception $e) {
    echo "DB connect:   FAILED - " . $e->getMessage() . "\n";
    exit;
}

// 3. Tables
foreach (['users','services','bookings','payments','activity_logs'] as $t) {
    $count = $db->query("SELECT COUNT(*) FROM $t")->fetchColumn();
    echo "Table $t: $count rows\n";
}
echo "\n";

// 4. Simulate a booking POST
echo "=== SIMULATING BOOKING CREATE ===\n";
if (isLoggedIn()) {
    $service = $db->query("SELECT service_id, name, price FROM services WHERE is_available=1 LIMIT 1")->fetch();
    if ($service) {
        echo "Test service: #{$service['service_id']} {$service['name']} \${$service['price']}\n";
        $testDate = date('Y-m-d', strtotime('+7 days'));
        $testTime = '10:00:00';
        echo "Test date:    $testDate\n";
        echo "Test time:    $testTime\n\n";

        // Check slot
        $stmt = $db->prepare("SELECT booking_id FROM bookings WHERE service_id=? AND booking_date=? AND booking_time=? AND status!='cancelled' LIMIT 1");
        $stmt->execute([$service['service_id'], $testDate, $testTime]);
        $taken = $stmt->fetch();
        echo "Slot taken:   " . ($taken ? 'YES (choose another time)' : 'NO - available') . "\n\n";

        // Try inserting
        try {
            $stmt = $db->prepare("INSERT INTO bookings (customer_id, service_id, booking_date, booking_time, status, notes) VALUES (?,?,?,?,'pending','debug test')");
            $stmt->execute([$_SESSION['user_id'], $service['service_id'], $testDate, $testTime]);
            $bid = $db->lastInsertId();
            echo "INSERT booking: OK, booking_id=$bid\n";

            $stmt = $db->prepare("INSERT INTO payments (booking_id, amount, status, method) VALUES (?,?,'pending','online')");
            $stmt->execute([$bid, $service['price']]);
            echo "INSERT payment: OK\n\n";

            // Clean up test row
            $db->prepare("DELETE FROM payments WHERE booking_id=?")->execute([$bid]);
            $db->prepare("DELETE FROM bookings WHERE booking_id=?")->execute([$bid]);
            echo "Cleanup:       OK (test rows removed)\n\n";
            echo "RESULT: Everything works! The booking system is functional.\n";
            echo "If you still get errors, the issue is in the frontend field names.\n";
        } catch (PDOException $e) {
            echo "INSERT FAILED: " . $e->getMessage() . "\n";
        }
    } else {
        echo "No available services found in DB.\n";
    }
} else {
    echo "Not logged in — log in first then revisit this page.\n";
    echo "Login URL: http://localhost/autonova/frontend/login.php\n";
}

echo "\n=== END DEBUG ===\n";
echo '</pre>';
