<?php
require_once __DIR__ . '/../../backend/config.php';
if (!isLoggedIn()) redirect('frontend/login.php');
if (isAdmin())     redirect('frontend/admin/dashboard.php');

$bookingId = (int)($_GET['booking_id'] ?? 0);
if (!$bookingId) { http_response_code(404); die('Invalid booking.'); }

$db = getDB();

$stmt = $db->prepare("
    SELECT
        b.booking_id, b.booking_date, b.booking_time, b.status, b.notes, b.created_at,
        s.name AS service_name, s.description AS service_desc, s.duration_min,
        p.payment_id, p.amount, p.method, p.status AS payment_status,
        p.transaction_ref, p.paid_at,
        u.full_name, u.email, u.phone,
        v.year AS v_year, v.make AS v_make, v.model AS v_model, v.nickname AS v_nickname
    FROM bookings b
    JOIN services  s ON s.service_id  = b.service_id
    JOIN users     u ON u.user_id     = b.customer_id
    LEFT JOIN payments p ON p.booking_id = b.booking_id
    LEFT JOIN vehicles v ON b.vehicle_id = v.vehicle_id
    WHERE b.booking_id = ? AND b.customer_id = ?
    LIMIT 1
");
$stmt->execute([$bookingId, $_SESSION['user_id']]);
$inv = $stmt->fetch();
if (!$inv) { http_response_code(403); die('Invoice not found.'); }

$invoiceNum  = 'INV-' . str_pad($inv['booking_id'], 5, '0', STR_PAD_LEFT);
$isPaid      = $inv['payment_status'] === 'successful';
$statusColor = match($inv['payment_status'] ?? 'pending') {
    'successful' => '#2ecc71',
    'failed'     => '#e74c3c',
    'refunded'   => '#bb8fce',
    default      => '#f39c12',
};
$methodLabel = match($inv['method'] ?? '') {
    'credit_card' => 'Credit Card',
    'debit_card'  => 'Debit Card',
    'online'      => 'Online Transfer',
    'cash'        => 'Cash',
    default       => 'N/A',
};
$tax = 0.00;
$subtotal = (float)($inv['amount'] ?? 0);
$total    = $subtotal + $tax;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $invoiceNum ?> — Autonova</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../frontend/assets/css/style.css">
<style>

*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg-primary);font-family:'DM Sans',sans-serif;color:var(--text-secondary);min-height:100vh}

