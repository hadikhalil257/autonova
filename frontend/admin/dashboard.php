<?php
require_once __DIR__ . '/../../backend/config.php';
if (!isLoggedIn()) redirect('frontend/login.php');
if (!isAdmin())    redirect('frontend/customer/dashboard.php');

$userId   = (int)$_SESSION['user_id'];
$name     = htmlspecialchars($_SESSION['full_name']);
$initials = strtoupper(substr($name, 0, 1));

$_dbUser = getDB()->prepare('SELECT phone FROM users WHERE user_id = ? LIMIT 1');
$_dbUser->execute([$userId]);
$phone = htmlspecialchars($_dbUser->fetchColumn() ?: '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin — Autonova</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../frontend/assets/css/style.css">
<style>
    /* Admin-specific styles */
    :root { --sw: 240px; }

    body { display: flex; }

    .sidebar { width: var(--sw); position: fixed; top: 0; left: 0; height: 100vh; z-index: var(--z-sidebar); }

    .s-logo { padding: 1.5rem 1.3rem 1.1rem; border-bottom: 1px solid var(--border-subtle); }
    .logo-text { font-family: var(--font-heading); font-size: 1.55rem; font-weight: 300; color: var(--text-primary); letter-spacing: 0.1em; }
    .logo-badge { display: inline-block; font-size: 0.52rem; background: rgba(231, 76, 60, 0.12); border: 1px solid rgba(231, 76, 60, 0.3); color: var(--danger); letter-spacing: 0.2em; text-transform: uppercase; padding: 0.15rem 0.4rem; border-radius: 3px; margin-top: 0.3rem; }

    .s-user { padding: 0.9rem 1.3rem; border-bottom: 1px solid var(--border-subtle); display: flex; align-items: center; gap: 0.75rem; }
    .u-name { font-size: 0.78rem; color: var(--text-primary); }
    .u-role { font-size: 0.58rem; color: var(--danger); letter-spacing: 0.12em; text-transform: uppercase; }

    .s-nav { flex: 1; padding: 0.7rem 0; overflow-y: auto; }
    .nav-section { font-size: 0.57rem; color: var(--text-secondary); letter-spacing: 0.25em; text-transform: uppercase; padding: 0.65rem 1.3rem 0.3rem; }
    .nav-item { display: flex; align-items: center; gap: 0.7rem; padding: 0.58rem 1.3rem; color: var(--text-secondary); font-size: 0.78rem; border-left: 2px solid transparent; cursor: pointer; transition: all 0.2s; position: relative; }
    .nav-item:hover { color: var(--text-primary); background: rgba(255, 255, 255, 0.03); border-left-color: rgba(201, 168, 76, 0.25); }
    .nav-item.active { color: var(--accent-light); background: rgba(201, 168, 76, 0.07); border-left-color: var(--accent); }
    .nav-item .ni { font-size: 1rem; width: 20px; text-align: center; flex-shrink: 0; }
    .badge-dot { position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); background: var(--danger); color: var(--text-primary); font-size: 0.5rem; font-weight: 700; padding: 0.1rem 0.35rem; border-radius: 8px; min-width: 16px; text-align: center; }

    .s-foot { padding: 0.85rem 1.3rem; border-top: 1px solid var(--border-subtle); }
    .btn-home { display: flex; align-items: center; gap: 0.55rem; width: 100%; background: none; border: 1px solid var(--border-subtle); color: var(--text-secondary); font-size: 0.72rem; padding: 0.5rem 0.85rem; border-radius: 4px; cursor: pointer; transition: all 0.2s; text-decoration: none; margin-bottom: 0.5rem; }
    .btn-home:hover { background: rgba(255, 255, 255, 0.04); border-color: rgba(255, 255, 255, 0.18); color: var(--text-primary); }

    .main { margin-left: var(--sw); flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .tb-title { font-family: var(--font-heading); font-size: 1.35rem; font-weight: 300; color: var(--text-primary); }
    .tb-sub { font-size: 0.66rem; color: var(--text-secondary); margin-top: 0.1rem; }
    .content { padding: 1.5rem; flex: 1; display: flex; flex-direction: column; align-items: stretch; min-height: 0; }

    /* Admin specific stat card */
    .stat-card { background: var(--bg-secondary); border: 1px solid var(--border-subtle); border-radius: var(--border-radius); padding: 1.1rem 1.3rem; position: relative; overflow: hidden; transition: transform 0.2s; }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card::after { content: ''; position: absolute; top: 0; left: 0; width: 3px; height: 100%; }
    .stat-card.gold::after { background: var(--accent); }
    .stat-card.green::after { background: var(--success); }
    .stat-card.blue::after { background: var(--info); }
    .stat-card.red::after { background: var(--danger); }

    /* Admin avatar with red gradient */
    .avatar { width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, var(--danger), #c0392b); display: flex; align-items: center; justify-content: center; font-family: var(--font-heading); font-size: 0.95rem; color: var(--text-primary); font-weight: 600; flex-shrink: 0; }

    /* Modals */
    .modal-bg { display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); z-index: 500; align-items: center; justify-content: center; padding: 1rem; }
    .modal-bg.open { display: flex; }
    .modal { background: var(--bg-secondary); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: var(--border-radius-lg); width: 100%; max-width: 540px; max-height: 90vh; overflow-y: auto; animation: fadeUp 0.25s ease; }
    .modal-head { padding: 1.1rem 1.4rem; border-bottom: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between; }
    .modal-title { font-family: var(--font-heading); font-size: 1.1rem; font-weight: 300; color: var(--text-primary); }
    .modal-close { background: none; border: none; color: var(--text-secondary); font-size: 1.2rem; cursor: pointer; transition: color 0.2s; }
    .modal-close:hover { color: var(--text-primary); }
    .modal-body { padding: 1.4rem; }
    .modal-foot { padding: 0.9rem 1.4rem; border-top: 1px solid var(--border-subtle); display: flex; justify-content: flex-end; gap: 0.6rem; }

    /* Charts */
    .bar-chart { display: flex; align-items: flex-end; gap: 0.4rem; height: 80px; margin-top: 0.8rem; }
    .bar { flex: 1; background: rgba(201, 168, 76, 0.18); border-radius: 3px 3px 0 0; transition: height 0.4s; position: relative; min-height: 4px; cursor: default; }
    .bar:hover { background: rgba(201, 168, 76, 0.35); }
    .bar-label { position: absolute; bottom: -18px; left: 50%; transform: translateX(-50%); font-size: 0.52rem; color: var(--text-secondary); white-space: nowrap; }
    .progress-bar-wrap { height: 5px; background: var(--border-subtle); border-radius: 3px; overflow: hidden; margin-top: 0.3rem; }
    .progress-bar-fill { height: 100%; border-radius: 3px; transition: width 0.5s; }

    /* Search and filters */
    .search-bar { background: var(--bg-tertiary); border: 1px solid var(--border-subtle); color: var(--text-primary); font-family: var(--font-body); font-size: 0.78rem; padding: 0.42rem 0.85rem; border-radius: 5px; outline: none; width: 190px; transition: border-color 0.2s; }
    .search-bar:focus { border-color: rgba(201, 168, 76, 0.4); }
    .search-bar::placeholder { color: var(--text-disabled); }
    .filter-tabs { display: flex; gap: 0.35rem; flex-wrap: wrap; }
    .filter-tab { font-size: 0.6rem; letter-spacing: 0.1em; text-transform: uppercase; padding: 0.28rem 0.65rem; border-radius: 4px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.08); background: transparent; color: var(--text-secondary); font-family: var(--font-body); transition: all 0.2s; }
    .filter-tab.active { background: rgba(201, 168, 76, 0.1); border-color: rgba(201, 168, 76, 0.3); color: var(--accent-light); }

    /* Menu toggle */
    .menu-toggle { display: none; background: none; border: none; color: var(--text-primary); font-size: 1.3rem; cursor: pointer; }

    @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 900px) { .two-col { grid-template-columns: 1fr; } .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .sidebar.open { transform: translateX(0); } .main { margin-left: 0; } .menu-toggle { display: block; } }

    /* Grid fixes */
    .services-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.2rem; align-items: start; }
    .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.2rem; margin-bottom: 1.5rem; align-items: start; }

    /* Form Shorthands & Theme Fixes */
    .lbl { display: block; font-size: 0.62rem; color: var(--text-muted); letter-spacing: 0.12em; text-transform: uppercase; margin-bottom: 0.45rem; font-weight: 500; }
    .inp, .sel, .txtarea { 
        width: 100%; background: var(--bg-tertiary); border: 1px solid var(--border-subtle); 
        color: var(--text-primary); font-family: var(--font-body); font-size: 0.82rem; 
        padding: 0.65rem 0.9rem; border-radius: 6px; outline: none; transition: all 0.2s; 
    }
    .inp:focus, .sel:focus, .txtarea:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
    .sel { cursor: pointer; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%238892a4' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: calc(100% - 0.9rem) center; padding-right: 2.5rem; }
    
    .data-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .data-table th { padding: 0.85rem 1.1rem; font-size: 0.62rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; border-bottom: 1px solid var(--border-subtle); text-align: left; background: var(--bg-secondary); position: sticky; top: 0; z-index: 10; }
    .data-table td { padding: 1.1rem; border-bottom: 1px solid var(--border-subtle); font-size: 0.78rem; color: var(--text-secondary); vertical-align: middle; }
    .data-table tr:hover td { background: rgba(255, 255, 255, 0.02); }
    [data-theme="light"] .data-table tr:hover td { background: rgba(0, 0, 0, 0.02); }
    .data-table tr:last-child td { border-bottom: none; }

    /* Modal Borders */
    .modal { border-color: var(--border-light); box-shadow: var(--shadow-premium); }
    .modal-head { border-bottom-color: var(--border-subtle); }
    .modal-foot { border-top-color: var(--border-subtle); }

    /* Badge Enhancements */
    .badge-active { background: rgba(34, 197, 94, 0.1); color: var(--success); }
    .badge-inactive { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
    .badge-approved { background: rgba(34, 197, 94, 0.1); color: var(--success); }
    .badge-rejected { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
    [data-theme="light"] .badge-active { background: #d1fae5; color: #065f46; }
    [data-theme="light"] .badge-inactive { background: #fee2e2; color: #991b1b; }
    [data-theme="light"] .badge-approved { background: #d1fae5; color: #065f46; }
    [data-theme="light"] .badge-rejected { background: #fee2e2; color: #991b1b; }

    .empty-state { padding: 3rem; text-align: center; color: var(--text-muted); font-size: 0.85rem; }
    .empty-icon { font-size: 2rem; margin-bottom: 0.5rem; opacity: 0.5; }
    </style>
</head>
<body>

<aside class="sidebar" id="sidebar">
  <div class="s-logo">
    <div class="logo-text">AUTONOVA</div>
    <div class="logo-badge">Admin Panel</div>
  </div>
  <div class="s-user">
    <div class="avatar"><?= $initials ?></div>
    <div>
      <div class="u-name"><?= $name ?></div>
      <div class="u-role">Administrator</div>
    </div>
  </div>
  <nav class="s-nav">
    <div class="nav-section">Overview</div>
    <div class="nav-item active" id="ni-overview" onclick="nav('overview',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg></span> Dashboard
    </div>
    <div class="nav-section">Bookings</div>
    <div class="nav-item" id="ni-bookings" onclick="nav('bookings',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg></span> Manage Bookings
      <span class="badge-dot" id="pendingBadge" style="display:none">0</span>
    </div>
    <div class="nav-section">Management</div>
    <div class="nav-item" id="ni-customers" onclick="nav('customers',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></span> Manage Customers
    </div>
    <div class="nav-item" id="ni-services" onclick="nav('services',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg></span> Manage Services
    </div>
    <div class="nav-item" id="ni-pricing" onclick="nav('pricing',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></span> Set Service Pricing
    </div>
    <div class="nav-section">Finance</div>
    <div class="nav-item" id="ni-payments" onclick="nav('payments',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg></span> Payments
      <span id="refundBadge" style="margin-left:auto;background:#e67e22;color:var(--text-primary);font-size:.58rem;font-weight:700;padding:.1rem .4rem;border-radius:10px;display:none">0</span>
    </div>
    <div class="nav-item" id="ni-reports" onclick="nav('reports',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg></span> Generate Reports
    </div>
    <div class="nav-section">Security</div>
    <div class="nav-item" id="ni-logs" onclick="nav('logs',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg></span> Monitor Activities
    </div>
    <div class="nav-item" id="ni-broadcast" onclick="nav('broadcast',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg></span> Send Notification
    </div>
    <div class="nav-item" id="ni-staff" onclick="nav('staff',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></span> Staff / Technicians
    </div>
    <div class="nav-item" id="ni-reviews" onclick="nav('reviews',this)">
      <span class="ni"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg></span> Reviews
      <span id="pendingRevBadge" style="margin-left:auto;background:var(--accent);color:var(--bg-primary);font-size:.58rem;font-weight:700;padding:.1rem .4rem;border-radius:10px;display:none">0</span>
    </div>
    <div class="nav-section">Account</div>
    <div class="nav-item" id="ni-settings" onclick="nav('settings',this)">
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
        <div class="tb-title" id="tbTitle">Dashboard</div>
        <div class="tb-sub" id="tbSub"></div>
      </div>
    </div>
    <div style="font-size:.72rem;color:var(--text-muted)">Logged in as <span style="color:var(--accent)"><?= $name ?></span></div>
  </header>
  <div class="content" id="content">
    <div style="text-align:center;padding:3rem;color:var(--text-muted)">Loading...</div>
  </div>
</div>

<div id="overlay" onclick="toggleSidebar()" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:99"></div>

<div class="modal-bg" id="modal">
  <div class="modal" id="modalBox">
    <div class="modal-head">
      <div class="modal-title" id="modalTitle">—</div>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body" id="modalBody"></div>
    <div class="modal-foot" id="modalFoot"></div>
  </div>
</div>

<script>
let cache = {};

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('tbSub').textContent =
    new Date().toLocaleDateString('en-US',{weekday:'long',year:'numeric',month:'long',day:'numeric'});
  nav('overview', document.getElementById('ni-overview'));
  loadPendingBadge();
  loadPendingRevBadge();
  loadRefundBadge();
  setInterval(loadRefundBadge, 30000);
  setInterval(loadPendingRevBadge, 30000);
});

async function loadPendingBadge() {
  const d = await api('../../backend/booking.php?action=get_all');
  const cnt = (d.bookings||[]).filter(b=>b.status==='pending').length;
  const badge = document.getElementById('pendingBadge');
  if (cnt > 0) { badge.textContent = cnt; badge.style.display = 'inline-block'; }
  else badge.style.display = 'none';
}

async function loadRefundBadge() {
  const d = await api('../../backend/payment.php?action=get_all');
  const cnt = (d.payments||[]).filter(p=>p.payment_status==='refund_requested').length;
  const badge = document.getElementById('refundBadge');
  if (!badge) return;
  if (cnt > 0) { badge.textContent = cnt; badge.style.display = 'inline-block'; }
  else badge.style.display = 'none';
}

function nav(section, el) {
  document.querySelectorAll('.nav-item').forEach(e => e.classList.remove('active'));
  (el || document.getElementById('ni-'+section))?.classList.add('active');
  const t = {overview:'Dashboard',bookings:'Manage Bookings',customers:'Manage Customers',
    services:'Manage Services',pricing:'Set Service Pricing',payments:'Payments',
    reports:'Generate Reports',logs:'Monitor Activities',broadcast:'Send Notification',
    staff:'Staff & Technicians',reviews:'Customer Reviews',settings:'Account Settings'};
  document.getElementById('tbTitle').textContent = t[section]||section;
  document.getElementById('content').innerHTML =
    '<div style="text-align:center;padding:2rem;color:var(--text-muted);font-size:.78rem"><span class="spinner"></span> Loading...</div>';
  ({overview:renderOverview,bookings:renderBookings,customers:renderCustomers,
    services:renderServices,pricing:renderPricing,payments:renderPayments,
    reports:renderReports,logs:renderLogs,
    broadcast:renderBroadcast,staff:renderStaff,reviews:renderReviews,
    settings:renderSettings}[section]||function(){})();
}

async function renderOverview() {
  const [sd, bd, pd, ld] = await Promise.all([
    api('../../backend/reports.php?action=dashboard_summary'),
    api('../../backend/booking.php?action=get_all'),
    api('../../backend/payment.php?action=get_all'),
    api('../../backend/reports.php?action=activity_report'),
  ]);
  const s  = sd.summary || {};
  const bs = bd.bookings || [];
  const ps = pd.payments || [];
  const recent = [...bs].sort((a,b) => b.booking_id - a.booking_id).slice(0,6);
  const statuses = ['pending','confirmed','in_progress','completed','cancelled'];
  const statusCounts = {};
  statuses.forEach(st => statusCounts[st] = bs.filter(b => b.status === st).length);
  const revenue = ps.filter(p => p.payment_status === 'successful').reduce((t,p) => t+parseFloat(p.amount),0);

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="stats-grid">
      <div class="stat-card gold"><div class="stat-label">Total Bookings</div>
        <div class="stat-value">${bs.length}</div>
        <div class="stat-sub">${statusCounts.pending||0} pending</div>
        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg></div></div>
      <div class="stat-card green"><div class="stat-label">Total Revenue</div>
        <div class="stat-value">$${revenue.toFixed(0)}</div>
        <div class="stat-sub">Successful payments</div>
        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div></div>
      <div class="stat-card blue"><div class="stat-label">Customers</div>
        <div class="stat-value">${s.total_customers||'—'}</div>
        <div class="stat-sub">Registered users</div>
        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></div></div>
      <div class="stat-card red"><div class="stat-label">In Progress</div>
        <div class="stat-value">${statusCounts.in_progress||0}</div>
        <div class="stat-sub">Active repairs</div>
        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg></div></div>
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
        <table class="data-table"><thead><tr><th>Customer</th><th>Service</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody>${recent.map(b=>`
          <tr>
            <td style="color:var(--text-primary);font-size:.75rem">${escHtml(b.customer_name||'—')}</td>
            <td style="font-size:.73rem">${escHtml(b.service_name||'—')}</td>
            <td style="color:var(--text-muted);font-size:.7rem">${escHtml(b.booking_date||'—')}</td>
            <td>${badgeHtml(b.status)}</td>
            <td><button class="btn btn-outline btn-sm" onclick="openBookingDetail(${b.booking_id})"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right:2px"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg> Manage</button></td>
          </tr>`).join('')}
        </tbody></table>
      </div>
      <div>
        <div class="table-container" >
          <div class="table-header"><div class="table-title">Status Breakdown</div></div>
          <div style="padding:1rem 1.3rem">
            ${statuses.map(st => {
              const cnt = statusCounts[st]||0;
              const pct = bs.length ? Math.round(cnt/bs.length*100) : 0;
              const colors = {pending:'var(--warning)',confirmed:'var(--info)',in_progress:'var(--accent)',completed:'var(--success)',cancelled:'var(--danger)'};
              return `<div style="margin-bottom:.75rem">
                <div style="display:flex;justify-content:space-between;font-size:.72rem;margin-bottom:.3rem">
                  <span style="text-transform:capitalize;color:var(--text-secondary)">${st.replace('_',' ')}</span>
                  <span style="color:var(--text-muted)">${cnt} (${pct}%)</span>
                </div>
                <div class="progress-bar-wrap"><div class="progress-bar-fill" style="width:${pct}%;background:${colors[st]}"></div></div>
              </div>`;
            }).join('')}
          </div>
        </div>
        ${(statusCounts.pending||0) > 0 ? `
        <div style="background:rgba(241,196,15,.06);border:1px solid rgba(241,196,15,.2);border-radius:6px;padding:.9rem 1.1rem;display:flex;align-items:center;justify-content:space-between">
          <div>
            <div style="font-size:.78rem;color:var(--warning)">⚠ ${statusCounts.pending} booking${statusCounts.pending>1?'s':''} awaiting approval</div>
            <div style="font-size:.67rem;color:var(--text-muted);margin-top:.2rem">Review and approve or cancel.</div>
          </div>
          <button class="btn btn-outline btn-sm" onclick="nav('bookings',null)" style="border-color:rgba(241,196,15,.3);color:#f1c40f"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right:2px"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg> Review</button>
        </div>` : ''}
      </div>
    </div>
  </div>`;
}

let allBookings = [];

async function renderBookings() {
  const d = await api('../../backend/booking.php?action=get_all');
  allBookings = d.bookings || [];
  renderBookingTable('all');
}

function renderBookingTable(filter) {
  const list = filter === 'all' ? allBookings : allBookings.filter(b => b.status === filter);
  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.7rem;margin-bottom:1rem">
      <div class="filter-tabs" id="bkTabs">
        ${['all','pending','confirmed','in_progress','completed','cancelled'].map(s=>
          `<button class="filter-tab${s===filter?' active':''}" onclick="bkFilter('${s}')">${s.replace('_',' ')}</button>`
        ).join('')}
      </div>
      <input class="search-bar" id="bkSearch" placeholder="Search customer/service..." oninput="bkSearch(this.value)">
    </div>
    <div class="table-container">
      <table class="data-table"><thead><tr><th>#</th><th>Customer</th><th>Service</th><th>Date & Time</th><th>Status</th><th>Payment</th><th>Actions</th></tr></thead>
      <tbody id="bkBody">${renderBkRows(list)}</tbody>
      </table>
    </div>
  </div>`;
}

function renderBkRows(list) {
  if (!list.length) return `<tr><td colspan="7"><div class="empty-state"><div class="empty-icon">📋</div>No bookings.</div></td></tr>`;
  return list.map(b => `
  <tr>
    <td style="color:var(--text-muted);font-size:.68rem">#${b.booking_id}</td>
    <td style="color:var(--text-primary)">${escHtml(b.customer_name||'—')}</td>
    <td>${escHtml(b.service_name||'—')}</td>
    <td style="font-size:.7rem;color:var(--text-muted)">${escHtml(b.booking_date||'—')} · ${fmtTime(b.booking_time)}</td>
    <td>${badgeHtml(b.status)}</td>
    <td>${badgeHtml(b.payment_status||'pending')}</td>
    <td style="display:flex;gap:.3rem;flex-wrap:wrap">
      <button class="btn btn-outline btn-sm" onclick="openBookingDetail(${b.booking_id})"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg> Detail</button>
      ${b.status==='pending' ? `<button class="btn btn-success btn-sm" onclick="updateBkStatus(${b.booking_id},'confirmed')"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg> Approve</button>` : ''}
      ${['pending','confirmed'].includes(b.status) ? `<button class="btn btn-danger btn-sm" onclick="updateBkStatus(${b.booking_id},'cancelled')"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg> Cancel</button>` : ''}
      ${b.status==='confirmed' ? `<button class="btn btn-blue btn-sm" onclick="updateBkStatus(${b.booking_id},'in_progress')"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg> Start</button>` : ''}
      ${b.status==='in_progress' ? `<button class="btn btn-gold btn-sm" onclick="updateBkStatus(${b.booking_id},'completed')"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg> Complete</button>` : ''}
    </td>
  </tr>`).join('');
}

let bkCurrentFilter = 'all';
window.bkFilter = f => {
  bkCurrentFilter = f;
  document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
  event.target.classList.add('active');
  const list = f === 'all' ? allBookings : allBookings.filter(b => b.status === f);
  document.getElementById('bkBody').innerHTML = renderBkRows(list);
};
window.bkSearch = q => {
  const base = bkCurrentFilter === 'all' ? allBookings : allBookings.filter(b => b.status === bkCurrentFilter);
  const list = q ? base.filter(b =>
    (b.customer_name||'').toLowerCase().includes(q.toLowerCase()) ||
    (b.service_name||'').toLowerCase().includes(q.toLowerCase())
  ) : base;
  document.getElementById('bkBody').innerHTML = renderBkRows(list);
};

async function updateBkStatus(id, status) {
  const labels = {confirmed:'Approve',in_progress:'Start',completed:'Complete',cancelled:'Cancel'};
  if (!confirm(`${labels[status]||'Update'} this booking?`)) return;
  const fd = new FormData(); fd.append('action','update_status'); fd.append('booking_id',id); fd.append('status',status);
  const d = await api('../../backend/booking.php', {method:'POST',body:fd});
  toast(d.success ? `Booking ${status.replace('_',' ')}.` : (d.message||'Failed.'), d.success?'success':'error');
  if (d.success) {
    cache = {};
    await renderBookings();
    loadPendingBadge();
    if (document.getElementById('ni-staff')?.classList.contains('active')) renderStaff();
  }
}

async function openBookingDetail(id) {
  const d = await api(`../../backend/booking.php?action=get_one&booking_id=${id}`);
  const b = d.booking; if (!b) return;
  const ld = await api(`../../backend/progress.php?action=get_timeline&booking_id=${id}`);
  const entries = ld.entries || ld.progress || [];
  const customerName = escHtml(b.customer_name || '—');
  const serviceName = escHtml(b.service_name || '—');
  const bookingDate = escHtml(b.booking_date || '—');
  const bookingNotes = b.notes ? escHtml(b.notes) : '';
  const vehicleLabel = b.v_make
    ? escHtml(
        `${b.v_year || ''} ${b.v_make || ''} ${b.v_model || ''}`.trim() +
        (b.v_nickname ? ` "${b.v_nickname}"` : '')
      )
    : '';

  openModal('Booking #' + id, `
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;margin-bottom:1.2rem">
      ${[['Customer', customerName],['Service', serviceName],['Date', bookingDate],
         ['Time', escHtml(fmtTime(b.booking_time))],['Status', badgeHtml(b.status)],
         ['Payment', badgeHtml(b.payment_status || 'pending')],
         ...(vehicleLabel ? [['Vehicle', vehicleLabel]] : [])
      ].map(([k,v]) => `
      <div style="background:var(--bg-tertiary);border-radius:5px;padding:.65rem .85rem">
        <div style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase;margin-bottom:.25rem">${k}</div>
        <div style="font-size:.82rem;color:var(--text-primary)">${v}</div>
      </div>`).join('')}
    </div>
    ${bookingNotes ? `<div style="background:var(--bg-tertiary);border-radius:5px;padding:.7rem .85rem;margin-bottom:1rem;font-size:.78rem;color:var(--text-muted)"><b style="color:var(--text-primary)">Notes:</b> ${bookingNotes}</div>` : ''}
    <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.6rem">Assign Technician</div>
    <div class="form-row" style="margin-bottom:1.2rem">
      <div style="display:flex;gap:.5rem;align-items:center">
        <select class="sel" id="staffAssignSel" style="flex:1"><option value="">Loading staff…</option></select>
        <button class="btn btn-outline btn-sm" onclick="assignStaff(${id})">Assign</button>
      </div>
    </div>
    <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.6rem">Add Progress Update</div>
    <div class="form-row">
      <label class="lbl">Status Label</label>
      <input class="inp" id="progLabel" placeholder="e.g. Parts ordered, Diagnostics done...">
    </div>
    <div class="form-row">
      <label class="lbl">Description</label>
      <textarea class="txtarea" id="progDesc" placeholder="Details about this update..." style="min-height:60px"></textarea>
    </div>
    <div class="form-row">
      <label class="lbl">Update Booking Status (optional)</label>
      <select class="sel" id="progStatus">
        <option value="">— keep current —</option>
        <option value="confirmed">Confirmed</option>
        <option value="in_progress">In Progress</option>
        <option value="completed">Completed</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>
    ${entries.length ? `
    <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.2em;text-transform:uppercase;margin:1rem 0 .6rem">Progress Log</div>
    ${entries.map(e => `
    <div style="display:flex;gap:.7rem;background:var(--bg-tertiary);border-radius:5px;padding:.65rem .85rem;margin-bottom:.4rem">
      <div style="width:7px;height:7px;border-radius:50%;background:var(--accent);flex-shrink:0;margin-top:5px"></div>
      <div>
        <div style="font-size:.78rem;color:var(--text-primary)">${e.status_label}</div>
        ${e.description?`<div style="font-size:.7rem;color:var(--text-muted);margin-top:.15rem">${e.description}</div>`:''}
        <div style="font-size:.62rem;color:var(--text-muted);opacity:.6;margin-top:.15rem">${e.created_at}</div>
      </div>
    </div>`).join('')}` : ''}
  `, [
    {label:'Add Update', cls:'btn-gold', fn:`addProgress(${id})`},
    {label:'Close', cls:'btn-outline', fn:'closeModal()'},
  ]);
  loadStaffOpts(null, b.assigned_staff_id || 0);
}

window.addProgress = async function(bookingId) {
  const label  = document.getElementById('progLabel')?.value.trim();
  const desc   = document.getElementById('progDesc')?.value.trim();
  const status = document.getElementById('progStatus')?.value;
  if (!label) { toast('Please enter a status label.','error'); return; }
  const fd = new FormData();
  fd.append('action','add_entry'); fd.append('booking_id',bookingId);
  fd.append('status_label',label); fd.append('description',desc);
  if (status) fd.append('booking_status',status);
  const d = await api('../../backend/progress.php',{method:'POST',body:fd});
  toast(d.success?'Update added.':'Failed to add update.', d.success?'success':'error');
  if (d.success) { closeModal(); cache={}; renderBookings(); }
};

async function renderCustomers() {
  const d         = await api('../../backend/reports.php?action=customers_report');
  const customers = d.customers || [];
  const summary   = d.summary || {};
  const total    = summary.total    ?? customers.length;
  const active   = summary.active   ?? customers.filter(c => parseInt(c.is_active) === 1).length;
  const inactive = summary.inactive ?? customers.filter(c => parseInt(c.is_active) !== 1).length;

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.2rem">
      <div class="stat-card blue">
        <div class="stat-label">Total Customers</div>
        <div class="stat-value">${total}</div>
      </div>
      <div class="stat-card green">
        <div class="stat-label">Active</div>
        <div class="stat-value">${active}</div>
      </div>
      <div class="stat-card red">
        <div class="stat-label">Inactive</div>
        <div class="stat-value">${inactive}</div>
      </div>
    </div>
    <div class="table-container">
      <div class="table-header">
        <div class="table-title">All Customers</div>
        <input class="search-bar" id="custSearch" placeholder="Search name/email..." oninput="custSearch(this.value)">
      </div>
      <table class="data-table">
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th>
          <th>Bookings</th><th>Completed</th><th>Spent</th><th>Status</th><th>Actions</th>
        </tr></thead>
        <tbody id="custBody">${renderCustRows(customers)}</tbody>
      </table>
    </div>
  </div>`;
  window._custAll = customers;
}

function renderCustRows(list) {
  if (!list.length) return `<tr><td colspan="9"><div class="empty-state"><div class="empty-icon">👥</div>No customers found.</div></td></tr>`;
  return list.map(c => {
    const isActive  = parseInt(c.is_active) === 1;
    const initials  = (c.full_name||'?').charAt(0).toUpperCase();
    const spent     = parseFloat(c.total_spent||0).toFixed(2);
    const bookings  = parseInt(c.total_bookings)||0;
    const completed = parseInt(c.completed_bookings)||0;
    const fullName  = escHtml(c.full_name || '—');
    const email     = escHtml(c.email || '—');
    const phone     = escHtml(c.phone || '—');
    return `
  <tr>
    <td style="color:var(--text-muted);font-size:.68rem">${c.user_id}</td>
    <td>
      <div style="display:flex;align-items:center;gap:.55rem">
        <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent));display:flex;align-items:center;justify-content:center;font-size:.7rem;color:var(--bg-primary);font-weight:600;flex-shrink:0">${initials}</div>
        <div style="color:var(--text-primary);font-size:.82rem">${fullName}</div>
      </div>
    </td>
    <td style="font-size:.73rem">${email}</td>
    <td style="font-size:.72rem;color:var(--text-muted)">${phone}</td>
    <td style="text-align:center;font-size:.82rem">${bookings}</td>
    <td style="text-align:center;font-size:.82rem;color:${completed>0?'var(--success)':'var(--text-muted)'}">${completed}</td>
    <td style="color:var(--accent);font-weight:500">$${spent}</td>
    <td>
      <span class="badge ${isActive?'badge-active':'badge-inactive'}" style="font-size:.62rem;padding:.28rem .65rem">
        ${isActive ? '● Active' : '○ Inactive'}
      </span>
    </td>
    <td>
        <div style="display:flex;gap:0.5rem;align-items:center;min-height:50px">
        <button class="btn btn-outline btn-sm" style="font-size:.62rem" onclick="showCustomerDetail(${c.user_id})">View</button>
        <button class="btn ${isActive?'btn-danger':'btn-success'} btn-sm"
                onclick="toggleCustomer(${c.user_id},${c.is_active})">
          ${isActive ? 'Deactivate' : 'Activate'}
        </button>
      </div>
    </td>
  </tr>`;
  }).join('');
}

window.custSearch = q => {
  const list = q ? window._custAll.filter(c =>
    c.full_name.toLowerCase().includes(q.toLowerCase()) ||
    c.email.toLowerCase().includes(q.toLowerCase())
  ) : window._custAll;
  document.getElementById('custBody').innerHTML = renderCustRows(list);
};

async function toggleCustomer(id, currentActive) {
  const action = currentActive == 1 ? 'deactivate' : 'activate';
  if (!confirm(`${action.charAt(0).toUpperCase()+action.slice(1)} this account?`)) return;
  const fd = new FormData(); fd.append('action', action); fd.append('user_id', id);
  const d = await api('../../backend/auth.php', {method:'POST',body:fd});
  toast(d.success ? `Account ${action}d.` : (d.message||'Failed.'), d.success?'success':'error');
  if (d.success) { cache = {}; renderCustomers(); }
}

async function renderServices() {
  const d = await api('../../backend/services.php?action=get_all');
  const services = d.services || [];
  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="table-container">
      <div class="table-header">
        <div class="table-title">All Services</div>
        <button class="btn btn-gold" onclick="openServiceModal(null)">+ Add Service</button>
      </div>
      <table class="data-table"><thead><tr><th>#</th><th>Name</th><th>Price</th><th>Duration</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>${services.map(s => `
      <tr>
        <td style="color:var(--text-muted);font-size:.68rem">${s.service_id}</td>
        <td style="color:var(--text-primary)">${s.name}</td>
        <td style="color:var(--accent)">$${parseFloat(s.price).toFixed(2)}</td>
        <td>${s.duration_min} min</td>
        <td style="font-size:.72rem;color:var(--text-muted);max-width:200px">${(s.description||'').substring(0,60)}${s.description?.length>60?'…':''}</td>
        <td><span class="badge ${s.is_available==1?'badge-active':'badge-inactive'}">${s.is_available==1?'Active':'Inactive'}</span></td>
        <td style="display:flex;gap:.3rem">
          <button class="btn btn-outline btn-sm" onclick="openServiceModal(${JSON.stringify(s).replace(/"/g,'&quot;')})">Edit</button>
          <button class="btn ${s.is_available==1?'btn-danger':'btn-success'} btn-sm"
            onclick="toggleService(${s.service_id},${s.is_available})">${s.is_available==1?'Disable':'Enable'}</button>
          <button class="btn btn-danger btn-sm" onclick="deleteService(${s.service_id})">Delete</button>
        </td>
      </tr>`).join('')}
      </tbody></table>
    </div>
  </div>`;
}

