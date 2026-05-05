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
<title>Terms of Service — Autonova</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
<style>

*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg-primary);font-family:'DM Sans',sans-serif;color:var(--text-secondary);min-height:100vh;line-height:1.7}
.topnav{background:var(--bg-elevated);backdrop-filter:blur(10px);border-bottom:1px solid var(--border-subtle);padding:.95rem 2rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
.nav-brand{font-family:'Cormorant Garamond',serif;font-size:1.4rem;font-weight:300;color:var(--text-primary);letter-spacing:.1em;text-decoration:none}
.nav-back{font-size:.75rem;color:var(--text-muted);text-decoration:none;transition:color .2s;display:flex;align-items:center;gap:.4rem}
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
.hero-title{font-family:'Cormorant Garamond',serif;font-size:2.8rem;font-weight:300;color:var(--text-primary);letter-spacing:.03em;margin-bottom:.8rem}
.hero-sub{font-size:.83rem;color:var(--text-muted);max-width:480px;margin:0 auto}
.hero-meta{display:flex;align-items:center;justify-content:center;gap:1.5rem;margin-top:1.5rem;flex-wrap:wrap}
.hero-meta span{font-size:.7rem;color:var(--text-muted);display:flex;align-items:center;gap:.35rem}
.container{max-width:780px;margin:0 auto;padding:3rem 1.5rem 5rem}
.toc{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-left:3px solid var(--accent);border-radius:8px;padding:1.4rem 1.6rem;margin-bottom:2.5rem}
.toc-title{font-size:.62rem;color:var(--accent);letter-spacing:.25em;text-transform:uppercase;margin-bottom:.9rem}
.toc-list{list-style:none;display:flex;flex-direction:column;gap:.35rem}
.toc-list a{font-size:.78rem;color:var(--text-muted);text-decoration:none;transition:color .2s;display:flex;align-items:center;gap:.5rem}
.toc-list a:hover{color:var(--accent)}
.section{margin-bottom:2.5rem;scroll-margin-top:80px}
.section-num{font-size:.58rem;color:var(--accent);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.4rem}
.section-title{font-family:'Cormorant Garamond',serif;font-size:1.45rem;font-weight:300;color:var(--text-primary);margin-bottom:.9rem;padding-bottom:.7rem;border-bottom:1px solid var(--border-subtle)}
.section p{font-size:.85rem;color:var(--text-secondary);margin-bottom:.8rem}
.section ul,.section ol{padding-left:1.4rem;margin-bottom:.8rem}
.section li{font-size:.85rem;color:var(--text-secondary);margin-bottom:.4rem}
.highlight-box{background:var(--bg-secondary);border:1px solid rgba(201,168,76,.12);border-radius:6px;padding:1rem 1.2rem;margin:.8rem 0;font-size:.82rem;color:var(--text-muted)}
.highlight-box strong{color:var(--accent)}
.footer-note{text-align:center;padding:2rem;border-top:1px solid var(--border-subtle);font-size:.75rem;color:var(--text-muted)}
.footer-note a{color:var(--accent);text-decoration:none}
@media(max-width:600px){.hero-title{font-size:2rem}.container{padding:2rem 1rem 4rem}}
</style>
</head>
<body>

<nav class="topnav">
  <a href="<?= $dash ?>" class="nav-brand">AUTONOVA</a>
  <a href="<?= $dash ?>" class="nav-back">← <?= $loggedIn ? 'Back to Dashboard' : 'Back to Home' ?></a>
</nav>

<div class="hero"><div class="hero-content">
  <div class="hero-eyebrow">Legal</div>
  <h1 class="hero-title">Terms of Service</h1>
  <p class="hero-sub">Please read these terms carefully before using Autonova's vehicle repair booking platform.</p>
  <div class="hero-meta">
    <span>📅 Effective: January 1, 2025</span>
    <span>🔄 Last updated: March 1, 2025</span>
    <span>📍 Jurisdiction: Lebanon</span>
  </div>
</div></div>

<div class="container">

  <div class="toc">
    <div class="toc-title">Table of Contents</div>
    <ul class="toc-list">
      <li><a href="#s1">→ 1. Acceptance of Terms</a></li>
      <li><a href="#s2">→ 2. Description of Service</a></li>
      <li><a href="#s3">→ 3. Account Registration</a></li>
      <li><a href="#s4">→ 4. Booking & Cancellations</a></li>
      <li><a href="#s5">→ 5. Payments & Refunds</a></li>
      <li><a href="#s6">→ 6. User Conduct</a></li>
      <li><a href="#s7">→ 7. Limitation of Liability</a></li>
      <li><a href="#s8">→ 8. Intellectual Property</a></li>
      <li><a href="#s9">→ 9. Privacy</a></li>
      <li><a href="#s10">→ 10. Termination</a></li>
      <li><a href="#s11">→ 11. Changes to Terms</a></li>
      <li><a href="#s12">→ 12. Contact Us</a></li>
    </ul>
  </div>

  <div class="section" id="s1">
    <div class="section-num">Section 01</div>
    <div class="section-title">Acceptance of Terms</div>
    <p>By accessing or using the Autonova platform — including our website, booking system, and customer portal — you agree to be bound by these Terms of Service and all applicable laws and regulations.</p>
    <p>If you do not agree with any part of these terms, you may not access or use our services. Your continued use of the platform after any modifications to these terms constitutes your acceptance of the revised terms.</p>
    <div class="highlight-box"><strong>Important:</strong> These terms constitute a legally binding agreement between you and Autonova. Please retain a copy for your records.</div>
  </div>

  <div class="section" id="s2">
    <div class="section-num">Section 02</div>
    <div class="section-title">Description of Service</div>
    <p>Autonova is an online vehicle repair booking and management platform that enables customers to:</p>
    <ul>
      <li>Browse available vehicle repair and maintenance services</li>
      <li>Book appointments with certified technicians</li>
      <li>Make secure online payments for services rendered</li>
      <li>Track the progress of their vehicle's repair in real time</li>
      <li>View service history and manage their account</li>
    </ul>
    <p>We reserve the right to modify, suspend, or discontinue any aspect of our service at any time with reasonable notice to registered users.</p>
  </div>

  <div class="section" id="s3">
    <div class="section-num">Section 03</div>
    <div class="section-title">Account Registration</div>
    <p>To access booking and payment features, you must create an account. You agree to:</p>
    <ul>
      <li>Provide accurate, complete, and current registration information</li>
      <li>Maintain the security of your password and accept responsibility for all activity under your account</li>
      <li>Notify Autonova immediately of any unauthorized account access</li>
      <li>Not share your credentials with third parties</li>
      <li>Not create more than one account per individual</li>
    </ul>
    <p>Autonova reserves the right to terminate accounts that violate these terms or that have been inactive for an extended period.</p>
  </div>

  <div class="section" id="s4">
    <div class="section-num">Section 04</div>
    <div class="section-title">Booking & Cancellations</div>
    <p>When you book a service through Autonova, you are entering into a service agreement. The following conditions apply:</p>
    <ul>
      <li><strong style="color:#e2e8f0">Confirmation:</strong> Bookings are confirmed only after a payment is processed or an admin approves the booking.</li>
      <li><strong style="color:#e2e8f0">Cancellations:</strong> You may cancel a booking up to 24 hours before the scheduled appointment time for a full refund.</li>
      <li><strong style="color:#e2e8f0">Late Cancellations:</strong> Cancellations made within 24 hours of the appointment may incur a cancellation fee of up to 30% of the service cost.</li>
      <li><strong style="color:#e2e8f0">No-shows:</strong> Failure to attend a confirmed appointment without cancellation will result in forfeiture of the booking fee.</li>
      <li><strong style="color:#e2e8f0">Rescheduling:</strong> Bookings may be rescheduled subject to technician and slot availability.</li>
    </ul>
    <div class="highlight-box">All cancellations must be submitted through your customer dashboard. Phone or verbal cancellations are not accepted.</div>
  </div>

  <div class="section" id="s5">
    <div class="section-num">Section 05</div>
    <div class="section-title">Payments & Refunds</div>
    <p>Autonova processes payments securely through our integrated payment system. By making a payment, you confirm that:</p>
    <ul>
      <li>You are authorised to use the payment method provided</li>
      <li>The payment information is accurate and complete</li>
      <li>You consent to charges for services booked</li>
    </ul>
    <p><strong style="color:#e2e8f0">Refund Policy:</strong> Refunds are issued to the original payment method within 5–10 business days. Eligible refund scenarios include:</p>
    <ul>
      <li>Cancellations made more than 24 hours before the appointment</li>
      <li>Service not rendered due to technician unavailability</li>
      <li>Billing errors or duplicate charges</li>
    </ul>
    <p>Autonova does not offer refunds for completed services unless there is demonstrable fault in the work performed.</p>
  </div>

  <div class="section" id="s6">
    <div class="section-num">Section 06</div>
    <div class="section-title">User Conduct</div>
    <p>You agree not to use the platform to:</p>
    <ul>
      <li>Submit false, misleading, or fraudulent booking information</li>
      <li>Attempt to access other users' accounts or data</li>
      <li>Interfere with or disrupt the platform's infrastructure</li>
      <li>Use automated scripts or bots to interact with the system</li>
      <li>Harass, abuse, or threaten our staff or other users</li>
      <li>Violate any applicable local, national, or international law</li>
    </ul>
    <p>Violation of these conduct standards may result in immediate account suspension and potential legal action.</p>
  </div>

  <div class="section" id="s7">
    <div class="section-num">Section 07</div>
    <div class="section-title">Limitation of Liability</div>
    <p>To the fullest extent permitted by applicable law, Autonova shall not be liable for any indirect, incidental, special, consequential, or punitive damages resulting from:</p>
    <ul>
      <li>Your use or inability to use the platform</li>
      <li>Delays or interruptions to our service</li>
      <li>Unauthorised access to or alteration of your data</li>
      <li>Actions or omissions of third-party service providers</li>
    </ul>
    <p>Our total liability to you for any claim arising from these terms shall not exceed the amount paid by you to Autonova in the three months preceding the claim.</p>
  </div>

  <div class="section" id="s8">
    <div class="section-num">Section 08</div>
    <div class="section-title">Intellectual Property</div>
    <p>All content on the Autonova platform — including but not limited to text, graphics, logos, icons, images, and software — is the property of Autonova and is protected by applicable intellectual property laws.</p>
    <p>You may not reproduce, distribute, modify, create derivative works from, or commercially exploit any content without our express written permission.</p>
  </div>

  <div class="section" id="s9">
    <div class="section-num">Section 09</div>
    <div class="section-title">Privacy</div>
    <p>Your use of Autonova is also governed by our <a href="privacy.php" style="color:var(--accent)">Privacy Policy</a>, which is incorporated into these Terms of Service by reference. By using our platform, you consent to our collection and use of data as described in the Privacy Policy.</p>
  </div>

  <div class="section" id="s10">
    <div class="section-num">Section 10</div>
    <div class="section-title">Termination</div>
    <p>Autonova reserves the right to suspend or permanently terminate your account at our discretion, without prior notice, if we believe you have violated these terms or engaged in conduct that is harmful to other users, our staff, or the platform.</p>
    <p>You may terminate your account at any time by contacting our support team. Upon termination, your right to use the service ceases immediately. Outstanding booking obligations remain enforceable.</p>
  </div>

  <div class="section" id="s11">
    <div class="section-num">Section 11</div>
    <div class="section-title">Changes to Terms</div>
    <p>We reserve the right to update these Terms of Service at any time. We will notify registered users of material changes via email or a prominent notice on the platform at least 14 days before the changes take effect.</p>
    <p>Your continued use of the platform after notification constitutes acceptance of the updated terms.</p>
  </div>

  <div class="section" id="s12">
    <div class="section-num">Section 12</div>
    <div class="section-title">Contact Us</div>
    <p>If you have any questions about these Terms of Service, please contact us:</p>
    <div class="highlight-box">
      <strong>Autonova Legal</strong><br>
      Email: <a href="mailto:legal@autonova.com" style="color:var(--accent)">legal@autonova.com</a><br>
      Address: Beirut, Lebanon<br>
      Operating hours: Monday–Saturday, 8:00 AM – 6:00 PM
    </div>
  </div>

</div>

<div class="footer-note">
  © <?= date('Y') ?> Autonova. All rights reserved. &nbsp;·&nbsp;
  <a href="privacy.php">Privacy Policy</a> &nbsp;·&nbsp;
  <a href="faq.php">FAQ</a> &nbsp;·&nbsp;
  <a href="<?= $dash ?>">Back to <?= $loggedIn ? 'Dashboard' : 'Home' ?></a>
</div>

<script src="assets/js/theme.js"></script>
</body>
</html>
