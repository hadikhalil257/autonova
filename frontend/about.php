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
<title>About — Autonova</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
<style>

*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg-primary);font-family:'DM Sans',sans-serif;color:var(--text-secondary);min-height:100vh}
.topnav{background:var(--bg-elevated);backdrop-filter:blur(10px);border-bottom:1px solid var(--border-subtle);padding:.95rem 2rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
.nav-brand{font-family:'Cormorant Garamond',serif;font-size:1.4rem;font-weight:300;color:var(--text-primary);letter-spacing:.1em;text-decoration:none}
.nav-links{display:flex;gap:1.5rem;align-items:center}
.nav-link{font-size:.75rem;color:var(--text-muted);text-decoration:none;transition:color .2s}
.nav-link:hover{color:var(--accent)}
.nav-cta{font-size:.72rem;background:linear-gradient(135deg,var(--accent),var(--accent));color:#0d1117;padding:.42rem .95rem;border-radius:4px;text-decoration:none;font-weight:500}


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
    
.hero::before{content:'';position:absolute;top:0;left:0;right:0;height:1px;background:linear-gradient(90deg,transparent,rgba(201,168,76,.25),transparent)}
.hero-eyebrow{font-size:.62rem;color:var(--accent);letter-spacing:.35em;text-transform:uppercase;margin-bottom:1.2rem}
.hero-title{font-family:'Cormorant Garamond',serif;font-size:3.5rem;font-weight:300;color:var(--text-primary);line-height:1.15;margin-bottom:1.2rem;max-width:700px}
.hero-title em{font-style:italic;color:var(--accent)}
.hero-sub{font-size:.9rem;color:var(--text-muted);max-width:520px;line-height:1.8;margin-bottom:2rem}
.hero-cta{display:flex;gap:.8rem}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent));color:#0d1117;font-family:'DM Sans',sans-serif;font-size:.73rem;font-weight:600;letter-spacing:.15em;padding:.8rem 1.8rem;border-radius:4px;text-decoration:none;transition:opacity .2s}
.btn-primary:hover{opacity:.88}
.btn-secondary{background:transparent;border:1px solid rgba(201,168,76,.3);color:var(--accent);font-family:'DM Sans',sans-serif;font-size:.73rem;letter-spacing:.15em;padding:.8rem 1.8rem;border-radius:4px;text-decoration:none;transition:all .2s}
.btn-secondary:hover{background:rgba(201,168,76,.07);border-color:var(--accent)}

.stats-bar{background:var(--bg-secondary);border-top:1px solid var(--border-subtle);border-bottom:1px solid var(--border-subtle);padding:1.8rem 2rem;display:flex;justify-content:center;gap:5rem;flex-wrap:wrap}
.stat-item{text-align:center}
.stat-num{font-family:'Cormorant Garamond',serif;font-size:2.2rem;font-weight:300;color:var(--accent);line-height:1}
.stat-lbl{font-size:.62rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;margin-top:.35rem}

.section{padding:5rem 2rem}
.section-inner{max-width:1040px;margin:0 auto}
.section-tag{font-size:.62rem;color:var(--accent);letter-spacing:.3em;text-transform:uppercase;margin-bottom:.8rem}
.section-title{font-family:'Cormorant Garamond',serif;font-size:2.2rem;font-weight:300;color:var(--text-primary);margin-bottom:1.2rem;max-width:600px}
.section-body{font-size:.87rem;color:#8892a4;line-height:1.85;max-width:600px}
.section-body p{margin-bottom:1rem}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:4rem;align-items:center}

.values-section{background:var(--bg-secondary);padding:5rem 2rem;border-top:1px solid var(--border-subtle);border-bottom:1px solid var(--border-subtle)}
.values-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1.4rem;margin-top:2.5rem}
.value-card{background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:10px;padding:1.6rem;transition:border-color .25s,transform .25s}
.value-card:hover{border-color:rgba(201,168,76,.2);transform:translateY(-3px)}
.value-icon{font-size:1.8rem;margin-bottom:1rem}
.value-name{font-family:'Cormorant Garamond',serif;font-size:1.2rem;font-weight:300;color:var(--text-primary);margin-bottom:.5rem}
.value-desc{font-size:.78rem;color:var(--text-muted);line-height:1.7}

.team-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1.3rem;margin-top:2.5rem}
.team-card{background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:10px;overflow:hidden;transition:border-color .2s}
.team-card:hover{border-color:rgba(201,168,76,.2)}
.team-avatar{height:120px;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:2.5rem;font-weight:300;color:var(--bg-primary)}
.team-info{padding:1rem 1.2rem}
.team-name{font-size:.9rem;color:var(--text-primary);font-weight:400;margin-bottom:.2rem}
.team-role{font-size:.65rem;color:var(--accent);letter-spacing:.12em;text-transform:uppercase;margin-bottom:.5rem}
.team-bio{font-size:.73rem;color:var(--text-muted);line-height:1.65}

