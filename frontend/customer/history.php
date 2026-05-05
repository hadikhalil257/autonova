<?php
require_once __DIR__ . '/../../backend/config.php';
if (!isLoggedIn()) redirect('frontend/login.php');
if (isAdmin())     redirect('frontend/admin/dashboard.php');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];

$stmt = $db->prepare("
    SELECT
        b.booking_id, b.booking_date, b.booking_time, b.status, b.notes, b.created_at, b.updated_at,
        s.name AS service_name, s.price, s.duration_min,
        p.amount, p.status AS pay_status, p.method, p.transaction_ref, p.paid_at,
        v.year AS v_year, v.make AS v_make, v.model AS v_model, v.nickname AS v_nickname
    FROM bookings b
    JOIN services s  ON s.service_id  = b.service_id
    LEFT JOIN payments p ON p.booking_id = b.booking_id
    LEFT JOIN vehicles v ON b.vehicle_id = v.vehicle_id
    WHERE b.customer_id = ?
    ORDER BY b.booking_date DESC, b.booking_time DESC
");
$stmt->execute([$uid]);
$bookings = $stmt->fetchAll();

$total     = count($bookings);
$completed = count(array_filter($bookings, fn($b) => $b['status'] === 'completed'));
$spent     = array_sum(array_map(fn($b) => ($b['pay_status'] === 'successful') ? (float)$b['amount'] : 0, $bookings));
$services  = array_count_values(array_column($bookings, 'service_name'));
arsort($services);
$topService = array_key_first($services) ?: '—';

$name     = htmlspecialchars($_SESSION['full_name']);
$initials = strtoupper(substr($name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Service History — Autonova</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
<style>

* { box-sizing: border-box; margin: 0; padding: 0; }
body { background: var(--bg-primary); font-family: 'DM Sans', sans-serif; color: var(--text-secondary); min-height: 100vh; padding-top: 100px; }

.topnav {
    position: fixed; top: 0; left: 0; right: 0; z-index: 900;
    padding: 1.2rem 3rem; display: flex; align-items: center; justify-content: space-between;
    background: var(--bg-primary); border-bottom: 1px solid var(--border-subtle);
    backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
}
.nav-brand { font-family: 'Cormorant Garamond', serif; font-size: 1.6rem; font-weight: 300; color: var(--text-primary); letter-spacing: 0.12em; }
.nav-brand span { color: var(--accent); }
.nav-right { display: flex; align-items: center; gap: 1rem; }

.page { max-width: 1100px; margin: 0 auto; padding: 1rem 1.5rem 5rem; }
.page-header { margin-bottom: 2.5rem; }
.page-title { font-family: 'Cormorant Garamond', serif; font-size: 2.5rem; font-weight: 300; color: var(--text-primary); line-height: 1.1; margin-bottom: 0.5rem; }
.page-sub { font-size: 0.85rem; color: var(--text-muted); }

.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.25rem; margin-bottom: 2.5rem; }
.stat-card { background: var(--bg-secondary); border: 1px solid var(--border-subtle); border-radius: 12px; padding: 1.5rem; transition: transform 0.2s, box-shadow 0.2s; }
.stat-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); }
.stat-val { font-family: 'Cormorant Garamond', serif; font-size: 2.2rem; font-weight: 300; color: var(--text-primary); line-height: 1; margin-bottom: 0.4rem; }
.stat-lbl { font-size: 0.65rem; color: var(--text-muted); letter-spacing: 0.2em; text-transform: uppercase; }

.filter-bar { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap; background: var(--bg-secondary); padding: 1rem; border-radius: 10px; border: 1px solid var(--border-subtle); }
.filter-item { display: flex; flex-direction: column; gap: 0.4rem; }
.filter-label { font-size: 0.6rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; }
.filter-select, .search-inp { background: var(--bg-primary); border: 1px solid var(--border-light); color: var(--text-primary); font-family: 'DM Sans', sans-serif; font-size: 0.82rem; padding: 0.6rem 1rem; border-radius: 8px; outline: none; transition: border-color 0.2s; }
.filter-select:focus, .search-inp:focus { border-color: var(--accent); }

.table-wrap { background: var(--bg-secondary); border: 1px solid var(--border-subtle); border-radius: 12px; overflow: hidden; box-shadow: var(--shadow-sm); }
table { width: 100%; border-collapse: collapse; }
th { font-size: 0.65rem; color: var(--text-muted); letter-spacing: 0.15em; text-transform: uppercase; padding: 1.2rem; text-align: left; background: var(--bg-tertiary); border-bottom: 1px solid var(--border-subtle); }
td { padding: 1.2rem; font-size: 0.85rem; border-bottom: 1px solid var(--border-subtle); color: var(--text-secondary); }
tr:last-child td { border-bottom: none; }
tr:hover td { background: var(--bg-tertiary); }

