<?php
// ── Auth guard — include this at top of every protected page ──
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit();
}
$user_name = $_SESSION['name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'member';
$user_initial = strtoupper(substr($user_name, 0, 1));

// Detect active page
$current = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
function isActive($page) {
    global $current, $current_dir;
    if (is_array($page)) return in_array($current, $page) ? 'active' : '';
    return $current === $page ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#060a13">
  <title>NetLinkPro</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">

  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      NetLinkPro
      <span>Business Management</span>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section">Main</div>
      <a href="/dashboard.php" class="nav-link <?= isActive('dashboard.php') ?>">
        <span class="icon">🏠</span> Dashboard
      </a>

      <div class="nav-section">Management</div>
      <a href="/pages/customers.php" class="nav-link <?= isActive('customers.php') ?>">
        <span class="icon">👥</span> Customers
      </a>
      <a href="/pages/orders.php" class="nav-link <?= isActive('orders.php') ?>">
        <span class="icon">📦</span> Orders
      </a>
      <a href="/pages/suppliers.php" class="nav-link <?= isActive('suppliers.php') ?>">
        <span class="icon">🏭</span> Suppliers
      </a>
      <a href="/pages/prospects.php" class="nav-link <?= isActive('prospects.php') ?>">
        <span class="icon">🎯</span> Prospects
      </a>
      <a href="/pages/new_prospects.php" class="nav-link <?= isActive('new_prospects.php') ?>">
        <span class="icon">🌱</span> New Prospects
      </a>
      <a href="/pages/followup.php" class="nav-link <?= isActive('followup.php') ?>">
        <span class="icon">📞</span> Follow Up
      </a>
      <a href="/pages/associates.php" class="nav-link <?= isActive('associates.php') ?>">
        <span class="icon">🤝</span> Associates
      </a>

      <div class="nav-section">Reports</div>
      <a href="/pages/reports.php" class="nav-link <?= isActive('reports.php') ?>">
        <span class="icon">📊</span> Reports
      </a>

      <?php if ($user_role === 'admin'): ?>
      <div class="nav-section">Admin</div>
      <a href="/pages/users.php" class="nav-link <?= isActive('users.php') ?>">
        <span class="icon">⚙️</span> Users
      </a>
      <?php endif; ?>
    </nav>

    <div class="sidebar-user">
      <div class="user-avatar"><?= $user_initial ?></div>
      <div class="user-info">
        <div class="user-name"><?= htmlspecialchars($user_name) ?></div>
        <div class="user-role"><?= ucfirst($user_role) ?></div>
      </div>
      <a href="/logout.php" title="Logout" style="color:var(--muted);font-size:18px;text-decoration:none;transition:color .2s;"
         onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='var(--muted)'">⏻</a>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main">

  <!-- Mobile top bar -->
  <div class="mobile-nav" id="mobile-nav">
    <button id="menu-toggle" class="hamburger-btn" aria-label="Open menu">
      <span></span><span></span><span></span>
    </button>
    <span class="mobile-brand">NetLinkPro</span>
  </div>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

