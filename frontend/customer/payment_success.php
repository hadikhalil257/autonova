<?php
require_once __DIR__ . '/../../backend/config.php';
if (!isLoggedIn())  redirect('frontend/login.php');
if (isAdmin())      redirect('frontend/admin/dashboard.php');

$booking_id = (int)($_GET['booking_id'] ?? 0);
$ref        = htmlspecialchars($_GET['ref'] ?? '');
if (!$booking_id) redirect('frontend/customer/dashboard.php');

$db = getDB();
$stmt = $db->prepare(
    'SELECT b.booking_id, b.booking_date, b.booking_time, b.status AS booking_status,
            b.notes, b.customer_id,
            s.name AS service_name, s.price, s.duration_min,
            p.amount, p.status AS payment_status, p.method, p.transaction_ref, p.paid_at
     FROM bookings b
     JOIN services  s ON b.service_id  = s.service_id
     LEFT JOIN payments p ON p.booking_id = b.booking_id
     WHERE b.booking_id = ? LIMIT 1'
);
$stmt->execute([$booking_id]);
$data = $stmt->fetch();

if (!$data || (int)$data['customer_id'] !== (int)$_SESSION['user_id']) {
    redirect('frontend/customer/dashboard.php');
}

$name     = htmlspecialchars($_SESSION['full_name']);
$amount   = number_format((float)($data['amount'] ?? $data['price']), 2);
$bookDate = date('D, F j, Y', strtotime($data['booking_date']));
$bookTime = date('g:i A', strtotime($data['booking_time']));
$txnRef   = $ref ?: ($data['transaction_ref'] ?? 'N/A');
$method   = ucwords(str_replace('_', ' ', $data['method'] ?? 'N/A'));
$paidAt   = $data['paid_at'] ? date('M j, Y g:i A', strtotime($data['paid_at'])) : date('M j, Y g:i A');
$isPaid   = ($data['payment_status'] === 'successful');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Booking Confirmed — Autonova</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../frontend/assets/css/style.css">
<style>

*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg-primary);font-family:'DM Sans',sans-serif;color:var(--text-secondary);min-height:100vh}
.topnav{background:var(--bg-secondary);border-bottom:1px solid var(--border-subtle);padding:.9rem 1.8rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
.nav-brand{font-family:'Cormorant Garamond',serif;font-size:1.35rem;font-weight:300;color:var(--text-primary);letter-spacing:.1em;text-decoration:none}
.nav-back{font-size:.73rem;color:var(--text-muted);text-decoration:none;display:flex;align-items:center;gap:.35rem;transition:color .2s}
.nav-back:hover{color:var(--accent)}
.page{max-width:700px;margin:0 auto;padding:3rem 1.5rem 5rem}

.success-hero{text-align:center;padding:2.5rem 1rem 2rem;animation:popIn .5s cubic-bezier(.175,.885,.32,1.275)}
@keyframes popIn{from{opacity:0;transform:scale(.85)}to{opacity:1;transform:scale(1)}}
.check-ring{width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,rgba(46,204,113,.15),rgba(46,204,113,.08));border:2px solid rgba(46,204,113,.35);display:flex;align-items:center;justify-content:center;margin:0 auto 1.2rem;font-size:2rem}
.success-title{font-family:'Cormorant Garamond',serif;font-size:2.4rem;font-weight:300;color:var(--text-primary);margin-bottom:.5rem}
.success-sub{font-size:.85rem;color:var(--text-muted);line-height:1.7;max-width:420px;margin:0 auto 1.4rem}
.ref-pill{display:inline-flex;align-items:center;gap:.5rem;background:rgba(201,168,76,.08);border:1px solid rgba(201,168,76,.2);color:var(--accent);font-size:.73rem;padding:.45rem 1rem;border-radius:20px;letter-spacing:.1em}

