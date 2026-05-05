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
    <a href="overview.php" class="nav-item<?= $currentPage === 'overview' ? ' active' : '' ?>">
      <span class="ni">⊞</span> Dashboard
    </a>
    <div class="nav-section">Bookings</div>
    <a href="bookings.php" class="nav-item<?= $currentPage === 'bookings' ? ' active' : '' ?>" id="ni-bookings">
      <span class="ni">📋</span> Manage Bookings
      <span class="badge-dot" id="pendingBadge" style="display:none">0</span>
    </a>
    <div class="nav-section">Management</div>
    <a href="customers.php" class="nav-item<?= $currentPage === 'customers' ? ' active' : '' ?>">
      <span class="ni">👥</span> Manage Customers
    </a>
    <a href="services.php" class="nav-item<?= $currentPage === 'services' ? ' active' : '' ?>">
      <span class="ni">🔧</span> Manage Services
    </a>
    <a href="pricing.php" class="nav-item<?= $currentPage === 'pricing' ? ' active' : '' ?>">
      <span class="ni">💰</span> Set Service Pricing
    </a>
    <div class="nav-section">Finance</div>
    <a href="payments.php" class="nav-item<?= $currentPage === 'payments' ? ' active' : '' ?>" id="ni-payments">
      <span class="ni">💳</span> Payments
      <span id="refundBadge" style="margin-left:auto;background:#e67e22;color:#fff;font-size:.58rem;font-weight:700;padding:.1rem .4rem;border-radius:10px;display:none">0</span>
    </a>
    <a href="reports.php" class="nav-item<?= $currentPage === 'reports' ? ' active' : '' ?>">
      <span class="ni">📊</span> Generate Reports
    </a>
    <div class="nav-section">Security</div>
    <a href="logs.php" class="nav-item<?= $currentPage === 'logs' ? ' active' : '' ?>">
      <span class="ni">🔍</span> Monitor Activities
    </a>
    <a href="broadcast.php" class="nav-item<?= $currentPage === 'broadcast' ? ' active' : '' ?>">
      <span class="ni">📢</span> Send Notification
    </a>
    <a href="staff.php" class="nav-item<?= $currentPage === 'staff' ? ' active' : '' ?>">
      <span class="ni">👷</span> Staff / Technicians
    </a>
    <a href="reviews.php" class="nav-item<?= $currentPage === 'reviews' ? ' active' : '' ?>" id="ni-reviews">
      <span class="ni">⭐</span> Reviews
      <span id="pendingRevBadge" style="margin-left:auto;background:var(--accent);color:var(--navy);font-size:.58rem;font-weight:700;padding:.1rem .4rem;border-radius:10px;display:none">0</span>
    </a>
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
        <div class="tb-title" id="tbTitle"><?= $pageTitle ?? 'Dashboard' ?></div>
        <div class="tb-sub" id="tbSub"></div>
      </div>
    </div>
    <div style="font-size:.72rem;color:var(--muted)">Logged in as <span style="color:var(--accent2)"><?= $name ?></span></div>
  </header>
  <div class="content" id="content">