function openServiceModal(svc) {
  const editing = svc && svc.service_id;
  openModal(editing ? 'Edit Service' : 'Add New Service', `
    <div class="form-row"><label class="lbl">Service Name</label>
      <input class="inp" id="svcName" value="${editing?svc.name:''}" placeholder="e.g. Oil Change"></div>
    <div class="form-grid">
      <div><label class="lbl">Price ($)</label>
        <input class="inp" id="svcPrice" type="number" step="0.01" value="${editing?svc.price:''}"></div>
      <div><label class="lbl">Duration (minutes)</label>
        <input class="inp" id="svcDur" type="number" value="${editing?svc.duration_min:''}"></div>
    </div>
    <div class="form-row"><label class="lbl">Description</label>
      <textarea class="txtarea" id="svcDesc">${editing?svc.description:''}</textarea></div>
  `, [
    {label: editing ? 'Save Changes' : 'Create Service', cls:'btn-gold', fn:`saveService(${editing?svc.service_id:'null'})`},
    {label:'Cancel', cls:'btn-outline', fn:'closeModal()'},
  ]);
}

window.saveService = async function(id) {
  const fd = new FormData();
  fd.append('action', id ? 'update' : 'create');
  if (id) fd.append('service_id', id);
  fd.append('name',         document.getElementById('svcName').value.trim());
  fd.append('price',        document.getElementById('svcPrice').value);
  fd.append('duration_min', document.getElementById('svcDur').value);
  fd.append('description',  document.getElementById('svcDesc').value.trim());
  const d = await api('../../backend/services.php', {method:'POST',body:fd});
  toast(d.success ? (id?'Service updated.':'Service created.') : (d.message||'Failed.'), d.success?'success':'error');
  if (d.success) { closeModal(); cache={}; renderServices(); }
};

