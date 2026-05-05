<?php
require_once __DIR__ . '/../backend/config.php';

$loggedIn = isLoggedIn();
$isAdmin  = $loggedIn && isAdmin();
$dashUrl  = $isAdmin ? 'admin/dashboard.php' : 'customer/dashboard.php';

$db = getDB();
$service_id = (int)($_GET['id'] ?? 0);

if (!$service_id) {
    header('Location: ' . BASE_URL . '/frontend/browse_services.php');
    exit;
}

$stmt = $db->prepare(
    'SELECT service_id, name, description, price, duration_min, is_available
     FROM services WHERE service_id = ? LIMIT 1'
);
$stmt->execute([$service_id]);
$service = $stmt->fetch();

if (!$service) {
    header('Location: ' . BASE_URL . '/frontend/browse_services.php');
    exit;
}

$stmt2 = $db->prepare(
    'SELECT service_id, name, price, duration_min FROM services
     WHERE is_available = 1 AND service_id != ? ORDER BY name LIMIT 4'
);
$stmt2->execute([$service_id]);
$related = $stmt2->fetchAll();

function svcIcon(string $name): string {
    $map = ['oil'=>'🛢️','tire'=>'🔄','brake'=>'⚡','engine'=>'⚙️',
            'battery'=>'🔋','ac'=>'❄️','air'=>'🌬️','diagnostic'=>'🖥️','vehicle'=>'🔍'];
    $l = strtolower($name);
    foreach ($map as $k => $icon) if (str_contains($l,$k)) return $icon;
    return '🔧';
}

