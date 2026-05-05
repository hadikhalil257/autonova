<?php
require_once __DIR__ . '/backend/config.php';

$loggedIn  = isLoggedIn();
$isAdmin   = $loggedIn && isAdmin();
$userName  = $loggedIn ? htmlspecialchars($_SESSION['full_name']) : '';
$userEmail = $loggedIn ? htmlspecialchars($_SESSION['email'])     : '';
$initials  = $loggedIn ? strtoupper(substr($userName, 0, 1))     : '';
$dashUrl   = $isAdmin  ? 'frontend/admin/dashboard.php'          : 'frontend/customer/dashboard.php';

$userAvatar = '';
if ($loggedIn) {
    $avStmt = getDB()->prepare('SELECT profile_picture FROM users WHERE user_id = ? LIMIT 1');
    $avStmt->execute([(int)$_SESSION['user_id']]);
    $userAvatar = htmlspecialchars($avStmt->fetchColumn() ?: '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autonova — Precision Vehicle Services</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="frontend/assets/css/style.css">
    <style>
        /* Page-specific styles */
        
        .hero {
            position: relative;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: flex-start;
            padding: 160px 10% 0;
            overflow: hidden;
        }
        .hero-content {
            max-width: 650px;
            position: relative;
            z-index: 5;
        }


        .hero-bg {
            position: absolute;
            inset: 0;
            z-index: 0;
            background: var(--bg-primary);
            transition: background var(--transition-slow);
        }
        [data-theme="dark"] .hero-bg {
            background:
                radial-gradient(ellipse 70% 60% at 15% 50%, #131d30 0%, transparent 65%),
                radial-gradient(ellipse 50% 70% at 85% 20%, #0e1824 0%, transparent 60%),
                radial-gradient(ellipse 40% 50% at 60% 80%, #16212f 0%, transparent 55%),
                var(--bg-primary);
            animation: meshShift 12s ease-in-out infinite alternate;
        }
        [data-theme="light"] .hero-bg {
            background:
                radial-gradient(ellipse 70% 60% at 15% 50%, #f1f5f9 0%, transparent 65%),
                radial-gradient(ellipse 50% 70% at 85% 20%, #f8fafc 0%, transparent 60%),
                radial-gradient(ellipse 40% 50% at 60% 80%, #e2e8f0 0%, transparent 55%),
                var(--bg-primary);
            animation: meshShift 12s ease-in-out infinite alternate;
        }

        @keyframes meshShift {
            0%   { filter: hue-rotate(0deg) brightness(1); }
            100% { filter: hue-rotate(8deg) brightness(1.05); }
        }

        .hero-wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            opacity: 0.12;
            z-index: 1;
        }

        .hero-wave2 {
            position: absolute;
            bottom: 30px;
            left: 0;
            width: 100%;
            opacity: 0.07;
            z-index: 1;
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            pointer-events: none;
            z-index: 0;
        }

        .orb-1 {
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(201, 168, 76, 0.06) 0%, transparent 70%);
            top: -100px;
            right: -100px;
            animation: orbFloat 8s ease-in-out infinite;
        }

        .orb-2 {
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(52, 152, 219, 0.04) 0%, transparent 70%);
            bottom: 100px;
            left: 10%;
            animation: orbFloat 10s ease-in-out infinite reverse;
        }

        @keyframes orbFloat {
            0%, 100% { transform: translateY(0) scale(1); }
            50%      { transform: translateY(-30px) scale(1.05); }
        }

        .hero-vline {
            position: absolute;
            left: 3rem;
            top: 0;
            bottom: 0;
            width: 1px;
            background: linear-gradient(180deg, transparent, rgba(201, 168, 76, 0.2) 30%, rgba(201, 168, 76, 0.2) 70%, transparent);
            z-index: 2;
        }

        .hero-content {
            position: relative;
            z-index: 3;
            max-width: 700px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 2rem 0 2rem 2.5rem;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.7rem;
            font-size: 0.65rem;
            color: var(--accent);
            letter-spacing: 0.35em;
            text-transform: uppercase;
            margin-bottom: 1.8rem;
            animation: fadeUp 0.8s ease 0.1s both;
        }

        .hero-eyebrow::before {
            content: '';
            width: 28px;
            height: 1px;
            background: var(--accent);
        }

        .hero-title {
            font-family: var(--font-heading);
            font-size: clamp(3.5rem, 8vw, 6.5rem);
            font-weight: 300;
            color: var(--text-primary);
            line-height: 1.04;
            letter-spacing: 0.02em;
            margin-bottom: 1.6rem;
            animation: fadeUp 0.8s ease 0.25s both;
        }

        .hero-title em {
            font-style: italic;
            color: var(--accent-light);
        }

        .hero-subtitle {
            font-size: 0.95rem;
            color: var(--text-secondary);
            line-height: 1.85;
            max-width: 480px;
            margin-bottom: 2.8rem;
            animation: fadeUp 0.8s ease 0.4s both;
        }

        .hero-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            animation: fadeUp 0.8s ease 0.55s both;
        }

        .hero-stats {
            position: relative;
            z-index: 3;
            display: flex;
            gap: 3rem;
            align-items: center;
            padding-top: 2rem;
            flex-shrink: 0;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            animation: fadeUp 0.8s ease 0.7s both;
        }

        .hero-stat-num {
            font-family: var(--font-heading);
            font-size: 2rem;
            font-weight: 300;
            color: var(--text-primary);
        }

        .hero-stat-label {
            font-size: 0.65rem;
            color: var(--text-secondary);
            letter-spacing: 0.2em;
            text-transform: uppercase;
            margin-top: 0.15rem;
        }

        .hero-stat-divider {
            width: 1px;
            height: 36px;
            background: rgba(255, 255, 255, 0.08);
        }

        section {
            padding: 7rem 3rem;
        }

        .section-eyebrow {
            font-size: 0.62rem;
            color: var(--accent);
            letter-spacing: 0.35em;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 1rem;
        }

        .section-eyebrow::before {
            content: '';
            width: 24px;
            height: 1px;
            background: var(--accent);
        }

        .section-title {
            font-family: var(--font-heading);
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 300;
            color: var(--text-primary);
            line-height: 1.15;
            letter-spacing: 0.02em;
        }

        .section-title em {
            font-style: italic;
            color: var(--accent-light);
        }

        /* How It Works Section */
        #how {
            background: var(--bg-secondary);
            border-top: 1px solid var(--border-subtle);
            border-bottom: 1px solid var(--border-subtle);
        }

        .how-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-top: 4rem;
            position: relative;
        }

        .how-grid::before {
            content: '';
            position: absolute;
            top: 28px;
            left: 12.5%;
            right: 12.5%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(201, 168, 76, 0.3), transparent);
        }

        .how-card {
            text-align: center;
            padding: 1rem;
        }

        .how-num {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: var(--bg-tertiary);
            border: 1px solid var(--border-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: var(--font-heading);
            font-size: 1.3rem;
            color: var(--accent-light);
            margin: 0 auto 1.4rem;
            position: relative;
            z-index: 1;
        }

        .how-title {
            font-family: var(--font-heading);
            font-size: 1.1rem;
            font-weight: 300;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .how-desc {
            font-size: 0.78rem;
            color: var(--text-secondary);
            line-height: 1.7;
        }

        /* Services Grid */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.2rem;
            margin-top: 3.5rem;
        }

        /* Why Section */
        #why {
            background: var(--bg-secondary);
            border-top: 1px solid var(--border-subtle);
        }

        .why-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 5rem;
            align-items: center;
            margin-top: 1rem;
        }

        .why-visual {
            position: relative;
            height: 400px;
        }

        .why-card-big {
            position: absolute;
            left: 0;
            top: 0;
            width: 75%;
            background: var(--bg-tertiary);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            padding: 2rem;
        }

        .why-card-small {
            position: absolute;
            right: 0;
            bottom: 0;
            width: 60%;
            background: var(--bg-card);
            border: 1px solid rgba(201, 168, 76, 0.12);
            border-radius: 10px;
            padding: 1.5rem;
        }

        .why-stat-big {
            font-family: var(--font-heading);
            font-size: 3.5rem;
            font-weight: 300;
            color: var(--text-primary);
            line-height: 1;
        }

        .why-stat-label {
            font-size: 0.7rem;
            color: var(--text-secondary);
            letter-spacing: 0.15em;
            text-transform: uppercase;
            margin-top: 0.3rem;
        }

        .why-points {
            margin-top: 2.5rem;
        }

        .why-point {
            display: flex;
            gap: 1rem;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }

        .why-point-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: rgba(201, 168, 76, 0.08);
            border: 1px solid rgba(201, 168, 76, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .why-point-title {
            font-size: 0.88rem;
            color: var(--text-primary);
            font-weight: 400;
            margin-bottom: 0.2rem;
        }

        .why-point-desc {
            font-size: 0.75rem;
            color: var(--text-secondary);
            line-height: 1.6;
        }

        /* Testimonials */
        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.2rem;
            margin-top: 3.5rem;
        }

        .testimonial-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: 10px;
            padding: 1.8rem;
            position: relative;
        }

        .testimonial-card::before {
            content: '"';
            font-family: var(--font-heading);
            font-size: 4rem;
            color: rgba(201, 168, 76, 0.12);
            line-height: 1;
            position: absolute;
            top: 1rem;
            right: 1.5rem;
        }

        .testimonial-stars {
            color: var(--accent);
            font-size: 0.75rem;
            letter-spacing: 0.15em;
            margin-bottom: 0.9rem;
        }

        .testimonial-text {
            font-size: 0.82rem;
            color: #cbd5e1;
            line-height: 1.8;
            margin-bottom: 1.3rem;
            font-style: italic;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .testimonial-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--bg-tertiary), var(--bg-card));
            border: 1px solid var(--border-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: var(--font-heading);
            font-size: 0.9rem;
            color: var(--accent-light);
        }

        .testimonial-name {
            font-size: 0.8rem;
            color: var(--text-primary);
            font-weight: 400;
        }

        .testimonial-meta {
            font-size: 0.65rem;
            color: var(--text-secondary);
        }

        /* CTA Section */
        .cta-section {
            background: var(--bg-secondary);
            border-top: 1px solid var(--border-subtle);
            border-bottom: 1px solid var(--border-subtle);
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: background var(--transition-slow);
        }
        [data-theme="dark"] .cta-section {
            background: linear-gradient(135deg, #131c2e 0%, #1a2540 50%, #111827 100%);
            border-top: 1px solid rgba(201, 168, 76, 0.1);
            border-bottom: 1px solid rgba(201, 168, 76, 0.1);
        }

        .cta-section::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 600px;
            height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(201, 168, 76, 0.04) 0%, transparent 70%);
        }

        .cta-title {
            font-family: var(--font-heading);
            font-size: clamp(2.2rem, 5vw, 3.5rem);
            font-weight: 300;
            color: var(--text-primary);
            line-height: 1.1;
            position: relative;
            z-index: 1;
        }

        .cta-sub {
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin: 1.2rem auto 2.5rem;
            max-width: 420px;
            line-height: 1.7;
            position: relative;
            z-index: 1;
        }

        .cta-actions {
            position: relative;
            z-index: 1;
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        /* Footer */
        footer {
            background: var(--bg-secondary);
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            padding: 3.5rem 3rem 2rem;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 3rem;
            margin-bottom: 3rem;
        }

        .footer-brand {
            font-family: var(--font-heading);
            font-size: 1.6rem;
            font-weight: 300;
            color: var(--text-primary);
            letter-spacing: 0.1em;
        }

        .footer-tagline {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 0.4rem;
            line-height: 1.7;
            max-width: 240px;
        }

        .footer-col-title {
            font-size: 0.62rem;
            color: var(--accent);
            letter-spacing: 0.25em;
            text-transform: uppercase;
            margin-bottom: 1.1rem;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 0.6rem;
        }

        .footer-links a {
            font-size: 0.78rem;
            color: var(--text-secondary);
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer-links a:hover {
            color: var(--accent-light);
        }

        .footer-bottom {
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .footer-copy {
            font-size: 0.7rem;
            color: var(--text-secondary);
        }

        .footer-legal {
            display: flex;
            gap: 1.5rem;
        }

        .footer-legal a {
            font-size: 0.7rem;
            color: var(--text-secondary);
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer-legal a:hover {
            color: var(--accent-light);
        }

        /* Mobile Menu */
        .mobile-menu {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 800;
            background: var(--bg-elevated);
            backdrop-filter: blur(10px);
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2rem;
        }

        .mobile-menu.open {
            display: flex;
        }

        .mobile-menu a {
            font-family: var(--font-heading);
            font-size: 2rem;
            font-weight: 300;
            color: var(--text-primary);
            text-decoration: none;
            letter-spacing: 0.06em;
            transition: color 0.2s;
        }

        .mobile-menu a:hover {
            color: var(--accent-light);
        }

        .mobile-close {
            position: absolute;
            top: 1.5rem;
            right: 2rem;
            background: none;
            border: none;
            color: var(--text-secondary);
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .services-grid { grid-template-columns: repeat(2, 1fr); }
            .testimonials-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 900px) {
            .how-grid { grid-template-columns: repeat(2, 1fr); }
            .how-grid::before { display: none; }
            .why-layout { grid-template-columns: 1fr; }
            .why-visual { display: none; }
            .footer-grid { grid-template-columns: 1fr 1fr; }
            section { padding: 5rem 1.5rem; }
            .hero { padding: 6rem 1.5rem 2rem; }
            .hero-stats { flex-wrap: wrap; gap: 1.5rem; }
            .navbar { padding: 1rem 1.5rem; }
            .nav-links, .nav-actions { display: none; }
            .hamburger { display: block; }
        }

        @media (max-width: 600px) {
            .services-grid { grid-template-columns: 1fr; }
            .testimonials-grid { grid-template-columns: 1fr; }
            .how-grid { grid-template-columns: 1fr; }
            .footer-grid { grid-template-columns: 1fr; }
            .hero-title { font-size: 3rem; }
        }

        /* Hero Button Overrides */
        .btn-hero-primary {
            box-shadow: 0 8px 30px rgba(201, 168, 76, 0.2);
        }

        .btn-hero-primary:hover {
            box-shadow: 0 12px 40px rgba(201, 168, 76, 0.3);
        }

        /* Service Card Arrow */
        .service-arrow {
            position: absolute;
            bottom: 1.5rem;
            right: 1.5rem;
            color: var(--accent);
            font-size: 0.8rem;
            opacity: 0;
            transition: opacity 0.2s, transform 0.2s;
        }

        .service-card:hover .service-arrow {
            opacity: 1;
            transform: translateX(4px);
        }

        /* Hamburger */
        .hamburger {
            display: none;
            background: none;
            border: none;
            color: var(--text-primary);
            font-size: 1.4rem;
            cursor: pointer;
        }

        @media (max-width: 900px) {
            .hamburger { display: block; }
        }
    
        .nav-user {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            text-decoration: none;
            padding: 0.4rem 0.8rem;
            border-radius: 40px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.2s;
        }
        .nav-user:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.15);
        }
        .nav-user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            overflow: hidden;
            background: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 600;
            color: white;
            flex-shrink: 0;
        }
        .nav-user-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }
        .nav-user-welcome {
            font-size: 0.6rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .nav-user-name {
            font-size: 0.8rem;
            color: var(--text-primary);
            font-weight: 500;
        }
        .nav-user-dash {
            font-size: 0.75rem;
            color: var(--accent-light);
            text-decoration: none;
            margin-left: 0.5rem;
            font-weight: 500;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        .btn-nav-login {
            font-size: 0.8rem;
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }
        .btn-nav-login:hover {
            color: var(--accent);
        }
        .btn-nav-cta {
            font-size: 0.75rem;
            color: #0d1117;
            background: var(--accent);
            padding: 0.62rem 1.4rem;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            transition: all 0.3s;
            border: 1px solid var(--accent);
        }
        .btn-nav-cta:hover {
            background: transparent;
            color: var(--accent);
            box-shadow: 0 0 20px rgba(201, 168, 76, 0.2);
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

<div class="mobile-menu" id="mobileMenu">
    <button class="mobile-close" onclick="toggleMenu()">✕</button>
    <a href="#services" onclick="toggleMenu()">Services</a>
    <a href="#how"      onclick="toggleMenu()">How It Works</a>
    <a href="#why"      onclick="toggleMenu()">Why Autonova</a>
    <a href="frontend/about.php"   onclick="toggleMenu()">About</a>
    <a href="frontend/contact.php" onclick="toggleMenu()">Contact</a>
    <?php if ($loggedIn): ?>
        <a href="<?= $dashUrl ?>" style="color:var(--accent);">Dashboard →</a>
        <a href="<?= $isAdmin ? 'frontend/admin/dashboard.php' : 'frontend/customer/dashboard.php?section=book' ?>">Book Now</a>
    <?php else: ?>
        <a href="frontend/login.php">Sign In</a>
        <a href="frontend/register.php" style="color:var(--accent);">Get Started</a>
    <?php endif; ?>
</div>

<nav class="navbar" id="navbar">
    <a href="index.php" class="nav-brand">AUTO<span>NOVA</span></a>
    <ul class="nav-links">
        <li><a href="#services">Services</a></li>
        <li><a href="#how">How It Works</a></li>
        <li><a href="#why">Why Us</a></li>
        <li><a href="frontend/about.php">About</a></li>
        <li><a href="frontend/contact.php">Contact</a></li>
    </ul>
    <div class="nav-actions">
        <?php if ($loggedIn): ?>
            <a href="<?= $dashUrl ?>" class="nav-user">
                <div class="nav-user-avatar">
                    <?php if ($userAvatar): ?>
                        <img src="<?= $userAvatar ?>" alt="avatar" style="width:100%;height:100%;object-fit:cover">
                    <?php else: ?>
                        <?= $initials ?>
                    <?php endif; ?>
                </div>
                <div class="nav-user-text">
                    <span class="nav-user-welcome">Welcome back</span>
                    <span class="nav-user-name"><?= $userName ?></span>
                </div>
            </a>
            <a href="<?= $dashUrl ?>" class="nav-user-dash">Dashboard →</a>
        <?php else: ?>
            <a href="frontend/login.php"    class="btn-nav-login">Sign In</a>
            <a href="frontend/register.php" class="btn-nav-cta">Get Started</a>
        <?php endif; ?>
    </div>
    <button class="hamburger" onclick="toggleMenu()">☰</button>
</nav>

<section class="hero" id="home">
    <div class="hero-bg"></div>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="hero-vline"></div>

    <svg class="hero-wave" viewBox="0 0 1440 220" xmlns="http://www.w3.org/2000/svg">
        <path fill="#c9a84c" d="M0,120 C360,180 1080,60 1440,120 L1440,220 L0,220 Z"/>
    </svg>
    <svg class="hero-wave2" viewBox="0 0 1440 220" xmlns="http://www.w3.org/2000/svg">
        <path fill="#c9a84c" d="M0,90 C480,160 960,30 1440,90 L1440,220 L0,220 Z"/>
    </svg>

    <div class="hero-content">
        <div class="hero-eyebrow">Precision Vehicle Services</div>
        <h1 class="hero-title">
            Expert care<br>for your <em>vehicle</em>,<br>at your fingertips.
        </h1>
        <p class="hero-subtitle">
            Autonova connects car owners with certified repair services.
            Book appointments online, pay securely, and track your
            vehicle's service progress in real time — no phone calls needed.
        </p>
        <div class="hero-actions">
            <?php if ($loggedIn): ?>
                <a href="<?= $isAdmin ? 'frontend/admin/dashboard.php' : 'frontend/customer/dashboard.php?section=book' ?>" class="btn-hero-primary">Book a Service</a>
                <a href="<?= $dashUrl ?>"  class="btn-hero-secondary">My Dashboard →</a>
            <?php else: ?>
                <a href="frontend/register.php" class="btn-hero-primary">Book a Service</a>
                <a href="#how"                  class="btn-hero-secondary">How It Works</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero-stats">
        <div>
            <div class="hero-stat-num">7+</div>
            <div class="hero-stat-label">Expert Services</div>
        </div>
        <div class="hero-stat-divider"></div>
        <div>
            <div class="hero-stat-num">24/7</div>
            <div class="hero-stat-label">Online Booking</div>
        </div>
        <div class="hero-stat-divider"></div>
        <div>
            <div class="hero-stat-num">Live</div>
            <div class="hero-stat-label">Progress Tracking</div>
        </div>
        <div class="hero-stat-divider"></div>
        <div>
            <div class="hero-stat-num">100%</div>
            <div class="hero-stat-label">Secure Payments</div>
        </div>
    </div>
</section>

<section id="how">
    <div style="max-width:1200px;margin:0 auto;">
        <div class="reveal">
            <div class="section-eyebrow">Simple Process</div>
            <h2 class="section-title">Four steps to a<br><em>serviced vehicle</em></h2>
        </div>
        <div class="how-grid">
            <?php
            $steps = [
                ['01', 'Create Account',    'Register in under a minute. No paperwork, no waiting.'],
                ['02', 'Choose a Service',  'Browse our full range of expert repair and maintenance services.'],
                ['03', 'Book & Pay',        'Select your preferred date, time slot, and pay securely online.'],
                ['04', 'Track Progress',    'Follow your vehicle\'s repair journey live through your dashboard.'],
            ];
            foreach ($steps as $i => [$num, $title, $desc]):
            ?>
            <div class="how-card reveal reveal-delay-<?= $i+1 ?>">
                <div class="how-num"><?= $num ?></div>
                <div class="how-title"><?= $title ?></div>
                <div class="how-desc"><?= $desc ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="services">
    <div style="max-width:1200px;margin:0 auto;">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:1rem;">
            <div class="reveal">
                <div class="section-eyebrow">What We Offer</div>
                <h2 class="section-title">Our <em>services</em></h2>
            </div>
                        <?php if ($loggedIn): ?>
                <a href="<?= $isAdmin ? 'frontend/admin/dashboard.php' : 'frontend/customer/dashboard.php?section=book' ?>" class="btn-nav-cta" style="margin-bottom:.5rem;">
                    Book a Service →
                </a>
            <?php else: ?>
<a href="frontend/register.php" class="reveal btn-nav-cta" style="margin-bottom:.5rem;">
                View All & Book →
            </a>
            <?php endif; ?>
        </div>
        <div class="services-grid" id="servicesGrid">
            <?php
            $db = getDB();
            $svcStmt = $db->query('SELECT service_id,name,description,price,duration_min FROM services WHERE is_available=1 ORDER BY name LIMIT 6');
            $services = $svcStmt->fetchAll();
            $icons = ['oil'=>'🛢️','tire'=>'🔄','brake'=>'⚡','engine'=>'⚙️','battery'=>'🔋','ac'=>'❄️','air'=>'❄️'];
            foreach ($services as $idx => $svc):
                $iconKey = '';
                foreach ($icons as $k => $ico) { if (stripos($svc['name'], $k) !== false) { $iconKey = $ico; break; } }
                if (!$iconKey) $iconKey = '🔧';
            ?>
            <a href="frontend/service_detail.php?id=<?= $svc['service_id'] ?>" class="service-card reveal reveal-delay-<?= ($idx % 3) + 1 ?>">
                <div class="service-icon-wrap"><?= $iconKey ?></div>
                <div class="service-name"><?= htmlspecialchars($svc['name']) ?></div>
                <div class="service-desc"><?= htmlspecialchars($svc['description'] ?? '') ?></div>
                <div class="service-price">$<?= number_format($svc['price'], 2) ?></div>
                <div class="service-duration">~<?= (int)$svc['duration_min'] ?> min</div>
                <div class="service-arrow">→</div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="why">
    <div style="max-width:1200px;margin:0 auto;">
        <div class="why-layout">
            <div class="why-visual reveal">
                <div class="why-card-big">
                    <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.6rem;">Average Response</div>
                    <div class="why-stat-big">2 hrs</div>
                    <div class="why-stat-label">From booking to service start</div>
                    <div style="margin-top:1.5rem;height:1px;background:rgba(255,255,255,.06);"></div>
                    <div style="display:flex;gap:1.5rem;margin-top:1.2rem;">
                        <div>
                            <div style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;color:var(--text-primary);font-weight:300;">98%</div>
                            <div style="font-size:.62rem;color:var(--text-muted);letter-spacing:.1em;">Satisfaction</div>
                        </div>
                        <div style="width:1px;background:rgba(255,255,255,.06);"></div>
                        <div>
                            <div style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;color:var(--text-primary);font-weight:300;">500+</div>
                            <div style="font-size:.62rem;color:var(--text-muted);letter-spacing:.1em;">Vehicles Serviced</div>
                        </div>
                    </div>
                </div>
                <div class="why-card-small">
                    <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.6rem;">
                        <span style="color:var(--success);font-size:.8rem;">●</span>
                        <span style="font-size:.7rem;color:var(--text-muted);">Booking Confirmed</span>
                    </div>
                    <div style="font-size:.82rem;color:var(--text-primary);">Oil Change — Toyota Corolla</div>
                    <div style="font-size:.68rem;color:var(--text-muted);margin-top:.3rem;">Today · 10:30 AM · $25.00</div>
                </div>
            </div>

            <div>
                <div class="section-eyebrow reveal">Why Choose Us</div>
                <h2 class="section-title reveal">Built for <em>modern</em><br>car owners</h2>
                <div class="why-points">
                    <?php
                    $points = [
                        ['🗓️', 'Instant Online Booking',   'Choose your service, pick a slot, and confirm in under 2 minutes — any time of day.'],
                        ['🔒', 'Secure Payments',           'Your transactions are encrypted end-to-end. We support credit, debit, and online payment methods.'],
                        ['📍', 'Real-Time Progress',        'Track your vehicle\'s repair status live. No more waiting anxiously by the phone.'],
                        ['📊', 'Full Transparency',         'See itemised service details, pricing, and technician notes — every step of the way.'],
                    ];
                    foreach ($points as $i => [$icon, $title, $desc]):
                    ?>
                    <div class="why-point reveal reveal-delay-<?= $i+1 ?>">
                        <div class="why-point-icon"><?= $icon ?></div>
                        <div>
                            <div class="why-point-title"><?= $title ?></div>
                            <div class="why-point-desc"><?= $desc ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
$liveReviews = [];
try {
    $rstmt = $db->query(
        'SELECT r.rating, r.comment, r.created_at,
                u.full_name AS reviewer_name,
                s.name AS service_name
         FROM reviews r
         JOIN users    u ON r.customer_id = u.user_id
         JOIN services s ON r.service_id  = s.service_id
         WHERE r.status = "approved" AND r.comment IS NOT NULL AND r.comment != ""
         ORDER BY r.created_at DESC LIMIT 6'
    );
    $liveReviews = $rstmt->fetchAll();
} catch (Exception $e) { $liveReviews = []; }

$fallbackTestimonials = [
    ['Booked an oil change at 11pm, showed up next morning — car was ready by noon. Incredible.',   'Karim M.',  'Toyota Camry owner',    5],
    ['Finally a repair shop I can trust. The live tracking feature alone is worth it.',              'Sara T.',   'Honda Civic owner',     5],
    ['Professional, fast, and totally transparent. I knew exactly what was happening with my car.', 'Omar R.',   'BMW 3 Series owner',    5],
];
$showReviews = !empty($liveReviews);
?>
<section>
    <div style="max-width:1200px;margin:0 auto;">
        <div class="reveal" style="text-align:center;margin-bottom:1rem;">
            <div class="section-eyebrow" style="justify-content:center;">Customer Stories</div>
            <h2 class="section-title">What our customers <em>say</em></h2>
            <?php if ($showReviews): ?>
            <p style="font-size:.8rem;color:var(--text-muted);margin-top:.5rem">Real reviews from verified customers</p>
            <?php endif; ?>
        </div>
        <div class="testimonials-grid">
            <?php if ($showReviews):
                foreach ($liveReviews as $i => $rev):
                $stars = str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5-(int)$rev['rating']);
                $initial = strtoupper(substr($rev['reviewer_name'], 0, 1));
                $nameParts = explode(' ', $rev['reviewer_name']);
                $displayName = $nameParts[0] . ' ' . strtoupper(substr(end($nameParts),0,1)) . '.';
            ?>
            <div class="testimonial-card reveal reveal-delay-<?= ($i%3)+1 ?>">
                <div class="testimonial-stars"><?= $stars ?></div>
                <div class="testimonial-text">"<?= htmlspecialchars($rev['comment']) ?>"</div>
                <div class="testimonial-author">
                    <div class="testimonial-avatar"><?= $initial ?></div>
                    <div>
                        <div class="testimonial-name"><?= htmlspecialchars($displayName) ?></div>
                        <div class="testimonial-meta"><?= htmlspecialchars($rev['service_name']) ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; else:
                foreach ($fallbackTestimonials as $i => [$quote, $name, $sub, $rating]):
            ?>
            <div class="testimonial-card reveal reveal-delay-<?= $i+1 ?>">
                <div class="testimonial-stars">★★★★★</div>
                <div class="testimonial-text"><?= htmlspecialchars($quote) ?></div>
                <div class="testimonial-author">
                    <div class="testimonial-avatar"><?= strtoupper(substr($name, 0, 1)) ?></div>
                    <div>
                        <div class="testimonial-name"><?= htmlspecialchars($name) ?></div>
                        <div class="testimonial-meta"><?= htmlspecialchars($sub) ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</section>

<section class="cta-section">
    <div class="reveal">
        <h2 class="cta-title">Ready to book your<br><em>next service?</em></h2>
        <p class="cta-sub">
            Join hundreds of car owners who've already switched to
            smarter, faster, more transparent vehicle care.
        </p>
        <div class="cta-actions">
            <?php if ($loggedIn): ?>
                <a href="<?= $dashUrl ?>" class="btn-hero-primary">Go to Dashboard →</a>
                <a href="<?= $isAdmin ? 'frontend/admin/dashboard.php' : 'frontend/customer/dashboard.php?section=book' ?>" class="btn-hero-secondary">Book a Service</a>
            <?php else: ?>
                <a href="frontend/register.php" class="btn-hero-primary">Create Free Account</a>
                <a href="frontend/login.php"    class="btn-hero-secondary">Sign In</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<footer>
    <div style="max-width:1200px;margin:0 auto;">
        <div class="footer-grid">
            <div>
                <div class="footer-brand">AUTONOVA</div>
                <div class="footer-tagline">
                    Precision vehicle services, modernised. Book, pay, and track —
                    all from one secure platform.
                </div>
                <div style="margin-top:1.2rem;display:flex;gap:.8rem;">
                    <a href="frontend/contact.php" style="width:32px;height:32px;border-radius:6px;border:1px solid rgba(255,255,255,.08);display:flex;align-items:center;justify-content:center;font-size:.8rem;color:var(--text-muted);text-decoration:none;transition:border-color .2s,color .2s;"
                       onmouseover="this.style.borderColor='rgba(201,168,76,.3)';this.style.color='var(--accent)'"
                       onmouseout="this.style.borderColor='rgba(255,255,255,.08)';this.style.color='var(--text-muted)'" title="Contact Us">✉</a>
                    <a href="frontend/about.php" style="width:32px;height:32px;border-radius:6px;border:1px solid rgba(255,255,255,.08);display:flex;align-items:center;justify-content:center;font-size:.8rem;color:var(--text-muted);text-decoration:none;transition:border-color .2s,color .2s;"
                       onmouseover="this.style.borderColor='rgba(201,168,76,.3)';this.style.color='var(--accent)'"
                       onmouseout="this.style.borderColor='rgba(255,255,255,.08)';this.style.color='var(--text-muted)'" title="About Us">ℹ</a>
                </div>
            </div>
            <div>
                <div class="footer-col-title">Services</div>
                <ul class="footer-links">
                    <?php
                    $footerServices = [
                        1 => 'Oil Change',
                        2 => 'Brake Inspection',
                        3 => 'Tire Rotation',
                        4 => 'Brake Pad Replacement',
                        5 => 'Battery Test & Replacement',
                        6 => 'Air Filter Replacement',
                        7 => 'Vehicle Diagnostics',
                    ];
                    foreach ($footerServices as $sid => $sname):
                        if ($loggedIn && !$isAdmin):
                            $svcUrl = 'frontend/book_service.php?service_id=' . $sid;
                        elseif ($loggedIn && $isAdmin):
                            $svcUrl = 'frontend/browse_services.php';
                        else:
                            $svcUrl = 'frontend/browse_services.php';
                        endif;
                    ?>
                    <li><a href="<?= $svcUrl ?>"><?= htmlspecialchars($sname) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <div class="footer-col-title">Account</div>
                <ul class="footer-links">
                    <?php if ($loggedIn): ?>
                        <li><a href="<?= $dashUrl ?>">Dashboard</a></li>
                        <?php if (!$isAdmin): ?>
                        <li><a href="frontend/customer/dashboard.php?section=book">Book Service</a></li>
                        <li><a href="frontend/customer/dashboard.php?section=bookings">My Bookings</a></li>
                        <li><a href="frontend/customer/dashboard.php?section=track">Track Progress</a></li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li><a href="frontend/register.php">Create Account</a></li>
                        <li><a href="frontend/login.php">Sign In</a></li>
                        <li><a href="frontend/customer/dashboard.php">My Bookings</a></li>
                        <li><a href="frontend/customer/dashboard.php">Track Progress</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div>
                <div class="footer-col-title">Legal</div>
                <ul class="footer-links">
                    <li><a href="frontend/terms.php">Terms of Service</a></li>
                    <li><a href="frontend/privacy.php">Privacy Policy</a></li>
                    <li><a href="frontend/contact.php">Contact Us</a></li>
                    <li><a href="frontend/faq.php">FAQ</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="footer-copy">© <?= date('Y') ?> Autonova. Created by Hadi Khalil.</div>
            <div class="footer-legal">
                <a href="frontend/terms.php">Terms</a>
                <a href="frontend/privacy.php">Privacy</a>
                <a href="frontend/faq.php">FAQ</a>
            </div>
        </div>
    </div>
</footer>

<script>
window.addEventListener('scroll', () => {
    document.getElementById('navbar').classList.toggle('scrolled', scrollY > 40);
});

function toggleMenu() {
    document.getElementById('mobileMenu').classList.toggle('open');
}

const observer = new IntersectionObserver(entries => {
    entries.forEach(e => {
        if (e.isIntersecting) {
            e.target.classList.add('visible');
            observer.unobserve(e.target);
        }
    });
}, { threshold: 0.12 });

document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        const target = document.querySelector(a.getAttribute('href'));
        if (target) {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});
</script>
<script src="frontend/assets/js/theme.js"></script>
</body>
</html>