async function toggleService(id, current) {
  const fd = new FormData(); fd.append('action','toggle'); fd.append('service_id',id);
  const d = await api('../../backend/services.php',{method:'POST',body:fd});
  toast(d.success ? `Service ${current==1?'disabled':'enabled'}.` : 'Failed.', d.success?'success':'error');
  if (d.success) { cache={}; renderServices(); }
}

async function deleteService(id) {
  if (!confirm('Delete this service? This cannot be undone.')) return;
  const fd = new FormData(); fd.append('action','delete'); fd.append('service_id',id);
  const d = await api('../../backend/services.php',{method:'POST',body:fd});
  toast(d.success ? 'Service deleted.' : (d.message||'Cannot delete — active bookings exist.'), d.success?'success':'error');
  if (d.success) { cache={}; renderServices(); }
}

async function renderPricing() {
  const d = await api('../../backend/services.php?action=get_all');
  const services = d.services || [];
  document.getElementById('content').innerHTML = `
  <div class="section-inner" style="max-width:700px">
    <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;overflow:hidden">
      <div class="table-header">
        <div class="table-title">Service Pricing</div>
        <div style="font-size:.7rem;color:var(--text-muted)">Edit prices inline, then save.</div>
      </div>
      <div style="padding:1.3rem">
        ${services.map(s => `
        <div style="display:flex;align-items:center;justify-content:space-between;padding:.8rem 0;border-bottom:1px solid var(--border-subtle)">
          <div>
            <div style="font-size:.85rem;color:var(--text-primary)">${s.name}</div>
            <div style="font-size:.67rem;color:var(--text-muted)">${s.duration_min} min · ${s.is_available==1?'Active':'Inactive'}</div>
          </div>
          <div style="display:flex;align-items:center;gap:.6rem">
            <span style="font-size:.75rem;color:var(--text-muted)">$</span>
            <input type="number" step="0.01" class="inp" id="price-${s.service_id}"
              value="${parseFloat(s.price).toFixed(2)}"
              style="width:90px;padding:.42rem .7rem;font-size:.82rem;text-align:right">
            <button class="btn btn-gold btn-sm" onclick="savePrice(${s.service_id})">Save</button>
          </div>
        </div>`).join('')}
      </div>
    </div>
  </div>`;
}

