<?php
require_once __DIR__ . '/../../backend/config.php';
if (!isLoggedIn())  redirect('frontend/login.php');
if (isAdmin())      redirect('frontend/admin/dashboard.php');

$name   = htmlspecialchars($_SESSION['full_name']);
$email  = htmlspecialchars($_SESSION['email']);
$initials = strtoupper(substr($name, 0, 1));

$_dbUser = getDB()->prepare('SELECT phone, profile_picture FROM users WHERE user_id = ? LIMIT 1');
$_dbUser->execute([(int)$_SESSION['user_id']]);
$_dbRow  = $_dbUser->fetch();
$phone   = htmlspecialchars($_dbRow['phone'] ?? '');
$avatar  = htmlspecialchars($_dbRow['profile_picture'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — Autonova</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../frontend/assets/css/style.css">
<style>
    /* Dashboard-specific styles */
    [data-theme="dark"] .profile-head { background: linear-gradient(135deg, #131c2e, #1a2540) !important; }
    :root { --sw: 240px; }

    body { display: flex; }

    .sidebar {
        width: var(--sw);
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        z-index: var(--z-sidebar);
    }

    .s-logo { padding: 1.5rem 1.3rem 1.1rem; border-bottom: 1px solid var(--border-subtle); }
    .logo-text { font-family: var(--font-heading); font-size: 1.55rem; font-weight: 300; color: var(--text-primary); letter-spacing: 0.1em; }
    .logo-sub { font-size: 0.58rem; color: var(--accent); letter-spacing: 0.25em; text-transform: uppercase; margin-top: 0.15rem; }

    .s-user { padding: 0.9rem 1.3rem; border-bottom: 1px solid var(--border-subtle); display: flex; align-items: center; gap: 0.75rem; }
    .u-name { font-size: 0.78rem; color: var(--text-primary); font-weight: 400; }
    .u-role { font-size: 0.58rem; color: var(--accent); letter-spacing: 0.12em; text-transform: uppercase; }

    .s-nav { flex: 1; padding: 0.7rem 0; overflow-y: auto; }
    .nav-section { font-size: 0.57rem; color: var(--text-secondary); letter-spacing: 0.25em; text-transform: uppercase; padding: 0.65rem 1.3rem 0.3rem; }
    .nav-item { display: flex; align-items: center; gap: 0.7rem; padding: 0.58rem 1.3rem; color: var(--text-secondary); font-size: 0.78rem; border-left: 2px solid transparent; cursor: pointer; transition: all 0.2s; user-select: none; }
    .nav-item:hover { color: var(--text-primary); background: rgba(255, 255, 255, 0.03); border-left-color: rgba(201, 168, 76, 0.25); }
    .nav-item.active { color: var(--accent-light); background: rgba(201, 168, 76, 0.07); border-left-color: var(--accent); }
    .nav-item .ni { font-size: 1rem; width: 20px; text-align: center; flex-shrink: 0; }

    .s-foot { padding: 0.85rem 1.3rem; border-top: 1px solid var(--border-subtle); }

    .btn-home {
        display: flex; align-items: center; gap: 0.55rem; width: 100%;
        background: none; border: 1px solid var(--border-subtle);
        color: var(--text-secondary); font-size: 0.72rem;
        padding: 0.5rem 0.85rem; border-radius: 4px; cursor: pointer;
        transition: all 0.2s; text-decoration: none; margin-bottom: 0.5rem;
    }
    .btn-home:hover { background: rgba(255, 255, 255, 0.04); border-color: rgba(255, 255, 255, 0.18); color: var(--text-primary); }

    .main { margin-left: var(--sw); flex: 1; display: flex; flex-direction: column; min-width: 0; }

    .tb-title { font-family: var(--font-heading); font-size: 1.35rem; font-weight: 300; color: var(--text-primary); letter-spacing: 0.03em; }
    .tb-sub { font-size: 0.66rem; color: var(--text-secondary); margin-top: 0.1rem; }

    .content { padding: 1.5rem; flex: 1; display: flex; flex-direction: column; align-items: stretch; min-height: 0; }

    /* Service cards in dashboard */
    .svc-card { background: var(--bg-tertiary); border: 1px solid var(--border-subtle); border-radius: var(--border-radius); padding: 1.3rem; cursor: pointer; transition: all 0.2s; position: relative; overflow: hidden; }
    .svc-card:hover { border-color: rgba(201, 168, 76, 0.2); transform: translateY(-2px); box-shadow: 0 12px 35px rgba(0, 0, 0, 0.25); }
    .svc-icon { font-size: 1.6rem; margin-bottom: 0.9rem; }
    .svc-name { font-family: var(--font-heading); font-size: 1.1rem; font-weight: 300; color: var(--text-primary); margin-bottom: 0.4rem; }
    .svc-desc { font-size: 0.73rem; color: var(--text-secondary); line-height: 1.65; margin-bottom: 1rem; }
    .svc-price { font-family: var(--font-heading); font-size: 1.4rem; font-weight: 300; color: var(--accent-light); }
    .svc-dur { font-size: 0.62rem; color: var(--text-secondary); margin-top: 0.15rem; }

    /* Slot grid */
    .slot-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.45rem; margin-top: 0.6rem; }
    .slot { background: var(--bg-tertiary); border: 1px solid var(--border-subtle); color: var(--text-secondary); font-size: 0.72rem; padding: 0.5rem 0.3rem; border-radius: 4px; cursor: pointer; text-align: center; transition: all 0.2s; }
    .slot:hover { border-color: rgba(201, 168, 76, 0.3); color: var(--text-primary); }
    .slot.selected { background: rgba(201, 168, 76, 0.1); border-color: var(--accent); color: var(--accent-light); }
    .slot.taken { opacity: 0.3; cursor: not-allowed; }

    /* Progress stages */
    .progress-stage::before { content: ''; position: absolute; top: 13px; left: 50%; width: 100%; height: 2px; background: rgba(255, 255, 255, 0.08); z-index: 0; }
    .progress-stage:last-child::before { display: none; }
    .stage-circle { width: 28px; height: 28px; border-radius: 50%; border: 2px solid var(--border-medium); display: flex; align-items: center; justify-content: center; font-size: 0.65rem; color: var(--text-secondary); position: relative; z-index: 1; background: var(--bg-tertiary); transition: all 0.3s; }
    .stage-circle.done { background: var(--accent); border-color: var(--accent); color: var(--bg-primary); }
    .stage-circle.active { border-color: var(--accent); color: var(--accent-light); box-shadow: 0 0 0 4px rgba(201, 168, 76, 0.12); }
    .stage-label { font-size: 0.6rem; color: var(--text-secondary); margin-top: 0.5rem; text-align: center; letter-spacing: 0.08em; }
    .stage-label.done { color: var(--text-secondary); }
    .stage-label.active { color: var(--accent-light); }
    .stage-line-fill { position: absolute; top: 13px; left: 50%; height: 2px; background: var(--accent); z-index: 0; transition: width 0.5s; }

    /* Progress log */
    .log-entry { display: flex; gap: 0.85rem; align-items: flex-start; padding: 0.75rem; background: var(--bg-tertiary); border-radius: 6px; }
    .log-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--accent); flex-shrink: 0; margin-top: 4px; }
    .log-label { font-size: 0.8rem; color: var(--text-primary); }
    .log-desc { font-size: 0.72rem; color: var(--text-secondary); margin-top: 0.15rem; }
    .log-time { font-size: 0.62rem; color: var(--text-secondary); opacity: 0.6; }

    /* Form elements */
    .lbl { display: block; font-size: 0.61rem; color: var(--text-secondary); letter-spacing: 0.18em; text-transform: uppercase; margin-bottom: 0.4rem; }
    .inp, .sel, .txtarea { width: 100%; background: var(--bg-tertiary); border: 1px solid var(--border-subtle); color: var(--text-primary); font-family: var(--font-body); font-size: 0.85rem; padding: 0.68rem 0.95rem; border-radius: 5px; outline: none; transition: border-color 0.2s; }
    .inp:focus, .sel:focus, .txtarea:focus { border-color: rgba(201, 168, 76, 0.45); }
    .inp::placeholder { color: var(--text-disabled); }
    .sel option { background: var(--bg-tertiary); }
    .txtarea { resize: vertical; min-height: 76px; }

    .form-row { margin-bottom: 1rem; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }

    /* Toast notifications */
    .toast { position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: var(--z-toast); padding: 0.7rem 1.1rem; border-radius: var(--border-radius-sm); font-size: 0.78rem; animation: fadeUp 0.3s ease; max-width: 300px; }
    .toast-success { background: rgba(46, 204, 113, 0.12); border: 1px solid rgba(46, 204, 113, 0.3); color: var(--success); }
    .toast-error { background: rgba(231, 76, 60, 0.12); border: 1px solid rgba(231, 76, 60, 0.3); color: var(--danger); }

    /* Empty state */
    .empty-icon { font-size: 2rem; margin-bottom: 0.6rem; opacity: 0.35; }
    .section-inner { animation: fadeUp 0.3s ease; }

    /* Menu toggle */
    .menu-toggle { display: none; background: none; border: none; color: var(--text-primary); font-size: 1.3rem; cursor: pointer; }

    /* Responsive */
    @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 900px) { .two-col { grid-template-columns: 1fr; } .services-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 768px) {
        .sidebar { transform: translateX(-100%); }
        .sidebar.open { transform: translateX(0); }
        .main { margin-left: 0; }
        .menu-toggle { display: block; }
    }
    @media (max-width: 560px) {
        .stats-grid { grid-template-columns: 1fr 1fr; }
        .content { padding: 1rem; }
        .services-grid { grid-template-columns: 1fr; }
    }

    /* Grid fixes */
    .services-grid { 
        display: grid; 
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); 
        gap: 1.2rem; 
        align-items: start; /* Prevents vertical stretching */
    }
    .stats-grid { 
        display: grid; 
        grid-template-columns: repeat(4, 1fr); 
        gap: 1.2rem; 
        margin-bottom: 1.5rem; 
        align-items: start;
    }
    .data-table tr { 
        height: auto !important; /* Forces rows to not stretch */
    }
    .data-table td {
        vertical-align: middle;
    }

    /* Standard Button Styles */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.55rem;
        padding: 0.58rem 1.1rem;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
        border: 1px solid transparent;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        white-space: nowrap;
        font-family: var(--font-body);
    }
    .btn-outline {
        background: none;
        border-color: var(--border-subtle);
        color: var(--text-secondary);
    }
    .btn-outline:hover {
        background: rgba(255, 255, 255, 0.04);
        color: var(--text-primary);
        border-color: var(--border-light);
    }
    .btn-gold {
        background: var(--accent);
        color: #0d1117;
        border-color: var(--accent);
        font-weight: 600;
    }
    .btn-gold:hover {
        opacity: 0.92;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(201, 168, 76, 0.2);
    }
    </style>
</head>
<body>