.conf-card{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:12px;overflow:hidden;margin:1.5rem 0}
.conf-head{padding:1rem 1.4rem;background:var(--bg-tertiary);border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between}
.conf-head h3{font-family:'Cormorant Garamond',serif;font-size:1.1rem;font-weight:300;color:var(--text-primary)}
.status-badge{font-size:.6rem;letter-spacing:.15em;text-transform:uppercase;padding:.28rem .65rem;border-radius:20px;font-weight:500}
.badge-confirmed{background:rgba(46,204,113,.1);border:1px solid rgba(46,204,113,.25);color:#2ecc71}
.badge-pending{background:rgba(241,196,15,.1);border:1px solid rgba(241,196,15,.25);color:#f1c40f}
.conf-body{padding:1.4rem}

.service-block{display:flex;align-items:center;gap:1rem;background:var(--bg-tertiary);border-radius:8px;padding:1rem 1.2rem;margin-bottom:1.2rem}
.sb-icon{width:48px;height:48px;border-radius:10px;background:rgba(201,168,76,.08);border:1px solid rgba(201,168,76,.12);display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0}
.sb-name{font-size:.95rem;color:var(--text-primary);font-weight:400;margin-bottom:.2rem}
.sb-dur{font-size:.7rem;color:var(--text-muted)}

.detail-row{display:flex;justify-content:space-between;align-items:center;padding:.6rem 0;border-bottom:1px solid var(--border-subtle);font-size:.82rem}
.detail-row:last-child{border-bottom:none}
.dr-key{color:var(--text-muted);display:flex;align-items:center;gap:.4rem}
.dr-val{color:var(--text-primary);text-align:right}

.total-row{display:flex;justify-content:space-between;align-items:center;padding:1rem 0 0;margin-top:.5rem;border-top:1px solid var(--border-light)}
.total-lbl{font-size:.62rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase}
.total-amt{font-family:'Cormorant Garamond',serif;font-size:2rem;font-weight:300;color:var(--success)}

.timeline{margin-top:1.2rem}
.tl-title{font-size:.62rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;margin-bottom:.8rem}
.tl-item{display:flex;gap:.9rem;margin-bottom:.8rem}
.tl-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:3px}
.tl-dot.done{background:var(--success)}
.tl-dot.pend{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2)}
.tl-label{font-size:.78rem;color:var(--text-primary);margin-bottom:.12rem}
.tl-time{font-size:.65rem;color:var(--text-muted)}