window.savePrice = async function(id) {
  const price = document.getElementById('price-'+id)?.value;
  if (!price || isNaN(price)) { toast('Enter a valid price.','error'); return; }
  const fd = new FormData(); fd.append('action','update_price');
  fd.append('service_id',id); fd.append('price',price);
  const d = await api('../../backend/services.php',{method:'POST',body:fd});
  toast(d.success?'Price updated.':(d.message||'Failed.'), d.success?'success':'error');
};

async function renderPayments() {
  const d = await api('../../backend/payment.php?action=get_all');
  const ps = d.payments || [];
  const rev     = ps.filter(p=>p.payment_status==='successful').reduce((t,p)=>t+parseFloat(p.amount),0);
  const refunded        = ps.filter(p=>p.payment_status==='refunded').reduce((t,p)=>t+parseFloat(p.amount),0);
  const refundRequested = ps.filter(p=>p.payment_status==='refund_requested').length;
  const failed          = ps.filter(p=>p.payment_status==='failed').length;

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="stats-grid">
      <div class="stat-card green"><div class="stat-label">Revenue</div>
        <div class="stat-value">$${rev.toFixed(0)}</div><div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div></div>
      <div class="stat-card gold"><div class="stat-label">Transactions</div>
        <div class="stat-value">${ps.filter(p=>p.payment_status==='successful').length}</div><div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></div></div>
      <div class="stat-card red"><div class="stat-label">Failed</div>
        <div class="stat-value">${failed}</div><div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></div></div>
      <div class="stat-card blue"><div class="stat-label">Refunded</div>
        <div class="stat-value">$${refunded.toFixed(0)}</div><div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 15h2a2 2 0 1 0 0-4h-3c-.6 0-1.1.2-1.4.6L3 17"></path><path d="m7 21 1.6-1.4c.3-.4.8-.6 1.4-.6h4a2 2 0 1 0 0-4h-3a2 2 0 1 1 0-4h2"></path><polyline points="9 11 12 14 15 11"></polyline></svg></div></div>
      ${refundRequested > 0 ? `<div class="stat-card" style="border-color:rgba(230,126,34,.3);background:rgba(230,126,34,.05)"><div class="stat-label" style="color:#e67e22">Refund Requests</div><div class="stat-value" style="color:#e67e22">${refundRequested}</div><div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></div></div>` : ''}
    </div>
    <div class="table-container">
      <div class="table-header">
        <div class="table-title">All Payments</div>
        <a class="btn btn-outline btn-sm" href="../../backend/reports.php?action=export_csv&type=revenue">Export CSV</a>
      </div>
      <table class="data-table"><thead><tr><th>#</th><th>Customer</th><th>Service</th><th>Amount</th><th>Method</th><th>Status</th><th>Ref</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>${ps.length ? ps.map(p => `
      <tr>
        <td style="color:var(--text-muted);font-size:.68rem">${p.payment_id}</td>
        <td style="color:var(--text-primary);font-size:.75rem">${escHtml(p.customer_name||'—')}</td>
        <td style="font-size:.73rem">${escHtml(p.service_name||'—')}</td>
        <td style="color:var(--accent)">$${parseFloat(p.amount).toFixed(2)}</td>
        <td style="font-size:.7rem;text-transform:capitalize">${(p.method||'—').replace(/_/g,' ')}</td>
        <td>${badgeHtml(p.payment_status)}</td>
        <td style="font-size:.65rem;color:var(--text-muted);max-width:90px;overflow:hidden;text-overflow:ellipsis">${escHtml(p.transaction_ref||'—')}</td>
        <td style="font-size:.7rem;color:var(--text-muted)">${escHtml(p.paid_at||'—')}</td>
        <td>${p.payment_status==='successful' ? `<button class="btn btn-danger btn-sm" onclick="issueRefund(${p.payment_id})">Issue Refund</button>` : p.payment_status==='refund_requested' ? `<button class="btn btn-gold btn-sm" onclick="issueRefund(${p.payment_id})">✓ Approve</button>` : '—'}</td>
      </tr>`).join('') : `<tr><td colspan="9"><div class="empty-state"><div class="empty-icon">💳</div>No payments.</div></td></tr>`}
      </tbody></table>
    </div>
  </div>`;
}

