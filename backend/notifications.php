<?php

require_once __DIR__ . '/config.php';
if (!isLoggedIn()) jsonResponse(false, 'Not logged in.');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_my':       handleGetMy();         break;
    case 'mark_read':    handleMarkRead();       break;
    case 'mark_all':     handleMarkAll();        break;
    case 'delete':       handleDelete();         break;
    case 'unread_count': handleUnreadCount();    break;
    case 'broadcast':    handleBroadcast();      break; // admin only
    default:             jsonResponse(false, 'Invalid action.');
}

// ── GET NOTIFICATIONS FOR CURRENT USER ───────────────────────
function handleGetMy(): void {
    $db   = getDB();
    $uid  = (int)$_SESSION['user_id'];
    $stmt = $db->prepare(
        'SELECT notif_id, type, title, message, link, is_read, created_at
         FROM notifications WHERE user_id = ?
         ORDER BY created_at DESC LIMIT 50'
    );
    $stmt->execute([$uid]);
    $notifs = $stmt->fetchAll();

    $unread = count(array_filter($notifs, fn($n) => !$n['is_read']));
    jsonResponse(true, 'Notifications retrieved.', [
        'notifications' => $notifs,
        'unread'        => $unread,
    ]);
}

// ── UNREAD COUNT (lightweight badge poll) ────────────────────
function handleUnreadCount(): void {
    $db   = getDB();
    $uid  = (int)$_SESSION['user_id'];
    $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$uid]);
    jsonResponse(true, 'OK.', ['unread' => (int)$stmt->fetchColumn()]);
}

// ── MARK ONE AS READ ─────────────────────────────────────────
function handleMarkRead(): void {
    $db      = getDB();
    $uid     = (int)$_SESSION['user_id'];
    $notifId = (int)($_POST['notif_id'] ?? 0);
    if (!$notifId) jsonResponse(false, 'notif_id required.');
    $db->prepare('UPDATE notifications SET is_read = 1 WHERE notif_id = ? AND user_id = ?')
       ->execute([$notifId, $uid]);
    jsonResponse(true, 'Marked as read.');
}

// ── MARK ALL AS READ ─────────────────────────────────────────
function handleMarkAll(): void {
    $db  = getDB();
    $uid = (int)$_SESSION['user_id'];
    $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
    jsonResponse(true, 'All marked as read.');
}

// ── DELETE ONE ───────────────────────────────────────────────
function handleDelete(): void {
    $db      = getDB();
    $uid     = (int)$_SESSION['user_id'];
    $notifId = (int)($_POST['notif_id'] ?? 0);
    if (!$notifId) jsonResponse(false, 'notif_id required.');
    $db->prepare('DELETE FROM notifications WHERE notif_id = ? AND user_id = ?')
       ->execute([$notifId, $uid]);
    jsonResponse(true, 'Notification deleted.');
}

// ── BROADCAST (admin only) ───────────────────────────────────
function handleBroadcast(): void {
    if (!isAdmin()) jsonResponse(false, 'Admin only.');
    $db      = getDB();
    $title   = trim($_POST['title']   ?? '');
    $message = trim($_POST['message'] ?? '');
    $link    = trim($_POST['link']    ?? '');
    $target  = $_POST['target'] ?? 'all'; // 'all' or specific user_id

    if (!$title || !$message) jsonResponse(false, 'Title and message are required.');

    if ($target === 'all') {
        $users = $db->query('SELECT user_id FROM users WHERE role = "customer" AND is_active = 1')
                    ->fetchAll(PDO::FETCH_COLUMN);
    } else {
        $users = [(int)$target];
    }

    $stmt = $db->prepare(
        'INSERT INTO notifications (user_id, type, title, message, link) VALUES (?,?,?,?,?)'
    );
    foreach ($users as $uid) {
        $stmt->execute([$uid, 'promo', $title, $message, $link ?: null]);
    }

    jsonResponse(true, "Notification sent to " . count($users) . " user(s).");
}