<aside class="sidebar" id="sidebar">
  <div class="s-logo">
    <div class="logo-text">AUTONOVA</div>
    <div class="logo-sub">Customer Portal</div>
  </div>
  <div class="s-user">
    <div class="avatar" id="sidebarAvatar" style="overflow:hidden;padding:0">
      <?php if ($avatar): ?>
        <img src="<?= $avatar ?>" alt="avatar" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
      <?php else: ?>
        <?= $initials ?>
      <?php endif; ?>
    </div>
    <div>
      <div class="u-name"><?= $name ?></div>
      <div class="u-role">Customer</div>
    </div>
  </div>
  <nav class="s-nav">
    <div class="nav-section">Main</div>
    <div class="nav-item active" onclick="nav('overview',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg></span> Overview
    </div>
    <div class="nav-section">Services</div>
    <div class="nav-item" onclick="nav('browse',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg></span> Browse Services
    </div>
    <div class="nav-item" onclick="nav('book',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg></span> Book Appointment
    </div>
    <div class="nav-section">My Activity</div>
    <div class="nav-item" onclick="nav('bookings',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg></span> My Bookings
    </div>
    <div class="nav-item" onclick="nav('track',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="11" r="3"></circle></svg></span> Track Progress
    </div>
    <div class="nav-item" onclick="nav('payments',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg></span> Payments
    </div>
    <div class="nav-item" onclick="window.location.href='history.php'">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg></span> Service History
    </div>
    <div class="nav-section">Account</div>
    <div class="nav-item" onclick="nav('vehicles',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg></span> My Vehicles
    </div>
    <div class="nav-item" onclick="nav('notifications',this)" id="ni-notifications">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg></span> Notifications
      <span id="notifBadge" style="display:none;margin-left:auto;min-width:18px;height:18px;border-radius:9px;background:#e74c3c;color:var(--text-primary);font-size:.58rem;font-weight:700;align-items:center;justify-content:center;padding:0 4px"></span>
    </div>
    <div class="nav-item" onclick="nav('settings',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.1a2 2 0 0 1-1-1.72v-.51a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"></path><circle cx="12" cy="12" r="3"></circle></svg></span> Settings
    </div>
  </nav>
  <div class="s-foot">
    <a href="../../index.php" class="btn-home">🏠 Main Page</a>
    <button class="btn-logout" onclick="doLogout()">⏻ Sign Out</button>
  </div>
</aside>

<div class="main">
  <header class="topbar">
    <div style="display:flex;align-items:center;gap:.9rem">
      <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
      <div>
        <div class="tb-title" id="tbTitle">Overview</div>
        <div class="tb-sub" id="tbSub"></div>
      </div>
    </div>
    <div style="display:flex;gap:1.2rem">
      <button class="btn btn-outline" onclick="nav('browse',null)">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        Browse Services
      </button>
      <button class="btn btn-gold" onclick="nav('book',null)">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        Book Now
      </button>
    </div>
  </header>
  <div class="content" id="content"></div>
</div>

<div id="overlay" onclick="toggleSidebar()"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:99"></div>

<script>
const USER_NAME = <?= json_encode($_SESSION['full_name']) ?>;
let cache = {};

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('tbSub').textContent =
    new Date().toLocaleDateString('en-US',{weekday:'long',year:'numeric',month:'long',day:'numeric'});
  const params  = new URLSearchParams(window.location.search);
  const section = params.get('section') || 'overview';
  const validSections = ['overview','browse','book','bookings','track','payments','vehicles','notifications','profile'];
  nav(validSections.includes(section) ? section : 'overview', null);
  pollNotifBadge();
  setInterval(pollNotifBadge, 60000);
});

async function pollNotifBadge() {
  const d = await apiFetch('../../backend/notifications.php?action=unread_count');
  const badge = document.getElementById('notifBadge');
  if (!badge) return;
  const n = d.unread || 0;
  badge.textContent = n > 9 ? '9+' : n;
  badge.style.display = n > 0 ? 'flex' : 'none';
}

function escHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function escAttr(value) {
  return escHtml(value);
}

function jsValue(value) {
  const json = JSON.stringify(value ?? null);
  return escAttr(json === undefined ? 'null' : json);
}

