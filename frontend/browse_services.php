<?php
require_once __DIR__ . '/../backend/config.php';

$loggedIn = isLoggedIn();
$db       = getDB();

$services = $db->query(
    'SELECT service_id, name, description, price, duration_min
     FROM services WHERE is_available = 1 ORDER BY name'
)->fetchAll();

function serviceIcon(string $name): string {
    $map = [
        'oil'      => '🛢️',
        'tire'     => '🔄',
        'brake'    => '⚡',
        'engine'   => '⚙️',
        'battery'  => '🔋',
        'ac'       => '❄️',
        'air'      => '❄️',
        'wash'     => '🚿',
        'wheel'    => '🔄',
        'transmis' => '🔩',
        'exhaust'  => '💨',
        'suspend'  => '🔧',
        'diagnos'  => '🖥️',
    ];
    foreach ($map as $k => $icon) {
        if (stripos($name, $k) !== false) return $icon;
    }
    return '🔧';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services — Autonova</title>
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
        .nav-links { display: flex; align-items: center; gap: 1rem; }
        .nav-link {
            font-size: .75rem; color: var(--text-muted); text-decoration: none;
            letter-spacing: .1em; text-transform: uppercase; transition: color .2s;
        }
        .nav-link:hover { color: var(--accent); }
        .btn-cta {
            font-size: .72rem; font-weight: 500; letter-spacing: .15em; text-transform: uppercase;
            padding: .5rem 1.1rem; border-radius: 4px;
            background: linear-gradient(135deg, var(--accent), var(--accent));
            color: var(--bg-primary); text-decoration: none; transition: opacity .2s;
        }
        .btn-cta:hover { opacity: .88; }

        
        .hero-strip, .hero {
            position: relative;
            padding: 5rem 2.5rem 4rem;
            overflow: hidden;
            background: var(--bg-primary);
        }
        .hero-strip::before, .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 0;
            pointer-events: none;
        }
        [data-theme="dark"] .hero-strip::before, [data-theme="dark"] .hero::before {
            background: 
                radial-gradient(ellipse 70% 60% at 50% 0%, #131d30 0%, transparent 75%),
                radial-gradient(ellipse 50% 70% at 80% 50%, #0e1824 0%, transparent 60%),
                var(--bg-primary);
        }
        [data-theme="light"] .hero-strip::before, [data-theme="light"] .hero::before {
            background: 
                radial-gradient(ellipse 70% 60% at 50% 0%, #f1f5f9 0%, transparent 75%),
                radial-gradient(ellipse 50% 70% at 80% 50%, #f8fafc 0%, transparent 60%),
                var(--bg-primary);
        }
        .hero-strip > div, .hero > div { position: relative; z-index: 1; }
    
        .hero-strip::before {
            content: ''; position: absolute; top: 50%; left: 50%;
            transform: translate(-50%,-50%); width: 600px; height: 300px;
            border-radius: 50%; background: radial-gradient(circle, rgba(201,168,76,.05), transparent 70%);
        }
        .hero-eyebrow {
            font-size: .62rem; color: var(--accent); letter-spacing: .35em;
            text-transform: uppercase; display: flex; align-items: center; gap: .6rem;
            margin-bottom: .9rem; position: relative; z-index: 1;
        }
        .hero-eyebrow::before { content: ''; width: 24px; height: 1px; background: var(--accent); }
        .hero-title {
            font-family: 'Cormorant Garamond', serif; font-size: clamp(2.2rem, 5vw, 3.5rem);
            font-weight: 300; color: var(--text-primary); position: relative; z-index: 1; margin-bottom: .7rem;
        }
        .hero-title em { font-style: italic; color: var(--accent); }
        .hero-sub { font-size: .85rem; color: var(--text-muted); max-width: 480px; line-height: 1.8; position: relative; z-index: 1; }

        .page-wrap { max-width: 1200px; margin: 0 auto; padding: 3rem 2rem 5rem; }

        .filter-bar {
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 1rem; margin-bottom: 2.2rem;
        }
        .filter-count { font-size: .78rem; color: var(--text-muted); }
        .search-input {
            background: var(--bg-secondary); border: 1px solid var(--border-light);
            color: var(--text-primary); font-family: 'DM Sans', sans-serif; font-size: .83rem;
            padding: .6rem 1rem; border-radius: 5px; outline: none;
            width: 220px; transition: border-color .2s;
        }
        .search-input:focus { border-color: rgba(201,168,76,.4); }
        .search-input::placeholder { color: var(--text-muted); }

        .sort-select {
            background: var(--bg-secondary); border: 1px solid var(--border-light);
            color: var(--text-muted); font-family: 'DM Sans', sans-serif; font-size: .78rem;
            padding: .6rem .9rem; border-radius: 5px; outline: none; cursor: pointer;
            transition: border-color .2s;
        }
        .sort-select:focus { border-color: rgba(201,168,76,.4); }
        .sort-select option { background: var(--bg-secondary); }

        .services-grid {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.3rem;
        }

        .service-card {
    backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid var(--border-subtle); background: var(--bg-elevated);
            background: var(--bg-secondary); border: 1px solid var(--border-subtle);
            border-radius: 10px; padding: 1.8rem; position: relative; overflow: hidden;
            display: flex; flex-direction: column;
            transition: transform .25s, border-color .25s, box-shadow .25s;
        }
        .service-card:hover {
            transform: translateY(-3px); border-color: rgba(201,168,76,.18);
            box-shadow: 0 18px 50px rgba(0,0,0,.3);
        }
        .service-card::before {
    background: var(--accent);
            content: ''; position: absolute; top: 0; left: 0;
            width: 3px; height: 100%; background: var(--accent); opacity: 0; transition: opacity .25s;
        }
        .service-card:hover::before { opacity: 1; }
        .card-icon {
            width: 50px; height: 50px; border-radius: 10px;
            background: rgba(201,168,76,.08); border: 1px solid rgba(201,168,76,.12);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; margin-bottom: 1.3rem; flex-shrink: 0;
        }
        .card-name {
            font-family: 'Cormorant Garamond', serif; font-size: 1.25rem;
            font-weight: 300; color: var(--text-primary); margin-bottom: .55rem; line-height: 1.2;
        }
        .card-desc {
            font-size: .78rem; color: var(--text-muted); line-height: 1.75;
            margin-bottom: 1.3rem; flex: 1;
        }
        .card-meta {
            display: flex; align-items: flex-end; justify-content: space-between;
            padding-top: 1rem; border-top: 1px solid var(--border-subtle);
        }
        .card-price {
            font-family: 'Cormorant Garamond', serif; font-size: 1.6rem;
            font-weight: 300; color: var(--accent); line-height: 1;
        }
        .card-duration { font-size: .65rem; color: var(--text-muted); letter-spacing: .1em; margin-top: .25rem; }
        .card-btn {
            font-size: .68rem; font-weight: 500; letter-spacing: .15em; text-transform: uppercase;
            padding: .55rem 1.1rem; border-radius: 4px;
            background: linear-gradient(135deg, var(--accent), var(--accent));
            color: var(--bg-primary); text-decoration: none; border: none; cursor: pointer;
            transition: opacity .2s, transform .15s; white-space: nowrap;
        }
        .card-btn:hover { opacity: .88; transform: translateY(-1px); }
        .card-btn-outline {
            font-size: .68rem; letter-spacing: .12em; text-transform: uppercase;
            padding: .55rem 1.1rem; border-radius: 4px;
            border: 1px solid rgba(201,168,76,.3); color: var(--accent);
            text-decoration: none; transition: all .2s; background: transparent;
        }
        .card-btn-outline:hover { background: rgba(201,168,76,.07); border-color: var(--accent); }

        .empty-state { text-align: center; padding: 5rem 2rem; color: var(--text-muted); }
        .empty-icon  { font-size: 2.5rem; margin-bottom: .8rem; opacity: .4; }

        .cta-banner {
            margin-top: 3.5rem; padding: 2.5rem;
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle); border-radius: 10px;
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 1.5rem; position: relative; overflow: hidden;
            transition: background .3s, border-color .3s;
        }
        [data-theme="dark"] .cta-banner {
            background: linear-gradient(135deg, #131c2e, #1a2540);
        }
        .cta-banner::before {
            content: ''; position: absolute; right: -50px; top: 50%; transform: translateY(-50%);
            width: 200px; height: 200px; border-radius: 50%;
            background: radial-gradient(circle, rgba(201,168,76, 0.08), transparent 70%);
        }
        .cta-title { font-family: 'Cormorant Garamond', serif; font-size: 1.6rem; font-weight: 300; color: var(--text-primary); }
        .cta-sub   { font-size: .78rem; color: var(--text-muted); margin-top: .3rem; }

        footer {
            background: var(--bg-secondary); border-top: 1px solid var(--border-subtle);
            padding: 1.5rem 2.5rem; display: flex;
            justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;
        }
        .footer-copy { font-size: .7rem; color: var(--text-muted); }
        .footer-links a { font-size: .7rem; color: var(--text-muted); text-decoration: none; margin-left: 1.5rem; transition: color .2s; }
        .footer-links a:hover { color: var(--accent); }

        .reveal { opacity: 0; transform: translateY(20px); transition: opacity .6s ease, transform .6s ease; }
        .reveal.visible { opacity: 1; transform: translateY(0); }

        @media (max-width: 1000px) { .services-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px)  { .services-grid { grid-template-columns: 1fr; } .filter-bar { flex-direction: column; align-items: stretch; } .search-input {
    background: var(--bg-tertiary);
    border: 1px solid var(--border-subtle);
    font-size: var(--text-sm); width: 100%; } }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="../index.php" class="nav-brand">AUTO<span>NOVA</span></a>
    <div class="nav-links">
        <a href="../index.php" class="nav-link">Home</a>
        <a href="browse_services.php" class="nav-link" style="color:var(--accent);">Services</a>
        <?php if ($loggedIn): ?>
            <a href="<?= isAdmin() ? 'admin/dashboard.php' : 'customer/dashboard.php' ?>" class="btn-cta">Dashboard</a>
        <?php else: ?>
            <a href="login.php"    class="nav-link">Sign In</a>
            <a href="register.php" class="btn-cta">Get Started</a>
        <?php endif; ?>
    </div>
</nav>

<div class="hero-strip">
    <div style="max-width:1200px;margin:0 auto;">
        <div class="hero-eyebrow">What We Offer</div>
        <h1 class="hero-title">Expert <em>vehicle services</em></h1>
        <p class="hero-sub">
            Browse our full range of certified repair and maintenance services.
            Transparent pricing, no hidden fees — book online in minutes.
        </p>
    </div>
</div>

<div class="page-wrap">

    <div class="filter-bar">
        <div class="filter-count" id="filterCount">
            <?= count($services) ?> service<?= count($services) !== 1 ? 's' : '' ?> available
        </div>
        <div style="display:flex;gap:.7rem;flex-wrap:wrap;align-items:center;">
            <input class="search-input" id="searchInput" type="text"
                   placeholder="Search services..." oninput="filterCards()">
            <select class="sort-select" id="sortSelect" onchange="filterCards()">
                <option value="name">Sort: A – Z</option>
                <option value="price_asc">Price: Low → High</option>
                <option value="price_desc">Price: High → Low</option>
                <option value="duration">Quickest First</option>
            </select>
        </div>
    </div>

    <div class="services-grid" id="servicesGrid">
        <?php foreach ($services as $i => $s): ?>
        <div class="service-card reveal"
             data-name="<?= htmlspecialchars(strtolower($s['name'])) ?>"
             data-desc="<?= htmlspecialchars(strtolower($s['description'] ?? '')) ?>"
             data-price="<?= (float)$s['price'] ?>"
             data-duration="<?= (int)$s['duration_min'] ?>">

            <div class="card-icon"><?= serviceIcon($s['name']) ?></div>
            <div class="card-name"><?= htmlspecialchars($s['name']) ?></div>
            <div class="card-desc">
                <?= $s['description'] ? htmlspecialchars($s['description']) : 'Professional service carried out by our certified technicians.' ?>
            </div>
            <div class="card-meta">
                <div>
                    <div class="card-price">$<?= number_format($s['price'], 2) ?></div>
                    <div class="card-duration">~<?= (int)$s['duration_min'] ?> min</div>
                </div>
                <?php if ($loggedIn && !isAdmin()): ?>
                    <div style="display:flex;gap:.5rem;align-items:center">
                        <a href="service_detail.php?id=<?= $s['service_id'] ?>" class="card-btn-outline" style="padding:.5rem .9rem;font-size:.7rem">Details</a>
                        <a href="book_service.php?service_id=<?= $s['service_id'] ?>" class="card-btn">Book Now</a>
                    </div>
                <?php elseif (isAdmin()): ?>
                    <a href="service_detail.php?id=<?= $s['service_id'] ?>" class="card-btn-outline">View Details</a>
                <?php else: ?>
                    <div style="display:flex;gap:.5rem;align-items:center">
                        <a href="service_detail.php?id=<?= $s['service_id'] ?>" class="card-btn-outline" style="padding:.5rem .9rem;font-size:.7rem">Details</a>
                        <a href="register.php" class="card-btn">Book Now</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($services)): ?>
        <div class="empty-state" style="grid-column:1/-1;">
            <div class="empty-icon">🔧</div>
            <div>No services available at the moment.</div>
        </div>
        <?php endif; ?>
    </div>

    <div id="emptySearch" class="empty-state" style="display:none;">
        <div class="empty-icon">🔍</div>
        <div>No services match your search.</div>
    </div>

    <?php if (!$loggedIn): ?>
    <div class="cta-banner reveal">
        <div>
            <div class="cta-title">Ready to book a service?</div>
            <div class="cta-sub">Create a free account to schedule your appointment instantly.</div>
        </div>
        <div style="display:flex;gap:.8rem;flex-wrap:wrap;">
            <a href="register.php" class="card-btn" style="padding:.75rem 1.5rem;">Create Account</a>
            <a href="login.php"    class="card-btn-outline" style="padding:.75rem 1.5rem;">Sign In</a>
        </div>
    </div>
    <?php elseif (!isAdmin()): ?>
    <div class="cta-banner reveal">
        <div>
            <div class="cta-title">Want to track your bookings?</div>
            <div class="cta-sub">Head to your dashboard to see all your appointments and service history.</div>
        </div>
        <a href="customer/dashboard.php" class="card-btn" style="padding:.75rem 1.5rem;">Go to Dashboard</a>
    </div>
    <?php endif; ?>

</div>

<footer>
    <div class="footer-copy">© <?= date('Y') ?> Autonova. Created by Hadi Khalil.</div>
    <div class="footer-links">
        <a href="terms.php">Terms</a>
        <a href="privacy.php">Privacy</a>
        <a href="../index.php">Home</a>
    </div>
</footer>

<script>
const allCards = Array.from(document.querySelectorAll('.service-card'));

function filterCards() {
    const query = document.getElementById('searchInput').value.toLowerCase();
    const sort  = document.getElementById('sortSelect').value;

    let visible = allCards.filter(card => {
        return !query
            || card.dataset.name.includes(query)
            || card.dataset.desc.includes(query);
    });

    allCards.forEach(c => c.style.display = 'none');

    visible.sort((a, b) => {
        if (sort === 'price_asc')  return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
        if (sort === 'price_desc') return parseFloat(b.dataset.price) - parseFloat(a.dataset.price);
        if (sort === 'duration')   return parseInt(a.dataset.duration) - parseInt(b.dataset.duration);
        return a.dataset.name.localeCompare(b.dataset.name);
    });

    const grid = document.getElementById('servicesGrid');
    visible.forEach(c => { c.style.display = 'flex'; grid.appendChild(c); });

    document.getElementById('filterCount').textContent =
        visible.length + ' service' + (visible.length !== 1 ? 's' : '') + ' available';
    document.getElementById('emptySearch').style.display = visible.length ? 'none' : 'block';
}

const obs = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); }});
}, { threshold: 0.1 });
document.querySelectorAll('.reveal').forEach(el => obs.observe(el));
</script>
<script src="assets/js/theme.js"></script>
</body>
</html>