.process-steps{display:flex;flex-direction:column;gap:1.1rem;margin-top:2rem}
.step{display:flex;gap:1.2rem;align-items:flex-start;padding:1.1rem 1.3rem;background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:8px;transition:border-color .2s}
.step:hover{border-color:rgba(201,168,76,.15)}
.step-num{font-family:'Cormorant Garamond',serif;font-size:1.8rem;font-weight:300;color:var(--accent);line-height:1;flex-shrink:0;width:35px}
.step-title{font-size:.85rem;color:var(--text-primary);font-weight:400;margin-bottom:.3rem}
.step-desc{font-size:.77rem;color:var(--text-muted);line-height:1.65}

.cta-band{
    background: var(--bg-secondary);
    border-top: 1px solid var(--border-subtle);
    border-bottom: 1px solid var(--border-subtle);
    padding: 4rem 2rem; text-align: center;
    transition: background .3s, border-color .3s;
}
[data-theme="dark"] .cta-band {
    background: linear-gradient(135deg,#131c2e,#1a2540);
}
.cta-title{font-family:'Cormorant Garamond',serif;font-size:2.2rem;font-weight:300;color:var(--text-primary);margin-bottom:.7rem}
.cta-sub{font-size:.83rem;color:var(--text-muted);margin-bottom:1.8rem}

.footer-note{text-align:center;padding:2rem;border-top:1px solid var(--border-subtle);font-size:.75rem;color:var(--text-muted)}
.footer-note a{color:var(--accent);text-decoration:none}
@media(max-width:900px){.two-col,.values-grid,.team-grid{grid-template-columns:1fr}.stats-bar{gap:2.5rem}}
@media(max-width:600px){.hero-title{font-size:2.2rem}.hero-cta{flex-direction:column;align-items:center}}
</style>
</head>
<body>

<nav class="topnav">
  <a href="<?= $dash ?>" class="nav-brand">AUTONOVA</a>
  <div class="nav-links">
    <a href="contact.php" class="nav-link">Contact</a>
    <?php if ($loggedIn): ?>
      <a href="<?= $dash ?>" class="nav-link">Dashboard</a>
    <?php else: ?>
      <a href="login.php" class="nav-link">Sign In</a>
      <a href="register.php" class="nav-cta">Get Started</a>
    <?php endif; ?>
  </div>
</nav>

<section class="hero">
  <div class="hero-content">
    <div class="hero-eyebrow">About Autonova</div>
    <h1 class="hero-title">Vehicle repair, <em>reimagined</em> for the modern driver.</h1>
    <p class="hero-sub">We built Autonova because booking a car service should be as seamless as booking a flight — transparent pricing, real-time progress, and zero surprises.</p>
    <div class="hero-cta">
      <?php if (!$loggedIn): ?>
        <a href="register.php" class="btn-primary">Create Free Account</a>
      <?php endif; ?>
      <a href="contact.php" class="btn-secondary">Get in Touch</a>
    </div>
  </div>
</section>
</div></section>

<div class="stats-bar">
  <div class="stat-item"><div class="stat-num">500+</div><div class="stat-lbl">Services Completed</div></div>
  <div class="stat-item"><div class="stat-num">7</div><div class="stat-lbl">Expert Technicians</div></div>
  <div class="stat-item"><div class="stat-num">98%</div><div class="stat-lbl">Customer Satisfaction</div></div>
  <div class="stat-item"><div class="stat-num">2yr</div><div class="stat-lbl">In Business</div></div>
</div>

<section class="section">
  <div class="section-inner two-col">
    <div>
      <div class="section-tag">Our Story</div>
      <h2 class="section-title">From frustration to a better way</h2>
      <div class="section-body">
        <p>Autonova was founded after one too many trips to repair shops with opaque pricing, no progress updates, and surprise invoices. We believed there was a better way.</p>
        <p>We built a platform where every aspect of the repair process is transparent: you select your service, choose your slot, pay a fixed price, and watch your vehicle progress through each stage in real time.</p>
        <p>Our certified technicians use the same platform you do — every status update they log is instantly visible in your dashboard. No phone calls, no guessing.</p>
      </div>
    </div>
    <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:12px;padding:2rem;display:flex;flex-direction:column;gap:1rem">
      <?php
      $pillars = [
        ['<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>','Transparent Pricing','Fixed prices, no hidden fees. You see the full cost before you book — always.'],
        ['<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>','On-Time Service','We respect your schedule. Slots are limited so your appointment is never rushed.'],
        ['<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="11" r="3"></circle></svg>','Live Progress Tracking','Watch every repair stage in real time, right from your dashboard.'],
        ['<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>','Certified Technicians','Every technician is vetted, trained, and reviewed after each service.'],
      ];
      foreach ($pillars as [$icon,$title,$desc]): ?>
      <div style="display:flex;gap:.9rem;align-items:flex-start;padding:.9rem;background:var(--bg-tertiary);border-radius:7px">
        <span style="font-size:1.3rem;flex-shrink:0"><?= $icon ?></span>
        <div>
          <div style="font-size:.83rem;color:var(--text-primary);font-weight:400;margin-bottom:.25rem"><?= $title ?></div>
          <div style="font-size:.73rem;color:var(--text-muted);line-height:1.6"><?= $desc ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div></section>

<section class="values-section">
  <div style="max-width:1040px;margin:0 auto">
    <div class="section-tag" style="text-align:center">What We Stand For</div>
    <h2 class="section-title" style="text-align:center;max-width:100%;margin-bottom:0">Our Values</h2>
    <div class="values-grid">
      <?php
      $values = [
        ['<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>','Honesty','We tell you exactly what your vehicle needs — nothing more, nothing less. No upselling, no surprises.'],
        ['<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>','Efficiency','Your time is valuable. We streamline every touchpoint, from booking to final collection.'],
        ['<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M2 12h20M12 2l10 10-10 10L2 12z"></path></svg>','Precision','Our technicians follow strict standards for every job, regardless of complexity.'],
        ['<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-3-3.87M9 21v-2a4 4 0 0 1 3-3.87M16 3.13a4 4 0 0 1 0 7.75M8 3.13a4 4 0 0 0 0 7.75"></path></svg>','Customer First','Every feature in our platform was built around real customer pain points.'],
        ['<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>','Security','Your personal data and payment details are protected with industry-standard encryption.'],
        ['<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline><polyline points="17 6 23 6 23 12"></polyline></svg>','Continuous Improvement','We actively collect feedback after every service and use it to get better.'],
      ];
      foreach ($values as [$icon,$name,$desc]): ?>
      <div class="value-card">
        <div class="value-icon"><?= $icon ?></div>
        <div class="value-name"><?= $name ?></div>
        <div class="value-desc"><?= $desc ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div></section>

<section class="section">
  <div class="section-inner two-col">
    <div>
      <div class="section-tag">How It Works</div>
      <h2 class="section-title">Four steps to a serviced vehicle</h2>
      <div class="process-steps">
        <?php
        $steps = [
          ['01','Create Your Account','Register in under a minute. No paperwork, no deposits.'],
          ['02','Browse & Book','Choose from our range of services and pick a time slot that suits you.'],
          ['03','Pay Securely Online','Fixed pricing — pay at booking or upon completion.'],
          ['04','Track in Real Time','Get live updates as your vehicle moves through each repair stage.'],
        ];
        foreach ($steps as [$n,$t,$d]): ?>
        <div class="step">
          <div class="step-num"><?= $n ?></div>
          <div>
            <div class="step-title"><?= $t ?></div>
            <div class="step-desc"><?= $d ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div style="display:flex;flex-direction:column;gap:1rem">
      <div style="background:linear-gradient(135deg,rgba(201,168,76,.06),rgba(201,168,76,.02));border:1px solid rgba(201,168,76,.12);border-radius:10px;padding:1.8rem;text-align:center">
        <div style="font-family:'Cormorant Garamond',serif;font-size:3rem;font-weight:300;color:var(--accent);line-height:1">30 min</div>
        <div style="font-size:.68rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;margin-top:.4rem">Average booking time</div>
      </div>
      <div style="background:var(--bg-secondary);border:1px solid var(--border-subtle);border-radius:10px;padding:1.4rem">
        <div style="font-size:.62rem;color:var(--accent);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.8rem">Opening Hours</div>
        <?php
        $hours = [['Mon – Fri','8:00 AM – 6:00 PM'],['Saturday','9:00 AM – 4:00 PM'],['Sunday','Closed']];
        foreach ($hours as [$d,$t]): ?>
        <div style="display:flex;justify-content:space-between;font-size:.78rem;padding:.4rem 0;border-bottom:1px solid var(--border-subtle)">
          <span style="color:var(--text-muted)"><?= $d ?></span>
          <span style="color:<?= $d==='Sunday' ? 'var(--text-muted)' : '#fff' ?>"><?= $t ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div></section>

<div class="cta-band">
  <h2 class="cta-title">Ready to book your first service?</h2>
  <p class="cta-sub">Join hundreds of satisfied customers across Lebanon.</p>
  <div style="display:flex;justify-content:center;gap:.8rem;flex-wrap:wrap">
    <?php if (!$loggedIn): ?>
      <a href="register.php" class="btn-primary">Create Free Account</a>
    <?php else: ?>
      <a href="<?= $dash ?>" class="btn-primary">Go to Dashboard</a>
    <?php endif; ?>
    <a href="contact.php" class="btn-secondary">Contact Us</a>
  </div>
</div>

<div class="footer-note">
  © <?= date('Y') ?> Autonova. All rights reserved. &nbsp;·&nbsp;
  <a href="terms.php">Terms</a> &nbsp;·&nbsp;
  <a href="privacy.php">Privacy</a> &nbsp;·&nbsp;
  <a href="contact.php">Contact</a> &nbsp;·&nbsp;
  <a href="faq.php">FAQ</a>
</div>

<script src="assets/js/theme.js"></script>
</body>
</html>