async function issueRefund(id) {
  if (!confirm('Issue a full refund for this payment?')) return;
  const fd = new FormData(); fd.append('action','refund'); fd.append('payment_id',id);
  const d = await api('../../backend/payment.php',{method:'POST',body:fd});
  toast(d.success?'Refund issued.':(d.message||'Failed.'), d.success?'success':'error');
  if (d.success) { cache={}; renderPayments(); loadRefundBadge(); }
}

async function renderReports() {
  const [rev, bk, svc] = await Promise.all([
    api('../../backend/reports.php?action=revenue_report'),
    api('../../backend/reports.php?action=bookings_report'),
    api('../../backend/reports.php?action=services_report'),
  ]);
  const monthly = rev.monthly || [];
  const byService = svc.services || [];
  const totalRev = monthly.reduce((t,m) => t+parseFloat(m.revenue||0),0);
  const totalRef = monthly.reduce((t,m) => t+parseFloat(m.refunded||0),0);
  const maxRev = Math.max(...monthly.map(m=>parseFloat(m.revenue||0)),1);

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.4rem">
      <div class="stat-card green"><div class="stat-label">Total Revenue</div>
        <div class="stat-value">$${totalRev.toFixed(0)}</div></div>
      <div class="stat-card red"><div class="stat-label">Refunded</div>
        <div class="stat-value">$${totalRef.toFixed(0)}</div></div>
      <div class="stat-card gold"><div class="stat-label">Net Revenue</div>
        <div class="stat-value">$${(totalRev-totalRef).toFixed(0)}</div></div>
    </div>
    <div class="two-col">
      <div class="table-container" >
        <div class="table-header">
          <div class="table-title">Monthly Revenue</div>
          <a class="btn btn-outline btn-sm" href="../../backend/reports.php?action=export_csv&type=revenue">Export</a>
        </div>
        <div style="padding:1.2rem 1.3rem">
          ${monthly.length ? `
          <div class="bar-chart" style="height:100px">
            ${monthly.slice(-7).map(m => {
              const pct = Math.round((parseFloat(m.revenue||0)/maxRev)*100);
              return `<div class="bar" style="height:${Math.max(pct,3)}%" title="$${parseFloat(m.revenue||0).toFixed(2)}">
                <div class="bar-label">${(m.month||'').slice(5)}</div>
              </div>`;
            }).join('')}
          </div>
          <table class="data-table" style="margin-top:1.5rem"><thead><tr><th>Month</th><th>Revenue</th><th>Txns</th><th>Failed</th></tr></thead>
          <tbody>${monthly.map(m=>`
          <tr>
            <td style="color:var(--text-primary)">${m.month}</td>
            <td style="color:var(--accent)">$${parseFloat(m.revenue||0).toFixed(2)}</td>
            <td>${m.transactions||0}</td>
            <td style="color:var(--danger)">${m.failed||0}</td>
          </tr>`).join('')}</tbody></table>` :
          '<div class="empty-state"><div class="empty-icon">📊</div>No revenue data.</div>'}
        </div>
      </div>
      <div class="table-container" >
        <div class="table-header">
          <div class="table-title">Revenue by Service</div>
          <a class="btn btn-outline btn-sm" href="../../backend/reports.php?action=export_csv&type=bookings">Bookings CSV</a>
        </div>
        <table class="data-table"><thead><tr><th>Service</th><th>Bookings</th><th>Revenue</th></tr></thead>
        <tbody>${byService.length ? byService.map(s=>`
        <tr>
          <td style="color:var(--text-primary)">${s.name}</td>
          <td>${s.total_bookings||0}</td>
          <td style="color:var(--accent)">$${parseFloat(s.total_revenue||0).toFixed(2)}</td>
        </tr>`).join('') :
        `<tr><td colspan="3"><div class="empty-state"><div class="empty-icon">📈</div>No data.</div></td></tr>`}
        </tbody></table>
      </div>
    </div>
  </div>`;
}

async function renderLogs() {
  const d = await api('../../backend/reports.php?action=activity_report');
  const logs = d.logs || d.activity || [];
  const freq = d.frequency || d.action_frequency || [];

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="two-col">
      <div class="table-container" >
        <div class="table-header">
          <div class="table-title">Activity Log</div>
          <div style="font-size:.68rem;color:var(--text-muted)">${logs.length} recent entries</div>
        </div>
        <div style="max-height:520px;overflow-y:auto">
          <table class="data-table"><thead><tr><th>Action</th><th>User</th><th>Description</th><th>IP</th><th>Time</th></tr></thead>
          <tbody>${logs.length ? logs.map(l => {
            const actionColors = {LOGIN:'var(--success)',LOGOUT:'var(--text-muted)',REGISTER:'var(--info)',
              LOGIN_FAILED:'var(--danger)',PASSWORD_RESET:'var(--warning)',PASSWORD_RESET_REQUEST:'var(--warning)'};
            const col = actionColors[l.action] || 'var(--text-muted)';
            return `<tr>
              <td><span style="font-size:.58rem;color:${col};font-weight:500;letter-spacing:.08em">${l.action}</span></td>
              <td style="font-size:.73rem;color:var(--text-primary)">${l.user_name||'Guest'}</td>
              <td style="font-size:.7rem;color:var(--text-muted);max-width:180px">${(l.description||'').substring(0,60)}</td>
              <td style="font-size:.65rem;color:var(--text-muted)">${l.ip_address||'—'}</td>
              <td style="font-size:.65rem;color:var(--text-muted);white-space:nowrap">${l.created_at}</td>
            </tr>`}).join('') :
            `<tr><td colspan="5"><div class="empty-state"><div class="empty-icon">🔍</div>No activity.</div></td></tr>`}
          </tbody></table>
        </div>
      </div>
      <div class="table-container" >
        <div class="table-header"><div class="table-title">Action Frequency</div></div>
        <div style="padding:1.2rem">
          ${freq.length ? freq.slice(0,10).map(f => {
            const maxCount = freq[0]?.count || 1;
            const pct = Math.round((f.count/maxCount)*100);
            return `<div style="margin-bottom:.8rem">
              <div style="display:flex;justify-content:space-between;font-size:.72rem;margin-bottom:.28rem">
                <span style="color:var(--text-secondary)">${f.action}</span>
                <span style="color:var(--text-muted)">${f.count}</span>
              </div>
              <div class="progress-bar-wrap"><div class="progress-bar-fill" style="width:${pct}%;background:var(--accent)"></div></div>
            </div>`;
          }).join('') : '<div class="empty-state"><div class="empty-icon">📊</div>No data.</div>'}
        </div>
      </div>
    </div>
  </div>`;
}

