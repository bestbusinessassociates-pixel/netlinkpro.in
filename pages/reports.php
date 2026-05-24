<?php
include '../includes/header.php';
include '../config/db.php';

// Summary stats
$total_customers = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM customers"))[0] ?? 0;
$total_orders    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders"))[0] ?? 0;
$total_revenue   = mysqli_fetch_row(mysqli_query($conn, "SELECT SUM(amount) FROM orders WHERE status='completed'"))[0] ?? 0;
$pending_orders  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE status='pending'"))[0] ?? 0;
$total_prospects = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM prospects"))[0] ?? 0;
$converted       = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM prospects WHERE status='converted'"))[0] ?? 0;

// Orders by status
$by_status = mysqli_query($conn, "SELECT status, COUNT(*) as cnt, SUM(amount) as total FROM orders GROUP BY status");

// Monthly orders (last 6 months)
$monthly = mysqli_query($conn, "SELECT DATE_FORMAT(created_at, '%b %Y') as month, COUNT(*) as cnt, SUM(amount) as total FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY created_at");
?>

<div class="topbar">
  <div>
    <div class="page-title">Reports</div>
    <div class="page-sub">Business overview & analytics</div>
  </div>
</div>

<div class="content">

  <!-- Summary -->
  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-icon">💰</div>
      <div class="stat-value">₹<?= number_format($total_revenue, 0) ?></div>
      <div class="stat-label">Total Revenue</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📦</div>
      <div class="stat-value"><?= $total_orders ?></div>
      <div class="stat-label">Total Orders</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">⏳</div>
      <div class="stat-value"><?= $pending_orders ?></div>
      <div class="stat-label">Pending Orders</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🎯</div>
      <div class="stat-value"><?= $total_prospects > 0 ? round(($converted/$total_prospects)*100) : 0 ?>%</div>
      <div class="stat-label">Conversion Rate</div>
    </div>
  </div>

  <!-- Orders by Status -->
  <div class="card">
    <div class="card-header"><span class="card-title">📊 Orders by Status</span></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Status</th><th>Count</th><th>Revenue</th></tr>
        </thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($by_status)): ?>
            <?php
              $badge = match($row['status']) {
                  'completed'  => 'badge-green',
                  'cancelled'  => 'badge-red',
                  'processing' => 'badge-blue',
                  default      => 'badge-yellow'
              };
            ?>
            <tr>
              <td><span class="badge <?= $badge ?>"><?= ucfirst($row['status']) ?></span></td>
              <td><?= $row['cnt'] ?></td>
              <td>₹<?= number_format($row['total'], 2) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Monthly Summary -->
  <div class="card">
    <div class="card-header"><span class="card-title">📅 Monthly Orders (Last 6 Months)</span></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Month</th><th>Orders</th><th>Revenue</th></tr>
        </thead>
        <tbody>
          <?php
            mysqli_data_seek($monthly, 0);
            $has = false;
            while ($row = mysqli_fetch_assoc($monthly)):
              $has = true;
          ?>
            <tr>
              <td><?= $row['month'] ?></td>
              <td><?= $row['cnt'] ?></td>
              <td>₹<?= number_format($row['total'], 2) ?></td>
            </tr>
          <?php endwhile; ?>
          <?php if (!$has): ?>
            <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:32px">No data yet</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php include '../includes/footer.php'; ?>
