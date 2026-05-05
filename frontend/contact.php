<?php
require_once __DIR__ . '/../backend/config.php';
$loggedIn = isLoggedIn();
$dash = $loggedIn ? (isAdmin() ? 'admin/dashboard.php' : 'customer/dashboard.php') : '../index.php';
$sent = false; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = htmlspecialchars(trim($_POST['name']    ?? ''));
    $email   = htmlspecialchars(trim($_POST['email']   ?? ''));
    $subject = htmlspecialchars(trim($_POST['subject'] ?? ''));
    $message = htmlspecialchars(trim($_POST['message'] ?? ''));
    if ($name && $email && $subject && $message) {
        $db = getDB();
        $db->prepare('INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)')
           ->execute([
               isLoggedIn() ? $_SESSION['user_id'] : null,
               'CONTACT_FORM',
               "Contact from {$name} ({$email}): {$subject}",
               $_SERVER['REMOTE_ADDR'] ?? 'unknown'
           ]);
        $sent = true;
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Contact Us — Autonova</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
<style>

*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg-primary);font-family:'DM Sans',sans-serif;color:var(--text-secondary);min-height:100vh}
.topnav{background:var(--bg-elevated);backdrop-filter:blur(10px);border-bottom:1px solid var(--border-subtle);padding:.95rem 2rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
.nav-brand{font-family:'Cormorant Garamond',serif;font-size:1.4rem;font-weight:300;color:var(--text-primary);letter-spacing:.1em;text-decoration:none}
.nav-links{display:flex;gap:1.5rem;align-items:center}
.nav-link{font-size:.75rem;color:var(--text-muted);text-decoration:none;transition:color .2s}
.nav-link:hover{color:var(--accent)}
.nav-cta{font-size:.72rem;background:linear-gradient(135deg,var(--accent),var(--accent));color:#0d1117;padding:.42rem .95rem;border-radius:4px;text-decoration:none;font-weight:500;letter-spacing:.08em}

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
.hero-sub{font-size:.85rem;color:var(--text-muted);max-width:460px;margin:0 auto}
.main{max-width:1020px;margin:0 auto;padding:3.5rem 1.5rem 5rem;display:grid;grid-template-columns:1fr 1.5fr;gap:2.5rem}
.info-col h2{font-family:'Cormorant Garamond',serif;font-size:1.55rem;font-weight:300;color:var(--text-primary);margin-bottom:.5rem}
.info-col p{font-size:.83rem;color:var(--text-muted);line-height:1.75;margin-bottom:1.5rem}
.contact-card{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;padding:1.1rem 1.3rem;margin-bottom:.7rem;display:flex;align-items:flex-start;gap:1rem;transition:border-color .2s}
.contact-card:hover{border-color:rgba(201,168,76,.18)}
.cc-icon{width:38px;height:38px;border-radius:8px;background:rgba(201,168,76,.08);border:1px solid rgba(201,168,76,.12);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
.cc-label{font-size:.6rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;margin-bottom:.2rem}
.cc-value{font-size:.82rem;color:var(--text-primary)}
.cc-sub{font-size:.68rem;color:var(--text-muted);margin-top:.12rem}
.hours{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;padding:1.1rem 1.3rem;margin-top:.7rem}
.hours-title{font-size:.6rem;color:var(--accent);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.8rem}
.hour-row{display:flex;justify-content:space-between;font-size:.78rem;padding:.35rem 0;border-bottom:1px solid var(--border-subtle)}
.hour-row:last-child{border-bottom:none}
.hour-day{color:var(--text-muted)}.hour-time{color:var(--text-primary)}
.form-col{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:10px;padding:1.8rem}
.form-title{font-family:'Cormorant Garamond',serif;font-size:1.35rem;font-weight:300;color:var(--text-primary);margin-bottom:.35rem}
.form-sub{font-size:.75rem;color:var(--text-muted);margin-bottom:1.5rem}
.form-row{margin-bottom:1rem}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:.9rem;margin-bottom:1rem}
.lbl{display:block;font-size:.61rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;margin-bottom:.4rem}
.inp,.sel,.txtarea{width:100%;background:var(--bg-tertiary);border:1px solid var(--border-light);color:var(--text-primary);font-family:'DM Sans',sans-serif;font-size:.85rem;padding:.68rem .95rem;border-radius:5px;outline:none;transition:border-color .2s}
.inp:focus,.sel:focus,.txtarea:focus{border-color:rgba(201,168,76,.45)}
.inp::placeholder,.txtarea::placeholder{color:#3d4657}
.sel option{background:var(--bg-tertiary)}
.txtarea{resize:vertical;min-height:120px}
.btn-submit{width:100%;background:linear-gradient(135deg,var(--accent),var(--accent));color:#0d1117;font-family:'DM Sans',sans-serif;font-size:.75rem;font-weight:600;letter-spacing:.18em;text-transform:uppercase;padding:.95rem;border:none;border-radius:5px;cursor:pointer;transition:opacity .2s;margin-top:.5rem}
.btn-submit:hover{opacity:.88}
.alert-success{background:rgba(46,204,113,.1);border:1px solid rgba(46,204,113,.3);color:#2ecc71;padding:1.2rem;border-radius:7px;font-size:.85rem;text-align:center}
.alert-error{background:rgba(231,76,60,.1);border:1px solid rgba(231,76,60,.3);color:#f08080;padding:.7rem .9rem;border-radius:5px;font-size:.8rem;margin-bottom:.9rem}
.footer-note{text-align:center;padding:2rem;border-top:1px solid var(--border-subtle);font-size:.75rem;color:var(--text-muted)}
.footer-note a{color:var(--accent);text-decoration:none}
@media(max-width:768px){.main{grid-template-columns:1fr}.form-grid{grid-template-columns:1fr}}
</style>
</head>
<body>

<nav class="topnav">
  <a href="<?= $dash ?>" class="nav-brand">AUTONOVA</a>
  <div class="nav-links">
    <a href="<?= $dash ?>" class="nav-link">← <?= $loggedIn ? 'Dashboard' : 'Home' ?></a>
    <?php if (!$loggedIn): ?>
      <a href="register.php" class="nav-cta">Get Started</a>
    <?php endif; ?>
  </div>
</nav>

<div class="hero"><div class="hero-content">
  <div class="hero-eyebrow">Get in Touch</div>
  <h1 class="hero-title">Contact Us</h1>
  <p class="hero-sub">Have a question about a booking, a service, or your account? We're here to help.</p>
</div></div>

<div class="main">
  <div class="info-col">
    <h2>We'd love to hear from you</h2>
    <p>Whether it's a billing question, technical issue, or feedback about our service — our team responds to all messages within one business day.</p>

    <div class="contact-card">
      <div class="cc-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="11" r="3"></circle></svg></div>
      <div>
        <div class="cc-label">Location</div>
        <div class="cc-value">Beirut, Lebanon</div>
        <div class="cc-sub">Main service centre</div>
      </div>
    </div>
    <div class="contact-card">
      <div class="cc-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg></div>
      <div>
        <div class="cc-label">Email</div>
        <div class="cc-value">support@autonova.com</div>
        <div class="cc-sub">Response within 24 hours</div>
      </div>
    </div>
    <div class="contact-card">
      <div class="cc-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg></div>
      <div>
        <div class="cc-label">Phone</div>
        <div class="cc-value">+961 1 234 567</div>
        <div class="cc-sub">Mon–Sat, 8 AM – 6 PM</div>
      </div>
    </div>

    <div class="hours">
      <div class="hours-title">Operating Hours</div>
      <div class="hour-row"><span class="hour-day">Monday – Friday</span><span class="hour-time">8:00 AM – 6:00 PM</span></div>
      <div class="hour-row"><span class="hour-day">Saturday</span><span class="hour-time">9:00 AM – 4:00 PM</span></div>
      <div class="hour-row"><span class="hour-day">Sunday</span><span class="hour-time" style="color:var(--text-muted)">Closed</span></div>
    </div>
  </div>

  <div class="form-col">
    <?php if ($sent): ?>
      <div class="alert-success">
        <div style="font-size:1.8rem;margin-bottom:.5rem">✓</div>
        <strong>Message received!</strong><br>
        Thank you for reaching out. We've logged your message and will get back to you within one business day.
      </div>
    <?php else: ?>
      <div class="form-title">Send a Message</div>
      <div class="form-sub">All fields are required. We read every message personally.</div>
      <?php if ($error): ?><div class="alert-error"><?= $error ?></div><?php endif; ?>
      <form method="POST">
        <div class="form-grid">
          <div>
            <label class="lbl">Your Name</label>
            <input class="inp" type="text" name="name" placeholder="Full name" value="<?= $loggedIn ? htmlspecialchars($_SESSION['full_name']) : '' ?>" required>
          </div>
          <div>
            <label class="lbl">Email Address</label>
            <input class="inp" type="email" name="email" placeholder="you@example.com" value="<?= $loggedIn ? htmlspecialchars($_SESSION['email']) : '' ?>" required>
          </div>
        </div>
        <div class="form-row">
          <label class="lbl">Subject</label>
          <select class="sel" name="subject" required>
            <option value="">— Select a topic —</option>
            <option>Booking Question</option>
            <option>Payment Issue</option>
            <option>Service Feedback</option>
            <option>Technical Problem</option>
            <option>Account Help</option>
            <option>Other</option>
          </select>
        </div>
        <div class="form-row">
          <label class="lbl">Message</label>
          <textarea class="txtarea" name="message" placeholder="Describe your question or issue in detail..." required></textarea>
        </div>
        <button type="submit" class="btn-submit">Send Message</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="footer-note">
  © <?= date('Y') ?> Autonova. &nbsp;·&nbsp;
  <a href="terms.php">Terms</a> &nbsp;·&nbsp;
  <a href="privacy.php">Privacy</a> &nbsp;·&nbsp;
  <a href="faq.php">FAQ</a>
</div>

<script src="assets/js/theme.js"></script>
</body>
</html>