.svc-info { display: flex; flex-direction: column; gap: 0.25rem; }
.svc-main { color: var(--text-primary); font-weight: 500; font-size: 0.95rem; }
.svc-meta { font-size: 0.72rem; color: var(--text-muted); display: flex; align-items: center; gap: 0.4rem; }
.amount-val { font-family: 'Cormorant Garamond', serif; font-size: 1.25rem; color: var(--accent); font-weight: 500; }

.btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.6rem 1.2rem; border-radius: 6px; font-family: 'DM Sans', sans-serif; font-size: 0.72rem; font-weight: 600; letter-spacing: 0.1em; text-transform: uppercase; text-decoration: none; border: none; cursor: pointer; transition: all 0.2s; }
.btn-outline { border: 1px solid var(--border-medium); color: var(--text-secondary); background: transparent; }
.btn-outline:hover { background: var(--bg-tertiary); border-color: var(--accent); color: var(--accent); }
.btn-gold { background: var(--accent); color: var(--text-inverse); }
.btn-gold:hover { transform: translateY(-1px); box-shadow: var(--shadow); }

.empty-state { text-align: center; padding: 5rem 2rem; color: var(--text-muted); }
.chart-card { background: var(--bg-secondary); border: 1px solid var(--border-subtle); border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem; }
.bar-row { display: flex; align-items: center; gap: 1rem; margin-bottom: 0.8rem; }
.bar-label { font-size: 0.8rem; color: var(--text-secondary); width: 180px; flex-shrink: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.bar-track { flex: 1; height: 8px; background: var(--bg-tertiary); border-radius: 4px; overflow: hidden; }
.bar-fill { height: 100%; background: var(--accent); border-radius: 4px; transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1); }
.bar-count { font-size: 0.75rem; color: var(--text-muted); width: 30px; text-align: right; }

@media(max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } th:nth-child(4), td:nth-child(4), th:nth-child(5), td:nth-child(5) { display: none; } }
@media(max-width: 600px) { .stats-grid { grid-template-columns: 1fr; } .filter-bar { flex-direction: column; align-items: stretch; } .topnav { padding: 1rem 1.5rem; } .nav-brand { font-size: 1.3rem; } }
@media(max-width:700px){.stats{grid-template-columns:1fr 1fr}.filter-bar{flex-direction:column;align-items:stretch}.search-inp{width:100%}th:nth-child(4),td:nth-child(4),th:nth-child(5),td:nth-child(5){display:none}}
@media(max-width:480px){.stats{grid-template-columns:1fr}}
</style>
</head>
<body>

<nav class="topnav">
  <a href="dashboard.php" class="nav-brand">AUTO<span>NOVA</span></a>
  <div class="nav-right">
    <a href="dashboard.php" class="btn btn-outline"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg> Dashboard</a>
    <a href="dashboard.php?section=book" class="btn btn-gold"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg> Book Service</a>
  </div>
</nav>