function getIncludes(string $name): array {
    $l = strtolower($name);
    if (str_contains($l,'oil'))        return ['Drain and replace engine oil','New oil filter installation','Multi-point visual inspection','Top up windshield fluid'];
    if (str_contains($l,'brake pad'))  return ['Remove old brake pads (front &/or rear)','Install new OEM-grade pads','Bed-in procedure test drive','Brake fluid level check'];
    if (str_contains($l,'brake insp')) return ['Full brake system visual inspection','Measure pad thickness','Rotor and drum condition check','Brake line & fluid inspection','Written diagnostic report'];
    if (str_contains($l,'tire'))       return ['Rotate all four tires front-to-back','Check and adjust tire pressure','Inspect tread depth','Wheel torque check'];
    if (str_contains($l,'battery'))    return ['Battery load test','Check charging system','Inspect terminals & cables','Replace battery if needed','Clear battery codes'];
    if (str_contains($l,'air'))        return ['Inspect current air filter','Remove and replace engine air filter','Check air intake system','Performance check post-install'];
    if (str_contains($l,'diagnostic')) return ['OBD-II trouble code scan','Freeze frame data analysis','Root cause interpretation','Written report of findings','Repair recommendation'];
    return ['Professional service by certified technicians','Quality parts used','Post-service inspection'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($service['name']) ?> — Autonova</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../frontend/assets/css/style.css">
    <style>
        
        *{box-sizing:border-box;margin:0;padding:0}
        body{background:var(--bg-primary);font-family:'DM Sans',sans-serif;color:var(--text-muted);min-height:100vh}

        nav{display:flex;align-items:center;justify-content:space-between;padding:1.1rem 2.5rem;border-bottom:1px solid var(--border-subtle);position:sticky;top:0;background:rgba(13,17,23,.95);backdrop-filter:blur(12px);z-index:100}
        .nav-brand{font-family:'Cormorant Garamond',serif;font-size:1.1rem;font-weight:300;letter-spacing:.14em;color:rgba(255,255,255,.5);text-decoration:none}
        .nav-brand:hover{color:rgba(255,255,255,.8)}
        .nav-back{font-size:.72rem;color:var(--text-muted);text-decoration:none;letter-spacing:.06em;transition:color .2s}
        .nav-back:hover{color:var(--accent)}
        .nav-right{display:flex;align-items:center;gap:.8rem}
        .btn-nav{font-size:.72rem;letter-spacing:.1em;text-transform:uppercase;padding:.5rem 1.1rem;border-radius:4px;text-decoration:none;font-family:'DM Sans',sans-serif;transition:all .2s}
        .btn-cta{background:linear-gradient(135deg,var(--accent),var(--accent));color:var(--bg-primary);font-weight:500}
        .btn-outline-nav{border:1px solid rgba(255,255,255,.15);color:var(--text-muted)}
        .btn-outline-nav:hover{border-color:rgba(255,255,255,.3);color:var(--text-primary)}

        .hero{padding:4rem 2.5rem 3rem;max-width:1100px;margin:0 auto;display:grid;grid-template-columns:1fr 380px;gap:3rem;align-items:start}
        @media(max-width:800px){.hero{grid-template-columns:1fr;padding:2.5rem 1.5rem 2rem}}
        .badge-avail{display:inline-flex;align-items:center;gap:.35rem;font-size:.62rem;letter-spacing:.15em;text-transform:uppercase;color:var(--accent);border:1px solid rgba(201,168,76,.2);padding:.25rem .7rem;border-radius:3px;margin-bottom:1.2rem}
        .svc-icon-lg{width:64px;height:64px;background:linear-gradient(135deg,rgba(201,168,76,.15),rgba(201,168,76,.06));border:1px solid rgba(201,168,76,.2);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.9rem;margin-bottom:1.3rem}
        h1{font-family:'Cormorant Garamond',serif;font-size:2.8rem;font-weight:300;color:var(--text-primary);letter-spacing:.02em;line-height:1.15;margin-bottom:.8rem}
        .svc-desc{font-size:.88rem;line-height:1.75;color:var(--text-muted);max-width:560px;margin-bottom:2rem}

        .meta-row{display:flex;flex-wrap:wrap;gap:.6rem;margin-bottom:2rem}
        .meta-chip{background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:5px;padding:.45rem .9rem;font-size:.73rem}
        .meta-chip strong{color:var(--text-primary)}

        .includes{margin-top:.5rem}
        .includes-title{font-size:.62rem;letter-spacing:.2em;text-transform:uppercase;color:var(--accent);margin-bottom:.9rem}
        .include-item{display:flex;align-items:flex-start;gap:.7rem;padding:.5rem 0;border-bottom:1px solid var(--border-subtle)}
        .include-item:last-child{border-bottom:none}
        .include-check{width:18px;height:18px;border-radius:50%;background:rgba(201,168,76,.12);border:1px solid rgba(201,168,76,.25);display:flex;align-items:center;justify-content:center;font-size:.6rem;color:var(--accent);flex-shrink:0;margin-top:1px}
        .include-text{font-size:.82rem;color:rgba(255,255,255,.75);line-height:1.5}

        .book-card{background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:10px;padding:1.8rem;position:sticky;top:90px}
        .price-lg{font-family:'Cormorant Garamond',serif;font-size:2.6rem;font-weight:300;color:var(--accent);margin-bottom:.2rem}
        .price-note{font-size:.7rem;color:var(--text-muted);margin-bottom:1.5rem}
        .btn-book{width:100%;background:linear-gradient(135deg,var(--accent),var(--accent));color:var(--bg-primary);font-family:'DM Sans',sans-serif;font-weight:500;font-size:.78rem;letter-spacing:.15em;text-transform:uppercase;padding:.9rem;border:none;border-radius:5px;cursor:pointer;text-align:center;text-decoration:none;display:block;transition:opacity .2s,transform .15s;margin-bottom:.75rem}
        .btn-book:hover{opacity:.88;transform:translateY(-1px)}
        .btn-browse{display:block;text-align:center;font-size:.73rem;color:var(--text-muted);text-decoration:none;transition:color .2s}
        .btn-browse:hover{color:var(--accent)}
        .divider{height:1px;background:var(--border-subtle);margin:1.3rem 0}
        .guarantee-row{display:flex;align-items:center;gap:.6rem;font-size:.72rem;color:var(--text-muted);margin-bottom:.55rem}
        .guarantee-icon{font-size:.9rem;flex-shrink:0}

        .section{max-width:1100px;margin:0 auto;padding:2.5rem 2.5rem;border-top:1px solid var(--border-subtle)}
        @media(max-width:800px){.section{padding:2rem 1.5rem}}
        .section-title{font-family:'Cormorant Garamond',serif;font-size:1.7rem;font-weight:300;color:var(--text-primary);margin-bottom:.3rem}
        .section-sub{font-size:.78rem;color:var(--text-muted);margin-bottom:1.8rem}

        .rating-summary{display:flex;align-items:center;gap:2rem;padding:1.5rem;background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;margin-bottom:1.8rem;flex-wrap:wrap}
        .rating-big{text-align:center}
        .rating-num{font-family:'Cormorant Garamond',serif;font-size:3.5rem;font-weight:300;color:var(--accent);line-height:1}
        .stars-lg{color:var(--accent);font-size:1.1rem;letter-spacing:.1rem;margin:.3rem 0}
        .rating-count{font-size:.7rem;color:var(--text-muted)}
        .bars{flex:1;min-width:180px}
        .bar-row{display:flex;align-items:center;gap:.6rem;margin-bottom:.4rem}
        .bar-label{font-size:.68rem;color:var(--text-muted);width:30px;text-align:right;flex-shrink:0}
        .bar-track{flex:1;height:5px;background:var(--border-light);border-radius:3px;overflow:hidden}
        .bar-fill{height:100%;background:linear-gradient(90deg, var(--accent), var(--accent-light));border-radius:3px;transition:width .6s ease}
        .bar-count{font-size:.65rem;color:var(--text-muted);width:20px;flex-shrink:0}

        .reviews-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1rem}
        .review-card{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;padding:1.2rem}
        .review-stars{color:var(--accent);font-size:.85rem;letter-spacing:.05rem;margin-bottom:.5rem}
        .review-comment{font-size:.82rem;color:rgba(255,255,255,.75);line-height:1.65;margin-bottom:.8rem}
        .review-meta{display:flex;justify-content:space-between;align-items:center}
        .reviewer-name{font-size:.72rem;color:var(--text-primary);font-weight:500}
        .review-date{font-size:.65rem;color:var(--text-muted)}
        .empty-reviews{text-align:center;padding:2.5rem;color:var(--text-muted);font-size:.82rem}

        .related-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:.8rem}
        .related-card{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;padding:1.1rem;text-decoration:none;transition:all .2s;display:block}
        .related-card:hover{border-color:rgba(201,168,76,.25);background:rgba(201,168,76,.04);transform:translateY(-2px)}
        .related-name{font-size:.85rem;color:var(--text-primary);margin-bottom:.3rem}
        .related-meta{font-size:.7rem;color:var(--text-muted)}
        .related-price{font-size:.85rem;color:var(--accent);font-weight:500}

        .spin{display:inline-block;width:14px;height:14px;border:2px solid var(--border-medium);border-top-color:var(--accent);border-radius:50%;animation:spin .6s linear infinite;margin:1rem auto;display:block}
        @keyframes spin{to{transform:rotate(360deg)}}

        .review-form{background:var(--bg-secondary);border:1px solid rgba(201,168,76,.12);border-radius:8px;padding:1.5rem;margin-bottom:1.8rem}
        .form-title{font-size:.9rem;color:var(--text-primary);margin-bottom:1rem;font-weight:500}
        .star-picker{display:flex;gap:.3rem;margin-bottom:1rem;flex-direction:row-reverse;justify-content:flex-end}
        .star-picker input{display:none}
        .star-picker label{font-size:1.6rem;color:rgba(255,255,255,.15);cursor:pointer;transition:color .15s}
        .star-picker label:hover,.star-picker label:hover~label,.star-picker input:checked~label{color:var(--accent)}
        textarea.rev-txt{width:100%;background:var(--bg-tertiary);border:1px solid var(--border-light);color:var(--text-primary);font-family:'DM Sans',sans-serif;font-size:.83rem;padding:.7rem .9rem;border-radius:5px;resize:vertical;min-height:80px;outline:none;transition:border-color .2s}
        textarea.rev-txt:focus{border-color:rgba(201,168,76,.4)}
        textarea.rev-txt::placeholder{color:#3d4657}
        .btn-submit-rev{background:linear-gradient(135deg,var(--accent),var(--accent));color:var(--bg-primary);font-family:'DM Sans',sans-serif;font-weight:500;font-size:.75rem;letter-spacing:.12em;text-transform:uppercase;padding:.6rem 1.3rem;border:none;border-radius:4px;cursor:pointer;margin-top:.75rem;transition:opacity .2s}
        .btn-submit-rev:hover{opacity:.88}
        .btn-submit-rev:disabled{opacity:.5;cursor:not-allowed}
        .rev-msg{font-size:.75rem;margin-top:.5rem;padding:.5rem .8rem;border-radius:4px;display:none}
        .rev-msg.success{background:rgba(46,204,113,.1);border:1px solid rgba(46,204,113,.3);color:#2ecc71}
        .rev-msg.error{background:rgba(231,76,60,.1);border:1px solid rgba(231,76,60,.3);color:#f08080}
    </style>
</head>
<body>

<nav>
    <a href="../index.php" class="nav-brand">AUTONOVA</a>
    <a href="browse_services.php" class="nav-back">← All Services</a>
    <div class="nav-right">
        <?php if ($loggedIn): ?>
            <a href="<?= $dashUrl ?>" class="btn-nav btn-outline-nav">Dashboard</a>
            <?php if (!$isAdmin): ?>
            <a href="book_service.php?service_id=<?= $service['service_id'] ?>" class="btn-nav btn-cta">Book Now</a>
            <?php endif; ?>
        <?php else: ?>
            <a href="login.php"    class="btn-nav btn-outline-nav">Sign In</a>
            <a href="register.php" class="btn-nav btn-cta">Get Started</a>
        <?php endif; ?>
    </div>
</nav>

<div class="hero">
    <div>
        <div class="badge-avail">● Available Now</div>
        <div class="svc-icon-lg"><?= svcIcon($service['name']) ?></div>
        <h1><?= htmlspecialchars($service['name']) ?></h1>
        <p class="svc-desc"><?= htmlspecialchars($service['description'] ?: 'Professional service by certified technicians using quality parts.') ?></p>

        <div class="meta-row">
            <div class="meta-chip">⏱ <strong>~<?= (int)$service['duration_min'] ?> min</strong></div>
            <div class="meta-chip">✓ <strong>Certified Technicians</strong></div>
            <div class="meta-chip">🔧 <strong>Quality Parts</strong></div>
            <div class="meta-chip">📋 <strong>Service Report Included</strong></div>
        </div>

        <div class="includes">
            <div class="includes-title">What's included</div>
            <?php foreach (getIncludes($service['name']) as $item): ?>
            <div class="include-item">
                <div class="include-check">✓</div>
                <div class="include-text"><?= htmlspecialchars($item) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="book-card">
        <div class="price-lg">$<?= number_format((float)$service['price'], 2) ?></div>
        <div class="price-note">Fixed price · No hidden fees · ~<?= (int)$service['duration_min'] ?> min</div>

        <?php if ($loggedIn && !$isAdmin): ?>
            <a href="book_service.php?service_id=<?= $service['service_id'] ?>" class="btn-book">Book This Service →</a>
        <?php elseif ($isAdmin): ?>
            <a href="<?= $dashUrl ?>" class="btn-book" style="background:var(--bg-tertiary);color:var(--text-muted);border:1px solid rgba(255,255,255,.08)">Go to Dashboard</a>
        <?php else: ?>
            <a href="register.php" class="btn-book">Create Account to Book</a>
            <a href="login.php" class="btn-browse">Already have an account? Sign in →</a>
        <?php endif; ?>

        <div class="divider"></div>
        <div class="guarantee-row"><div class="guarantee-icon">🛡️</div>Service satisfaction guaranteed</div>
        <div class="guarantee-row"><div class="guarantee-icon">💳</div>Secure online payment</div>
        <div class="guarantee-row"><div class="guarantee-icon">📍</div>Track progress in real time</div>
        <div class="guarantee-row"><div class="guarantee-icon">🧾</div>Invoice provided after service</div>
    </div>
</div>

<div class="section">
    <div class="section-title">Customer Reviews</div>
    <div class="section-sub" id="reviewSubtitle">Loading reviews…</div>

    <div class="rating-summary" id="ratingSummary" style="display:none">
        <div class="rating-big">
            <div class="rating-num" id="avgNum">—</div>
            <div class="stars-lg" id="avgStars">★★★★★</div>
            <div class="rating-count" id="avgCount">0 reviews</div>
        </div>
        <div class="bars" id="ratingBars"></div>
    </div>

    <?php if ($loggedIn && !$isAdmin): ?>
    <div id="reviewFormWrap"></div>
    <?php endif; ?>

    <div id="reviewsGrid"><div class="spin"></div></div>
</div>

<?php if ($related): ?>
<div class="section">
    <div class="section-title">Other Services</div>
    <div class="section-sub">Explore more ways we can help</div>
    <div class="related-grid">
        <?php foreach ($related as $r): ?>
        <a href="service_detail.php?id=<?= $r['service_id'] ?>" class="related-card">
            <div style="font-size:1.4rem;margin-bottom:.5rem"><?= svcIcon($r['name']) ?></div>
            <div class="related-name"><?= htmlspecialchars($r['name']) ?></div>
            <div class="related-meta">~<?= (int)$r['duration_min'] ?> min</div>
            <div class="related-price" style="margin-top:.4rem">$<?= number_format((float)$r['price'], 2) ?></div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<script>
const SERVICE_ID = <?= (int)$service['service_id'] ?>;
const LOGGED_IN  = <?= $loggedIn ? 'true' : 'false' ?>;
const IS_ADMIN   = <?= $isAdmin  ? 'true' : 'false' ?>;

function stars(n, total=5) {
    return '⭐'.repeat(Math.round(n)) + ''◦'.repeat(total - Math.round(n));
}
function fmt(d) {
    return new Date(d).toLocaleDateString('en-US',{year:'numeric',month:'short',day:'numeric'});
}

function escHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function shortReviewerName(name) {
    const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) return 'Verified Customer';
    if (parts.length === 1) return parts[0];
    return `${parts[0]} ${parts[parts.length - 1].charAt(0)}.`;
}

async function safeFetch(url, opts) {
    try {
        const r = await fetch(url, opts);
        const t = await r.text();
        const j = t.indexOf('{');
        return JSON.parse(j >= 0 ? t.slice(j) : '{}');
    } catch(_) { return {}; }
}

async function loadReviews() {
    const [statsData, reviewsData] = await Promise.all([
        safeFetch(`../backend/reviews.php?action=get_stats&service_id=${SERVICE_ID}`),
        safeFetch(`../backend/reviews.php?action=get_by_service&service_id=${SERVICE_ID}`)
    ]);
    const stats   = statsData.stats   || {};
    const reviews = reviewsData.reviews || [];

    const total = parseInt(stats.total) || 0;
    const avg   = parseFloat(stats.avg_rating) || 0;

    document.getElementById('reviewSubtitle').textContent =
        total > 0 ? `${total} verified review${total>1?'s':''} · ${avg.toFixed(1)} average` : 'No reviews yet — be the first!';

    if (total > 0) {
        document.getElementById('ratingSummary').style.display = 'flex';
        document.getElementById('avgNum').textContent   = avg.toFixed(1);
        document.getElementById('avgStars').textContent = stars(avg);
        document.getElementById('avgCount').textContent = `${total} review${total>1?'s':''}`;

        const bars = [5,4,3,2,1].map(n => {
            const count = parseInt(stats[['five','four','three','two','one'][5-n]]) || 0;
            const pct   = total > 0 ? Math.round((count/total)*100) : 0;
            return `<div class="bar-row">
                <div class="bar-label">${n}★</div>
                <div class="bar-track"><div class="bar-fill" style="width:${pct}%"></div></div>
                <div class="bar-count">${count}</div>
            </div>`;
        }).join('');
        document.getElementById('ratingBars').innerHTML = bars;
    }

    const grid = document.getElementById('reviewsGrid');
    if (!reviews.length) {
        grid.innerHTML = '<div class="empty-reviews">No reviews yet for this service.</div>';
        return;
    }
    grid.innerHTML = '<div class="reviews-grid">' +
        reviews.map(r => `
        <div class="review-card">
            <div class="review-stars">${stars(r.rating)}</div>
            <div class="review-comment">${r.comment ? escHtml(r.comment) : '<em style="opacity:.5">No comment</em>'}</div>
            <div class="review-meta">
                <div class="reviewer-name">${escHtml(shortReviewerName(r.reviewer_name))}</div>
                <div class="review-date">${escHtml(fmt(r.created_at))}</div>
            </div>
        </div>`).join('') + '</div>';
}

<?php if ($loggedIn && !$isAdmin): ?>
async function loadReviewForm() {
    const data = await safeFetch('../backend/reviews.php?action=can_review');
    const wrap = document.getElementById('reviewFormWrap');
    if (!wrap) return;

    const reviewable = (data.reviewable || []).filter(b => parseInt(b.service_id) === SERVICE_ID);

    if (!reviewable.length) return;

    const options = reviewable.map(b =>
        `<option value="${b.booking_id}">${escHtml(b.service_name)} — ${escHtml(b.booking_date)}</option>`
    ).join('');

    wrap.innerHTML = `
    <div class="review-form">
        <div class="form-title">Write a Review</div>
        ${reviewable.length > 1 ? `
        <div style="margin-bottom:.9rem">
            <label style="font-size:.62rem;letter-spacing:.15em;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:.35rem">Select Booking</label>
            <select id="revBookingId" style="width:100%;background:var(--bg-tertiary);border:1px solid var(--border-light);color:var(--text-primary);font-family:'DM Sans',sans-serif;font-size:.83rem;padding:.65rem .9rem;border-radius:5px;outline:none">
                ${options}
            </select>
        </div>` : `<input type="hidden" id="revBookingId" value="${reviewable[0].booking_id}">`}
        <div style="margin-bottom:.9rem">
            <label style="font-size:.62rem;letter-spacing:.15em;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:.5rem">Your Rating</label>
            <div class="star-picker">
                ${[5,4,3,2,1].map(n=>`
                <input type="radio" name="starRating" id="star${n}" value="${n}">
                <label for="star${n}" title="${n} star${n>1?'s':''}">★</label>`).join('')}
            </div>
        </div>
        <textarea class="rev-txt" id="revComment" placeholder="Share your experience… (optional)"></textarea>
        <div id="revMsg" class="rev-msg"></div>
        <button class="btn-submit-rev" onclick="submitReview()">Submit Review</button>
    </div>`;
}

async function submitReview() {
    const bookingEl = document.getElementById('revBookingId');
    const booking_id = bookingEl.tagName === 'SELECT' ? bookingEl.value : bookingEl.value;
    const ratingEl  = document.querySelector('input[name="starRating"]:checked');
    const comment   = document.getElementById('revComment').value.trim();
    const msgEl     = document.getElementById('revMsg');
    const btn       = document.querySelector('.btn-submit-rev');

    if (!ratingEl) { showRevMsg('error','Please select a star rating.'); return; }

    btn.disabled = true; btn.textContent = 'Submitting…';
    const fd = new FormData();
    fd.append('action','submit');
    fd.append('booking_id', booking_id);
    fd.append('rating', ratingEl.value);
    fd.append('comment', comment);

    const data = await safeFetch('../backend/reviews.php', {method:'POST', body:fd});

    if (data.success) {
        showRevMsg('success', data.message);
        document.getElementById('reviewFormWrap').innerHTML = `
            <div style="background:rgba(46,204,113,.08);border:1px solid rgba(46,204,113,.2);border-radius:8px;padding:1.2rem;margin-bottom:1.5rem;font-size:.82rem;color:#2ecc71">
                ✓ Review submitted — it will appear after moderation. Thank you!
            </div>`;
    } else {
        showRevMsg('error', data.message || 'Could not submit review.');
        btn.disabled = false; btn.textContent = 'Submit Review';
    }
}

function showRevMsg(type,msg) {
    const el = document.getElementById('revMsg');
    if (!el) return;
    el.className = 'rev-msg ' + type;
    el.textContent = msg;
    el.style.display = 'block';
}
<?php endif; ?>


document.addEventListener('DOMContentLoaded', () => {
<?php if ($loggedIn && !$isAdmin): ?>
  loadReviewForm();
<?php endif; ?>
  loadReviews();
});

</script>
<script src="assets/js/theme.js"></script>
</body>
</html>