function openModal(title, body, buttons=[]) {
  document.getElementById('modalTitle').textContent = title;
  document.getElementById('modalBody').innerHTML = body;
  document.getElementById('modalFoot').innerHTML = buttons.map(b =>
    `<button class="btn ${b.cls}" onclick="${b.fn}">${b.label}</button>`
  ).join('');
  document.getElementById('modal').classList.add('open');
}
function closeModal() { document.getElementById('modal').classList.remove('open'); }
document.getElementById('modal').addEventListener('click', e => {
  if (e.target === document.getElementById('modal')) closeModal();
});

async function api(url, opts={}) {
  try {
    const r = await fetch(url, opts);
    const t = await r.text();
    const j = t.indexOf('{');
    return JSON.parse(j >= 0 ? t.slice(j) : '{}');
  } catch(_) { return {}; }
}
function escHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, ch => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  }[ch]));
}
function escAttr(value) {
  return escHtml(value);
}
function badgeHtml(value, fallback='pending') {
  const status = String(value || fallback);
  return `<span class="badge badge-${status}">${escHtml(status.replace(/_/g, ' '))}</span>`;
}
function fmtTime(t) {
  if (!t) return '—';
  const [h,m] = t.split(':'); const hr=parseInt(h);
  return `${hr%12||12}:${m} ${hr>=12?'PM':'AM'}`;
}
function toast(msg, type='success') {
  const el = document.createElement('div');
  el.className = `toast toast-${type}`; el.textContent = msg;
  document.body.appendChild(el); setTimeout(()=>el.remove(), 3200);
}
async function doLogout() {
  const fd = new FormData(); fd.append('action','logout');
  const d = await api('../../backend/auth.php',{method:'POST',body:fd});
  window.location.href = '../../index.php';
}
function toggleSidebar() {
  const s = document.getElementById('sidebar'), o = document.getElementById('overlay');
  s.classList.toggle('open'); o.style.display = s.classList.contains('open') ? 'block' : 'none';
}

async function renderBroadcast() {
  document.getElementById('content').innerHTML = `
  <div class="section-inner" style="max-width:580px">
    <div class="table-container" style="padding:1.8rem">
      <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.2em;text-transform:uppercase;margin-bottom:1.2rem">Compose Notification</div>
      <div id="broadAlert" style="display:none;margin-bottom:1rem;padding:.7rem 1rem;border-radius:6px;font-size:.78rem"></div>

      <div style="display:flex;flex-direction:column;gap:.9rem">
        <div style="display:flex;flex-direction:column;gap:.3rem">
          <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Recipients</label>
          <select id="broadTarget" class="inp" style="cursor:pointer">
            <option value="all">All Active Customers</option>
          </select>
        </div>
        <div style="display:flex;flex-direction:column;gap:.3rem">
          <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Title *</label>
          <input id="broadTitle" class="inp" type="text" placeholder="e.g. New Service Available" maxlength="120">
        </div>
        <div style="display:flex;flex-direction:column;gap:.3rem">
          <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Message *</label>
          <textarea id="broadMsg" class="inp" rows="4" placeholder="Write your message to customers…" style="resize:vertical;font-family:'DM Sans',sans-serif;font-size:.83rem;line-height:1.6"></textarea>
        </div>
        <div style="display:flex;flex-direction:column;gap:.3rem">
          <label style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase">Link (optional)</label>
          <input id="broadLink" class="inp" type="text" placeholder="e.g. frontend/customer/dashboard.php?section=browse">
        </div>
        <button class="btn btn-gold" style="margin-top:.4rem" onclick="sendBroadcast()" id="broadBtn">
          📢 Send Notification
        </button>
      </div>
    </div>
  </div>`;

  const d = await api('../../backend/reports.php?action=customers_report');
  const sel = document.getElementById('broadTarget');
  if (!sel) return;
  (d.customers || []).forEach(c => {
    const opt = document.createElement('option');
    opt.value = c.user_id;
    opt.textContent = c.full_name + ' (' + c.email + ')';
    sel.appendChild(opt);
  });
}

async function sendBroadcast() {
  const title  = document.getElementById('broadTitle').value.trim();
  const msg    = document.getElementById('broadMsg').value.trim();
  const target = document.getElementById('broadTarget').value;
  const link   = document.getElementById('broadLink').value.trim();
  const alert  = document.getElementById('broadAlert');
  const btn    = document.getElementById('broadBtn');

  if (!title || !msg) {
    alert.textContent = 'Title and message are required.';
  alert.style.cssText = `display:block;margin-bottom:1rem;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:var(--bg-tertiary);border:1px solid ${d.success?'var(--success)':'var(--danger)'};color:${d.success?'var(--success)':'var(--danger)'}`;
    return;
  }
  btn.disabled = true; btn.textContent = 'Sending…';

  const fd = new FormData();
  fd.append('action', 'broadcast');
  fd.append('title',  title);
  fd.append('message', msg);
  fd.append('target', target);
  fd.append('link',   link);

  const d = await api('../../backend/notifications.php', {method:'POST', body:fd});
  btn.disabled = false; btn.textContent = '📢 Send Notification';

  alert.textContent = d.message || (d.success ? 'Sent!' : 'Failed.');
  const alertBg = d.success ? 'rgba(34, 197, 94, 0.1)' : 'rgba(239, 68, 68, 0.1)';
  const alertBorder = d.success ? 'var(--success)' : 'var(--danger)';
  const alertColor = d.success ? 'var(--success)' : 'var(--danger)';
  alert.style.cssText = `display:block;margin-bottom:1rem;padding:.7rem 1rem;border-radius:6px;font-size:0.78rem;background:${alertBg};border:1px solid ${alertBorder};color:${alertColor}`;

  if (d.success) {
    document.getElementById('broadTitle').value = '';
    document.getElementById('broadMsg').value   = '';
    document.getElementById('broadLink').value  = '';
  }
}

