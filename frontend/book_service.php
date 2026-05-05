<?php
require_once __DIR__ . '/../backend/config.php';

if (!isLoggedIn()) {
    redirect('frontend/login.php');
}
if (isAdmin()) {
    redirect('frontend/admin/dashboard.php');
}

$db = getDB();
$serviceId = (int)($_GET['service_id'] ?? 0);

$service = null;
if ($serviceId) {
    $stmt = $db->prepare('SELECT * FROM services WHERE service_id = ? AND is_available = 1 LIMIT 1');
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();
}

$allServices = $db->query(
    'SELECT service_id, name, price, duration_min FROM services WHERE is_available = 1 ORDER BY name'
)->fetchAll();

$customerName = htmlspecialchars($_SESSION['full_name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Service — Autonova</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../frontend/assets/css/style.css">
    <style>
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--bg-primary); font-family: 'DM Sans', sans-serif; color: var(--text-secondary); min-height: 100vh; }

        .navbar {
            background: var(--bg-secondary); border-bottom: 1px solid var(--border-subtle);
            padding: 1rem 2.5rem; display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 100;
        }
        .nav-brand {
            font-family: 'Cormorant Garamond', serif; font-size: 1.5rem;
            font-weight: 300; color: var(--text-primary); letter-spacing: .12em; text-decoration: none;
        }
        .nav-brand span { color: var(--accent); }
        .nav-back {
            font-size: .75rem; color: var(--text-muted); text-decoration: none;
            transition: color .2s; letter-spacing: .08em;
        }
        .nav-back:hover { color: var(--accent); }

        .steps-bar {
            background: var(--bg-secondary); border-bottom: 1px solid var(--border-subtle);
            padding: 1.2rem 2.5rem;
        }
        .steps-inner {
            max-width: 760px; margin: 0 auto;
            display: flex; align-items: center; gap: 0;
        }
        .step-wrap { display: flex; flex-direction: column; align-items: center; gap: .35rem; }
        .step-dot {
            width: 28px; height: 28px; border-radius: 50%;
            border: 2px solid var(--border-medium); flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: .65rem; color: var(--text-muted); transition: all .3s;
        }
        .step-dot.active { border-color: var(--accent); color: var(--accent); }
        .step-dot.done   { background: var(--accent); border-color: var(--accent); color: var(--bg-primary); }
        .step-label { font-size: .62rem; color: var(--text-muted); white-space: nowrap; }
        .step-label.active { color: var(--accent); }
        .step-line { flex: 1; height: 1px; background: var(--border-light); margin: 0 .5rem; transition: background .3s; }
        .step-line.done { background: rgba(201,168,76,.35); }

        .page-wrap {
            max-width: 760px; margin: 0 auto;
            padding: 2.5rem 1.5rem 5rem;
        }

        .form-card {
    backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid var(--border-subtle); background: var(--bg-elevated);
            background: var(--bg-secondary); border: 1px solid var(--border-subtle);
            border-radius: 10px; overflow: hidden; margin-bottom: 1.5rem;
        }
        .form-card-header {
            padding: 1.1rem 1.5rem;
            border-bottom: 1px solid var(--border-subtle);
            background: var(--bg-tertiary);
            display: flex; align-items: center; gap: .75rem;
        }
        .header-num {
            width: 26px; height: 26px; border-radius: 50%;
            background: rgba(201,168,76,.12); border: 1px solid rgba(201,168,76,.25);
            display: flex; align-items: center; justify-content: center;
            font-size: .68rem; color: var(--accent); flex-shrink: 0;
        }
        .form-card-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.1rem; font-weight: 300; color: var(--text-primary);
        }
        .form-card-body { padding: 1.5rem; }

        .form-row   { margin-bottom: 1.1rem; }
        .form-grid  { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.1rem; }
        .form-label {
            display: block; font-size: .63rem; color: var(--text-muted);
            letter-spacing: .18em; text-transform: uppercase; margin-bottom: .45rem;
        }
        .form-input, .form-select, .form-textarea {
    background: var(--bg-tertiary);
    border: 1px solid var(--border-subtle);
            width: 100%; background: var(--bg-tertiary); border: 1px solid var(--border-light);
            color: var(--text-primary); font-family: 'DM Sans', sans-serif; font-size: .87rem;
            padding: .72rem 1rem; border-radius: 5px; outline: none; transition: border-color .2s;
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            border-color: rgba(201,168,76,.45);
        }
        .form-input::placeholder { color: #3d4657; }
        .form-select option { background: var(--bg-tertiary); }
        .form-textarea { resize: vertical; min-height: 80px; }

        .service-picker { display: grid; grid-template-columns: repeat(2,1fr); gap: .8rem; }
        .service-option {
            background: var(--bg-tertiary); border: 2px solid var(--border-subtle);
            border-radius: 8px; padding: 1rem 1.1rem; cursor: pointer; transition: all .2s;
            display: flex; align-items: center; gap: .85rem;
        }
        .service-option:hover  { border-color: rgba(201,168,76,.25); }
        .service-option.selected {
            border-color: var(--accent); background: rgba(201,168,76,.07);
        }
        .svc-icon { font-size: 1.3rem; flex-shrink: 0; }
        .svc-name { font-size: .83rem; color: var(--text-primary); font-weight: 400; }
        .svc-meta { font-size: .67rem; color: var(--text-muted); margin-top: .15rem; }

        .slot-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: .5rem; }
        .slot-btn {
            background: var(--bg-tertiary); border: 1px solid var(--border-light);
            color: var(--text-muted); font-family: 'DM Sans', sans-serif; font-size: .75rem;
            padding: .55rem .4rem; border-radius: 5px; cursor: pointer; text-align: center;
            transition: all .2s;
        }
        .slot-btn:hover    { border-color: rgba(201,168,76,.3); color: var(--text-primary); }
        .slot-btn.selected { background: rgba(201,168,76,.1); border-color: var(--accent); color: var(--accent); }
        .slot-btn.taken    { opacity: .35; cursor: not-allowed; }
        .slot-loading { font-size: .75rem; color: var(--text-muted); padding: 1rem 0; text-align: center; }

        .summary-box {
            background: var(--bg-tertiary); border: 1px solid var(--border-subtle);
            border-radius: 8px; padding: 1.2rem 1.4rem; margin-top: .5rem;
        }
        .summary-row {
            display: flex; justify-content: space-between; align-items: center;
            font-size: .82rem; margin-bottom: .7rem;
        }
        .summary-row:last-child { margin-bottom: 0; }
        .summary-row-label { color: var(--text-muted); }
        .summary-row-val   { color: var(--text-primary); }
        .summary-total {
            display: flex; justify-content: space-between; align-items: center;
            padding-top: .9rem; margin-top: .9rem;
            border-top: 1px solid var(--border-subtle);
        }
        .total-label { font-size: .63rem; color: var(--text-muted); letter-spacing: .15em; text-transform: uppercase; }
        .total-val { font-family: 'Cormorant Garamond', serif; font-size: 1.6rem; font-weight: 300; color: var(--accent); }

        .btn-primary {
            width: 100%; background: linear-gradient(135deg, var(--accent), var(--accent));
            color: var(--bg-primary); font-family: 'DM Sans', sans-serif;
            font-weight: 500; font-size: .8rem; letter-spacing: .18em; text-transform: uppercase;
            padding: .95rem; border: none; border-radius: 6px; cursor: pointer;
            transition: opacity .2s, transform .15s;
        }
        .btn-primary:hover   { opacity: .88; transform: translateY(-1px); }
        .btn-primary:disabled { opacity: .5; cursor: not-allowed; transform: none; }

        .alert { padding: .75rem 1rem; border-radius: 5px; font-size: .8rem; margin-bottom: 1rem; display: none; }
        .alert-error   { background: rgba(231,76,60,.1);  border: 1px solid rgba(231,76,60,.3);  color: #f08080; }
        .alert-success { background: rgba(201,168,76,.1); border: 1px solid rgba(201,168,76,.3); color: var(--accent); }

        .spinner {
            display: inline-block; width: 13px; height: 13px;
            border: 2px solid rgba(13,17,23,.3); border-top-color: var(--bg-primary);
            border-radius: 50%; animation: spin .6s linear infinite;
            margin-right: .4rem; vertical-align: middle;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes fadeUp { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } }
        .page-wrap { animation: fadeUp .35s ease; }

        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .service-picker { grid-template-columns: 1fr; }
            .slot-grid { grid-template-columns: repeat(3,1fr); }
        }
    </style>