function safeHref(value) {
  const href = String(value ?? '').trim();
  if (!href) return '';
  if (/^(javascript|data):/i.test(href)) return '';
  if (href.startsWith('?') || href.startsWith('#') || href.startsWith('/')) return href;
  if (/^https?:\/\//i.test(href)) return href;
  return href.replace(/^frontend\/customer\//, '');
}


function openModal(title, bodyHtml, buttons = []) {
  document.getElementById('custModal')?.remove();
  const btnsHtml = buttons.map(b =>
    `<button class="btn ${b.cls} btn-sm" onclick="${b.fn}" style="padding:.55rem 1.2rem;font-size:.75rem">${escHtml(b.label)}</button>`
  ).join('');
  const m = document.createElement('div');
  m.id = 'custModal';
  m.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.7);display:flex;align-items:center;justify-content:center;z-index:9999;padding:1rem';
  m.innerHTML = `
    <div style="background:var(--bg-elevated);border:1px solid var(--border-medium);border-radius:10px;padding:1.8rem;max-width:480px;width:100%;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.5)">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.2rem">
        <div style="font-size:1rem;color:var(--text-primary);font-weight:500">${escHtml(title)}</div>
        <button onclick="closeModal()" style="background:none;border:none;color:var(--text-muted);font-size:1.2rem;cursor:pointer;padding:.2rem .4rem;line-height:1">✕</button>
      </div>
      <div id="custModalBody">${bodyHtml}</div>
      ${btnsHtml ? `<div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.4rem;flex-wrap:wrap">${btnsHtml}</div>` : ''}
    </div>`;
  m.addEventListener('click', e => { if (e.target === m) closeModal(); });
  document.body.appendChild(m);
}

function closeModal() {
  document.getElementById('custModal')?.remove();
}

function nav(section, el) {
  document.querySelectorAll('.nav-item').forEach(e => e.classList.remove('active'));
  if (el) el.classList.add('active');
  else document.querySelectorAll('.nav-item').forEach(e => {
    if (e.getAttribute('onclick')?.includes(`'${section}'`)) e.classList.add('active');
  });
  const titles = {overview:'Overview',browse:'Browse Services',book:'Book Appointment',
                  bookings:'My Bookings',track:'Track Progress',payments:'Payments',
                  vehicles:'My Vehicles',notifications:'Notifications',settings:'Settings'};
  document.getElementById('tbTitle').textContent = titles[section] || section;
  document.getElementById('content').innerHTML =
    `<div style="text-align:center;padding:3rem;color:var(--text-muted);font-size:.8rem">Loading...</div>`;
  if (section !== 'track') stopTrackRefresh();
  ({overview:renderOverview,browse:renderBrowse,book:renderBook,
    bookings:renderBookings,
    track:() => { renderTrack(); startTrackRefresh(); },
    payments:renderPayments,
    vehicles:renderVehicles,
    notifications:renderNotifications,
    settings:renderSettings}[section] || (()=>{}))();
}

async function renderOverview() {
  const [bd, pd] = await Promise.all([
    apiFetch('../../backend/booking.php?action=get_my'),
    apiFetch('../../backend/payment.php?action=get_my')
  ]);
  const bookings = bd.bookings || [];
  const payments = pd.payments || [];
  const total    = bookings.length;
  const active   = bookings.filter(b => ['pending','confirmed','in_progress'].includes(b.status)).length;
  const done     = bookings.filter(b => b.status === 'completed').length;
  const spent    = payments.filter(p => p.payment_status === 'successful').reduce((s,p) => s + parseFloat(p.amount), 0);
  const recent   = [...bookings].sort((a,b) => b.booking_id - a.booking_id).slice(0,5);

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="stats-grid">
      <div class="stat-card gold"><div class="stat-label">Total Bookings</div>
        <div class="stat-value">${total}</div><div class="stat-sub">${active} active</div><div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg></div></div>
      <div class="stat-card blue"><div class="stat-label">Active Services</div>
        <div class="stat-value">${active}</div><div class="stat-sub">In progress or confirmed</div><div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg></div></div>
      <div class="stat-card green"><div class="stat-label">Completed</div>
        <div class="stat-value">${done}</div><div class="stat-sub">Services finished</div><div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></div></div>
      <div class="stat-card gold"><div class="stat-label">Total Spent</div>
        <div class="stat-value">$${spent.toFixed(0)}</div><div class="stat-sub">Across all services</div><div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg></div></div>
    </div>
    <div class="two-col">
      <div class="table-container" >
        <div class="table-header">
          <div class="table-title">Recent Bookings</div>
          <button class="btn btn-outline btn-sm" onclick="nav('bookings',null)">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:2px"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            View All
          </button>
        </div>
        <table class="data-table"><thead><tr><th>Service</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody>
          ${recent.length ? recent.map(b => {
            const status = String(b.status || 'pending');
            return `
          <tr>
            <td style="color:var(--text-primary)">${escHtml(b.service_name)}</td>
            <td style="color:var(--text-muted);font-size:.72rem">${escHtml(b.booking_date)}</td>
            <td><span class="badge badge-${status}">${escHtml(status.replace('_',' '))}</span></td>
            <td>
              <div style="display:flex;gap:.3rem;min-height:30px;align-items:center">
                ${['pending','confirmed','in_progress'].includes(status)
                  ? `<button class="btn btn-blue btn-sm" onclick="nav('track',null)"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="11" r="3"></circle></svg> Track</button>` : ''}
                ${b.payment_status === 'pending' && status !== 'cancelled'
                  ? `<a class="btn btn-gold btn-sm" href="payment.php?booking_id=${b.booking_id}"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg> Pay</a>` : ''}
              </div>
            </td>
          </tr>`;
          }).join('') : `<tr><td colspan="4" class="empty-state">No bookings yet.</td></tr>`}
        </tbody></table>
      </div>
      <div style="display:flex;flex-direction:column;gap:1rem">
        <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;padding:1.2rem">
          <div style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:300;color:var(--text-primary);margin-bottom:1rem">Quick Actions</div>
          <div style="display:flex;flex-direction:column;gap:.55rem">
            ${[
              ['<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>','Book a New Service','book'],
              ['<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>','Browse All Services','browse'],
              ['<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="11" r="3"></circle></svg>','Track My Vehicles','track'],
              ['<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>','View Payments','payments'],
            ].map(([ic,lbl,sec]) => `
            <button onclick="nav('${sec}',null)"
              style="display:flex;align-items:center;gap:.75rem;background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:6px;padding:.7rem .9rem;cursor:pointer;transition:all .2s;width:100%;text-align:left;color:var(--text-secondary);font-family:'DM Sans',sans-serif;font-size:.78rem"
              onmouseover="this.style.borderColor='rgba(201,168,76,.25)'" onmouseout="this.style.borderColor='var(--border-subtle)'">
              <div style="width:20px;height:20px;display:flex;align-items:center;justify-content:center;color:var(--accent)">${ic}</div>${lbl}
            </button>`).join('')}
          </div>
        </div>
        ${active > 0 ? `
        <div style="background:var(--bg-secondary);border:1px solid rgba(201,168,76,.12);border-radius:8px;padding:1.2rem">
          <div style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:300;color:var(--text-primary);margin-bottom:.8rem">Active Services</div>
          ${bookings.filter(b=>['pending','confirmed','in_progress'].includes(b.status)).map(b=>{
            const status = String(b.status || 'pending');
            return `
          <div style="display:flex;justify-content:space-between;align-items:center;padding:.6rem;background:var(--bg-tertiary);border-radius:5px;margin-bottom:.4rem">
            <div>
              <div style="font-size:.78rem;color:var(--text-primary)">${escHtml(b.service_name)}</div>
              <div style="font-size:.65rem;color:var(--text-muted)">${escHtml(b.booking_date)} · ${escHtml(fmtTime(b.booking_time))}</div>
            </div>
            <span class="badge badge-${status}">${escHtml(status.replace('_',' '))}</span>
          </div>`;
          }).join('')}
        </div>` : ''}
      </div>
    </div>
  </div>`;
}

async function renderBrowse() {
  const d = await apiFetch('../../backend/services.php?action=get_all');
  const services = (d.services || []).filter(s => s.is_available);
  const icons = {oil:'🛢️',tire:'🔄',brake:'⚡',engine:'⚙️',battery:'🔋',ac:'❄️',air:'❄️',wash:'🚿',diagnos:'🖥️',transmis:'🔩',exhaust:'💨'};
  function getIcon(n){for(const[k,v]of Object.entries(icons))if(n.toLowerCase().includes(k))return v;return'🔧';}

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.2rem;flex-wrap:wrap;gap:.8rem">
      <div style="font-family:'Cormorant Garamond',serif;font-size:1.3rem;font-weight:300;color:var(--text-primary)">${services.length} services available</div>
      <input id="svcSearch" class="inp" style="width:200px;padding:.45rem .85rem;font-size:.78rem" placeholder="Search..." oninput="filterSvc(this.value)">
    </div>
    <div class="services-grid" id="svcGrid">
      ${services.map(s => `
      <div class="svc-card" id="sc-${s.service_id}" data-name="${escAttr(String(s.name || '').toLowerCase())}">
        <div class="svc-icon">${getIcon(s.name)}</div>
        <div class="svc-name">${escHtml(s.name)}</div>
        <div class="svc-desc">${escHtml(s.description || 'Professional service by our certified technicians.')}</div>
        <div style="display:flex;justify-content:space-between;align-items:flex-end;padding-top:.8rem;border-top:1px solid var(--border-subtle)">
          <div>
            <div class="svc-price">$${parseFloat(s.price).toFixed(2)}</div>
            <div class="svc-dur">~${s.duration_min} min</div>
          </div>
          <button class="btn btn-gold" onclick="startBook(${jsValue(s.service_id)}, ${jsValue(s.name)}, ${jsValue(s.price)}, ${jsValue(s.duration_min)})">
            Book Now
          </button>
        </div>
      </div>`).join('')}
    </div>
  </div>`;
}
window.filterSvc = q => {
  document.querySelectorAll('[id^="sc-"]').forEach(c => {
    c.style.display = c.dataset.name.includes(q.toLowerCase()) ? '' : 'none';
  });
};

let bookState = {sid:null,sname:null,price:0,date:'',time:'',notes:'',vehicle_id:null,vehicleLabel:''};

async function renderBook(preId, preName, prePrice, preDur) {
  const d = await apiFetch('../../backend/services.php?action=get_all');
  const services = (d.services || []).filter(s => s.is_available);
  const icons = {oil:'🛢️',tire:'🔄',brake:'⚡',engine:'⚙️',battery:'🔋',ac:'❄️',air:'❄️',wash:'🚿',diagnos:'🖥️',transmis:'🔩',filter:'❄️',rotation:'🔄'};
  function getIcon(n){for(const[k,v]of Object.entries(icons))if(n.toLowerCase().includes(k))return v;return'🔧';}
  const today = new Date().toISOString().split('T')[0];

  document.getElementById('content').innerHTML = `
  <div class="section-inner" style="max-width:860px">

    <div style="display:flex;align-items:center;gap:0;margin-bottom:1.5rem;background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;padding:1rem 1.4rem">
      ${[['1','Choose Service'],['2','Date & Time'],['3','Confirm']].map(([n,lbl],i) => `
        <div style="display:flex;align-items:center;flex:1;gap:.5rem" id="wstep-${n}">
          <div id="wdot-${n}" style="width:26px;height:26px;border-radius:50%;border:2px solid var(--border-medium);display:flex;align-items:center;justify-content:center;font-size:.65rem;color:var(--text-muted);flex-shrink:0;transition:all .3s">${n}</div>
          <div style="font-size:.72rem;color:var(--text-muted);white-space:nowrap" id="wlbl-${n}">${lbl}</div>
          ${i < 2 ? `<div style="flex:1;height:1px;background:var(--border-light);margin:0 .5rem" id="wline-${n}"></div>` : ''}
        </div>`).join('')}
    </div>

    <div id="bErr" style="display:none;background:rgba(231,76,60,.1);border:1px solid rgba(231,76,60,.3);color:#f08080;padding:.7rem 1rem;border-radius:5px;font-size:.8rem;margin-bottom:1rem"></div>

    <div id="ws1">
      <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;overflow:hidden;margin-bottom:1rem">
        <div style="padding:.85rem 1.3rem;background:var(--bg-tertiary);border-bottom:1px solid var(--border-subtle)">
          <div style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:300;color:var(--text-primary)">Select a service</div>
          <div style="font-size:.68rem;color:var(--text-muted);margin-top:.15rem">Tap a service card to continue</div>
        </div>
        <div style="padding:1.2rem;display:grid;grid-template-columns:repeat(2,1fr);gap:.7rem" id="svcPicker">
          ${services.map(s => `
          <div id="bp-${s.service_id}"
               data-sid="${s.service_id}"
               data-sname="${escAttr(s.name)}"
               data-price="${escAttr(s.price)}"
               data-dur="${escAttr(s.duration_min)}"
               onclick="bPickSvc(this.dataset.sid, this.dataset.sname, this.dataset.price, this.dataset.dur)"
               style="background:var(--bg-tertiary);border:2px solid var(--border-subtle);border-radius:8px;padding:1rem 1.1rem;cursor:pointer;transition:all .2s;display:flex;align-items:center;gap:.8rem">
            <div style="width:38px;height:38px;border-radius:8px;background:rgba(201,168,76,.08);border:1px solid rgba(201,168,76,.1);display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0">${getIcon(s.name)}</div>
            <div>
              <div style="font-size:.83rem;color:var(--text-primary);font-weight:400;margin-bottom:.2rem">${escHtml(s.name)}</div>
              <div style="font-size:.65rem;color:var(--accent)">$${parseFloat(s.price).toFixed(2)}</div>
              <div style="font-size:.62rem;color:var(--text-muted)">~${s.duration_min} min</div>
            </div>
          </div>`).join('')}
        </div>
      </div>
    </div>

    <div id="ws2" style="display:none">
      <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;overflow:hidden;margin-bottom:1rem">
        <div style="padding:.85rem 1.3rem;background:var(--bg-tertiary);border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between">
          <div>
            <div style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:300;color:var(--text-primary)" id="w2SvcName">Service</div>
            <div style="font-size:.68rem;color:var(--text-muted);margin-top:.1rem">Select a date and time slot</div>
          </div>
          <button onclick="wGoStep(1)" style="font-size:.65rem;color:var(--accent);background:none;border:none;cursor:pointer;text-decoration:underline">← Change service</button>
        </div>
        <div style="padding:1.2rem">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.2rem">
            <div>
              <label class="lbl">Date</label>
              <input class="inp" type="date" id="bDate" min="${today}" value="${today}" onchange="loadBookSlots()">
            </div>
            <div>
              <label class="lbl">Selected Time</label>
              <div id="selTimeDisp" style="font-size:.85rem;color:var(--text-muted);padding:.7rem 0;font-weight:400">— choose a slot below</div>
            </div>
          </div>
          <label class="lbl">Available Time Slots</label>
          <div id="bSlots" style="margin-top:.5rem">
            <div style="font-size:.75rem;color:var(--text-muted);padding:.6rem 0">Loading slots...</div>
          </div>
          <div style="margin-top:1.2rem" id="vehiclePickerWrap">
            <label class="lbl">Vehicle <span style="font-size:.6rem;color:var(--text-muted);font-weight:400;text-transform:none;letter-spacing:0">(optional — select the car being serviced)</span></label>
            <div id="vehiclePickerSlots" style="margin-top:.5rem">
              <div style="font-size:.73rem;color:var(--text-muted)">Loading your vehicles…</div>
            </div>
          </div>
          <div style="margin-top:1.1rem">
            <label class="lbl">Notes (optional)</label>
            <textarea class="txtarea" id="bNotes" placeholder="Any details about your vehicle, make/model, or specific concerns..."></textarea>
          </div>
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end">
        <button class="btn btn-gold" style="padding:.75rem 2rem;font-size:.76rem;letter-spacing:.16em" onclick="wGoStep(3)">Review Booking →</button>
      </div>
    </div>

    <div id="ws3" style="display:none">
      <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;overflow:hidden;margin-bottom:1rem">
        <div style="padding:.85rem 1.3rem;background:var(--bg-tertiary);border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between">
          <div style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:300;color:var(--text-primary)">Review your booking</div>
          <button onclick="wGoStep(2)" style="font-size:.65rem;color:var(--accent);background:none;border:none;cursor:pointer;text-decoration:underline">← Edit</button>
        </div>
        <div style="padding:1.4rem" id="bSummaryBody">
          <div style="font-size:.75rem;color:var(--text-muted)">Filling summary...</div>
        </div>
      </div>
      <button class="btn btn-gold" style="width:100%;padding:.95rem;font-size:.78rem;letter-spacing:.18em" id="btnBook" onclick="submitBook()">
        Confirm & Proceed to Payment →
      </button>
    </div>

  </div>`;

  wGoStep(1);
  if (preId) bPickSvc(preId, preName, prePrice, preDur);
  else loadBookSlots();
}

window.startBook = async (id, name, price, dur) => {
  nav('book', null);
  let attempts = 0;
  while (!document.getElementById('bp-' + id) && attempts < 40) {
    await new Promise(r => setTimeout(r, 75));
    attempts++;
  }
  bPickSvc(id, name, price, dur);
};

function wGoStep(n) {
  [1,2,3].forEach(i => {
    const el = document.getElementById('ws'+i);
    if (el) el.style.display = i === n ? 'block' : 'none';
    const dot = document.getElementById('wdot-'+i);
    const lbl = document.getElementById('wlbl-'+i);
    if (!dot) return;
    if (i < n) {
      dot.style.background = 'var(--accent)'; dot.style.borderColor = 'var(--accent)';
      dot.style.color = 'var(--bg-primary)'; dot.textContent = '✓';
      if (lbl) lbl.style.color = 'var(--text-muted)';
    } else if (i === n) {
      dot.style.background = 'transparent'; dot.style.borderColor = 'var(--accent)';
      dot.style.color = 'var(--accent)'; dot.textContent = String(i);
      if (lbl) lbl.style.color = 'var(--accent)';
    } else {
      dot.style.background = 'transparent'; dot.style.borderColor = 'var(--border-medium)';
      dot.style.color = 'var(--text-muted)'; dot.textContent = String(i);
      if (lbl) lbl.style.color = 'var(--text-muted)';
    }
    const line = document.getElementById('wline-'+i);
    if (line) line.style.background = i < n ? 'rgba(201,168,76,.35)' : 'var(--border-light)';
  });
  if (n === 2 && document.getElementById('w2SvcName')) {
    document.getElementById('w2SvcName').textContent = bookState.sname || 'Service';
    loadVehiclePicker();
  }
  if (n === 3) updateBookSummary();
  window.scrollTo({top:0, behavior:'smooth'});
}

function bPickSvc(id, name, price, dur) {
  const sid   = parseInt(id, 10);
  const sprice = parseFloat(price);
  document.querySelectorAll('[id^="bp-"]').forEach(el => {
    el.style.borderColor = 'var(--border-subtle)';
    el.classList.remove('sel-svc');
  });
  const el = document.getElementById('bp-' + sid);
  if (el) { el.style.borderColor = 'var(--accent)'; el.classList.add('sel-svc'); }
  bookState.sid          = sid;
  bookState.sname        = name;
  bookState.price        = sprice;
  bookState.vehicle_id   = null;
  bookState.vehicleLabel = '';
  wGoStep(2);
  loadBookSlots();
}

async function loadBookSlots() {
  const dateEl = document.getElementById('bDate');
  const container = document.getElementById('bSlots');
  if (!container || !dateEl) return;
  const date = dateEl.value;

  if (!bookState.sid || !date) {
    container.innerHTML = '<div style="font-size:.75rem;color:var(--text-muted);padding:.6rem 0">Select a service first.</div>';
    return;
  }
  bookState.date = date;
  bookState.time = '';
  document.getElementById('selTimeDisp').textContent = '— choose a slot below';

  container.innerHTML = '<div style="font-size:.75rem;color:var(--text-muted);padding:.6rem 0"><span class="spinner" style="border-top-color:var(--text-muted)"></span> Loading slots...</div>';

  const d = await apiFetch(`../../backend/booking.php?action=get_slots&service_id=${bookState.sid}&date=${date}`);
  const slots = d.slots || [];

  if (!slots.length) {
    container.innerHTML = `<div style="background:rgba(255,255,255,.03);border:1px solid var(--border-subtle);border-radius:6px;padding:1rem;font-size:.78rem;color:var(--text-muted);text-align:center">No slots available for this date. Please try another day.</div>`;
    return;
  }

  const avail = slots.filter(s => s.available).length;
  container.innerHTML = `
    <div style="font-size:.65rem;color:var(--text-muted);margin-bottom:.5rem">${avail} of ${slots.length} slots available</div>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.45rem">
      ${slots.map(s => `
      <button onclick="${s.available ? `pickSlot(${jsValue(s.time)},this)` : ''}"
        ${!s.available ? 'disabled' : ''}
        id="slot-${s.time.replace(/:/g,'-')}"
        style="background:${s.available ? 'var(--bg-tertiary)' : 'rgba(255,255,255,.02)'};
               border:1px solid ${s.available ? 'var(--border-light)' : 'rgba(255,255,255,.03)'};
               color:${s.available ? 'var(--text-muted)' : 'rgba(255,255,255,.15)'};
               font-family:'DM Sans',sans-serif;font-size:.72rem;padding:.55rem .3rem;
               border-radius:5px;cursor:${s.available ? 'pointer' : 'not-allowed'};text-align:center;
               transition:all .2s;${!s.available ? 'text-decoration:line-through;' : ''}">
        ${fmtTime(s.time)}${!s.available ? '<br><span style="font-size:.55rem;opacity:.5">Booked</span>' : ''}
      </button>`).join('')}
    </div>`;
}

window.pickSlot = (t, el) => {
  document.querySelectorAll('[id^="slot-"]').forEach(s => {
    s.style.background = 'var(--bg-tertiary)';
    s.style.borderColor = 'var(--border-light)';
    s.style.color = 'var(--text-muted)';
  });
  el.style.background = 'rgba(201,168,76,.1)';
  el.style.borderColor = 'var(--accent)';
  el.style.color = 'var(--accent)';
  bookState.time = t;
  document.getElementById('selTimeDisp').textContent = fmtTime(t);
};

function updateBookSummary() {
  const body = document.getElementById('bSummaryBody');
  if (!body) return;
  const notes = document.getElementById('bNotes')?.value?.trim() || '';
  body.innerHTML = `
  <div style="background:var(--bg-tertiary);border-radius:7px;padding:1.1rem 1.3rem;margin-bottom:1rem">
    ${[
      ['Customer', USER_NAME, '👤'],
      ['Service',  bookState.sname || '—', '🔧'],
      ['Date',     bookState.date  || '—', '📅'],
      ['Time',     bookState.time  ? fmtTime(bookState.time) : '— (not selected)', '⏰'],
      ...(bookState.vehicleLabel ? [['Vehicle', bookState.vehicleLabel, '🚗']] : []),
      ...(notes ? [['Notes', notes, '📝']] : [])
    ].map(([k,v,ic]) => `
    <div style="display:flex;justify-content:space-between;align-items:flex-start;padding:.6rem 0;border-bottom:1px solid var(--border-subtle)">
      <div style="display:flex;align-items:center;gap:.45rem;font-size:.72rem;color:var(--text-muted)">
        <span>${ic}</span>${escHtml(k)}
      </div>
      <span style="font-size:.8rem;color:${k==='Time' && !bookState.time ? 'var(--danger)' : 'var(--text-primary)'};text-align:right;max-width:220px">${escHtml(v)}</span>
    </div>`).join('')}
    <div style="display:flex;justify-content:space-between;align-items:center;padding-top:.9rem;margin-top:.3rem">
      <span style="font-size:.62rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Total Due</span>
      <span style="font-family:'Cormorant Garamond',serif;font-size:1.7rem;font-weight:300;color:var(--accent)">$${parseFloat(bookState.price||0).toFixed(2)}</span>
    </div>
  </div>
  ${!bookState.time ? `<div style="background:rgba(231,76,60,.08);border:1px solid rgba(231,76,60,.2);border-radius:5px;padding:.65rem .9rem;font-size:.75rem;color:#f08080;margin-bottom:.8rem">⚠ Please go back and select a time slot before confirming.</div>` : ''}
  <div style="background:rgba(201,168,76,.05);border:1px solid rgba(201,168,76,.1);border-radius:5px;padding:.7rem .9rem;font-size:.73rem;color:var(--text-muted)">
    ✓ After confirming you'll be redirected to the secure payment page.
  </div>`;
}

async function submitBook() {
  if (!bookState.sid)  { showErr('Please select a service.'); wGoStep(1); return; }
  if (!bookState.date) { showErr('Please select a date.'); wGoStep(2); return; }
  if (!bookState.time) { showErr('Please select a time slot.'); wGoStep(2); return; }

  const btn = document.getElementById('btnBook');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Creating booking...';
  const notesEl = document.getElementById('bNotes');
  bookState.notes = notesEl ? notesEl.value : '';

  const fd = new FormData();
  fd.append('action',       'create');
  fd.append('service_id',   bookState.sid);
  fd.append('booking_date', bookState.date);
  fd.append('booking_time', bookState.time);
  fd.append('notes',        bookState.notes);
  if (bookState.vehicle_id) fd.append('vehicle_id', bookState.vehicle_id);

  let rawText = '';
  try {
    const res = await fetch('../../backend/booking.php', {method:'POST', body:fd});
    rawText = await res.text();
    console.log('[booking raw]', rawText);

    const j = rawText.indexOf('{');
    if (j === -1) {
      showErr('Unexpected server response — check browser console (F12).');
      btn.disabled = false; btn.innerHTML = 'Confirm & Proceed to Payment';
      return;
    }
    const d = JSON.parse(rawText.slice(j));
    if (d.success) {
      btn.innerHTML = '\u2713 Booking created! Redirecting...';
      btn.style.background = 'var(--success)';
      setTimeout(function() { window.location.href = 'payment.php?booking_id=' + d.booking_id; }, 1100);
    } else {
      showErr(d.message || 'Booking failed — check browser console.');
      btn.disabled = false; btn.innerHTML = 'Confirm & Proceed to Payment';
    }
  } catch (err) {
    console.error('[booking err]', err, rawText);
    showErr('Network error — is XAMPP running? Check browser console.');
    btn.disabled = false; btn.innerHTML = 'Confirm & Proceed to Payment';
  }
}

function showErr(msg) {
  const el = document.getElementById('bErr');
  if (!el) return;
  el.textContent = msg; el.style.display = 'block';
  el.scrollIntoView({behavior:'smooth', block:'nearest'});
  setTimeout(() => el.style.display = 'none', 5000);
}

async function renderBookings() {
  const d = await apiFetch('../../backend/booking.php?action=get_my');
  const all = d.bookings || [];
  let filter = 'all';

  function rows(status) {
    const list = status === 'all' ? all : all.filter(b => b.status === status);
    if (!list.length) return `<tr><td colspan="6"><div class="empty-state"><div class="empty-icon">📋</div>No bookings.</div></td></tr>`;
    return list.map(b => {
    const bookingStatus = String(b.status || 'pending');
    const paymentStatus = String(b.payment_status || 'pending');
    return `
    <tr>
      <td style="color:var(--text-muted);font-size:.68rem">#${b.booking_id}</td>
      <td>
        <div style="color:var(--text-primary)">${escHtml(b.service_name)}</div>
        ${b.v_make ? `<div style="font-size:.63rem;color:var(--text-muted);margin-top:.1rem">🚗 ${escHtml(`${b.v_year} ${b.v_make} ${b.v_model}`.trim())}${b.v_nickname ? ` &quot;${escHtml(b.v_nickname)}&quot;` : ''}</div>` : ''}
      </td>
      <td style="color:var(--text-muted);font-size:.72rem">${escHtml(b.booking_date)} · ${escHtml(fmtTime(b.booking_time))}</td>
      <td><span class="badge badge-${bookingStatus}">${escHtml(bookingStatus.replace('_',' '))}</span></td>
      <td><span class="badge badge-${paymentStatus}">${escHtml(paymentStatus)}</span></td>
      <td><div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;min-height:36px">
        ${['pending','confirmed','in_progress'].includes(bookingStatus)
          ? `<button class="btn btn-blue btn-sm" onclick="nav('track',null)">Track</button>` : ''}
        ${paymentStatus === 'pending' && bookingStatus !== 'cancelled'
          ? `<a class="btn btn-gold btn-sm" href="payment.php?booking_id=${b.booking_id}">Pay</a>` : ''}
        ${['pending','confirmed'].includes(bookingStatus)
          ? `<button class="btn btn-outline btn-sm" style="border-color:var(--info);color:var(--info)" onclick="rescheduleBooking(${jsValue(b.booking_id)}, ${jsValue(b.booking_date)}, ${jsValue(b.booking_time)})">Reschedule</button>` : ''}
        ${['pending','confirmed'].includes(bookingStatus)
          ? `<button class="btn btn-danger btn-sm" onclick="cancelBooking(${b.booking_id})">Cancel</button>` : ''}
        ${bookingStatus === 'completed' && !parseInt(b.has_review||0)
          ? `<button class="btn btn-outline btn-sm" style="border-color:rgba(201,168,76,.35);color:var(--accent);white-space:nowrap" onclick="writeReview(${jsValue(b.booking_id)}, ${jsValue(b.service_name)})">⭐ Leave Review</button>` : ''}
        ${bookingStatus === 'completed' && parseInt(b.has_review||0)
          ? `<span style="font-size:.7rem;color:var(--accent);">${'⭐'.repeat(parseInt(b.review_rating||5))} Reviewed</span>` : ''}
      </div></td>
    </tr>`;
    }).join('');
  }

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div id="bMsgEl"></div>
    <div style="display:flex;gap:0.5rem;align-items:center;min-height:50px;margin-bottom:1.1rem" id="bFilters">
      ${['all','pending','confirmed','in_progress','completed','cancelled'].map(s =>
        `<button class="btn ${s==='all'?'btn-gold':'btn-outline'} btn-sm" id="bfBtn-${s}" onclick="window.bFilter('${s}')">${s.replace('_',' ')}</button>`
      ).join('')}
    </div>
    <div class="table-container">
      <table class="data-table"><thead><tr><th>#</th><th>Service</th><th>Date & Time</th><th>Status</th><th>Payment</th><th>Actions</th></tr></thead>
      <tbody id="bBody">${rows('all')}</tbody></table>
    </div>
  </div>`;

  window.bFilter = s => {
    document.querySelectorAll('[id^="bfBtn-"]').forEach(b => b.className='btn btn-outline btn-sm');
    document.getElementById('bfBtn-'+s).className='btn btn-gold btn-sm';
    document.getElementById('bBody').innerHTML = rows(s);
  };
}

function cancelBooking(id) {
  const reasons = ['Schedule conflict','Found another provider','Service no longer needed','Price concern','Other'];
  const radios = reasons.map((r,i) => `
    <label style="display:flex;align-items:center;gap:.65rem;padding:.55rem .7rem;border-radius:5px;cursor:pointer;border:1px solid var(--border-subtle);margin-bottom:.4rem;transition:background .15s" 
           onmouseover="this.style.background='rgba(255,255,255,.03)'" onmouseout="this.style.background='transparent'">
      <input type="radio" name="cReason" value="${r}" style="accent-color:var(--accent)">
      <span style="font-size:.82rem;color:rgba(255,255,255,.8)">${r}</span>
    </label>`).join('');

  const html = `
    <p style="font-size:.8rem;color:var(--text-muted);margin-bottom:1.2rem">Please let us know why you're cancelling so we can improve.</p>
    ${radios}
    <div style="margin-top:.8rem">
      <input id="cancelOtherText" placeholder="Add details (optional)…"
        style="width:100%;background:var(--bg-tertiary);border:1px solid var(--border-light);color:var(--text-primary);font-family:'DM Sans',sans-serif;font-size:.82rem;padding:.65rem .85rem;border-radius:5px;outline:none" />
    </div>`;

  openModal('Cancel Booking', html, [
    { label:'Confirm Cancellation', cls:'btn-danger', fn:`confirmCancel(${id})` },
    { label:'Keep Booking',         cls:'btn-outline', fn:'closeModal()' }
  ]);
}

window.confirmCancel = async function(id) {
  const checked = document.querySelector('input[name="cReason"]:checked');
  const other   = document.getElementById('cancelOtherText')?.value.trim();
  const reason  = checked ? (checked.value === 'Other' && other ? other : checked.value) : (other || '');
  const fd = new FormData();
  fd.append('action','cancel'); fd.append('booking_id',id);
  if (reason) fd.append('cancel_reason', reason);
  const d = await apiFetch('../../backend/booking.php',{method:'POST',body:fd});
  closeModal();
  toast(d.success ? 'Booking cancelled.' : (d.message||'Could not cancel.'), d.success?'success':'error');
  if (d.success) { cache={}; renderBookings(); }
};

function rescheduleBooking(id, currentDate, currentTime) {
  const today = new Date().toISOString().split('T')[0];
  const fmtTime = t => { const [h,m]=t.split(':'); const hh=parseInt(h); return `${hh%12||12}:${m} ${hh>=12?'PM':'AM'}`; };

  const html = `
    <p style="font-size:.78rem;color:var(--text-muted);margin-bottom:1.2rem">
      Current: <strong style="color:var(--text-primary)">${escHtml(currentDate)} at ${escHtml(fmtTime(currentTime))}</strong>
    </p>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.9rem;margin-bottom:.9rem">
      <div>
        <label style="font-size:.62rem;letter-spacing:.15em;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:.4rem">New Date</label>
        <input type="date" id="rsDate" min="${today}"
          style="width:100%;background:var(--bg-tertiary);border:1px solid var(--border-light);color:var(--text-primary);font-size:.83rem;padding:.65rem .85rem;border-radius:5px;outline:none;font-family:'DM Sans',sans-serif"
          onchange="loadRsSlots(${id})">
      </div>
      <div>
        <label style="font-size:.62rem;letter-spacing:.15em;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:.4rem">New Time</label>
        <div id="rsTimeDisplay" style="font-size:.82rem;color:var(--text-muted);padding:.65rem 0">— select date first</div>
        <input type="hidden" id="rsTime">
      </div>
    </div>
    <div id="rsSlotsWrap" style="margin-top:.5rem"></div>`;

  openModal('Reschedule Booking', html, [
    { label:'Confirm Reschedule', cls:'btn-gold',    fn:`confirmReschedule(${id})` },
    { label:'Cancel',             cls:'btn-outline', fn:'closeModal()' }
  ]);

  document.getElementById('rsDate').value = today;
  loadRsSlots(id);
}

window.loadRsSlots = async function(bookingId) {
  const date = document.getElementById('rsDate')?.value;
  if (!date) return;
  document.getElementById('rsTime').value = '';
  document.getElementById('rsTimeDisplay').textContent = '— pick a slot';
  const wrap = document.getElementById('rsSlotsWrap');
  if (!wrap) return;
  wrap.innerHTML = '<div style="font-size:.73rem;color:var(--text-muted)">Loading slots…</div>';

  const allBk = (await apiFetch('../../backend/booking.php?action=get_my')).bookings || [];
  const bk = allBk.find(b => String(b.booking_id) === String(bookingId));
  if (!bk || !bk.service_id) {
    wrap.innerHTML = '<div style="font-size:.73rem;color:var(--text-muted)">Could not load slots — try refreshing.</div>';
    return;
  }

  const data  = await apiFetch(`../../backend/booking.php?action=get_slots&service_id=${bk.service_id}&date=${date}`);
  const slots = data.slots || [];

  if (!slots.length) { wrap.innerHTML='<div style="font-size:.73rem;color:var(--text-muted)">No slots for this date.</div>'; return; }

  const fmtT = t => { const [h,m]=t.split(':'); const hh=parseInt(h); return `${hh%12||12}:${m} ${hh>=12?'PM':'AM'}`; };

  wrap.innerHTML = '<div style="display:flex;flex-wrap:wrap;gap:.4rem">' +
    slots.map(s => `<button class="slot-btn ${s.available?'':'taken'}" id="rsSlot-${s.time.replace(':','-')}"
      onclick="${s.available ? `pickRsSlot(${jsValue(s.time)})` : ''}" ${s.available?'':'disabled'}
      style="font-size:.7rem;padding:.4rem .7rem;border-radius:4px;border:1px solid rgba(255,255,255,.12);background:transparent;color:var(--text-muted);cursor:${s.available?'pointer':'not-allowed'};opacity:${s.available?1:.4}">
      ${fmtT(s.time)}</button>`).join('') + '</div>';
};

window.pickRsSlot = function(time) {
  document.querySelectorAll('[id^="rsSlot-"]').forEach(b => {
    b.style.borderColor='rgba(255,255,255,.12)'; b.style.background='transparent'; b.style.color='var(--text-muted)';
  });
  const btn = document.getElementById('rsSlot-' + time.replace(':','-'));
  if (btn) { btn.style.borderColor='var(--accent)'; btn.style.background='rgba(201,168,76,.08)'; btn.style.color='var(--accent)'; }
  document.getElementById('rsTime').value = time;
  const [h,m] = time.split(':'); const hh=parseInt(h);
  document.getElementById('rsTimeDisplay').textContent = `${hh%12||12}:${m} ${hh>=12?'PM':'AM'}`;
};

window.confirmReschedule = async function(id) {
  const date = document.getElementById('rsDate')?.value;
  const time = document.getElementById('rsTime')?.value;
  if (!date) { toast('Please select a date.','error'); return; }
  if (!time) { toast('Please select a time slot.','error'); return; }
  const fd = new FormData();
  fd.append('action','reschedule'); fd.append('booking_id',id);
  fd.append('new_date',date); fd.append('new_time',time);
  const d = await apiFetch('../../backend/booking.php',{method:'POST',body:fd});
  closeModal();
  toast(d.success ? 'Booking rescheduled!' : (d.message||'Could not reschedule.'), d.success?'success':'error');
  if (d.success) { cache={}; renderBookings(); }
};

function writeReview(bookingId, serviceName) {
  if (!serviceName) {
    const cached = (cache['get_my'] && cache['get_my'].bookings) ? cache['get_my'].bookings : [];
    const bk = cached.find(b => b.booking_id == bookingId);
    serviceName = bk ? bk.service_name : 'this service';
  }
  if (serviceName && serviceName.dataset) serviceName = serviceName.dataset.svc;
  const html = `
    <p style="font-size:.78rem;color:var(--text-muted);margin-bottom:1.2rem">
      Rating your experience with: <strong style="color:var(--text-primary)">${escHtml(serviceName)}</strong>
    </p>
    <div style="margin-bottom:1.1rem">
      <label style="font-size:.62rem;letter-spacing:.15em;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:.6rem">Your Rating</label>
      <div style="display:flex;gap:.5rem;flex-direction:row-reverse;justify-content:flex-end" id="starRow">
        ${[5,4,3,2,1].map(n=>`
        <span data-val="${n}" onclick="pickRevStar(${n})" style="font-size:2rem;cursor:pointer;color:rgba(255,255,255,.15);transition:color .15s" class="revStar">★</span>`).join('')}
      </div>
    </div>
    <textarea id="revComment" placeholder="Share your experience… (optional)"
      style="width:100%;background:var(--bg-tertiary);border:1px solid var(--border-light);color:var(--text-primary);font-family:'DM Sans',sans-serif;font-size:.83rem;padding:.7rem .9rem;border-radius:5px;resize:vertical;min-height:80px;outline:none"></textarea>
    <input type="hidden" id="revRating" value="0">`;

  openModal('Write a Review', html, [
    { label:'Submit Review', cls:'btn-gold',    fn:`submitReview(${bookingId})` },
    { label:'Cancel',        cls:'btn-outline', fn:'closeModal()' }
  ]);
}

window.pickRevStar = function(n) {
  document.getElementById('revRating').value = n;
  document.querySelectorAll('.revStar').forEach(s => {
    s.style.color = parseInt(s.dataset.val) <= n ? 'var(--accent)' : 'rgba(255,255,255,.15)';
  });
};

window.submitReview = async function(bookingId) {
  const rating  = parseInt(document.getElementById('revRating')?.value || 0);
  const comment = (document.getElementById('revComment')?.value || '').trim();
  if (!rating) { toast('Please select a star rating.', 'error'); return; }

  const fd = new FormData();
  fd.append('action', 'submit');
  fd.append('booking_id', bookingId);
  fd.append('rating', rating);
  if (comment) fd.append('comment', comment);

  closeModal();

  const d = await apiFetch('../../backend/reviews.php', {method:'POST', body:fd});
  if (d.success) {
    toast('⭐ Review submitted — thank you! It will appear after admin approval.', 'success');
    cache = {}; renderBookings();
  } else {
    toast(d.message || 'Could not submit review.', 'error');
  }
};

async function renderTrack() {
  const d = await apiFetch('../../backend/booking.php?action=get_my');
  const active = (d.bookings || []).filter(b => ['pending','confirmed','in_progress'].includes(b.status));
  const stages = ['Booking Received','Confirmed','In Progress','Completed'];
  const stageMap = {pending:0,confirmed:1,in_progress:2,completed:3};

  if (!active.length) {
    document.getElementById('content').innerHTML = `
    <div class="section-inner">
      <div class="empty-state"><div class="empty-icon">📍</div>
        <div>No active bookings to track.</div>
        <button class="btn btn-gold" style="margin-top:1rem" onclick="nav('book',null)">Book a Service</button>
      </div>
    </div>`;
    return;
  }

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    ${active.map(b => {
      const stage = stageMap[b.status] || 0;
      const status = String(b.status || 'pending');
      return `
    <div class="table-container" >
      <div class="table-header" style="flex-direction:column;align-items:flex-start;gap:.4rem">
        <div style="display:flex;justify-content:space-between;width:100%;align-items:center">
          <div style="display:flex;align-items:center;gap:.6rem">
            <div class="table-title">${escHtml(b.service_name)}</div>
            <span id="trackRefreshDot" style="width:7px;height:7px;border-radius:50%;background:var(--success);animation:pulse 2s infinite" title="Auto-refreshing every 30s"></span>
          </div>
          <div style="display:flex;align-items:center;gap:.6rem">
            <span class="badge badge-${status}">${escHtml(status.replace('_',' '))}</span>
            <button class="btn btn-outline btn-sm" onclick="renderTrack()" style="padding:.25rem .65rem;font-size:.62rem">🔄 Refresh</button>
          </div>
        </div>
        <div style="font-size:.7rem;color:var(--text-muted)">Booking #${b.booking_id} · ${escHtml(b.booking_date)} · ${escHtml(fmtTime(b.booking_time))}</div>
      </div>
      <div style="padding:1.3rem">
        <div class="progress-stages">
          ${stages.map((lbl,i) => `
          <div class="progress-stage">
            <div class="stage-circle ${i < stage ? 'done' : i === stage ? 'active' : ''}">
              ${i < stage ? '✓' : i+1}
            </div>
            <div class="stage-label ${i < stage ? 'done' : i === stage ? 'active' : ''}">${lbl}</div>
            ${i < 3 ? `<div style="position:absolute;top:13px;left:50%;width:100%;height:2px;background:${i<stage?'var(--accent)':'rgba(255,255,255,.08)'};z-index:0"></div>` : ''}
          </div>`).join('')}
        </div>
        <div id="log-${b.booking_id}">
          <div style="font-size:.75rem;color:var(--text-muted);padding:.5rem 0">Loading updates...</div>
        </div>
      </div>
    </div>`; }).join('')}
  </div>`;

  for (const b of active) {
    const ld = await apiFetch(`../../backend/progress.php?action=get_timeline&booking_id=${b.booking_id}`);
    const entries = ld.entries || ld.progress || [];
    const container = document.getElementById('log-' + b.booking_id);
    if (!container) continue;
    if (!entries.length) {
      container.innerHTML = '<div style="font-size:.75rem;color:var(--text-muted)">No status updates yet.</div>';
      continue;
    }
    container.innerHTML = `
    <div style="font-size:.61rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;margin-bottom:.65rem;margin-top:.3rem">Status Updates</div>
    <div class="progress-log">
      ${entries.map(e => `
      <div class="log-entry">
        <div class="log-dot"></div>
        <div>
          <div class="log-label">${escHtml(e.status_label)}</div>
          ${e.description ? `<div class="log-desc">${escHtml(e.description)}</div>` : ''}
          <div class="log-time">${escHtml(e.updated_by_name || 'Autonova Team')} · ${escHtml(new Date(e.created_at).toLocaleString())}</div>
        </div>
      </div>`).join('')}
    </div>`;
  }
}

let _trackRefreshTimer = null;
let _trackRendering    = false;

function startTrackRefresh() {
  stopTrackRefresh();
  _trackRefreshTimer = setInterval(async () => {
    if (!document.getElementById('trackRefreshDot')) return;
    if (_trackRendering) return;
    _trackRendering = true;
    try { await renderTrack(); } finally { _trackRendering = false; }
  }, 30000);
}
function stopTrackRefresh() {
  if (_trackRefreshTimer) { clearInterval(_trackRefreshTimer); _trackRefreshTimer = null; }
  _trackRendering = false;
}

async function renderPayments() {
  const d = await apiFetch('../../backend/payment.php?action=get_my');
  const payments = d.payments || [];
  const total = payments.filter(p=>p.payment_status==='successful').reduce((s,p)=>s+parseFloat(p.amount),0);

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.2rem">
      <div class="stat-card green"><div class="stat-label">Total Paid</div>
        <div class="stat-value">$${total.toFixed(0)}</div></div>
      <div class="stat-card blue"><div class="stat-label">Transactions</div>
        <div class="stat-value">${payments.filter(p=>p.payment_status==='successful').length}</div></div>
      <div class="stat-card red"><div class="stat-label">Pending</div>
        <div class="stat-value">${payments.filter(p=>p.payment_status==='pending').length}</div></div>
    </div>
    <div class="table-container">
      <table class="data-table"><thead><tr><th>#</th><th>Service</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th><th></th></tr></thead>
      <tbody>
        ${payments.length ? payments.map(p => {
          const paymentStatus = String(p.payment_status || 'pending');
          return `
        <tr>
          <td style="color:var(--text-muted);font-size:.68rem">${p.payment_id}</td>
          <td>${escHtml(p.service_name || '—')}</td>
          <td style="color:var(--accent)">$${parseFloat(p.amount).toFixed(2)}</td>
          <td style="font-size:.72rem;text-transform:capitalize">${escHtml((p.method||'—').replace('_',' '))}</td>
          <td><span class="badge badge-${paymentStatus}">${escHtml(paymentStatus)}</span></td>
          <td style="color:var(--text-muted);font-size:.7rem">${escHtml(p.paid_at||p.created_at||'—')}</td>
          <td><div style="display:flex;gap:0.5rem;align-items:center;min-height:36px">
            ${paymentStatus==='pending'
              ? `<a class="btn btn-gold btn-sm" href="payment.php?booking_id=${p.booking_id}">Pay Now</a>`
              : paymentStatus==='successful'
                ? `<a class="btn btn-outline btn-sm" style="font-size:.62rem" href="invoice.php?booking_id=${p.booking_id}">🧾 Invoice</a>
                   <button class="btn btn-outline btn-sm" style="border-color:rgba(187,143,206,.3);color:#bb8fce;font-size:.62rem" onclick="requestRefund(${jsValue(p.payment_id)}, ${jsValue(p.service_name || 'this payment')})">Refund</button>`
                : '—'}</div></td>
        </tr>`;
        }).join('') : `<tr><td colspan="7"><div class="empty-state"><div class="empty-icon">💳</div>No payments yet.</div></td></tr>`}
      </tbody></table>
    </div>
  </div>`;
}

async function requestRefund(paymentId, serviceName) {
  if (!confirm(`Request a refund for "${serviceName}"?\n\nRefunds are reviewed within 1-3 business days.`)) return;
  const fd = new FormData();
  fd.append('action', 'refund');
  fd.append('payment_id', paymentId);
  const d = await apiFetch('../../backend/payment.php', {method:'POST', body:fd});
  toast(d.success ? 'Refund requested. We will review within 1–3 business days.' : (d.message || 'Refund request failed.'), d.success ? 'success' : 'error');
  if (d.success) renderPayments();
}


function openChangePasswordModal() {
  const body = `
    <div style="display:flex;flex-direction:column;gap:1rem">
      <div id="cpAlert" style="display:none;padding:.7rem 1rem;border-radius:6px;font-size:.78rem"></div>
      <div style="display:flex;flex-direction:column;gap:.4rem">
        <label class="lbl">Current Password</label>
        <input id="cpCurrent" class="inp" type="password" placeholder="Enter your current password">
      </div>
      <div style="display:flex;flex-direction:column;gap:.4rem">
        <label class="lbl">New Password</label>
        <input id="cpNew" class="inp" type="password" placeholder="Min 8 characters">
      </div>
      <div style="display:flex;flex-direction:column;gap:.4rem">
        <label class="lbl">Confirm New Password</label>
        <input id="cpConfirm" class="inp" type="password" placeholder="Repeat new password">
      </div>
    </div>
  `;
  openModal('Change Password', body, [
    { label: 'Cancel', cls: 'btn-outline', fn: 'closeModal()' },
    { label: 'Update Password', cls: 'btn-gold', fn: 'doChangePassword()' }
  ]);
}

async function doChangePassword() {
  const cur = document.getElementById('cpCurrent').value;
  const n1  = document.getElementById('cpNew').value;
  const n2  = document.getElementById('cpConfirm').value;
  const alert = document.getElementById('cpAlert');

  if (!cur || !n1 || !n2) {
    showAlert('cpAlert', 'Please fill in all fields.');
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:var(--bg-tertiary);border:1px solid var(--danger);color:var(--danger)';
    return;
  }
  if (n1 !== n2) {
    showAlert('cpAlert', 'New passwords do not match.');
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:var(--bg-tertiary);border:1px solid var(--danger);color:var(--danger)';
    return;
  }

  const fd = new FormData();
  fd.append('action', 'change_password');
  fd.append('current_password', cur);
  fd.append('new_password', n1);
  fd.append('confirm_password', n2);

  const d = await apiFetch('../../backend/auth.php', { method: 'POST', body: fd });
  if (d.success) {
    toast('Password changed successfully!', 'success');
    closeModal();
  } else {
    showAlert('cpAlert', d.message || 'Failed to change password.');
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:var(--bg-tertiary);border:1px solid var(--danger);color:var(--danger)';
  }
}

async function renderSettings() {
  document.getElementById('content').innerHTML = `
  <div class="section-inner" style="max-width:680px">
    <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:10px;overflow:hidden">
      
      <div style="padding:1.4rem 1.8rem;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;background:var(--bg-elevated)">
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.1rem;font-weight:300;color:var(--text-primary)">
          Account Settings
        </div>
        <div style="font-size:.62rem;color:var(--accent);letter-spacing:.2em;text-transform:uppercase">Customer</div>
      </div>

      <div class="profile-head" style="background:var(--bg-primary);padding:2rem 1.8rem;text-align:center;border-bottom:1px solid var(--border-subtle);position:relative;">

        <div style="position:relative;width:80px;margin:0 auto .9rem" id="avatarZoneWrap">
          <div id="avatarZone"
               onclick="document.getElementById('avatarFileInput').click()"
               style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent));display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:2.1rem;color:var(--bg-primary);cursor:pointer;overflow:hidden;position:relative;border:2px solid transparent;transition:border-color .2s"
               onmouseover="document.getElementById('avatarOverlay').style.opacity='1'"
               onmouseout="document.getElementById('avatarOverlay').style.opacity='0'">
            <?php if ($avatar): ?>
              <img id="avatarImg" src="<?= $avatar ?>" alt="profile" style="width:100%;height:100%;object-fit:cover">
            <?php else: ?>
              <span id="avatarInitialText"><?= $initials ?></span>
            <?php endif; ?>
            <div id="avatarOverlay" style="position:absolute;inset:0;background:rgba(0,0,0,.55);border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;opacity:0;transition:opacity .2s;pointer-events:none">
              <div style="font-size:1.1rem">📷</div>
              <div style="font-size:.52rem;color:var(--text-primary);letter-spacing:.1em;margin-top:.15rem">CHANGE</div>
            </div>
          </div>
          <?php if ($avatar): ?>
          <button id="removeAvatarBtn" onclick="removeAvatar(event)"
                  title="Remove photo"
                  style="position:absolute;top:-2px;right:-2px;width:22px;height:22px;border-radius:50%;background:#2a1a1a;border:1px solid rgba(231,76,60,.4);color:#e74c3c;font-size:.65rem;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1">✕</button>
          <?php endif; ?>
        </div>

        <input type="file" id="avatarFileInput" accept="image/jpeg,image/png,image/webp,image/gif"
               style="display:none" onchange="handleAvatarUpload(this)">
        <div id="avatarStatus" style="font-size:.65rem;color:var(--text-muted);margin-bottom:.5rem;min-height:.9rem"></div>

        <div style="font-family:'Cormorant Garamond',serif;font-size:1.4rem;font-weight:300;color:var(--text-primary)" id="profileDisplayName"><?= $name ?></div>
        <div style="font-size:.62rem;color:var(--accent);letter-spacing:.2em;text-transform:uppercase;margin-top:.2rem">Customer</div>
      </div>

      <div style="padding:1.8rem;display:flex;flex-direction:column;gap:1.5rem">
        <div id="profileAlert" style="display:none;padding:.7rem 1rem;border-radius:6px;font-size:.78rem"></div>

        <!-- Section: Personal Information -->
        <div>
          <div style="font-size:.68rem;color:var(--accent);letter-spacing:0.15em;text-transform:uppercase;margin-bottom:1rem;font-weight:500">Personal Information</div>
          <div style="display:flex;flex-direction:column;gap:1rem">
            <div style="display:flex;flex-direction:column;gap:.3rem">
              <label class="lbl">Full Name</label>
              <input id="profileName" class="inp" type="text" value="<?= $name ?>" placeholder="Your full name">
            </div>

            <div style="display:flex;flex-direction:column;gap:.3rem">
              <label class="lbl">Email Address</label>
              <input class="inp" type="email" value="<?= $email ?>" disabled style="opacity:.5;cursor:not-allowed">
              <div style="font-size:.62rem;color:var(--text-muted)">Email address cannot be changed.</div>
            </div>

            <div style="display:flex;flex-direction:column;gap:.3rem">
              <label class="lbl">Phone Number</label>
              <input id="profilePhone" class="inp" type="tel" value="<?= $phone ?>" placeholder="+961 xx xxx xxx">
            </div>
            
            <button onclick="saveProfile()"
                    style="margin-top:.4rem;background:linear-gradient(135deg,var(--accent),var(--accent));color:#0d1117;font-family:'DM Sans',sans-serif;font-size:.7rem;font-weight:600;letter-spacing:.18em;text-transform:uppercase;padding:.85rem;border:none;border-radius:6px;cursor:pointer;transition:opacity .2s;width:max-content"
                    id="profileSaveBtn">
              Save Profile
            </button>
          </div>
        </div>

        <!-- Section: Security -->
        <div style="padding-top:1.5rem;border-top:1px solid var(--border-subtle)">
          <div style="font-size:.68rem;color:var(--accent);letter-spacing:0.15em;text-transform:uppercase;margin-bottom:1rem;font-weight:500">Security & Password</div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label class="lbl">Password</label>
            <div style="display:flex;align-items:center;justify-content:space-between;background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:6px;padding:.72rem .95rem">
              <span style="font-size:.87rem;color:var(--text-muted)">••••••••••••</span>
              <button onclick="openChangePasswordModal()" style="font-size:.7rem;color:var(--accent);background:none;border:none;cursor:pointer;text-decoration:none">Change Password →</button>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>`;
}

async function saveProfile() {
  const name  = document.getElementById('profileName').value.trim();
  const phone = document.getElementById('profilePhone').value.trim();
  const btn   = document.getElementById('profileSaveBtn');
  const alert = document.getElementById('profileAlert');

  if (!name) {
    alert.textContent = 'Full name cannot be empty.';
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:var(--bg-tertiary);border:1px solid var(--danger);color:var(--danger)';
    return;
  }

  btn.disabled = true;
  btn.textContent = 'Saving...';

  const fd = new FormData();
  fd.append('action', 'update_profile');
  fd.append('full_name', name);
  fd.append('phone', phone);

  const d = await apiFetch('../../backend/auth.php', {method:'POST', body:fd});

  if (d.success) {
    alert.textContent = '✓ Profile updated successfully.';
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:rgba(46,204,113,.1);border:1px solid rgba(46,204,113,.3);color:#2ecc71';
    document.getElementById('profileDisplayName').textContent = name;
    document.querySelector('.u-name').textContent = name;
    setTimeout(() => alert.style.display = 'none', 3000);
  } else {
    alert.textContent = d.message || 'Failed to update. Please try again.';
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:var(--bg-tertiary);border:1px solid var(--danger);color:var(--danger)';
  }

  btn.disabled = false;
  btn.textContent = 'Save Changes';
}



async function loadVehiclePicker() {
  const wrap = document.getElementById('vehiclePickerSlots');
  if (!wrap) return;

  const d = await apiFetch('../../backend/vehicles.php?action=get_my');
  const vehicles = d.vehicles || [];

  if (vehicles.length === 0) {
    wrap.innerHTML = `
      <div style="font-size:.73rem;color:var(--text-muted);padding:.5rem 0">
        No vehicles saved. <a href="?section=vehicles" style="color:var(--accent);text-decoration:none">Add one →</a>
        or describe your car in the Notes field below.
      </div>`;
    return;
  }

  const container = document.createElement('div');
  container.style.cssText = 'display:flex;flex-wrap:wrap;gap:.55rem;margin-bottom:.3rem';

  const noneBtn = document.createElement('button');
  noneBtn.id = 'vopt-none';
  noneBtn.textContent = 'No specific vehicle';
  noneBtn.style.cssText = "font-size:.72rem;padding:.45rem .9rem;border-radius:5px;border:1px solid rgba(255,255,255,.12);background:transparent;color:var(--text-muted);cursor:pointer;transition:all .2s;font-family:'DM Sans',sans-serif";
  noneBtn.addEventListener('click', () => pickVehicle(null, ''));
  container.appendChild(noneBtn);

  vehicles.forEach(v => {
    const label = `${v.year} ${v.make} ${v.model}${v.nickname ? ' "'+v.nickname+'"' : ''}`;
    const sub   = [v.plate, v.color].filter(Boolean).join(' · ');

    const btn = document.createElement('button');
    btn.id = `vopt-${v.vehicle_id}`;
    btn.style.cssText = "font-size:.72rem;padding:.45rem .9rem;border-radius:5px;border:1px solid rgba(255,255,255,.12);background:transparent;color:var(--text-muted);cursor:pointer;transition:all .2s;font-family:'DM Sans',sans-serif;text-align:left;max-width:220px";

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

    btn.addEventListener('click', () => pickVehicle(v.vehicle_id, label));
    container.appendChild(btn);
  });

  wrap.innerHTML = '';
  wrap.appendChild(container);

  const activeId = bookState.vehicle_id ? `vopt-${bookState.vehicle_id}` : 'vopt-none';
  highlightVopt(activeId);
}

function pickVehicle(id, label) {
  bookState.vehicle_id    = id;
  bookState.vehicleLabel  = label;
  highlightVopt(id ? `vopt-${id}` : 'vopt-none');
}

function highlightVopt(activeId) {
  document.querySelectorAll('[id^="vopt-"]').forEach(btn => {
    const active = btn.id === activeId;
    btn.style.borderColor  = active ? 'var(--accent)'  : 'rgba(255,255,255,.12)';
    btn.style.background   = active ? 'rgba(201,168,76,.08)' : 'transparent';
    btn.style.color        = active ? 'var(--accent)' : 'var(--text-muted)';
    if (active) btn.classList.add('vpick-active');
    else btn.classList.remove('vpick-active');
  });
}

let _editingVehicleId = null;

async function renderVehicles() {
  const d = await apiFetch('../../backend/vehicles.php?action=get_my');
  const vehicles = d.vehicles || [];

  document.getElementById('content').innerHTML = `
  <div class="section-inner" style="max-width:680px">

    <div id="vehicleList">
      ${vehicles.length === 0
        ? `<div class="empty-state"><div class="empty-icon">🚗</div>
            <div>No vehicles saved yet.</div>
            <p style="font-size:.75rem;color:var(--text-muted);margin-top:.4rem;max-width:280px;margin-inline:auto">
              Save your car details so we can reference your vehicle when you book.
            </p>
           </div>`
        : vehicles.map(v => `
          <div class="table-container" style="margin-bottom:.8rem;padding:1rem 1.3rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap" id="vcard-${v.vehicle_id}">
            <div style="display:flex;align-items:center;gap:.9rem">
              <div style="font-size:1.8rem;line-height:1">🚘</div>
              <div>
                <div style="color:var(--text-primary);font-weight:400;font-size:.9rem">${escHtml(`${v.year} ${v.make} ${v.model}`.trim())}
                  ${v.nickname ? `<span style="font-size:.68rem;color:var(--accent);margin-left:.4rem">&quot;${escHtml(v.nickname)}&quot;</span>` : ''}
                </div>
                <div style="font-size:.71rem;color:var(--text-muted);margin-top:.15rem">
                  ${v.plate  ? `🔖 ${escHtml(v.plate)}` : ''}
                  ${v.color  ? ` · ${escHtml(v.color)}`  : ''}
                </div>
                ${v.notes ? `<div style="font-size:.7rem;color:var(--text-muted);margin-top:.2rem;font-style:italic">${escHtml(v.notes)}</div>` : ''}
              </div>
            </div>
            <div style="display:flex;gap:.5rem;flex-shrink:0">
              <button class="btn btn-outline btn-sm" onclick="openVehicleForm(${jsValue(v)})">Edit</button>
              <button class="btn btn-sm" style="border:1px solid rgba(231,76,60,.3);color:#e74c3c;background:transparent;font-size:.62rem;padding:.3rem .7rem" onclick="deleteVehicle(${jsValue(v.vehicle_id)}, ${jsValue(`${v.make || ''} ${v.model || ''}`.trim())})">Remove</button>
            </div>
          </div>`).join('')
      }
    </div>

    ${vehicles.length < 5 ? `
    <button class="btn btn-gold" style="margin-top:.8rem" onclick="openVehicleForm(null)">+ Add Vehicle</button>` : `
    <div style="font-size:.72rem;color:var(--text-muted);margin-top:.8rem">Maximum of 5 vehicles reached. Remove one to add another.</div>`}

    <div id="vehicleFormWrap" style="display:none;margin-top:1.2rem">
      <div class="table-container" >
        <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.2em;text-transform:uppercase;margin-bottom:1rem" id="vFormTitle">Add Vehicle</div>
        <div id="vFormAlert" style="display:none;padding:.65rem .9rem;border-radius:5px;font-size:.76rem;margin-bottom:.9rem"></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Make *</label>
            <input id="vMake" class="inp" type="text" placeholder="e.g. Toyota">
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Model *</label>
            <input id="vModel" class="inp" type="text" placeholder="e.g. Camry">
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Year *</label>
            <input id="vYear" class="inp" type="number" placeholder="e.g. 2021" min="1900" max="${new Date().getFullYear()+1}">
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Nickname</label>
            <input id="vNickname" class="inp" type="text" placeholder="e.g. My Daily">
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Plate</label>
            <input id="vPlate" class="inp" type="text" placeholder="e.g. LB 12345">
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Color</label>
            <input id="vColor" class="inp" type="text" placeholder="e.g. Midnight Blue">
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem;grid-column:1/-1">
            <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Notes</label>
            <input id="vNotes" class="inp" type="text" placeholder="e.g. Leaks oil — mention to technician">
          </div>
        </div>
        <div style="display:flex;gap:.7rem;margin-top:1.1rem;flex-wrap:wrap">
          <button class="btn btn-gold" onclick="saveVehicle()" id="vSaveBtn">Save Vehicle</button>
          <button class="btn btn-outline" onclick="closeVehicleForm()">Cancel</button>
        </div>
      </div>
    </div>

  </div>`;
}

function openVehicleForm(v) {
  _editingVehicleId = v ? v.vehicle_id : null;
  document.getElementById('vehicleFormWrap').style.display = 'block';
  document.getElementById('vFormTitle').textContent = v ? 'Edit Vehicle' : 'Add Vehicle';
  document.getElementById('vSaveBtn').textContent   = v ? 'Save Changes' : 'Save Vehicle';
  document.getElementById('vMake').value     = v?.make     || '';
  document.getElementById('vModel').value    = v?.model    || '';
  document.getElementById('vYear').value     = v?.year     || '';
  document.getElementById('vNickname').value = v?.nickname || '';
  document.getElementById('vPlate').value    = v?.plate    || '';
  document.getElementById('vColor').value    = v?.color    || '';
  document.getElementById('vNotes').value    = v?.notes    || '';
  document.getElementById('vFormAlert').style.display = 'none';
  document.getElementById('vehicleFormWrap').scrollIntoView({behavior:'smooth',block:'nearest'});
}

function closeVehicleForm() {
  _editingVehicleId = null;
  document.getElementById('vehicleFormWrap').style.display = 'none';
}

async function saveVehicle() {
  const make  = document.getElementById('vMake').value.trim();
  const model = document.getElementById('vModel').value.trim();
  const year  = document.getElementById('vYear').value.trim();
  const alert = document.getElementById('vFormAlert');
  const btn   = document.getElementById('vSaveBtn');

  if (!make || !model || !year) {
    alert.textContent = 'Make, model, and year are required.';
    alert.style.cssText = 'display:block;padding:.65rem .9rem;border-radius:5px;font-size:.76rem;background:rgba(231,76,60,.1);border:1px solid rgba(231,76,60,.3);color:#f08080;margin-bottom:.9rem';
    return;
  }

  btn.disabled = true; btn.textContent = 'Saving…';
  const fd = new FormData();
  fd.append('action',    _editingVehicleId ? 'update' : 'create');
  if (_editingVehicleId) fd.append('vehicle_id', _editingVehicleId);
  fd.append('make',     make);
  fd.append('model',    model);
  fd.append('year',     year);
  fd.append('nickname', document.getElementById('vNickname').value.trim());
  fd.append('plate',    document.getElementById('vPlate').value.trim());
  fd.append('color',    document.getElementById('vColor').value.trim());
  fd.append('notes',    document.getElementById('vNotes').value.trim());

  const d = await apiFetch('../../backend/vehicles.php', {method:'POST', body:fd});
  btn.disabled = false; btn.textContent = _editingVehicleId ? 'Save Changes' : 'Save Vehicle';

  if (d.success) {
    toast(_editingVehicleId ? 'Vehicle updated!' : 'Vehicle saved!', 'success');
    renderVehicles();
  } else {
    alert.textContent = d.message || 'Failed to save vehicle.';
    alert.style.cssText = 'display:block;padding:.65rem .9rem;border-radius:5px;font-size:.76rem;background:rgba(231,76,60,.1);border:1px solid rgba(231,76,60,.3);color:#f08080;margin-bottom:.9rem';
  }
}

async function deleteVehicle(id, name) {
  if (!confirm(`Remove "${name}" from your vehicles?`)) return;
  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('vehicle_id', id);
  const d = await apiFetch('../../backend/vehicles.php', {method:'POST', body:fd});
  toast(d.success ? 'Vehicle removed.' : (d.message || 'Failed.'), d.success ? 'success' : 'error');
  if (d.success) renderVehicles();
}

async function renderNotifications() {
  const markFd = new FormData(); markFd.append('action', 'mark_all');
  await apiFetch('../../backend/notifications.php', {method:'POST', body: markFd});
  const badge = document.getElementById('notifBadge');
  if (badge) badge.style.display = 'none';

  const d = await apiFetch('../../backend/notifications.php?action=get_my');
  const notifs = d.notifications || [];

  const icons = {booking:'🗓',payment:'💳',progress:'🔧',system:'ℹ️',promo:'🎉'};
  const colors = {booking:'rgba(59,130,246,.1)',payment:'rgba(46,204,113,.1)',progress:'rgba(201,168,76,.1)',system:'rgba(255,255,255,.04)',promo:'rgba(155,89,182,.1)'};

  document.getElementById('content').innerHTML = `
  <div class="section-inner" style="max-width:620px">

    ${notifs.length === 0
      ? `<div class="empty-state"><div class="empty-icon">🔔</div><div>You're all caught up!</div></div>`
      : notifs.map(n => {
        const href = safeHref(n.link);
        return `
        <div style="display:flex;gap:.9rem;align-items:flex-start;padding:1rem 1.2rem;background:${colors[n.type]||colors.system};border:1px solid rgba(255,255,255,${n.is_read?'.04':'.09'});border-radius:8px;margin-bottom:.6rem;opacity:${n.is_read?'.65':'1'};transition:opacity .2s" id="notif-${n.notif_id}">
          <div style="font-size:1.3rem;line-height:1;flex-shrink:0;margin-top:.1rem">${icons[n.type]||'🔔'}</div>
          <div style="flex:1;min-width:0">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem;flex-wrap:wrap">
              <div style="font-size:.83rem;color:var(--text-primary);font-weight:${n.is_read?'400':'500'}">${escHtml(n.title)}</div>
              <div style="font-size:.63rem;color:var(--text-muted);flex-shrink:0">${escHtml(new Date(n.created_at).toLocaleDateString('en-US',{month:'short',day:'numeric'}))}</div>
            </div>
            <div style="font-size:.76rem;color:var(--text-muted);line-height:1.6;margin-top:.2rem">${escHtml(n.message)}</div>
            ${href ? `<a href="${escAttr(href)}" style="font-size:.7rem;color:var(--accent);text-decoration:none;margin-top:.3rem;display:inline-block">View →</a>` : ''}
          </div>
          <button onclick="deleteNotif(${n.notif_id})" title="Dismiss"
                  style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:.85rem;flex-shrink:0;padding:.15rem;line-height:1;transition:color .2s"
                  onmouseover="this.style.color='#e74c3c'" onmouseout="this.style.color='var(--text-muted)'">✕</button>
        </div>`;
      }).join('')
    }

  </div>`;
}

async function deleteNotif(id) {
  const el = document.getElementById('notif-' + id);
  if (el) { el.style.opacity = '0'; el.style.transform = 'translateX(20px)'; el.style.transition = 'all .25s'; }
  const fd = new FormData(); fd.append('action','delete'); fd.append('notif_id', id);
  await apiFetch('../../backend/notifications.php', {method:'POST', body:fd});
  setTimeout(() => el?.remove(), 250);
}

async function handleAvatarUpload(input) {
  const file = input.files[0];
  if (!file) return;

  const status = document.getElementById('avatarStatus');
  if (file.size > 2 * 1024 * 1024) {
    status.textContent = '✗ Image must be under 2MB.';
    status.style.color = '#e74c3c';
    input.value = '';
    return;
  }

  const reader = new FileReader();
  reader.onload = e => {
    const zone = document.getElementById('avatarZone');
    zone.innerHTML = `
      <img id="avatarImg" src="${escAttr(e.target.result)}" alt="profile"
           style="width:100%;height:100%;object-fit:cover">
      <div id="avatarOverlay" style="position:absolute;inset:0;background:rgba(0,0,0,.55);border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;opacity:0;transition:opacity .2s;pointer-events:none">
        <div style="font-size:1.1rem">📷</div>
        <div style="font-size:.52rem;color:var(--text-primary);letter-spacing:.1em;margin-top:.15rem">CHANGE</div>
      </div>`;
  };
  reader.readAsDataURL(file);

  status.textContent = 'Uploading…';
  status.style.color = 'var(--text-muted)';

  const fd = new FormData();
  fd.append('action', 'upload_avatar');
  fd.append('avatar', file);

  const d = await apiFetch('../../backend/auth.php', {method:'POST', body:fd});

  if (d.success) {
    status.textContent = '✓ Photo updated!';
    status.style.color = '#2ecc71';
    const sidebar = document.getElementById('sidebarAvatar');
    if (sidebar) {
      sidebar.innerHTML = `<img src="${escAttr(d.url)}" alt="avatar" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;
      sidebar.style.padding = '0';
    }
    const wrap = document.getElementById('avatarZoneWrap');
    if (wrap && !document.getElementById('removeAvatarBtn')) {
      const rmBtn = document.createElement('button');
      rmBtn.id = 'removeAvatarBtn';
      rmBtn.title = 'Remove photo';
      rmBtn.onclick = removeAvatar;
      rmBtn.style.cssText = 'position:absolute;top:-2px;right:-2px;width:22px;height:22px;border-radius:50%;background:#2a1a1a;border:1px solid rgba(231,76,60,.4);color:#e74c3c;font-size:.65rem;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1';
      rmBtn.textContent = '✕';
      wrap.appendChild(rmBtn);
    }
    setTimeout(() => { status.textContent = ''; }, 2500);
  } else {
    status.textContent = '✗ ' + (d.message || 'Upload failed.');
    status.style.color = '#e74c3c';
  }

  input.value = '';
}