async function showCustomerDetail(userId) {
  let drawer = document.getElementById('custDrawer');
  if (!drawer) {
    drawer = document.createElement('div');
    drawer.id = 'custDrawer';
    drawer.style.cssText = 'position:fixed;inset:0;z-index:9999;display:flex;align-items:flex-start;justify-content:flex-end';
    drawer.innerHTML = `
      <div onclick="closeCustDrawer()" style="position:absolute;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(2px)"></div>
      <div id="custDrawerPanel" style="position:relative;width:min(520px,95vw);height:100vh;background:var(--bg-secondary);border-left:1px solid var(--border-light);overflow-y:auto;transform:translateX(100%);transition:transform .3s ease">
        <div id="custDrawerContent" style="padding:1.8rem"></div>
      </div>`;
    document.body.appendChild(drawer);
    setTimeout(() => document.getElementById('custDrawerPanel').style.transform = 'translateX(0)', 10);
  }

  document.getElementById('custDrawerContent').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem">
      <div style="font-family:'Cormorant Garamond',serif;font-size:1.3rem;font-weight:300;color:var(--text-primary)">Customer Profile</div>
      <button onclick="closeCustDrawer()" style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:1.2rem">✕</button>
    </div>
    <div style="text-align:center;padding:1rem;color:var(--text-muted);font-size:.78rem">Loading customer profile…</div>`;

  const [rpt, bkgs] = await Promise.all([
    api('../../backend/reports.php?action=customers_report'),
    api('../../backend/booking.php?action=get_all'),
  ]);

  const customer = (rpt.customers||[]).find(c => c.user_id == userId);
  const bookings = (bkgs.bookings||[]).filter(b => b.customer_id == userId);
  if (!customer) { document.getElementById('custDrawerContent').innerHTML += '<p style="color:#e74c3c">Customer not found.</p>'; return; }

  const init = (customer.full_name||'?')[0].toUpperCase();
  const spent = parseFloat(customer.total_spent||0).toFixed(2);
  const customerName = escHtml(customer.full_name || '—');
  const customerEmail = escHtml(customer.email || '—');
  const customerPhone = customer.phone ? escHtml(customer.phone) : '';
  const profilePicture = customer.profile_picture ? escAttr(customer.profile_picture) : '';

  document.getElementById('custDrawerContent').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem">
      <div style="font-family:'Cormorant Garamond',serif;font-size:1.3rem;font-weight:300;color:var(--text-primary)">Customer Profile</div>
      <button onclick="closeCustDrawer()" style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:1.2rem">✕</button>
    </div>

    <div style="display:flex;align-items:center;gap:1rem;padding:1.2rem;background:var(--bg-elevated); backdrop-filter:blur(8px); border:1px solid var(--border-subtle);border-radius:10px;margin-bottom:1.2rem">
      <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent));display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:1.4rem;color:var(--bg-primary);font-weight:600;flex-shrink:0;overflow:hidden">
        ${profilePicture ? `<img src="${profilePicture}" style="width:100%;height:100%;object-fit:cover">` : init}
      </div>
      <div>
        <div style="font-size:1.05rem;color:var(--text-primary)">${customerName}</div>
        <div style="font-size:.72rem;color:var(--text-muted)">${customerEmail}</div>
        ${customerPhone ? `<div style="font-size:.72rem;color:var(--text-muted)">${customerPhone}</div>` : ''}
      </div>
      <span class="badge ${parseInt(customer.is_active)?'badge-active':'badge-inactive'}" style="margin-left:auto;font-size:.62rem">
        ${parseInt(customer.is_active)?'● Active':'○ Inactive'}
      </span>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.7rem;margin-bottom:1.2rem">
      <div style="background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:8px;padding:.9rem;text-align:center">
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;color:var(--text-primary)">${customer.total_bookings||0}</div>
        <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.12em;text-transform:uppercase">Bookings</div>
      </div>
      <div style="background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:8px;padding:.9rem;text-align:center">
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;color:var(--success)">${customer.completed_bookings||0}</div>
        <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.12em;text-transform:uppercase">Completed</div>
      </div>
      <div style="background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:8px;padding:.9rem;text-align:center">
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;color:var(--accent)">$${spent}</div>
        <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.12em;text-transform:uppercase">Total Spent</div>
      </div>
    </div>

    <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;margin-bottom:.7rem">Booking History</div>
    ${bookings.length === 0
      ? `<div style="font-size:.78rem;color:var(--text-muted);padding:.8rem 0">No bookings yet.</div>`
      : bookings.slice(0,8).map(b => `
        <div style="display:flex;align-items:center;justify-content:space-between;padding:.7rem 0;border-bottom:1px solid rgba(255,255,255,.04);gap:.5rem;flex-wrap:wrap">
          <div>
            <div style="font-size:.8rem;color:var(--text-primary)">${escHtml(b.service_name||'—')}</div>
            <div style="font-size:.68rem;color:var(--text-muted)">${escHtml(b.booking_date||'—')} · ${escHtml((b.booking_time||'').slice(0,5))}</div>
          </div>
          ${badgeHtml(b.status)}
        </div>`).join('')}
    ${bookings.length > 8 ? `<div style="font-size:.7rem;color:var(--text-muted);margin-top:.5rem">+ ${bookings.length-8} more bookings</div>` : ''}

    <div style="display:flex;gap:.7rem;margin-top:1.5rem;flex-wrap:wrap">
      <button class="btn ${parseInt(customer.is_active)?'btn-danger':'btn-success'} btn-sm"
              onclick="closeCustDrawer(); toggleCustomer(${customer.user_id},${customer.is_active})">
        ${parseInt(customer.is_active)?'Deactivate Account':'Activate Account'}
      </button>
    </div>`;
}

function closeCustDrawer() {
  const panel = document.getElementById('custDrawerPanel');
  if (panel) {
    panel.style.transform = 'translateX(100%)';
    setTimeout(() => document.getElementById('custDrawer')?.remove(), 300);
  }
}


window.loadStaffOpts = async function(btn, currentId) {
  const sel = document.getElementById('staffAssignSel');
  if (!sel) return;
  sel.innerHTML = '<option value="">— Unassigned —</option>';
  const d = await api('../../backend/staff.php?action=get_all&active_only=1');
  (d.staff||[]).forEach(s => {
    const opt = new Option(s.full_name + (s.speciality?' ('+s.speciality+')':''), s.staff_id);
    if (s.staff_id == currentId) opt.selected = true;
    sel.appendChild(opt);
  });
};