</head>
<body>

<nav class="navbar premium-nav">
    <a href="../index.php" class="nav-brand">AUTO<span>NOVA</span></a>
    <a href="browse_services.php" class="nav-back">← Back to Services</a>
</nav>

<div class="steps-bar">
    <div class="steps-inner">
        <div class="step-wrap">
            <div class="step-dot active" id="dot1">1</div>
            <div class="step-label active">Choose Service</div>
        </div>
        <div class="step-line" id="line1"></div>
        <div class="step-wrap">
            <div class="step-dot" id="dot2">2</div>
            <div class="step-label">Pick Date & Time</div>
        </div>
        <div class="step-line" id="line2"></div>
        <div class="step-wrap">
            <div class="step-dot" id="dot3">3</div>
            <div class="step-label">Confirm</div>
        </div>
        <div class="step-line" id="line3"></div>
        <div class="step-wrap">
            <div class="step-dot" id="dot4">4</div>
            <div class="step-label">Payment</div>
        </div>
    </div>
</div>

<div class="page-wrap">

    <div class="alert alert-error"   id="alertError"></div>
    <div class="alert alert-success" id="alertSuccess"></div>

    <div id="step1">
        <div class="form-card">
            <div class="form-card-header">
                <div class="header-num">1</div>
                <div class="form-card-title">Choose a Service</div>
            </div>
            <div class="form-card-body">
                <div class="service-picker" id="servicePicker">
                    <?php foreach ($allServices as $s):
                        $icons = ['oil'=>'🛢️','tire'=>'🔄','brake'=>'⚡','engine'=>'⚙️','battery'=>'🔋','ac'=>'❄️','air'=>'❄️','wash'=>'🚿','diagnos'=>'🖥️','transmis'=>'🔩'];
                        $icon = '🔧';
                        foreach ($icons as $k => $ic) { if (stripos($s['name'], $k) !== false) { $icon = $ic; break; } }
                    ?>
                    <div class="service-option <?= $service && $s['service_id'] == $serviceId ? 'selected' : '' ?>"
                         onclick="selectService(<?= $s['service_id'] ?>, '<?= addslashes($s['name']) ?>', <?= $s['price'] ?>, <?= $s['duration_min'] ?>)"
                         id="svc-<?= $s['service_id'] ?>">
                        <div class="svc-icon"><?= $icon ?></div>
                        <div>
                            <div class="svc-name"><?= htmlspecialchars($s['name']) ?></div>
                            <div class="svc-meta">$<?= number_format($s['price'],2) ?> · ~<?= $s['duration_min'] ?>min</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;">
            <button class="btn-primary" style="max-width:220px;" onclick="goStep(2)">
                Continue →
            </button>
        </div>
    </div>

    <div id="step2" style="display:none;">
        <div class="form-card">
            <div class="form-card-header">
                <div class="header-num">2</div>
                <div class="form-card-title">Pick a Date & Time</div>
            </div>
            <div class="form-card-body">
                <div class="form-grid">
                    <div>
                        <label class="form-label" for="bookDate">Date</label>
                        <input class="form-input" type="date" id="bookDate"
                               onchange="loadSlots()">
                    </div>
                    <div>
                        <label class="form-label">Selected Time</label>
                        <div id="selectedTimeDisplay"
                             style="font-size:.85rem;color:var(--text-muted);padding:.72rem 0;">
                            — pick a slot below
                        </div>
                    </div>
                </div>

                <label class="form-label">Available Time Slots</label>
                <div id="slotsContainer">
                    <div class="slot-loading">Select a date to see available slots.</div>
                </div>

                <div class="form-row" style="margin-top:1.3rem;">
                    <label class="form-label">Vehicle <span style="font-size:.6rem;color:var(--text-muted);font-weight:400;text-transform:none;letter-spacing:0">(optional — select the car being serviced)</span></label>
                    <div id="bsVehicleSlots" style="margin-top:.5rem">
                        <div style="font-size:.73rem;color:var(--text-muted)">Loading your vehicles…</div>
                    </div>
                </div>

                <div class="form-row" style="margin-top:1.2rem;">
                    <label class="form-label" for="bookNotes">Notes (optional)</label>
                    <textarea class="form-textarea" id="bookNotes"
                              placeholder="Any special requests or details about your vehicle..."></textarea>
                </div>
            </div>
        </div>

        <div style="display:flex;gap:.8rem;justify-content:space-between;">
            <button class="btn-primary" style="max-width:160px;background:var(--bg-tertiary);color:var(--text-muted);border:1px solid rgba(255,255,255,.08);"
                    onclick="goStep(1)">← Back</button>
            <button class="btn-primary" style="max-width:220px;" onclick="goStep(3)">
                Review Booking →
            </button>
        </div>
    </div>

    <div id="step3" style="display:none;">
        <div class="form-card">
            <div class="form-card-header">
                <div class="header-num">3</div>
                <div class="form-card-title">Review & Confirm</div>
            </div>
            <div class="form-card-body">
                <div class="summary-box">
                    <div class="summary-row">
                        <span class="summary-row-label">Customer</span>
                        <span class="summary-row-val"><?= $customerName ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-row-label">Service</span>
                        <span class="summary-row-val" id="confirmService">—</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-row-label">Date</span>
                        <span class="summary-row-val" id="confirmDate">—</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-row-label">Time</span>
                        <span class="summary-row-val" id="confirmTime">—</span>
                    </div>
                    <div class="summary-row" id="confirmVehicleRow" style="display:none;">
                        <span class="summary-row-label">Vehicle</span>
                        <span class="summary-row-val" id="confirmVehicle" style="font-size:.75rem;color:var(--text-muted);text-align:right;max-width:240px;">—</span>
                    </div>
                    <div class="summary-row" id="confirmNotesRow" style="display:none;">
                        <span class="summary-row-label">Notes</span>
                        <span class="summary-row-val" id="confirmNotes" style="font-size:.75rem;color:var(--text-muted);text-align:right;max-width:240px;">—</span>
                    </div>
                    <div class="summary-total">
                        <span class="total-label">Total Due</span>
                        <span class="total-val" id="confirmPrice">$0.00</span>
                    </div>
                </div>

                <div style="margin-top:1.2rem;padding:1rem;background:rgba(201,168,76,.05);
                             border:1px solid rgba(201,168,76,.1);border-radius:6px;
                             font-size:.75rem;color:var(--text-muted);line-height:1.7;">
                    ✓ You'll be redirected to our secure payment page to complete the booking.
                </div>
            </div>
        </div>

        <div style="display:flex;gap:.8rem;justify-content:space-between;">
            <button class="btn-primary" style="max-width:160px;background:var(--bg-tertiary);color:var(--text-muted);border:1px solid rgba(255,255,255,.08);"
                    onclick="goStep(2)">← Back</button>
            <button class="btn-primary" style="max-width:240px;" id="btnConfirm" onclick="submitBooking()">
                Confirm & Pay →
            </button>
        </div>
    </div>