async function removeAvatar(e) {
  if (e) e.stopPropagation();
  if (!confirm('Remove your profile photo?')) return;

  const fd = new FormData();
  fd.append('action', 'delete_avatar');
  const d = await apiFetch('../../backend/auth.php', {method:'POST', body:fd});

  if (d.success) {
    const zone = document.getElementById('avatarZone');
    const initial = document.querySelector('.u-name')?.textContent?.trim()?.[0]?.toUpperCase() || '?';
    zone.innerHTML = `
      <span id="avatarInitialText">${escHtml(initial)}</span>
      <div id="avatarOverlay" style="position:absolute;inset:0;background:rgba(0,0,0,.55);border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;opacity:0;transition:opacity .2s;pointer-events:none">
        <div style="font-size:1.1rem">📷</div>
        <div style="font-size:.52rem;color:var(--text-primary);letter-spacing:.1em;margin-top:.15rem">CHANGE</div>
      </div>`;
    zone.style.background = 'linear-gradient(135deg,var(--accent),var(--accent))';
    document.getElementById('removeAvatarBtn')?.remove();
    const sidebar = document.getElementById('sidebarAvatar');
    if (sidebar) {
      sidebar.innerHTML = initial;
      sidebar.style.padding = '';
    }
    toast('Profile photo removed.', 'success');
  } else {
    toast(d.message || 'Failed to remove photo.', 'error');
  }
}