async function renderStaff() {
  const d = await api('../../backend/staff.php?action=get_all');
  const staff = d.staff || [];

  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div style="display:flex;justify-content:flex-end;margin-bottom:1.2rem">
      <button class="btn btn-gold" onclick="openAddStaff()">+ Add Technician</button>
    </div>
    ${staff.length ? `
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1rem">
      ${staff.map(s => `
      <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;padding:1.3rem">
        <div style="display:flex;align-items:center;gap:.85rem;margin-bottom:1rem">
          <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,rgba(201,168,76,.2),rgba(201,168,76,.08));display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0">
            ${s.avatar ? `<img src="${s.avatar}" style="width:100%;height:100%;object-fit:cover;border-radius:50%">` : '👷'}
          </div>
          <div>
            <div style="font-size:.9rem;color:var(--text-primary);font-weight:500">${s.full_name}</div>
            <div style="font-size:.7rem;color:var(--accent)">${s.speciality||'General'}</div>
          </div>
          <span class="badge badge-${s.is_active==1?'confirmed':'cancelled'}" style="margin-left:auto">${s.is_active==1?'Active':'Inactive'}</span>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.5rem;margin-bottom:1rem">
          <div style="background:var(--bg-tertiary);border-radius:5px;padding:.6rem;text-align:center">
            <div style="font-size:1.1rem;color:var(--accent);font-weight:500">${s.total_assignments||0}</div>
            <div style="font-size:.6rem;color:var(--text-muted)">Total</div>
          </div>
          <div style="background:var(--bg-tertiary);border-radius:5px;padding:.6rem;text-align:center">
            <div style="font-size:1.1rem;color:#64b4ff;font-weight:500">${s.active_jobs||0}</div>
            <div style="font-size:.6rem;color:var(--text-muted)">Active</div>
          </div>
          <div style="background:var(--bg-tertiary);border-radius:5px;padding:.6rem;text-align:center">
            <div style="font-size:1.1rem;color:#2ecc71;font-weight:500">${s.completed_jobs||0}</div>
            <div style="font-size:.6rem;color:var(--text-muted)">Done</div>
          </div>
        </div>
        ${s.email ? `<div style="font-size:.72rem;color:var(--text-muted);margin-bottom:.25rem">✉ ${s.email}</div>` : ''}
        ${s.phone ? `<div style="font-size:.72rem;color:var(--text-muted);margin-bottom:.8rem">📞 ${s.phone}</div>` : ''}
        <div style="display:flex;gap:0.5rem;align-items:center;min-height:50px">
          <button class="btn btn-outline btn-sm" onclick="openEditStaff(${s.staff_id})">Edit</button>
          <button class="btn btn-outline btn-sm" onclick="toggleStaff(${s.staff_id})">${s.is_active==1?'Deactivate':'Activate'}</button>
          <button class="btn btn-danger btn-sm" onclick="window.deleteStaff(${s.staff_id},this.getAttribute('data-n'))" data-n="${s.full_name}" style="margin-left:auto">Remove</button>
        </div>
      </div>`).join('')}
    </div>` : `<div class="empty-state"><div class="empty-icon">👷</div>No technicians yet. Add your first team member.</div>`}
  </div>`;
}

function openAddStaff() {
  openModal('Add Technician', staffForm({}), [
    {label:'Add Technician', cls:'btn-gold',    fn:'saveStaff(0)'},
    {label:'Cancel',         cls:'btn-outline', fn:'closeModal()'}
  ]);
}

window.openEditStaff = async function(id) {
  const d = await api(`../../backend/staff.php?action=get_one&staff_id=${id}`);
  const s = d.staff || {};
  openModal('Edit Technician', staffForm(s), [
    {label:'Save Changes', cls:'btn-gold',    fn:`saveStaff(${id})`},
    {label:'Cancel',       cls:'btn-outline', fn:'closeModal()'}
  ]);
};

function staffForm(s) {
  const f = (id,label,val='',type='text',ph='') =>
    `<div class="form-row"><label class="lbl">${label}</label>
     <input class="inp" id="sf_${id}" type="${type}" value="${val}" placeholder="${ph}"></div>`;
  return `
    ${f('name',    'Full Name *',    s.full_name  ||'', 'text', 'Jane Smith')}
    ${f('email',   'Email',          s.email      ||'', 'email','jane@autonova.com')}
    ${f('phone',   'Phone',          s.phone      ||'', 'text', '+1-555-0100')}
    ${f('special', 'Speciality',     s.speciality ||'', 'text', 'Brakes & Tires')}
    <div class="form-row"><label class="lbl">Bio</label>
    <textarea class="txtarea" id="sf_bio" style="min-height:60px">${s.bio||''}</textarea></div>`;
}

window.saveStaff = async function(id) {
  const fd = new FormData();
  fd.append('action', id ? 'update' : 'create');
  if (id) fd.append('staff_id', id);
  ['name','email','phone','special','bio'].forEach(k => {
    const el = document.getElementById('sf_'+k);
    if (el) fd.append(k==='special'?'speciality':k==='name'?'full_name':k, el.value);
  });
  const d = await api('../../backend/staff.php',{method:'POST',body:fd});
  toast(d.message||'Saved.', d.success?'success':'error');
  if (d.success) { closeModal(); cache={}; renderStaff(); }
};

window.toggleStaff = async function(id) {
  const fd = new FormData(); fd.append('action','toggle'); fd.append('staff_id',id);
  const d = await api('../../backend/staff.php',{method:'POST',body:fd});
  toast(d.message||'Done.', d.success?'success':'error');
  if (d.success) { cache={}; renderStaff(); }
};

window.deleteStaff = async function(id,name) {
  if (!confirm(`Remove "${name}" from the team? This cannot be undone.`)) return;
  const fd = new FormData(); fd.append('action','delete'); fd.append('staff_id',id);
  const d = await api('../../backend/staff.php',{method:'POST',body:fd});
  toast(d.message||'Done.', d.success?'success':'error');
  if (d.success) { cache={}; renderStaff(); }
};

window.assignStaff = async function(bookingId) {
  const staffId = document.getElementById('staffAssignSel')?.value || '';
  const fd = new FormData();
  fd.append('action','assign'); fd.append('booking_id',bookingId);
  if (staffId) fd.append('staff_id',staffId);
  const d = await api('../../backend/staff.php',{method:'POST',body:fd});
  toast(d.message||'Done.', d.success?'success':'error');
  if (d.success) {
    cache = {};
    closeModal();
    renderBookings();
  }
};

async function renderReviews() {
  let filter = 'pending';

  async function load() {
    const d = await api(`../../backend/reviews.php?action=get_all&status=${filter}`);
    const reviews = d.reviews || [];

    document.getElementById('content').innerHTML = `
    <div class="section-inner">
      <div style="display:flex;gap:0.5rem;align-items:center;min-height:50px;margin-bottom:1.2rem">
        ${['pending','approved','rejected','all'].map(s =>
          `<button class="btn ${s===filter?'btn-gold':'btn-outline'} btn-sm" onclick="window.revFilter('${s}')">${s.charAt(0).toUpperCase()+s.slice(1)}</button>`
        ).join('')}
      </div>
      ${reviews.length ? `
      <div style="display:flex;flex-direction:column;gap:.75rem">
        ${reviews.map(r => `
        <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;padding:1.2rem">
          <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap">
            <div style="flex:1">
              <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.4rem">
                <span style="color:var(--accent);font-size:.9rem">${'★'.repeat(r.rating)}${'☆'.repeat(5-r.rating)}</span>
                ${badgeHtml(r.status)}
              </div>
              <div style="font-size:.85rem;color:rgba(255,255,255,.8);line-height:1.6;margin-bottom:.6rem">${r.comment ? escHtml(r.comment) : '<em style="opacity:.5">No comment</em>'}</div>
              <div style="font-size:.7rem;color:var(--text-muted)">
                <strong style="color:var(--text-primary)">${escHtml(r.reviewer_name)}</strong> · ${escHtml(r.service_name)} · ${escHtml(r.booking_date)}
              </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:.4rem;flex-shrink:0">
              ${r.status!=='approved'  ? `<button class="btn btn-success btn-sm" onclick="reviewAction(${r.review_id},'approve')">Approve</button>` : ''}
              ${r.status!=='rejected'  ? `<button class="btn btn-danger  btn-sm" onclick="reviewAction(${r.review_id},'reject')">Reject</button>`  : ''}
              <button class="btn btn-outline btn-sm" onclick="reviewAction(${r.review_id},'delete')">Delete</button>
            </div>
          </div>
        </div>`).join('')}
      </div>` : `<div class="empty-state"><div class="empty-icon">⭐</div>No ${filter} reviews.</div>`}
    </div>`;

    const pendingCount = filter === 'pending' ? reviews.length : null;
    if (pendingCount !== null) {
      const badge = document.getElementById('pendingRevBadge');
      if (badge) { badge.textContent = pendingCount; badge.style.display = pendingCount > 0 ? 'inline' : 'none'; }
    }
  }

  window.revFilter = f => { filter = f; load(); };

  await load();

  loadPendingRevBadge();
}

async function loadPendingRevBadge() {
  const d = await api('../../backend/reviews.php?action=get_all&status=pending');
  const count = (d.reviews||[]).length;
  const badge = document.getElementById('pendingRevBadge');
  if (badge) { badge.textContent = count; badge.style.display = count > 0 ? 'inline' : 'none'; }
}

window.reviewAction = async function(id, action) {
  if (action === 'delete' && !confirm('Delete this review permanently?')) return;
  const fd = new FormData(); fd.append('action',action); fd.append('review_id',id);
  const d = await api('../../backend/reviews.php',{method:'POST',body:fd});
  toast(d.message||'Done.', d.success?'success':'error');
  if (d.success) { cache={}; renderReviews(); }
};

async function renderSettings() {
  document.getElementById('content').innerHTML = `
  <div class="section-inner" style="max-width:680px">
    <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:10px;overflow:hidden">
      
      <div style="padding:1.4rem 1.8rem;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;background:var(--bg-elevated)">
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.1rem;font-weight:300;color:var(--text-primary)">
          Account Settings
        </div>
        <div style="font-size:.62rem;color:var(--accent);letter-spacing:.2em;text-transform:uppercase">Administrator</div>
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
              <input class="inp" type="email" value="<?= $_SESSION['email'] ?>" disabled style="opacity:.5;cursor:not-allowed">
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

  const d = await api('../../backend/auth.php', {method:'POST', body:fd});

  if (d.success) {
    alert.textContent = '✓ Profile updated successfully.';
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:rgba(46,204,113,.1);border:1px solid rgba(46,204,113,.3);color:#2ecc71';
    document.querySelector('.u-name').textContent = name;
    setTimeout(() => alert.style.display = 'none', 3000);
  } else {
    alert.textContent = d.message || 'Failed to update. Please try again.';
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:var(--bg-tertiary);border:1px solid var(--danger);color:var(--danger)';
  }

  btn.disabled = false;
  btn.textContent = 'Save Profile';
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
    alert.textContent = 'Please fill in all fields.';
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:var(--bg-tertiary);border:1px solid var(--danger);color:var(--danger)';
    return;
  }
  if (n1 !== n2) {
    alert.textContent = 'New passwords do not match.';
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:var(--bg-tertiary);border:1px solid var(--danger);color:var(--danger)';
    return;
  }

  const fd = new FormData();
  fd.append('action', 'change_password');
  fd.append('current_password', cur);
  fd.append('new_password', n1);
  fd.append('confirm_password', n2);

  const d = await api('../../backend/auth.php', { method: 'POST', body: fd });
  if (d.success) {
    toast('Password changed successfully!', 'success');
    closeModal();
  } else {
    alert.textContent = d.message || 'Failed to change password.';
    alert.style.cssText = 'display:block;padding:.7rem 1rem;border-radius:6px;font-size:.78rem;background:var(--bg-tertiary);border:1px solid var(--danger);color:var(--danger)';
  }
}

</script>
<script src="../assets/js/theme.js"></script>
</body>
</html>
