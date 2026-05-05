<?php
require_once __DIR__ . '/../../backend/config.php';
if (!isLoggedIn())  redirect('frontend/login.php');
if (isAdmin())      redirect('frontend/admin/dashboard.php');

$booking_id = (int)($_GET['booking_id'] ?? 0);
if (!$booking_id) redirect('frontend/customer/dashboard.php');

$db = getDB();
$stmt = $db->prepare(
    'SELECT b.booking_id, b.booking_date, b.booking_time, b.status AS booking_status,
            b.notes, b.customer_id,
            s.name AS service_name, s.price, s.duration_min,
            p.payment_id, p.amount, p.status AS payment_status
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

if ($data['payment_status'] === 'successful') {
    redirect("frontend/customer/payment_success.php?booking_id={$booking_id}");
}

if ($data['booking_status'] === 'cancelled') {
    redirect('frontend/customer/dashboard.php');
}

$name     = htmlspecialchars($_SESSION['full_name']);
$initials = strtoupper(substr($name, 0, 1));
$amount   = number_format((float)($data['amount'] ?? $data['price']), 2);
$bookDate = date('D, F j, Y', strtotime($data['booking_date']));
$bookTime = date('g:i A', strtotime($data['booking_time']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Checkout — Autonova</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../frontend/assets/css/style.css">
<style>

*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg-primary);font-family:'DM Sans',sans-serif;color:var(--text-secondary);min-height:100vh}
.topnav{background:var(--bg-secondary);border-bottom:1px solid var(--border-subtle);padding:.9rem 1.8rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
.nav-brand{font-family:'Cormorant Garamond',serif;font-size:1.35rem;font-weight:300;color:var(--text-primary);letter-spacing:.1em;text-decoration:none}
.nav-right{display:flex;align-items:center;gap:1rem}
.nav-user{font-size:.75rem;color:var(--text-muted)}
.nav-back{font-size:.73rem;color:var(--text-muted);text-decoration:none;display:flex;align-items:center;gap:.35rem;transition:color .2s}
.nav-back:hover{color:var(--accent)}
.sec-bar{background:linear-gradient(90deg,rgba(46,204,113,.06),rgba(46,204,113,.03));border-bottom:1px solid rgba(46,204,113,.1);padding:.55rem 1.8rem;display:flex;align-items:center;justify-content:center;gap:1.5rem;flex-wrap:wrap}
.sec-item{display:flex;align-items:center;gap:.4rem;font-size:.65rem;color:rgba(46,204,113,.8);letter-spacing:.06em}
.page{max-width:980px;margin:0 auto;padding:2.5rem 1.5rem 5rem;display:grid;grid-template-columns:1fr 400px;gap:2rem;align-items:start}
.form-panel{display:flex;flex-direction:column;gap:1.2rem}
.panel{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:10px;overflow:hidden}
.panel-head{padding:.9rem 1.3rem;background:var(--bg-tertiary);border-bottom:1px solid var(--border-subtle)}
.panel-head h2{font-family:'Cormorant Garamond',serif;font-size:1.1rem;font-weight:300;color:var(--text-primary)}
.panel-head p{font-size:.68rem;color:var(--text-muted);margin-top:.12rem}
.panel-body{padding:1.4rem}
.method-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:.7rem;margin-bottom:1.4rem}
.method-card{background:var(--bg-tertiary);border:2px solid var(--border-subtle);border-radius:8px;padding:1rem 1.1rem;cursor:pointer;transition:all .22s;display:flex;flex-direction:column;align-items:center;gap:.5rem;text-align:center}
.method-card:hover{border-color:rgba(201,168,76,.3)}
.method-card.active{border-color:var(--accent);background:rgba(201,168,76,.06)}
.method-card .mc-icon{font-size:1.6rem}
.method-card .mc-label{font-size:.73rem;color:var(--text-primary);font-weight:400}
.method-card .mc-sub{font-size:.62rem;color:var(--text-muted)}
.card-form{display:none;flex-direction:column;gap:.9rem;animation:fadeIn .25s ease}
.card-form.show{display:flex}
@keyframes fadeIn{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}
.cash-notice{display:none;background:rgba(52,152,219,.07);border:1px solid rgba(52,152,219,.18);border-radius:7px;padding:1rem 1.2rem;font-size:.82rem;color:#7fb8dc}
.cash-notice.show{display:block}
.form-row{display:flex;flex-direction:column;gap:.35rem}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:.8rem}
.lbl{font-size:.6rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase}
.inp{background:var(--bg-tertiary);border:1px solid var(--border-light);color:var(--text-primary);font-family:'DM Sans',sans-serif;font-size:.87rem;padding:.72rem .95rem;border-radius:5px;outline:none;transition:border-color .2s;width:100%}
.inp:focus{border-color:rgba(201,168,76,.45)}
.inp::placeholder{color:#3d4657}
.card-preview{background:linear-gradient(135deg,#1a2540,#252d3f);border:1px solid var(--border-light);border-radius:12px;padding:1.3rem 1.5rem;margin-bottom:1rem;position:relative;min-height:100px;overflow:hidden}
.card-preview::before{content:'';position:absolute;top:-30px;right:-30px;width:130px;height:130px;border-radius:50%;background:rgba(201,168,76,.04);border:1px solid rgba(201,168,76,.08)}
.cp-chip{font-size:.9rem;margin-bottom:.6rem}
.cp-num{font-size:1.05rem;color:var(--text-primary);letter-spacing:.25em;font-family:'Cormorant Garamond',serif;font-weight:300;margin-bottom:.5rem;min-height:1.4rem}
.cp-row{display:flex;justify-content:space-between;align-items:flex-end}
.cp-name{font-size:.72rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.12em;min-height:1rem}
.cp-exp{font-size:.68rem;color:var(--text-muted);text-align:right}
.cp-exp span{display:block;font-size:.55rem;color:rgba(255,255,255,.3);letter-spacing:.1em;text-transform:uppercase;margin-bottom:.1rem}
.btn-pay{width:100%;background:linear-gradient(135deg,var(--accent),var(--accent));color:#0d1117;font-family:'DM Sans',sans-serif;font-size:.76rem;font-weight:600;letter-spacing:.18em;text-transform:uppercase;padding:1rem;border:none;border-radius:6px;cursor:pointer;transition:all .22s;margin-top:.3rem;display:flex;align-items:center;justify-content:center;gap:.5rem}
.btn-pay:hover:not(:disabled){opacity:.88;transform:translateY(-1px)}
.btn-pay:disabled{opacity:.5;cursor:not-allowed}
.spinner{width:14px;height:14px;border:2px solid rgba(13,17,23,.3);border-top-color:#0d1117;border-radius:50%;animation:spin .7s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.alert{padding:.75rem 1rem;border-radius:6px;font-size:.8rem;margin-bottom:1rem;display:none}
.alert-err{background:rgba(231,76,60,.1);border:1px solid rgba(231,76,60,.3);color:#f08080}
.summary-panel{position:sticky;top:70px}
.order-card{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:10px;overflow:hidden}
.oc-head{padding:1rem 1.3rem;background:var(--bg-tertiary);border-bottom:1px solid var(--border-subtle)}
.oc-head h3{font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:300;color:var(--text-primary)}
.oc-body{padding:1.3rem}
.oc-service{display:flex;align-items:center;gap:.9rem;padding-bottom:1rem;margin-bottom:1rem;border-bottom:1px solid var(--border-subtle)}
.oc-icon{width:44px;height:44px;border-radius:9px;background:rgba(201,168,76,.08);border:1px solid rgba(201,168,76,.1);display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0}
.oc-sname{font-size:.88rem;color:var(--text-primary);font-weight:400;margin-bottom:.2rem}
.oc-dur{font-size:.68rem;color:var(--text-muted)}
.detail-row{display:flex;justify-content:space-between;align-items:center;padding:.45rem 0;border-bottom:1px solid var(--border-subtle);font-size:.8rem}
.detail-row:last-child{border-bottom:none}
.dr-key{color:var(--text-muted);display:flex;align-items:center;gap:.4rem}
.dr-val{color:var(--text-primary)}
.total-row{display:flex;justify-content:space-between;align-items:center;padding:1rem 0 .3rem;margin-top:.5rem;border-top:1px solid var(--border-light)}
.total-label{font-size:.62rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase}
.total-amount{font-family:'Cormorant Garamond',serif;font-size:2rem;font-weight:300;color:var(--accent)}
.booking-badge{display:inline-flex;align-items:center;gap:.4rem;background:rgba(241,196,15,.08);border:1px solid rgba(241,196,15,.2);color:#f1c40f;font-size:.62rem;padding:.3rem .65rem;border-radius:20px;letter-spacing:.1em;text-transform:uppercase;margin-top:.9rem}
.refund-note{margin-top:1rem;padding:.8rem;background:var(--bg-tertiary);border-radius:6px;font-size:.7rem;color:var(--text-muted);line-height:1.6}
@media(max-width:750px){.page{grid-template-columns:1fr}.summary-panel{position:static}.method-grid{grid-template-columns:1fr 1fr}}
</style>
</head>
<body>

<nav class="topnav">
  <a href="dashboard.php" class="nav-brand">AUTONOVA</a>
  <div class="nav-right">
    <span class="nav-user">👤 <?= $name ?></span>
    <a href="dashboard.php" class="nav-back">← Back to Dashboard</a>
  </div>
</nav>

<div class="sec-bar">
  <div class="sec-item">🔒 Secure Payment</div>
  <div class="sec-item">🛡 Data Encrypted</div>
  <div class="sec-item">✓ No Card Data Stored</div>
  <div class="sec-item">↩ Cancel Anytime Before Confirmation</div>
</div>

<div class="page">

  <div class="form-panel">

    <div style="display:flex;align-items:center;gap:.5rem;padding:.6rem 0">
      <div style="display:flex;align-items:center;gap:.4rem;font-size:.73rem;color:var(--text-muted)">
        <span style="width:20px;height:20px;border-radius:50%;background:var(--accent);color:#0d1117;display:inline-flex;align-items:center;justify-content:center;font-size:.62rem;font-weight:600">✓</span>
        Service Selected
      </div>
      <div style="flex:1;height:1px;background:rgba(201,168,76,.3)"></div>
      <div style="display:flex;align-items:center;gap:.4rem;font-size:.73rem;color:var(--text-muted)">
        <span style="width:20px;height:20px;border-radius:50%;background:var(--accent);color:#0d1117;display:inline-flex;align-items:center;justify-content:center;font-size:.62rem;font-weight:600">✓</span>
        Booking Created
      </div>
      <div style="flex:1;height:1px;background:rgba(201,168,76,.3)"></div>
      <div style="display:flex;align-items:center;gap:.4rem;font-size:.73rem;color:var(--accent);font-weight:500">
        <span style="width:20px;height:20px;border-radius:50%;border:2px solid var(--accent);color:var(--accent);display:inline-flex;align-items:center;justify-content:center;font-size:.62rem">3</span>
        Payment
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <h2>Choose Payment Method</h2>
        <p>Select how you'd like to pay for this service</p>
      </div>
      <div class="panel-body">
        <div class="method-grid">
          <div class="method-card active" id="m-credit_card" onclick="selectMethod('credit_card')">
            <span class="mc-icon">💳</span>
            <span class="mc-label">Credit Card</span>
            <span class="mc-sub">Visa, Mastercard</span>
          </div>
          <div class="method-card" id="m-debit_card" onclick="selectMethod('debit_card')">
            <span class="mc-icon">🏦</span>
            <span class="mc-label">Debit Card</span>
            <span class="mc-sub">Direct bank card</span>
          </div>
          <div class="method-card" id="m-online" onclick="selectMethod('online')">
            <span class="mc-icon">📱</span>
            <span class="mc-label">Online Transfer</span>
            <span class="mc-sub">OMT / Whish Money</span>
          </div>
          <div class="method-card" id="m-cash" onclick="selectMethod('cash')">
            <span class="mc-icon">💵</span>
            <span class="mc-label">Cash on Arrival</span>
            <span class="mc-sub">Pay at the centre</span>
          </div>
        </div>
      </div>
    </div>

    <div class="panel" id="cardPanel">
      <div class="panel-head">
        <h2>Card Details</h2>
        <p>Your card information is never stored on our servers</p>
      </div>
      <div class="panel-body">

        <div class="card-preview">
          <div class="cp-chip">▬▬</div>
          <div class="cp-num" id="cpNum">•••• •••• •••• ••••</div>
          <div class="cp-row">
            <div class="cp-name" id="cpName">CARDHOLDER NAME</div>
            <div class="cp-exp"><span>EXPIRES</span><span id="cpExp">MM/YY</span></div>
          </div>
        </div>

        <div id="payAlert" class="alert alert-err"></div>

        <div class="card-form show" id="cardForm">
          <div class="form-row">
            <label class="lbl">Cardholder Name</label>
            <input class="inp" id="cardName" type="text" placeholder="Name as it appears on card"
                   oninput="updatePreview()">
          </div>
          <div class="form-row">
            <label class="lbl">Card Number</label>
            <input class="inp" id="cardNumber" type="text" placeholder="1234 5678 9012 3456"
                   maxlength="19" oninput="fmtCardNum(this); updatePreview()">
          </div>
          <div class="form-grid">
            <div class="form-row">
              <label class="lbl">Expiry Date</label>
              <input class="inp" id="cardExpiry" type="text" placeholder="MM/YY"
                     maxlength="5" oninput="fmtExpiry(this); updatePreview()">
            </div>
            <div class="form-row">
              <label class="lbl">CVV / CVC</label>
              <input class="inp" id="cardCvv" type="text" placeholder="•••"
                     maxlength="4" oninput="this.value=this.value.replace(/\D/g,'')">
            </div>
          </div>
        </div>

        <div class="cash-notice" id="cashNotice">
          <strong style="color:#7fb8dc">Payment on Arrival</strong><br>
          Your booking will be confirmed immediately. Please bring the exact amount (<strong>$<?= $amount ?></strong>) when you arrive for your appointment. Payment is due before the service begins.
        </div>

      </div>
    </div>

    <button class="btn-pay" id="btnPay" onclick="submitPayment()">
      Pay $<?= $amount ?> Now
    </button>

    <p style="font-size:.68rem;color:var(--text-muted);text-align:center;line-height:1.6">
      By confirming payment you agree to Autonova's
      <a href="../terms.php" style="color:var(--accent)">Terms of Service</a>
      and <a href="../privacy.php" style="color:var(--accent)">Privacy Policy</a>.
    </p>

  </div>

  <div class="summary-panel">
    <div class="order-card">
      <div class="oc-head"><h3>Order Summary</h3></div>
      <div class="oc-body">

        <div class="oc-service">
          <div class="oc-icon">🔧</div>
          <div>
            <div class="oc-sname"><?= htmlspecialchars($data['service_name']) ?></div>
            <div class="oc-dur">~<?= (int)$data['duration_min'] ?> min estimated</div>
          </div>
        </div>

        <div class="detail-row">
          <span class="dr-key">📅 Date</span>
          <span class="dr-val"><?= $bookDate ?></span>
        </div>
        <div class="detail-row">
          <span class="dr-key">⏰ Time</span>
          <span class="dr-val"><?= $bookTime ?></span>
        </div>
        <div class="detail-row">
          <span class="dr-key">👤 Customer</span>
          <span class="dr-val"><?= $name ?></span>
        </div>
        <div class="detail-row">
          <span class="dr-key"># Booking ID</span>
          <span class="dr-val" style="color:var(--text-muted)">#<?= $booking_id ?></span>
        </div>
        <?php if (!empty($data['notes'])): ?>
        <div class="detail-row">
          <span class="dr-key">📝 Notes</span>
          <span class="dr-val" style="font-size:.74rem;color:var(--text-muted);max-width:160px;text-align:right"><?= htmlspecialchars($data['notes']) ?></span>
        </div>
        <?php endif; ?>

        <div class="total-row">
          <span class="total-label">Total Due</span>
          <span class="total-amount">$<?= $amount ?></span>
        </div>

        <div class="booking-badge">⏳ Awaiting Payment</div>

        <div class="refund-note">
          ↩ Free cancellation up to 24 hours before your appointment.<br>
          Refunds processed within 5–10 business days.
        </div>

      </div>
    </div>
  </div>

</div>

<script>
const BOOKING_ID = <?= $booking_id ?>;
const AMOUNT_STR = '<?= $amount ?>';
let currentMethod = 'credit_card';

window.addEventListener('pageshow', (e) => {
  if (e.persisted) {
    const btn = document.getElementById('btnPay');
    if (btn) {
      btn.disabled = false;
      btn.style.background = '';
      btn.style.color = '';
      btn.innerHTML = currentMethod === 'cash' ? 'Confirm Booking (Pay on Arrival)' : `Pay $${AMOUNT_STR} Now`;
    }
  }
});

function selectMethod(m) {
  currentMethod = m;
  document.querySelectorAll('.method-card').forEach(c => c.classList.remove('active'));
  document.getElementById('m-' + m).classList.add('active');

  const isCard = (m === 'credit_card' || m === 'debit_card');
  const isOnline = (m === 'online');
  const isCash = (m === 'cash');

  document.getElementById('cardPanel').style.display = (isCard || isCash || isOnline) ? 'block' : 'none';
  document.getElementById('cardForm').classList.toggle('show', isCard);
  document.getElementById('cashNotice').classList.toggle('show', isCash || isOnline);

  const panelTitle = document.querySelector('#cardPanel .panel-head h2');
  const panelSub   = document.querySelector('#cardPanel .panel-head p');
  if (isCash) {
    panelTitle.textContent = 'Cash on Arrival';
    panelSub.textContent   = 'No card details required. Pay when you arrive.';
  } else if (isOnline) {
    panelTitle.textContent = 'Online Transfer';
    panelSub.textContent   = 'Use OMT or Whish Money to transfer before your appointment.';
  } else {
    panelTitle.textContent = 'Card Details';
    panelSub.textContent   = 'Your card information is never stored on our servers';
  }

  const btnPay = document.getElementById('btnPay');
  btnPay.textContent = isCash ? 'Confirm Booking (Pay on Arrival)' : `Pay $<?= $amount ?> Now`;
}

function updatePreview() {
  const num  = (document.getElementById('cardNumber').value || '').padEnd(19, '•').replace(/ /g,'').split('').reduce((a,c,i)=>a+(i&&i%4===0?' ':'')+c,'');
  const name = document.getElementById('cardName').value.toUpperCase() || 'CARDHOLDER NAME';
  const exp  = document.getElementById('cardExpiry').value || 'MM/YY';
  document.getElementById('cpNum').textContent  = num.slice(0,19) || '•••• •••• •••• ••••';
  document.getElementById('cpName').textContent = name;
  document.getElementById('cpExp').textContent  = exp;
}

function fmtCardNum(el) {
  let v = el.value.replace(/\D/g,'').slice(0,16);
  el.value = v.replace(/(.{4})/g,'$1 ').trim();
}

function fmtExpiry(el) {
  let v = el.value.replace(/\D/g,'').slice(0,4);
  if (v.length >= 3) v = v.slice(0,2) + '/' + v.slice(2);
  el.value = v;
}

function showAlert(msg) {
  const el = document.getElementById('payAlert');
  el.textContent = msg;
  el.style.display = 'block';
  el.scrollIntoView({behavior:'smooth', block:'nearest'});
  setTimeout(() => el.style.display = 'none', 6000);
}

async function submitPayment() {
  const btn = document.getElementById('btnPay');
  const isCard = (currentMethod === 'credit_card' || currentMethod === 'debit_card');

  if (isCard) {
    const num  = document.getElementById('cardNumber').value.replace(/\s/g,'');
    const exp  = document.getElementById('cardExpiry').value;
    const cvv  = document.getElementById('cardCvv').value;
    const name = document.getElementById('cardName').value.trim();
    if (!name) { showAlert('Please enter the cardholder name.'); return; }
    if (!/^\d{13,16}$/.test(num)) { showAlert('Please enter a valid card number.'); return; }
    if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(exp)) { showAlert('Please enter a valid expiry date (MM/YY).'); return; }
    if (!/^\d{3,4}$/.test(cvv)) { showAlert('Please enter a valid CVV.'); return; }
  }

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Processing...';

  const fd = new FormData();
  fd.append('action',     'process');
  fd.append('booking_id', BOOKING_ID);
  fd.append('method',     currentMethod);

  if (isCard) {
    fd.append('card_name',   document.getElementById('cardName').value.trim());
    fd.append('card_number', document.getElementById('cardNumber').value.replace(/\s/g,''));
    fd.append('card_expiry', document.getElementById('cardExpiry').value);
    fd.append('card_cvv',    document.getElementById('cardCvv').value);
  }

  try {
    const res  = await fetch('../../backend/payment.php', {method:'POST', body:fd});
    const text = await res.text();
    let data;
    try {
      const j = text.indexOf('{');
      data = JSON.parse(j >= 0 ? text.slice(j) : '{}');
    } catch(_) {
      showAlert('Unexpected server response. Please try again.');
      btn.disabled = false;
      btn.innerHTML = currentMethod === 'cash' ? 'Confirm Booking (Pay on Arrival)' : `Pay $<?= $amount ?> Now`;
      console.error('Raw:', text);
      return;
    }

    if (data.success) {
      btn.innerHTML = '✓ Payment Confirmed! Redirecting...';
      btn.style.background = '#2ecc71';
      btn.style.color = '#fff';
      setTimeout(() => {
        window.location.href = `payment_success.php?booking_id=${BOOKING_ID}&ref=${data.transaction_ref || ''}`;
      }, 900);
    } else {
      showAlert(data.message || 'Payment failed. Please check your details.');
      btn.disabled = false;
      btn.innerHTML = currentMethod === 'cash' ? 'Confirm Booking (Pay on Arrival)' : `Pay $<?= $amount ?> Now`;
    }
  } catch(e) {
    showAlert('Network error. Please check your connection and try again.');
    btn.disabled = false;
    btn.innerHTML = currentMethod === 'cash' ? 'Confirm Booking (Pay on Arrival)' : `Pay $<?= $amount ?> Now`;
  }
}
</script>
<script src="../assets/js/theme.js"></script>
</body>
</html>