async function apiFetch(url, opts = {}) {
  try {
    const res  = await fetch(url, opts);
    const text = await res.text();
    const j = text.indexOf('{');
    return JSON.parse(j >= 0 ? text.slice(j) : '{}');
  } catch(_) { return {}; }
}
function fmtTime(t) {
  if (!t) return '—';
  const [h,m] = t.split(':'); const hr = parseInt(h);
  return `${hr%12||12}:${m} ${hr>=12?'PM':'AM'}`;
}
function showAlert(id, msg) {
  const el = document.getElementById(id);
  if (el) { el.textContent = msg; el.style.display = 'block'; }
}
function toast(msg, type = 'success') {
  const t = document.createElement('div');
  t.className = `toast toast-${type}`; t.textContent = msg;
  document.body.appendChild(t); setTimeout(()=>t.remove(), 3200);
}
async function doLogout() {
  const fd = new FormData(); fd.append('action','logout');
  const d = await apiFetch('../../backend/auth.php', {method:'POST',body:fd});
  window.location.href = '../../index.php';
}
function toggleSidebar() {
  const s = document.getElementById('sidebar'), o = document.getElementById('overlay');
  s.classList.toggle('open'); o.style.display = s.classList.contains('open') ? 'block' : 'none';
}
</script>
<script src="../assets/js/theme.js"></script>
</body>
</html>
