<?php
require_once __DIR__ . '/../backend/config.php';
http_response_code(404);
$loggedIn = isLoggedIn();
$dash = $loggedIn ? (isAdmin() ? 'admin/dashboard.php' : 'customer/dashboard.php') : '../index.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Page Not Found — Autonova</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../frontend/assets/css/style.css">
<style>

*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg-primary);font-family:'DM Sans',sans-serif;color:var(--text-secondary);min-height:100vh;display:flex;flex-direction:column}
nav{background:var(--bg-elevated);border-bottom:1px solid var(--border-subtle);padding:.9rem 1.8rem;display:flex;align-items:center;justify-content:space-between}
.brand{font-family:'Cormorant Garamond',serif;font-size:1.35rem;font-weight:300;color:var(--text-primary);letter-spacing:.1em;text-decoration:none}
.nav-link{font-size:.73rem;color:var(--text-muted);text-decoration:none;transition:color .2s}
.nav-link:hover{color:var(--accent)}
.page{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:3rem 1.5rem}
.code{font-family:'Cormorant Garamond',serif;font-size:8rem;font-weight:300;color:var(--accent);line-height:1;margin-bottom:.5rem;opacity:.6}
.title{font-family:'Cormorant Garamond',serif;font-size:2.2rem;font-weight:300;color:var(--text-primary);margin-bottom:.8rem}
.sub{font-size:.88rem;color:var(--text-muted);line-height:1.7;max-width:380px;margin:0 auto 2rem}
.actions{display:flex;gap:.8rem;flex-wrap:wrap;justify-content:center}
.btn{display:inline-flex;align-items:center;gap:.4rem;padding:.8rem 1.6rem;border-radius:6px;font-family:'DM Sans',sans-serif;font-size:.74rem;font-weight:500;letter-spacing:.14em;text-transform:uppercase;text-decoration:none;transition:all .2s}
.btn-gold{background:linear-gradient(135deg,var(--accent),var(--accent));color:var(--bg-primary)}
.btn-gold:hover{opacity:.88;transform:translateY(-1px)}
.btn-outline{border:1px solid var(--border-medium);color:var(--text-muted)}
.btn-outline:hover{border-color:rgba(201,168,76,.3);color:var(--accent)}
footer{padding:1.5rem;text-align:center;font-size:.68rem;color:var(--text-muted);border-top:1px solid var(--border-subtle)}
footer a{color:var(--text-muted);text-decoration:none;margin:0 .5rem}
footer a:hover{color:var(--accent)}
</style>
</head>
<body>

<nav>
  <a href="<?= $dash ?>" class="brand">AUTONOVA</a>
  <a href="<?= $dash ?>" class="nav-link"><?= $loggedIn ? '← Dashboard' : '← Home' ?></a>
</nav>

<div class="page">
  <div class="code">404</div>
  <h1 class="title">Page Not Found</h1>
  <p class="sub">The page you're looking for doesn't exist or has been moved. Let's get you back on track.</p>
  <div class="actions">
    <a href="<?= $dash ?>" class="btn btn-gold">
      <?= $loggedIn ? '← Back to Dashboard' : '← Back to Home' ?>
    </a>
    <a href="contact.php" class="btn btn-outline">Contact Support</a>
  </div>
</div>

<footer>
  © <?= date('Y') ?> Autonova &nbsp;·&nbsp;
  <a href="terms.php">Terms</a>
  <a href="privacy.php">Privacy</a>
  <a href="contact.php">Contact</a>
</footer>

<script src="assets/js/theme.js"></script>
</body>
</html>
