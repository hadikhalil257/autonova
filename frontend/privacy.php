<?php
require_once __DIR__ . '/../backend/config.php';
$loggedIn = isLoggedIn();
$dash = $loggedIn ? (isAdmin() ? 'admin/dashboard.php' : 'customer/dashboard.php') : '../index.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Privacy Policy — Autonova</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
<style>

*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg-primary);font-family:'DM Sans',sans-serif;color:var(--text-secondary);min-height:100vh;line-height:1.7}
.topnav{background:var(--bg-elevated);backdrop-filter:blur(10px);border-bottom:1px solid var(--border-subtle);padding:.95rem 2rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
.nav-brand{font-family:'Cormorant Garamond',serif;font-size:1.4rem;font-weight:300;color:var(--text-primary);letter-spacing:.1em;text-decoration:none}
.nav-back{font-size:.75rem;color:var(--text-muted);text-decoration:none;transition:color .2s}
.nav-back:hover{color:var(--accent)}

        .hero {
            position: relative;
            min-height: 400px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 5rem 2rem;
            overflow: hidden;
            background: var(--bg-primary);
        }
        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 0;
            pointer-events: none;
        }
        [data-theme="dark"] .hero::before {
            background: 
                radial-gradient(ellipse 70% 60% at 50% 0%, #131d30 0%, transparent 75%),
                radial-gradient(ellipse 50% 70% at 80% 50%, #0e1824 0%, transparent 60%),
                var(--bg-primary);
        }
        [data-theme="light"] .hero::before {
            background: 
                
                
                var(--bg-primary);
        }
        .hero-content { position: relative; z-index: 1; }
    
.hero-eyebrow{font-size:.62rem;color:var(--accent);letter-spacing:.35em;text-transform:uppercase;margin-bottom:1rem}
.hero-title{font-family:'Cormorant Garamond',serif;font-size:2.8rem;font-weight:300;color:var(--text-primary);margin-bottom:.8rem}
.hero-sub{font-size:.83rem;color:var(--text-muted);max-width:500px;margin:0 auto}
.hero-meta{display:flex;align-items:center;justify-content:center;gap:1.5rem;margin-top:1.5rem;flex-wrap:wrap}
.hero-meta span{font-size:.7rem;color:var(--text-muted)}
.container{max-width:780px;margin:0 auto;padding:3rem 1.5rem 5rem}
.toc{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-left:3px solid var(--accent);border-radius:8px;padding:1.4rem 1.6rem;margin-bottom:2.5rem}
.toc-title{font-size:.62rem;color:var(--accent);letter-spacing:.25em;text-transform:uppercase;margin-bottom:.9rem}
.toc-list{list-style:none;display:flex;flex-direction:column;gap:.35rem}
.toc-list a{font-size:.78rem;color:var(--text-muted);text-decoration:none;transition:color .2s}
.toc-list a:hover{color:var(--accent)}
.section{margin-bottom:2.5rem;scroll-margin-top:80px}
.section-num{font-size:.58rem;color:var(--accent);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.4rem}
.section-title{font-family:'Cormorant Garamond',serif;font-size:1.45rem;font-weight:300;color:var(--text-primary);margin-bottom:.9rem;padding-bottom:.7rem;border-bottom:1px solid var(--border-subtle)}
.section p{font-size:.85rem;color:var(--text-secondary);margin-bottom:.8rem}
.section ul{padding-left:1.4rem;margin-bottom:.8rem}
.section li{font-size:.85rem;color:var(--text-secondary);margin-bottom:.4rem}
.data-table{width:100%;border-collapse:collapse;margin:.9rem 0;font-size:.8rem}
.data-table th{background:var(--bg-tertiary);color:var(--text-muted);font-weight:500;letter-spacing:.1em;text-transform:uppercase;font-size:.62rem;padding:.65rem .9rem;text-align:left}
.data-table td{padding:.65rem .9rem;border-bottom:1px solid var(--border-subtle);color:var(--text-secondary);vertical-align:top}
.data-table tr:last-child td{border-bottom:none}
.data-table td:first-child{color:#e2e8f0;white-space:nowrap}
.highlight-box{background:var(--bg-secondary);border:1px solid rgba(201,168,76,.12);border-radius:6px;padding:1rem 1.2rem;margin:.8rem 0;font-size:.82rem;color:var(--text-muted)}
.highlight-box strong{color:var(--accent)}
.rights-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:.7rem;margin:.9rem 0}
.right-card{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:7px;padding:.9rem 1rem}
.right-card .ri{font-size:1.2rem;margin-bottom:.4rem}
.right-card .rt{font-size:.78rem;color:var(--text-primary);font-weight:400;margin-bottom:.25rem}
.right-card .rd{font-size:.7rem;color:var(--text-muted)}
.footer-note{text-align:center;padding:2rem;border-top:1px solid var(--border-subtle);font-size:.75rem;color:var(--text-muted)}
.footer-note a{color:var(--accent);text-decoration:none}
@media(max-width:600px){.hero-title{font-size:2rem}.container{padding:2rem 1rem 4rem}.rights-grid{grid-template-columns:1fr}}
</style>
</head>
<body>

<nav class="topnav">
  <a href="<?= $dash ?>" class="nav-brand">AUTONOVA</a>
  <a href="<?= $dash ?>" class="nav-back">← <?= $loggedIn ? 'Back to Dashboard' : 'Back to Home' ?></a>
</nav>

<div class="hero"><div class="hero-content">
  <div class="hero-eyebrow">Legal</div>
  <h1 class="hero-title">Privacy Policy</h1>
  <p class="hero-sub">We take your privacy seriously. This policy explains exactly what data we collect, why we collect it, and how it is protected.</p>
  <div class="hero-meta">
    <span>📅 Effective: January 1, 2025</span>
    <span>🔄 Last updated: March 1, 2025</span>
  </div>
</div></div>

<div class="container">

  <div class="toc">
    <div class="toc-title">Contents</div>
    <ul class="toc-list">
      <li><a href="#p1">→ 1. Information We Collect</a></li>
      <li><a href="#p2">→ 2. How We Use Your Data</a></li>
      <li><a href="#p3">→ 3. Data Storage & Security</a></li>
      <li><a href="#p4">→ 4. Cookies & Sessions</a></li>
      <li><a href="#p5">→ 5. Sharing of Information</a></li>
      <li><a href="#p6">→ 6. Your Rights</a></li>
      <li><a href="#p7">→ 7. Data Retention</a></li>
      <li><a href="#p8">→ 8. Children's Privacy</a></li>
      <li><a href="#p9">→ 9. Changes to This Policy</a></li>
      <li><a href="#p10">→ 10. Contact & DPO</a></li>
    </ul>
  </div>

  <div class="section" id="p1">
    <div class="section-num">Section 01</div>
    <div class="section-title">Information We Collect</div>
    <p>We collect information you provide directly, as well as information generated by your use of our platform.</p>
    <table class="data-table">
      <thead><tr><th>Data Type</th><th>What We Collect</th><th>When</th></tr></thead>
      <tbody>
        <tr><td>Account Data</td><td>Full name, email address, phone number, encrypted password</td><td>Registration</td></tr>
        <tr><td>Booking Data</td><td>Service selected, appointment date/time, vehicle notes</td><td>Booking creation</td></tr>
        <tr><td>Payment Data</td><td>Transaction reference, amount, payment method type — we never store raw card numbers</td><td>Payment</td></tr>
        <tr><td>Usage Data</td><td>Actions performed (login, logout, booking), timestamps, IP address</td><td>Continuously</td></tr>
        <tr><td>Session Data</td><td>Session token stored in a secure HTTP-only cookie</td><td>Login</td></tr>
      </tbody>
    </table>
    <p>We do not collect sensitive data such as national ID numbers, biometric data, or financial account numbers.</p>
  </div>

  <div class="section" id="p2">
    <div class="section-num">Section 02</div>
    <div class="section-title">How We Use Your Data</div>
    <p>Your data is used exclusively for the following purposes:</p>
    <ul>
      <li>Creating and managing your account and bookings</li>
      <li>Processing payments and issuing receipts</li>
      <li>Sending service confirmation and status updates</li>
      <li>Providing customer support and resolving disputes</li>
      <li>Improving the platform through anonymised usage analytics</li>
      <li>Complying with legal obligations and fraud prevention</li>
      <li>Monitoring platform security via activity logs</li>
    </ul>
    <div class="highlight-box"><strong>We do not sell your data.</strong> We do not use your data for advertising or share it with marketing third parties.</div>
  </div>

  <div class="section" id="p3">
    <div class="section-num">Section 03</div>
    <div class="section-title">Data Storage & Security</div>
    <p>Your data is stored in a secure MySQL database. We implement the following security measures:</p>
    <ul>
      <li><strong style="color:#e2e8f0">Password Hashing:</strong> All passwords are hashed using bcrypt (cost factor 12) — they are never stored in plaintext.</li>
      <li><strong style="color:#e2e8f0">Prepared Statements:</strong> All database queries use parameterised statements to prevent SQL injection.</li>
      <li><strong style="color:#e2e8f0">Session Security:</strong> Sessions use HTTP-only cookies with strict mode enabled.</li>
      <li><strong style="color:#e2e8f0">Access Control:</strong> Role-based access ensures customers cannot access admin data and vice versa.</li>
      <li><strong style="color:#e2e8f0">Activity Logging:</strong> All login attempts, password resets, and administrative actions are logged with IP addresses.</li>
    </ul>
    <p>While we employ industry-standard safeguards, no system is completely impenetrable. We encourage you to use a strong, unique password and to log out when using shared devices.</p>
  </div>

  <div class="section" id="p4">
    <div class="section-num">Section 04</div>
    <div class="section-title">Cookies & Sessions</div>
    <p>Autonova uses only essential cookies necessary to operate the platform. We do not use tracking, advertising, or analytics cookies.</p>
    <table class="data-table">
      <thead><tr><th>Cookie</th><th>Purpose</th><th>Duration</th></tr></thead>
      <tbody>
        <tr><td>PHPSESSID</td><td>Maintains your login session securely</td><td>Browser session</td></tr>
      </tbody>
    </table>
    <p>You can disable cookies in your browser settings; however, this will prevent you from logging into the platform.</p>
  </div>

  <div class="section" id="p5">
    <div class="section-num">Section 05</div>
    <div class="section-title">Sharing of Information</div>
    <p>We do not sell, rent, or trade your personal information. We may share limited data only in the following circumstances:</p>
    <ul>
      <li><strong style="color:#e2e8f0">Service Providers:</strong> Third-party payment processors who are bound by strict confidentiality agreements.</li>
      <li><strong style="color:#e2e8f0">Legal Requirements:</strong> When required by law, court order, or governmental authority.</li>
      <li><strong style="color:#e2e8f0">Business Transfers:</strong> In the event of a merger or acquisition, with prior notice to users.</li>
    </ul>
    <p>In all cases, we share only the minimum data necessary for the specific purpose.</p>
  </div>

  <div class="section" id="p6">
    <div class="section-num">Section 06</div>
    <div class="section-title">Your Rights</div>
    <p>Depending on your jurisdiction, you may have the following rights regarding your personal data:</p>
    <div class="rights-grid">
      <div class="right-card"><div class="ri">👁</div><div class="rt">Access</div><div class="rd">Request a copy of all data we hold about you</div></div>
      <div class="right-card"><div class="ri">✏️</div><div class="rt">Rectification</div><div class="rd">Correct inaccurate or incomplete data</div></div>
      <div class="right-card"><div class="ri">🗑</div><div class="rt">Erasure</div><div class="rd">Request deletion of your account and personal data</div></div>
      <div class="right-card"><div class="ri">⏸</div><div class="rt">Restriction</div><div class="rd">Request we limit processing of your data</div></div>
      <div class="right-card"><div class="ri">📦</div><div class="rt">Portability</div><div class="rd">Receive your data in a machine-readable format</div></div>
      <div class="right-card"><div class="ri">🚫</div><div class="rt">Objection</div><div class="rd">Object to processing based on legitimate interests</div></div>
    </div>
    <p>To exercise any of these rights, contact us at <a href="mailto:privacy@autonova.com" style="color:var(--accent)">privacy@autonova.com</a>. We will respond within 30 days.</p>
  </div>

  <div class="section" id="p7">
    <div class="section-num">Section 07</div>
    <div class="section-title">Data Retention</div>
    <p>We retain your data only as long as necessary:</p>
    <ul>
      <li><strong style="color:#e2e8f0">Account data:</strong> Retained for the duration of your account, plus 2 years after closure</li>
      <li><strong style="color:#e2e8f0">Booking & payment records:</strong> Retained for 7 years for legal and accounting compliance</li>
      <li><strong style="color:#e2e8f0">Activity logs:</strong> Retained for 12 months then automatically purged</li>
    </ul>
    <p>You may request early deletion of non-essential data at any time.</p>
  </div>

  <div class="section" id="p8">
    <div class="section-num">Section 08</div>
    <div class="section-title">Children's Privacy</div>
    <p>Autonova is not intended for use by individuals under the age of 18. We do not knowingly collect personal information from minors. If you believe a minor has created an account, please contact us and we will promptly delete the account and all associated data.</p>
  </div>

  <div class="section" id="p9">
    <div class="section-num">Section 09</div>
    <div class="section-title">Changes to This Policy</div>
    <p>We may update this Privacy Policy periodically. When we make material changes, we will notify you via email and display a prominent notice in your dashboard at least 14 days before changes take effect. The "Last updated" date at the top of this page will always reflect the most recent revision.</p>
  </div>

  <div class="section" id="p10">
    <div class="section-num">Section 10</div>
    <div class="section-title">Contact & Data Protection</div>
    <p>For any privacy-related queries, data requests, or concerns:</p>
    <div class="highlight-box">
      <strong>Data Protection Contact</strong><br>
      Email: <a href="mailto:privacy@autonova.com" style="color:var(--accent)">privacy@autonova.com</a><br>
      Address: Beirut, Lebanon<br>
      Response time: Within 30 business days
    </div>
  </div>

</div>

<div class="footer-note">
  © <?= date('Y') ?> Autonova. All rights reserved. &nbsp;·&nbsp;
  <a href="terms.php">Terms of Service</a> &nbsp;·&nbsp;
  <a href="faq.php">FAQ</a> &nbsp;·&nbsp;
  <a href="<?= $dash ?>">Back to <?= $loggedIn ? 'Dashboard' : 'Home' ?></a>
</div>

<script src="assets/js/theme.js"></script>
</body>
</html>
