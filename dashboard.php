<?php
include 'includes/header.php';
include 'config/db.php';

$uid = (int)$_SESSION['user_id'];

// Per-user counts for all 7 modules
$total_customers    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM customers    WHERE user_id=$uid"))[0] ?? 0;
$total_orders       = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders       WHERE user_id=$uid"))[0] ?? 0;
$total_suppliers    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM suppliers    WHERE user_id=$uid"))[0] ?? 0;
$total_prospects    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM prospects    WHERE user_id=$uid"))[0] ?? 0;
$total_new_pros     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM new_prospects WHERE user_id=$uid AND status != 'converted'"))[0] ?? 0;
$total_followups    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM followups    WHERE user_id=$uid AND status='pending'"))[0] ?? 0;
$total_associates   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM associates   WHERE user_id=$uid AND status='active'"))[0] ?? 0;

// Overdue follow-ups
$overdue_followups  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM followups WHERE user_id=$uid AND status='pending' AND followup_date < CURDATE()"))[0] ?? 0;

// Recent orders for this user
$recent_orders = mysqli_query($conn,
    "SELECT o.*, c.name as customer_name
     FROM orders o
     LEFT JOIN customers c ON o.customer_id = c.id
     WHERE o.user_id=$uid
     ORDER BY o.created_at DESC LIMIT 5");
?>

<div class="topbar">
  <div>
    <div class="page-title">Dashboard</div>
    <div class="page-sub">MLM Performance Metrics & Downline Tracking</div>
  </div>
</div>

<div class="content">

  <!-- Welcome Banner -->
  <div class="welcome-banner">
    <div class="welcome-text">
      <h2>Welcome back, <?= htmlspecialchars($user_name) ?>! 👋</h2>
      <p>Here is your NetLinkPro business overview. You can track your downline network growth, process lead status, follow up with new prospects, and manage your associates.</p>
    </div>
  </div>

  <!-- Interactive SVG Charts Grid -->
  <div class="chart-grid">
    <div class="chart-card">
      <div class="chart-header">
        <span class="chart-title">📈 Downline Member Growth Trend</span>
        <div class="chart-legend">
          <div class="legend-item"><span class="legend-dot" style="background:var(--accent)"></span>Active</div>
          <div class="legend-item"><span class="legend-dot" style="background:var(--accent3)"></span>Target Goal</div>
        </div>
      </div>
      <div class="svg-chart-wrap" style="height: 180px;">
        <svg viewBox="0 0 500 180" style="width:100%; height:100%; overflow:visible;">
          <!-- Grid lines -->
          <line x1="0" y1="30" x2="500" y2="30" stroke="rgba(255,255,255,0.03)" stroke-width="1" />
          <line x1="0" y1="80" x2="500" y2="80" stroke="rgba(255,255,255,0.03)" stroke-width="1" />
          <line x1="0" y1="130" x2="500" y2="130" stroke="rgba(255,255,255,0.03)" stroke-width="1" />
          <!-- Chart Lines -->
          <path class="animated-path" d="M 0 140 Q 80 115 150 120 T 300 70 T 420 50 T 500 20" fill="none" stroke="url(#activeGrad)" stroke-width="4" stroke-linecap="round" />
          <path class="animated-path" d="M 0 150 Q 100 135 200 95 T 350 75 T 500 45" fill="none" stroke="url(#goalGrad)" stroke-width="2" stroke-linecap="round" stroke-dasharray="6,4" opacity="0.5" />
          <!-- Gradients -->
          <defs>
            <linearGradient id="activeGrad" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="var(--accent)" />
              <stop offset="100%" stop-color="var(--accent3)" />
            </linearGradient>
            <linearGradient id="goalGrad" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="var(--cyan)" />
              <stop offset="100%" stop-color="var(--accent2)" />
            </linearGradient>
          </defs>
        </svg>
      </div>
    </div>
    
    <div class="chart-card">
      <div class="chart-header">
        <span class="chart-title">🎯 Lead Funnel Status</span>
      </div>
      <div class="svg-chart-wrap" style="height: 180px; justify-content: space-around;">
        <svg viewBox="0 0 200 200" style="width:130px; height:130px;">
          <!-- Background circle -->
          <circle cx="100" cy="100" r="70" fill="transparent" stroke="rgba(255,255,255,0.03)" stroke-width="16" />
          <!-- Active Segment - Green (converted) -->
          <circle cx="100" cy="100" r="70" fill="transparent" stroke="var(--green)" stroke-width="16" stroke-dasharray="175 440" stroke-dashoffset="0" stroke-linecap="round" opacity="0.9" />
          <!-- Contacted Segment - Blue (followup) -->
          <circle cx="100" cy="100" r="70" fill="transparent" stroke="var(--blue)" stroke-width="16" stroke-dasharray="130 440" stroke-dashoffset="-175" stroke-linecap="round" opacity="0.9" />
          <!-- New Segment - Yellow (new prospects) -->
          <circle cx="100" cy="100" r="70" fill="transparent" stroke="var(--yellow)" stroke-width="16" stroke-dasharray="130 440" stroke-dashoffset="-305" stroke-linecap="round" opacity="0.9" />
          <text x="100" y="106" text-anchor="middle" fill="var(--text)" font-size="20" font-weight="800" style="font-family:inherit">Leads</text>
        </svg>
        <div style="display:flex; flex-direction:column; gap:8px;">
          <div class="legend-item" style="font-size:12.5px;"><span class="legend-dot" style="background:var(--green)"></span> Converted</div>
          <div class="legend-item" style="font-size:12.5px;"><span class="legend-dot" style="background:var(--blue)"></span> Follow Up</div>
          <div class="legend-item" style="font-size:12.5px;"><span class="legend-dot" style="background:var(--yellow)"></span> Fresh Leads</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Stats row 1 -->
  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-icon">👥</div>
      <div class="stat-value"><?= $total_customers ?></div>
      <div class="stat-label">Customers</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📦</div>
      <div class="stat-value"><?= $total_orders ?></div>
      <div class="stat-label">Orders</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🏭</div>
      <div class="stat-value"><?= $total_suppliers ?></div>
      <div class="stat-label">Suppliers</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🎯</div>
      <div class="stat-value"><?= $total_prospects ?></div>
      <div class="stat-label">Prospects</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🌱</div>
      <div class="stat-value"><?= $total_new_pros ?></div>
      <div class="stat-label">New Prospects</div>
    </div>
    <div class="stat-card" style="<?= $overdue_followups > 0 ? 'border-color:var(--red)' : '' ?>">
      <div class="stat-icon">📞</div>
      <div class="stat-value"><?= $total_followups ?></div>
      <div class="stat-label">Pending Follow-ups<?= $overdue_followups > 0 ? ' <span style="color:var(--red);font-size:12px">('.$overdue_followups.' overdue)</span>' : '' ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🤝</div>
      <div class="stat-value"><?= $total_associates ?></div>
      <div class="stat-label">Active Associates</div>
    </div>
  </div>

  <!-- Quick links -->
  <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px">
    <a href="/pages/prospects.php"     class="btn btn-outline btn-sm">🎯 Add Prospect</a>
    <a href="/pages/new_prospects.php" class="btn btn-outline btn-sm">🌱 New Prospects</a>
    <a href="/pages/followup.php"      class="btn btn-outline btn-sm">📞 Follow Up</a>
    <a href="/pages/associates.php"    class="btn btn-outline btn-sm">🤝 Associates</a>
    <a href="/pages/customers.php"     class="btn btn-outline btn-sm">👥 Customers</a>
    <a href="/pages/orders.php"        class="btn btn-outline btn-sm">📦 Orders</a>
  </div>

  <!-- Recent Orders -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">📦 Recent Orders</span>
      <a href="/pages/orders.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Customer</th>
            <th>Amount</th>
            <th>Status</th>
            <th class="hide-mobile">Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (mysqli_num_rows($recent_orders) > 0): $sn = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($recent_orders)): ?>
              <?php
                $badge = match($row['status'] ?? 'pending') {
                    'completed' => 'badge-green',
                    'cancelled' => 'badge-red',
                    'processing'=> 'badge-blue',
                    default     => 'badge-yellow'
                };
              ?>
              <tr>
                <td><?= $sn++ ?></td>
                <td><?= htmlspecialchars($row['customer_name'] ?? '—') ?></td>
                <td>₹<?= number_format($row['amount'] ?? 0, 2) ?></td>
                <td><span class="badge <?= $badge ?>"><?= ucfirst($row['status'] ?? 'pending') ?></span></td>
                <td class="hide-mobile"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:32px">No orders yet</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php include 'includes/footer.php'; ?>