<div class="page">
  <header class="page-header">
    <h1 class="page-title">Service History</h1>
    <p class="page-sub">Your complete record of services booked with Autonova.</p>
  </header>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-val"><?= $total ?></div>
      <div class="stat-lbl">Total Bookings</div>
    </div>
    <div class="stat-card">
      <div class="stat-val" style="color:var(--success)"><?= $completed ?></div>
      <div class="stat-lbl">Completed</div>
    </div>
    <div class="stat-card">
      <div class="stat-val" style="color:var(--accent)">$<?= number_format($spent, 0) ?></div>
      <div class="stat-lbl">Total Spent</div>
    </div>
    <div class="stat-card">
      <div class="stat-val" style="font-size:1.2rem;margin-top:0.5rem"><?= htmlspecialchars($topService) ?></div>
      <div class="stat-lbl">Top Service</div>
    </div>
  </div>

  <?php if (!empty($services) && count($services) > 1): ?>
  <div class="chart-card">
    <h3 class="section-card-title">Services Breakdown</h3>
    <p class="section-card-sub">Distribution of your most common service types</p>
    <div class="bar-chart">
      <?php $maxCount = max($services); foreach (array_slice($services, 0, 6, true) as $svc => $cnt): ?>
      <div class="bar-row">
        <div class="bar-label" title="<?= htmlspecialchars($svc) ?>"><?= htmlspecialchars($svc) ?></div>
        <div class="bar-track">
          <div class="bar-fill" style="width:<?= round(($cnt / $maxCount) * 100) ?>%"></div>
        </div>
        <div class="bar-count"><?= $cnt ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="filter-bar">
    <div class="filter-item">
      <label class="filter-label">Search</label>
      <input class="search-inp" type="text" id="histSearch" placeholder="Search service…" oninput="filterHistory()">
    </div>
    <div class="filter-item">
      <label class="filter-label">Status</label>
      <select class="filter-select" id="histStatus" onchange="filterHistory()">
        <option value="">All Statuses</option>
        <option value="pending">Pending</option>
        <option value="confirmed">Confirmed</option>
        <option value="in_progress">In Progress</option>
        <option value="completed">Completed</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>
    <div class="filter-item">
      <label class="filter-label">Year</label>
      <select class="filter-select" id="histYear" onchange="filterHistory()">
        <option value="">All Years</option>
        <?php
          $years = array_unique(array_map(fn($b) => date('Y', strtotime($b['booking_date'])), $bookings));
          rsort($years);
          foreach ($years as $yr) echo "<option value='$yr'>$yr</option>";
        ?>
      </select>
    </div>
    <span id="histCount" style="margin-left:auto; font-size:.72rem; color:var(--text-muted); font-weight:500;"></span>
  </div>

  <div class="table-container">
    <?php if (empty($bookings)): ?>
      <div class="empty-state">
        <div style="font-size:3rem;margin-bottom:1rem;opacity:0.6;"><svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg></div>
        <p>No services booked yet.</p>
        <a href="dashboard.php?section=book" class="btn btn-gold" style="margin-top:1.5rem">Book Your First Service</a>
      </div>
    <?php else: ?>
    <table id="histTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Service</th>
          <th>Date</th>
          <th>Booking Status</th>
          <th>Payment</th>
          <th>Amount</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($bookings as $b):
          $bDate  = date('M j, Y', strtotime($b['booking_date']));
          [$h, $m] = explode(':', $b['booking_time']);
          $h = (int)$h; $ampm = $h >= 12 ? 'PM' : 'AM'; $h12 = $h%12 ?: 12;
          $timeStr = "{$h12}:{$m} {$ampm}";
          $payStatus = $b['pay_status'] ?? 'pending';
        ?>
        <tr data-service="<?= strtolower(htmlspecialchars($b['service_name'])) ?>"
            data-status="<?= $b['status'] ?>"
            data-year="<?= date('Y', strtotime($b['booking_date'])) ?>">
          <td style="color:var(--text-muted);font-size:.7rem">#<?= $b['booking_id'] ?></td>
          <td>
            <div class="svc-info">
              <div class="svc-main"><?= htmlspecialchars($b['service_name']) ?></div>
              <div class="svc-meta"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg> Est. <?= (int)$b['duration_min'] ?> min</div>
              <?php if (!empty($b['v_make'])): ?>
              <div class="svc-meta" style="color:var(--text-muted)"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg> <?= htmlspecialchars($b['v_year'].' '.$b['v_make'].' '.$b['v_model']) ?></div>
              <?php endif; ?>
            </div>
          </td>
          <td>
            <div><?= $bDate ?></div>
            <div style="font-size:.7rem;color:var(--text-muted)"><?= $timeStr ?></div>
          </td>
          <td><span class="badge badge-<?= $b['status'] ?>"><?= str_replace('_', ' ', $b['status']) ?></span></td>
          <td><span class="badge badge-<?= $payStatus ?>"><?= $payStatus ?></span></td>
          <td class="amount-val">
            <?= $b['amount'] ? '$' . number_format((float)$b['amount'], 2) : '—' ?>
          </td>
          <td>
            <?php if ($payStatus === 'successful'): ?>
              <a href="invoice.php?booking_id=<?= $b['booking_id'] ?>" class="btn btn-outline" style="font-size:.62rem;padding:.3rem .7rem"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg> Invoice</a>
            <?php elseif ($payStatus === 'pending' && $b['status'] !== 'cancelled'): ?>
              <a href="payment.php?booking_id=<?= $b['booking_id'] ?>" class="btn btn-gold" style="font-size:.62rem;padding:.3rem .7rem"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg> Pay</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

</div>

<script>
function filterHistory() {
  const q      = document.getElementById('histSearch').value.toLowerCase();
  const status = document.getElementById('histStatus').value;
  const year   = document.getElementById('histYear').value;
  const rows   = document.querySelectorAll('#histTable tbody tr');
  let vis = 0;
  rows.forEach(r => {
    const ok = (!q      || r.dataset.service.includes(q))
            && (!status || r.dataset.status  === status)
            && (!year   || r.dataset.year    === year);
    r.style.display = ok ? '' : 'none';
    if (ok) vis++;
  });
  document.getElementById('histCount').textContent = `${vis} record${vis !== 1 ? 's' : ''}`;
}
filterHistory();
</script>
<script src="../assets/js/theme.js"></script>
</body>
</html>