nav{background:var(--bg-secondary);border-bottom:1px solid var(--border-subtle);padding:.9rem 1.8rem;display:flex;align-items:center;justify-content:space-between;gap:1rem}
.nav-brand{font-family:'Cormorant Garamond',serif;font-size:1.3rem;font-weight:300;color:var(--text-primary);letter-spacing:.1em;text-decoration:none}
.nav-actions{display:flex;gap:.7rem}
.btn{display:inline-flex;align-items:center;gap:.4rem;padding:.6rem 1.2rem;border-radius:5px;font-family:'DM Sans',sans-serif;font-size:.73rem;font-weight:500;letter-spacing:.12em;text-transform:uppercase;text-decoration:none;border:none;cursor:pointer;transition:all .2s}
.btn-outline{border:1px solid var(--border-medium);color:var(--text-muted);background:transparent}
.btn-outline:hover{border-color:rgba(201,168,76,.3);color:var(--accent)}
.btn-gold{background:linear-gradient(135deg,var(--accent),var(--accent));color:#0d1117}
.btn-gold:hover{opacity:.88;transform:translateY(-1px)}

.page{max-width:780px;margin:2.5rem auto;padding:0 1.5rem 4rem}

.invoice-card{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:12px;overflow:hidden}


.inv-head {
    background: var(--bg-primary); 
    padding: 2.5rem 2.5rem 2rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.5rem;
    flex-wrap: wrap;
    border-bottom: 1px solid var(--border-subtle);
    position: relative;
    overflow: hidden;
}
[data-theme="dark"] .inv-head {
    background: linear-gradient(135deg, #131c2e, #1b2540);
}
.inv-head > div { position: relative; z-index: 1; }

.inv-brand{font-family:'Cormorant Garamond',serif;font-size:2rem;font-weight:300;color:var(--text-primary);letter-spacing:.15em}
.inv-brand span{color:var(--accent); font-weight: 500;}
.inv-tagline{font-size:.65rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase;margin-top:.25rem}
.inv-meta{text-align:right}
.inv-num{font-family:'Cormorant Garamond',serif;font-size:1.4rem;font-weight:300;color:var(--accent)}
.inv-label{font-size:.6rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;margin-bottom:.2rem}
.inv-date{font-size:.78rem;color:var(--text-primary);margin-top:.3rem}

.inv-body{padding:2rem 2.5rem}
.inv-grid{display:grid;grid-template-columns:1fr 1fr;gap:2rem;margin-bottom:2rem}
.inv-section-title{font-size:.6rem;color:var(--text-muted);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.7rem;padding-bottom:.4rem;border-bottom:1px solid var(--border-subtle)}
.inv-field{margin-bottom:.55rem}
.inv-field-label{font-size:.62rem;color:var(--text-muted);letter-spacing:.1em;text-transform:uppercase}
.inv-field-value{font-size:.85rem;color:var(--text-primary);margin-top:.1rem}

.inv-table{width:100%;border-collapse:collapse;margin-bottom:1.5rem}
.inv-table th{font-size:.6rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;padding:.6rem .8rem;text-align:left;border-bottom:1px solid var(--border-subtle)}
.inv-table th:last-child{text-align:right}
.inv-table td{padding:.9rem .8rem;font-size:.83rem;border-bottom:1px solid var(--border-subtle)}
.inv-table td:last-child{text-align:right;color:var(--accent)}
.inv-table .svc-desc{font-size:.72rem;color:var(--text-muted);margin-top:.2rem}

.inv-totals{display:flex;flex-direction:column;align-items:flex-end;gap:.4rem;margin-bottom:1.8rem}
.inv-total-row{display:flex;gap:3rem;font-size:.82rem}
.inv-total-row .lbl{color:var(--text-muted)}
.inv-total-row .val{color:var(--text-primary);min-width:70px;text-align:right}
.inv-total-row.grand .lbl{color:var(--text-primary);font-weight:500}
.inv-total-row.grand .val{color:var(--accent);font-size:.95rem;font-weight:600}
.inv-divider{width:200px;height:1px;background:var(--border-light);margin:.3rem 0}

.pay-status{display:inline-flex;align-items:center;gap:.4rem;padding:.4rem .85rem;border-radius:20px;font-size:.68rem;font-weight:500;letter-spacing:.1em;text-transform:uppercase}
.pay-info{background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:8px;padding:1.1rem 1.4rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem}
.pay-detail{font-size:.78rem;color:var(--text-muted)}
.pay-detail strong{color:var(--text-primary)}
.pay-ref{font-family:'Cormorant Garamond',serif;font-size:.95rem;color:var(--accent);letter-spacing:.05em}

.inv-notes{background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:6px;padding:.9rem 1.1rem;font-size:.78rem;color:var(--text-muted);line-height:1.7}

.inv-footer{background:var(--bg-tertiary);border-top:1px solid var(--border-subtle);padding:1.2rem 2.5rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem}
.inv-footer-txt{font-size:.68rem;color:var(--text-muted)}
.inv-footer-txt a{color:var(--accent);text-decoration:none}

@media print{
  nav,.no-print{display:none!important}
  body{background:#fff;color:#000}
  .invoice-card{border:1px solid #ccc;box-shadow:none}
  
.inv-head {
    background: var(--bg-primary); 
    padding: 2.5rem 2.5rem 2rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.5rem;
    flex-wrap: wrap;
    border-bottom: 1px solid var(--border-subtle);
    position: relative;
    overflow: hidden;
}
[data-theme="dark"] .inv-head {
    background: linear-gradient(135deg, #131c2e, #1b2540);
}
.inv-head > div { position: relative; z-index: 1; }

  .inv-brand,.inv-num,.inv-field-value,.inv-table td:last-child{color:#111!important}
  .inv-section-title,.inv-table th,.inv-label,.inv-field-label,.inv-total-row .lbl,.pay-detail,.inv-footer-txt,.inv-tagline{color:#555!important}
  .inv-table td,.inv-total-row .val{color:#222!important}
  .inv-body,.inv-footer,.pay-info,.inv-notes{background:#fff!important;border-color:#ddd!important}
  .btn{display:none!important}
}
@media(max-width:600px){
  
.inv-head {
    background: var(--bg-primary); 
    padding: 2.5rem 2.5rem 2rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.5rem;
    flex-wrap: wrap;
    border-bottom: 1px solid var(--border-subtle);
    position: relative;
    overflow: hidden;
}
[data-theme="dark"] .inv-head {
    background: linear-gradient(135deg, #131c2e, #1b2540);
}
.inv-head > div { position: relative; z-index: 1; }

  .inv-meta{text-align:left}
  .inv-grid{grid-template-columns:1fr}
  .inv-body{padding:1.5rem}
  
.inv-head {
    background: var(--bg-primary); 
    padding: 2.5rem 2.5rem 2rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.5rem;
    flex-wrap: wrap;
    border-bottom: 1px solid var(--border-subtle);
    position: relative;
    overflow: hidden;
}
[data-theme="dark"] .inv-head {
    background: linear-gradient(135deg, #131c2e, #1b2540);
}
.inv-head > div { position: relative; z-index: 1; }

  .inv-footer{flex-direction:column;align-items:flex-start}
}
</style>
</head>
<body>

<nav class="no-print">
  <a href="dashboard.php" class="nav-brand">AUTO<span style="color:var(--accent)">NOVA</span></a>
  <div class="nav-actions">
    <a href="dashboard.php?section=payments" class="btn btn-outline">← Back</a>
    <button onclick="window.print()" class="btn btn-gold">🖨 Print / Save PDF</button>
  </div>
</nav>

<div class="page">
  <div class="invoice-card">

    <div class="inv-head">
      <div>
        <div class="inv-brand">AUTO<span>NOVA</span></div>
        <div class="inv-tagline">Precision Vehicle Services</div>
        <div style="margin-top:.9rem;font-size:.75rem;color:var(--text-muted);line-height:1.8">
          Baabda, Mont-Liban, Lebanon<br>
          <a href="mailto:support@autonova.com" style="color:var(--accent);text-decoration:none">support@autonova.com</a>
        </div>
      </div>
      <div class="inv-meta">
        <div class="inv-label">Invoice</div>
        <div class="inv-num"><?= $invoiceNum ?></div>
        <div class="inv-date" style="margin-top:.5rem">
          <span style="font-size:.62rem;color:var(--text-muted);letter-spacing:.1em;text-transform:uppercase">Issued</span><br>
          <?= date('F j, Y', strtotime($inv['created_at'])) ?>
        </div>
        <?php if ($inv['paid_at']): ?>
        <div class="inv-date" style="margin-top:.4rem">
          <span style="font-size:.62rem;color:var(--text-muted);letter-spacing:.1em;text-transform:uppercase">Paid</span><br>
          <?= date('F j, Y · g:i A', strtotime($inv['paid_at'])) ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="inv-body">

      <div class="inv-grid">
        <div>
          <div class="inv-section-title">Bill To</div>
          <div class="inv-field">
            <div class="inv-field-value" style="font-size:.95rem;font-family:'Cormorant Garamond',serif;font-weight:300"><?= htmlspecialchars($inv['full_name']) ?></div>
          </div>
          <?php if ($inv['email']): ?>
          <div class="inv-field">
            <div class="inv-field-label">Email</div>
            <div class="inv-field-value"><?= htmlspecialchars($inv['email']) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($inv['phone']): ?>
          <div class="inv-field">
            <div class="inv-field-label">Phone</div>
            <div class="inv-field-value"><?= htmlspecialchars($inv['phone']) ?></div>
          </div>
          <?php endif; ?>
        </div>
        <div>
          <div class="inv-section-title">Booking Details</div>
          <div class="inv-field">
            <div class="inv-field-label">Booking ID</div>
            <div class="inv-field-value">#<?= $inv['booking_id'] ?></div>
          </div>
          <div class="inv-field">
            <div class="inv-field-label">Date</div>
            <div class="inv-field-value"><?= date('F j, Y', strtotime($inv['booking_date'])) ?></div>
          </div>
          <div class="inv-field">
            <div class="inv-field-label">Time</div>
            <?php
              [$h, $m] = explode(':', $inv['booking_time']);
              $h = (int)$h;
              $ampm = $h >= 12 ? 'PM' : 'AM';
              $h12 = $h % 12 ?: 12;
            ?>
            <div class="inv-field-value"><?= "{$h12}:{$m} {$ampm}" ?></div>
          </div>
          <div class="inv-field">
            <div class="inv-field-label">Status</div>
            <div class="inv-field-value" style="text-transform:capitalize"><?= str_replace('_', ' ', $inv['status']) ?></div>
          </div>
          <?php if (!empty($inv['v_make'])): ?>
          <div class="inv-field">
            <div class="inv-field-label">Vehicle</div>
            <div class="inv-field-value"><?= htmlspecialchars($inv['v_year'].' '.$inv['v_make'].' '.$inv['v_model'].(!empty($inv['v_nickname']) ? ' &quot;'.$inv['v_nickname'].'&quot;' : '')) ?></div>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <table class="inv-table">
        <thead>
          <tr>
            <th>Service</th>
            <th>Duration</th>
            <th>Amount</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>
              <div><?= htmlspecialchars($inv['service_name']) ?></div>
              <?php if ($inv['service_desc']): ?>
                <div class="svc-desc"><?= htmlspecialchars($inv['service_desc']) ?></div>
              <?php endif; ?>
            </td>
            <td style="color:var(--text-muted);font-size:.78rem">~<?= (int)$inv['duration_min'] ?> min</td>
            <td>$<?= number_format($subtotal, 2) ?></td>
          </tr>
        </tbody>
      </table>

      <div class="inv-totals">
        <div class="inv-total-row">
          <span class="lbl">Subtotal</span>
          <span class="val">$<?= number_format($subtotal, 2) ?></span>
        </div>
        <div class="inv-total-row">
          <span class="lbl">Tax / VAT</span>
          <span class="val">$<?= number_format($tax, 2) ?></span>
        </div>
        <div class="inv-divider"></div>
        <div class="inv-total-row grand">
          <span class="lbl">Total</span>
          <span class="val">$<?= number_format($total, 2) ?></span>
        </div>
      </div>

      <?php if ($inv['payment_id']): ?>
      <div class="pay-info">
        <div>
          <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;margin-bottom:.35rem">Payment Status</div>
          <div class="pay-status" style="background:<?= $statusColor ?>18;color:<?= $statusColor ?>;border:1px solid <?= $statusColor ?>33">
            <?php
              $dot = match($inv['payment_status']) { 'successful'=>'✓', 'failed'=>'✗', 'refunded'=>'↩', default=>'●' };
              echo $dot . ' ' . ucfirst($inv['payment_status']);
            ?>
          </div>
        </div>
        <div>
          <div class="pay-detail" style="margin-bottom:.3rem">Method: <strong><?= $methodLabel ?></strong></div>
          <?php if ($inv['transaction_ref']): ?>
          <div class="pay-detail">Ref: <span class="pay-ref"><?= htmlspecialchars($inv['transaction_ref']) ?></span></div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($inv['notes']): ?>
      <div style="margin-bottom:1rem">
        <div class="inv-section-title" style="margin-bottom:.5rem">Notes</div>
        <div class="inv-notes"><?= htmlspecialchars($inv['notes']) ?></div>
      </div>
      <?php endif; ?>

    </div>

    <div class="inv-footer">
      <div class="inv-footer-txt">
        Thank you for choosing Autonova. For questions about this invoice, contact
        <a href="mailto:support@autonova.com">support@autonova.com</a>
      </div>
      <div class="inv-footer-txt">
        <a href="../terms.php">Terms of Service</a> &nbsp;·&nbsp;
        <a href="../privacy.php">Privacy Policy</a>
      </div>
    </div>

  </div>
</div>

<script src="../assets/js/theme.js"></script>
</body>
</html>