.actions{display:grid;grid-template-columns:1fr 1fr;gap:.8rem;margin-top:1.5rem}
.btn{display:flex;align-items:center;justify-content:center;gap:.45rem;padding:.85rem 1.2rem;border-radius:6px;font-family:'DM Sans',sans-serif;font-size:.75rem;font-weight:500;letter-spacing:.12em;text-transform:uppercase;text-decoration:none;cursor:pointer;transition:all .2s;border:none}
.btn-gold{background:linear-gradient(135deg,var(--accent),var(--accent));color:#0d1117}
.btn-gold:hover{opacity:.88;transform:translateY(-1px)}
.btn-outline{background:transparent;border:1px solid var(--border-medium);color:var(--text-muted)}
.btn-outline:hover{border-color:rgba(201,168,76,.3);color:var(--accent)}

.next-card{background:linear-gradient(135deg,rgba(201,168,76,.04),rgba(201,168,76,.02));border:1px solid rgba(201,168,76,.1);border-radius:10px;padding:1.4rem;margin-top:1.2rem}
.next-title{font-size:.62rem;color:var(--accent);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.9rem}
.next-step{display:flex;gap:.75rem;align-items:flex-start;margin-bottom:.75rem}
.next-step:last-child{margin-bottom:0}
.ns-num{font-family:'Cormorant Garamond',serif;font-size:1.3rem;color:var(--accent);font-weight:300;line-height:1;flex-shrink:0;width:22px}
.ns-text{font-size:.78rem;color:var(--text-muted);line-height:1.6}
.ns-text strong{color:var(--text-primary)}

@media(max-width:600px){.actions{grid-template-columns:1fr}}
</style>
</head>
<body>

<nav class="topnav">
  <a href="dashboard.php" class="nav-brand">AUTONOVA</a>
  <a href="dashboard.php" class="nav-back">← Dashboard</a>
</nav>

<div class="page">

  <div class="success-hero">
    <div class="check-ring"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#2ecc71" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></div>
    <h1 class="success-title"><?= $isPaid ? 'Booking Confirmed!' : 'Booking Created!' ?></h1>
    <p class="success-sub">
      <?php if ($isPaid): ?>
        Your payment was processed successfully. Your appointment for <strong style="color:var(--text-primary)"><?= htmlspecialchars($data['service_name']) ?></strong> is now confirmed.
      <?php else: ?>
        Your booking has been created. Payment will be collected upon arrival.
      <?php endif; ?>
    </p>
    <?php if ($txnRef && $txnRef !== 'N/A'): ?>
      <div class="ref-pill"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:.3rem"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg> Ref: <?= $txnRef ?></div>
    <?php endif; ?>
  </div>

  <div class="conf-card">
    <div class="conf-head">
      <h3>Booking Details</h3>
      <span class="status-badge <?= $data['booking_status'] === 'confirmed' ? 'badge-confirmed' : 'badge-pending' ?>">
        <?= ucfirst($data['booking_status']) ?>
      </span>
    </div>
    <div class="conf-body">

      <div class="service-block">
        <div class="sb-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg></div>
        <div>
          <div class="sb-name"><?= htmlspecialchars($data['service_name']) ?></div>
          <div class="sb-dur">Estimated duration: ~<?= (int)$data['duration_min'] ?> minutes</div>
        </div>
      </div>

      <div class="detail-row"><span class="dr-key"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg> Date</span><span class="dr-val"><?= $bookDate ?></span></div>
      <div class="detail-row"><span class="dr-key"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg> Time</span><span class="dr-val"><?= $bookTime ?></span></div>
      <div class="detail-row"><span class="dr-key"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg> Customer</span><span class="dr-val"><?= $name ?></span></div>
      <div class="detail-row"><span class="dr-key"># Booking ID</span><span class="dr-val" style="color:var(--text-muted)">#<?= $booking_id ?></span></div>
      <?php if ($isPaid): ?>
      <div class="detail-row"><span class="dr-key"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg> Method</span><span class="dr-val"><?= $method ?></span></div>
      <div class="detail-row"><span class="dr-key"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg> Paid At</span><span class="dr-val" style="font-size:.75rem"><?= $paidAt ?></span></div>
      <?php endif; ?>
      <?php if (!empty($data['notes'])): ?>
      <div class="detail-row"><span class="dr-key"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg> Notes</span><span class="dr-val" style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars($data['notes']) ?></span></div>
      <?php endif; ?>

      <div class="total-row">
        <span class="total-lbl"><?= $isPaid ? 'Amount Paid' : 'Amount Due' ?></span>
        <span class="total-amt">$<?= $amount ?></span>
      </div>

      <div class="timeline">
        <div class="tl-title">Service Progress</div>
        <?php
        $pStmt = $db->prepare(
            'SELECT status_label, description, created_at
             FROM service_progress WHERE booking_id = ? ORDER BY created_at ASC'
        );
        $pStmt->execute([$booking_id]);
        $entries = $pStmt->fetchAll();
        $stages = [
            ['Booking Received',  'Your booking is in our system'],
            ['Payment Confirmed', 'Payment processed successfully'],
            ['Service Assigned',  'A technician will be assigned soon'],
            ['Work In Progress',  'Your vehicle is being serviced'],
            ['Completed',         'Service complete — vehicle ready'],
        ];
        foreach ($stages as $i => [$label, $default]) {
            $entry = $entries[$i] ?? null;
            $done  = $entry !== null;
            $desc  = $entry ? $entry['description'] : $default;
            $time  = $entry ? date('M j, g:i A', strtotime($entry['created_at'])) : 'Pending';
        ?>
        <div class="tl-item">
          <div class="tl-dot <?= $done ? 'done' : 'pend' ?>"></div>
          <div class="tl-content">
            <div class="tl-label" style="color:<?= $done ? '#fff' : 'var(--text-muted)' ?>"><?= $label ?></div>
            <div class="tl-time"><?= $done ? $time : $default ?></div>
          </div>
        </div>
        <?php } ?>
      </div>

    </div>
  </div>

  <div class="next-card">
    <div class="next-title">What Happens Next</div>
    <div class="next-step">
      <div class="ns-num">1</div>
      <div class="ns-text"><strong>Technician Assignment</strong> — Our team will assign a certified technician to your booking within the hour.</div>
    </div>
    <div class="next-step">
      <div class="ns-num">2</div>
      <div class="ns-text"><strong>Arrive on Time</strong> — Please arrive at your scheduled time: <strong><?= $bookDate ?> at <?= $bookTime ?></strong>.</div>
    </div>
    <div class="next-step">
      <div class="ns-num">3</div>
      <div class="ns-text"><strong>Track in Real Time</strong> — Watch your service progress live from the <a href="dashboard.php#track" style="color:var(--accent)">Track Progress</a> section of your dashboard.</div>
    </div>
    <?php if (!$isPaid): ?>
    <div class="next-step">
      <div class="ns-num">4</div>
      <div class="ns-text"><strong>Payment on Arrival</strong> — Bring $<?= $amount ?> cash to pay before the service begins.</div>
    </div>
    <?php endif; ?>
  </div>

  <div class="actions">
    <a href="dashboard.php" class="btn btn-gold">Go to Dashboard</a>
    <a href="dashboard.php?section=bookings" class="btn btn-outline">View My Bookings</a>
  </div>

</div>

<script src="../assets/js/theme.js"></script>
</body>
</html>