</div>

<script>
let state = {
    serviceId:    <?= $service ? (int)$service['service_id'] : 'null' ?>,
    serviceName:  <?= $service ? json_encode($service['name']) : 'null' ?>,
    price:        <?= $service ? (float)$service['price'] : 0 ?>,
    duration:     <?= $service ? (int)$service['duration_min'] : 0 ?>,
    date:         '',
    time:         '',
    notes:        '',
    vehicleId:    null,
    vehicleLabel: '',
};
let currentStep = 1;

document.addEventListener('DOMContentLoaded', () => {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('bookDate').min = today;
    document.getElementById('bookDate').value = today;
    loadSlots();

    if (state.serviceId) updateServiceUI(state.serviceId);
});

function selectService(id, name, price, duration) {
    document.querySelectorAll('.service-option').forEach(o => o.classList.remove('selected'));
    document.getElementById('svc-' + id).classList.add('selected');
    state.serviceId   = id;
    state.serviceName = name;
    state.price       = price;
    state.duration    = duration;
}
function updateServiceUI(id) {
    document.querySelectorAll('.service-option').forEach(o => o.classList.remove('selected'));
    const el = document.getElementById('svc-' + id);
    if (el) el.classList.add('selected');
}

async function loadSlots() {
    const date = document.getElementById('bookDate').value;
    if (!date || !state.serviceId) return;
    state.date = date;
    state.time = '';
    document.getElementById('selectedTimeDisplay').textContent = '— pick a slot below';

    const container = document.getElementById('slotsContainer');
    container.innerHTML = '<div class="slot-loading">Loading slots...</div>';

    const res  = await fetch(`../backend/booking.php?action=get_slots&service_id=${state.serviceId}&date=${date}`);
    const text = await res.text();
    let data;
    try { const j = text.indexOf('{'); data = JSON.parse(j >= 0 ? text.slice(j) : text); }
    catch(_) { container.innerHTML = '<div class="slot-loading" style="color:var(--danger);">Could not load slots.</div>'; return; }

    const slots = data.slots || [];
    if (!slots.length) {
        container.innerHTML = '<div class="slot-loading">No slots available for this date.</div>';
        return;
    }

    container.innerHTML = '<div class="slot-grid">' +
        slots.map(s => `
            <button class="slot-btn ${s.available ? '' : 'taken'}"
                    onclick="${s.available ? `pickSlot('${s.time}', this)` : ''}"
                    ${s.available ? '' : 'disabled'}>
                ${formatTime(s.time)}
            </button>`).join('') +
        '</div>';
}

