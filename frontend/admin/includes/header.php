<?php
require_once __DIR__ . '/../../../backend/config.php';
if (!isLoggedIn()) redirect('frontend/login.php');
if (!isAdmin())    redirect('frontend/customer/dashboard.php');

$name     = htmlspecialchars($_SESSION['full_name']);
$initials = strtoupper(substr($name, 0, 1));

// Determine current page for active state
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $pageTitle ?? 'Admin' ?> — Autonova</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
    :root { --sw: 240px; }
    body { display: flex; }
    .sidebar { width: var(--sw); position: fixed; top: 0; left: 0; height: 100vh; z-index: var(--z-sidebar); }
    .s-logo { padding: 1.5rem 1.3rem 1.1rem; border-bottom: 1px solid var(--border-subtle); }
    .logo-text { font-family: var(--font-heading); font-size: 1.55rem; font-weight: 300; color: #fff; letter-spacing: 0.1em; }
    .logo-badge { display: inline-block; font-size: 0.52rem; background: rgba(231, 76, 60, 0.12); border: 1px solid rgba(231, 76, 60, 0.3); color: var(--danger); letter-spacing: 0.2em; text-transform: uppercase; padding: 0.15rem 0.4rem; border-radius: 3px; margin-top: 0.3rem; }
    .s-user { padding: 0.9rem 1.3rem; border-bottom: 1px solid var(--border-subtle); display: flex; align-items: center; gap: 0.75rem; }
    .u-name { font-size: 0.78rem; color: #fff; }
    .u-role { font-size: 0.58rem; color: var(--danger); letter-spacing: 0.12em; text-transform: uppercase; }
    .s-nav { flex: 1; padding: 0.7rem 0; overflow-y: auto; }
    .nav-section { font-size: 0.57rem; color: var(--text-secondary); letter-spacing: 0.25em; text-transform: uppercase; padding: 0.65rem 1.3rem 0.3rem; }
    .nav-item { display: flex; align-items: center; gap: 0.7rem; padding: 0.58rem 1.3rem; color: var(--text-secondary); font-size: 0.78rem; border-left: 2px solid transparent; cursor: pointer; transition: all 0.2s; position: relative; text-decoration: none; }
    .nav-item:hover { color: #fff; background: rgba(255, 255, 255, 0.03); border-left-color: rgba(201, 168, 76, 0.25); }
    .nav-item.active { color: var(--accent-light); background: rgba(201, 168, 76, 0.07); border-left-color: var(--accent); }
    .nav-item .ni { font-size: 1rem; width: 20px; text-align: center; flex-shrink: 0; }
    .badge-dot { position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); background: var(--danger); color: #fff; font-size: 0.5rem; font-weight: 700; padding: 0.1rem 0.35rem; border-radius: 8px; min-width: 16px; text-align: center; }
    .s-foot { padding: 0.85rem 1.3rem; border-top: 1px solid var(--border-subtle); }
    .btn-home { display: flex; align-items: center; gap: 0.55rem; width: 100%; background: none; border: 1px solid rgba(255, 255, 255, 0.07); color: var(--text-secondary); font-size: 0.72rem; padding: 0.5rem 0.85rem; border-radius: 4px; cursor: pointer; transition: all 0.2s; text-decoration: none; margin-bottom: 0.5rem; }
    .btn-home:hover { background: rgba(255, 255, 255, 0.04); border-color: rgba(255, 255, 255, 0.18); color: #fff; }
    .main { margin-left: var(--sw); flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .tb-title { font-family: var(--font-heading); font-size: 1.35rem; font-weight: 300; color: #fff; }
    .tb-sub { font-size: 0.66rem; color: var(--text-secondary); margin-top: 0.1rem; }
    .content { padding: 1.5rem; flex: 1; }
    .stat-card { background: var(--bg-secondary); border: 1px solid var(--border-subtle); border-radius: var(--border-radius); padding: 1.1rem 1.3rem; position: relative; overflow: hidden; transition: transform 0.2s; }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card::after { content: ''; position: absolute; top: 0; left: 0; width: 3px; height: 100%; }
    .stat-card.gold::after { background: var(--accent); }
    .stat-card.green::after { background: var(--success); }
    .stat-card.blue::after { background: var(--info); }
    .stat-card.red::after { background: var(--danger); }
    .avatar { width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, var(--danger), #c0392b); display: flex; align-items: center; justify-content: center; font-family: var(--font-heading); font-size: 0.95rem; color: #fff; font-weight: 600; flex-shrink: 0; }
    .modal-bg { display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); z-index: 500; align-items: center; justify-content: center; padding: 1rem; }
    .modal-bg.open { display: flex; }
    .modal { background: var(--bg-secondary); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: var(--border-radius-lg); width: 100%; max-width: 540px; max-height: 90vh; overflow-y: auto; animation: fadeUp 0.25s ease; }
    .modal-head { padding: 1.1rem 1.4rem; border-bottom: 1px solid rgba(255, 255, 255, 0.06); display: flex; align-items: center; justify-content: space-between; }
    .modal-title { font-family: var(--font-heading); font-size: 1.1rem; font-weight: 300; color: #fff; }
    .modal-close { background: none; border: none; color: var(--text-secondary); font-size: 1.2rem; cursor: pointer; transition: color 0.2s; }
    .modal-close:hover { color: #fff; }
    .modal-body { padding: 1.4rem; }
    .modal-foot { padding: 0.9rem 1.4rem; border-top: 1px solid rgba(255, 255, 255, 0.06); display: flex; justify-content: flex-end; gap: 0.6rem; }
    .bar-chart { display: flex; align-items: flex-end; gap: 0.4rem; height: 80px; margin-top: 0.8rem; }
    .bar { flex: 1; background: rgba(201, 168, 76, 0.18); border-radius: 3px 3px 0 0; transition: height 0.4s; position: relative; min-height: 4px; cursor: default; }
    .bar:hover { background: rgba(201, 168, 76, 0.35); }
    .bar-label { position: absolute; bottom: -18px; left: 50%; transform: translateX(-50%); font-size: 0.52rem; color: var(--text-secondary); white-space: nowrap; }
    .progress-bar-wrap { height: 5px; background: rgba(255, 255, 255, 0.06); border-radius: 3px; overflow: hidden; margin-top: 0.3rem; }
    .progress-bar-fill { height: 100%; border-radius: 3px; transition: width 0.5s; }
    .search-bar { background: var(--bg-tertiary); border: 1px solid rgba(255, 255, 255, 0.07); color: #fff; font-family: var(--font-body); font-size: 0.78rem; padding: 0.42rem 0.85rem; border-radius: 5px; outline: none; width: 190px; transition: border-color 0.2s; }
    .search-bar:focus { border-color: rgba(201, 168, 76, 0.4); }
    .search-bar::placeholder { color: #3d4657; }
    .filter-tabs { display: flex; gap: 0.35rem; flex-wrap: wrap; }
    .filter-tab { font-size: 0.6rem; letter-spacing: 0.1em; text-transform: uppercase; padding: 0.28rem 0.65rem; border-radius: 4px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.08); background: transparent; color: var(--text-secondary); font-family: var(--font-body); transition: all 0.2s; }
    .filter-tab.active { background: rgba(201, 168, 76, 0.1); border-color: rgba(201, 168, 76, 0.3); color: var(--accent-light); }
    .menu-toggle { display: none; background: none; border: none; color: #fff; font-size: 1.3rem; cursor: pointer; }
    @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 900px) { .two-col { grid-template-columns: 1fr; } .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .sidebar.open { transform: translateX(0); } .main { margin-left: 0; } .menu-toggle { display: block; } }
</style>
</head>
<body>