function pickSlot(time, btn) {
    document.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    state.time = time;
    document.getElementById('selectedTimeDisplay').textContent = formatTime(time);
}

function goStep(n) {
    hideAlerts();

    if (n === 2 && !state.serviceId) {
        showAlert('error', 'Please select a service first.'); return;
    }
    if (n === 2) loadBsVehiclePicker();
    if (n === 3) {
        if (!state.date) { showAlert('error', 'Please select a date.'); return; }
        if (!state.time) { showAlert('error', 'Please select a time slot.'); return; }
        state.notes = document.getElementById('bookNotes').value.trim();
        fillConfirmation();
    }

    ['step1','step2','step3'].forEach(id => document.getElementById(id).style.display = 'none');
    document.getElementById('step' + n).style.display = 'block';
    currentStep = n;
    updateStepDots(n);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function updateStepDots(active) {
    for (let i = 1; i <= 4; i++) {
        const dot = document.getElementById('dot' + i);
        const lbl = dot?.parentElement?.querySelector('.step-label');
        if (!dot) continue;
        if (i < active) {
            dot.className = 'step-dot done'; dot.textContent = '✓';
            if (lbl) lbl.className = 'step-label';
        } else if (i === active) {
            dot.className = 'step-dot active'; dot.textContent = String(i);
            if (lbl) lbl.className = 'step-label active';
        } else {
            dot.className = 'step-dot'; dot.textContent = String(i);
            if (lbl) lbl.className = 'step-label';
        }
    }
    for (let i = 1; i <= 3; i++) {
        const line = document.getElementById('line' + i);
        if (line) line.className = 'step-line' + (i < active ? ' done' : '');
    }
}

function fillConfirmation() {
    document.getElementById('confirmService').textContent = state.serviceName;
    document.getElementById('confirmDate').textContent    = state.date;
    document.getElementById('confirmTime').textContent    = formatTime(state.time);
    document.getElementById('confirmPrice').textContent   = '$' + parseFloat(state.price).toFixed(2);
    if (state.vehicleLabel) {
        document.getElementById('confirmVehicle').textContent    = state.vehicleLabel;
        document.getElementById('confirmVehicleRow').style.display = 'flex';
    } else {
        document.getElementById('confirmVehicleRow').style.display = 'none';
    }
    if (state.notes) {
        document.getElementById('confirmNotes').textContent   = state.notes;
        document.getElementById('confirmNotesRow').style.display = 'flex';
    } else {
        document.getElementById('confirmNotesRow').style.display = 'none';
    }
}

async function submitBooking() {
    const btn = document.getElementById('btnConfirm');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Creating booking...';

    const fd = new FormData();
    fd.append('action',     'create');
    fd.append('service_id', state.serviceId);
    fd.append('booking_date', state.date);
    fd.append('booking_time', state.time);
    fd.append('notes',      state.notes);
    if (state.vehicleId) fd.append('vehicle_id', state.vehicleId);

    const res  = await fetch('../backend/booking.php', { method:'POST', body:fd });
    const text = await res.text();
    let data;
    try { const j = text.indexOf('{'); data = JSON.parse(j >= 0 ? text.slice(j) : text); }
    catch(_) {
        console.error('booking.php response:', text);
        showAlert('error', 'Server error — check backend/booking.php for PHP errors.');
        btn.disabled = false; btn.innerHTML = 'Confirm & Pay →'; return;
    }

    if (data.success) {
        showAlert('success', 'Booking created! Redirecting to payment...');
        updateStepDots(4);
        setTimeout(() => window.location.href = `customer/payment.php?booking_id=${data.booking_id}`, 1000);
    } else {
        showAlert('error', data.message || 'Could not create booking. Please try again.');
        btn.disabled = false;
        btn.innerHTML = 'Confirm & Pay →';
    }
}


async function loadBsVehiclePicker() {
    const wrap = document.getElementById('bsVehicleSlots');
    if (!wrap) return;

    let data;
    try {
        const res = await fetch('../backend/vehicles.php?action=get_my');
        const text = await res.text();
        const j = text.indexOf('{');
        data = JSON.parse(j >= 0 ? text.slice(j) : text);
    } catch(_) { data = {vehicles:[]}; }

    const vehicles = data.vehicles || [];

    if (vehicles.length === 0) {
        wrap.innerHTML = `<div style="font-size:.73rem;color:var(--text-muted);padding:.4rem 0">
            No vehicles saved. <a href="customer/dashboard.php?section=vehicles"
            style="color:var(--accent);text-decoration:none">Add one →</a>
            or describe your car in the Notes field below.
        </div>`;
        return;
    }

    const container = document.createElement('div');
    container.style.cssText = 'display:flex;flex-wrap:wrap;gap:.5rem';

    const btnStyle = "font-size:.72rem;padding:.45rem .9rem;border-radius:5px;border:1px solid rgba(255,255,255,.12);background:transparent;color:var(--text-muted);cursor:pointer;transition:all .2s;font-family:'DM Sans',sans-serif";

    const noneBtn = document.createElement('button');
    noneBtn.id = 'bsvopt-none';
    noneBtn.textContent = 'No specific vehicle';
    noneBtn.style.cssText = btnStyle;
    noneBtn.addEventListener('click', () => pickBsVehicle(null, ''));
    container.appendChild(noneBtn);

    vehicles.forEach(v => {
        const label = `${v.year} ${v.make} ${v.model}${v.nickname ? ' "'+v.nickname+'"' : ''}`;
        const sub   = [v.plate, v.color].filter(Boolean).join(' · ');

        const btn = document.createElement('button');
        btn.id = `bsvopt-${v.vehicle_id}`;
        btn.style.cssText = btnStyle + ';text-align:left;max-width:220px';

        const nameDiv = document.createElement('div');
        nameDiv.style.cssText = 'color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis';
        nameDiv.textContent = label;
        btn.appendChild(nameDiv);

        if (sub) {
            const subDiv = document.createElement('div');
            subDiv.style.cssText = 'font-size:.63rem;color:var(--text-muted);margin-top:.1rem';
            subDiv.textContent = sub;
            btn.appendChild(subDiv);
        }

        btn.addEventListener('click', () => pickBsVehicle(v.vehicle_id, label));
        container.appendChild(btn);
    });

    wrap.innerHTML = '';
    wrap.appendChild(container);

    highlightBsvopt(state.vehicleId ? `bsvopt-${state.vehicleId}` : 'bsvopt-none');
}

function pickBsVehicle(id, label) {
    state.vehicleId    = id;
    state.vehicleLabel = label;
    highlightBsvopt(id ? `bsvopt-${id}` : 'bsvopt-none');
}

function highlightBsvopt(activeId) {
    document.querySelectorAll('[id^="bsvopt-"]').forEach(btn => {
        const active = btn.id === activeId;
        btn.style.borderColor = active ? 'var(--accent)'           : 'rgba(255,255,255,.12)';
        btn.style.background  = active ? 'rgba(201,168,76,.08)'    : 'transparent';
        btn.style.color       = active ? 'var(--accent)'          : 'var(--text-muted)';
    });
}

function formatTime(t) {
    if (!t) return '—';
    const [h, m] = t.split(':');
    const hr = parseInt(h);
    return `${hr % 12 || 12}:${m} ${hr >= 12 ? 'PM' : 'AM'}`;
}
function showAlert(type, msg) {
    const el = document.getElementById(type === 'error' ? 'alertError' : 'alertSuccess');
    el.textContent = msg; el.style.display = 'block';
    el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}
function hideAlerts() {
    document.getElementById('alertError').style.display   = 'none';
    document.getElementById('alertSuccess').style.display = 'none';
}
</script>
<script src="assets/js/theme.js"></script>
</body>
</html>
