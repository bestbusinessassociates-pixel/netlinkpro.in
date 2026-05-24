<?php
include '../includes/header.php';
include '../config/db.php';

$msg = '';
$uid = (int)$_SESSION['user_id'];

// Add order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    $customer_id = (int)$_POST['customer_id'];
    $amount      = (float)$_POST['amount'];
    $status      = mysqli_real_escape_string($conn, $_POST['status']);
    $notes       = mysqli_real_escape_string($conn, trim($_POST['notes']));
    mysqli_query($conn, "INSERT INTO orders (user_id, customer_id, amount, status, notes) VALUES ($uid, $customer_id, $amount, '$status', '$notes')");
    $msg = ['type' => 'success', 'text' => 'Order added successfully!'];
}

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'status') {
    $id     = (int)$_POST['id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    mysqli_query($conn, "UPDATE orders SET status='$status' WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Order status updated.'];
}

// Edit order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $id          = (int)$_POST['id'];
    $customer_id = (int)$_POST['customer_id'];
    $amount      = (float)$_POST['amount'];
    $status      = mysqli_real_escape_string($conn, $_POST['status']);
    $notes       = mysqli_real_escape_string($conn, trim($_POST['notes']));
    mysqli_query($conn, "UPDATE orders SET customer_id=$customer_id, amount=$amount, status='$status', notes='$notes' WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Order updated.'];
}

// Delete
if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM orders WHERE id=" . (int)$_GET['delete'] . " AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Order deleted.'];
}

$orders    = mysqli_query($conn, "SELECT o.*, c.name as customer_name FROM orders o LEFT JOIN customers c ON o.customer_id = c.id WHERE o.user_id=$uid ORDER BY o.id DESC");
$customers = mysqli_query($conn, "SELECT id, name FROM customers WHERE user_id=$uid ORDER BY name");
$total     = mysqli_num_rows($orders);
?>

<div class="topbar">
  <div>
    <div class="page-title">Orders</div>
    <div class="page-sub"><?= $total ?> total orders</div>
  </div>
  <button class="btn btn-primary btn-sm" data-modal="add-order-modal">+ New Order</button>
</div>

<div class="content">

  <?php if ($msg): ?>
    <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header"><span class="card-title">📦 All Orders</span></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Customer</th><th>Amount</th><th>Status</th><th>Notes</th><th>Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($total > 0): $sn = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($orders)): ?>
              <?php
                $badge = match($row['status']) {
                    'completed'  => 'badge-green',
                    'cancelled'  => 'badge-red',
                    'processing' => 'badge-blue',
                    default      => 'badge-yellow'
                };
              ?>
              <tr>
                <td><?= $sn++ ?></td>
                <td><?= htmlspecialchars($row['customer_name'] ?? '—') ?></td>
                <td>₹<?= number_format($row['amount'], 2) ?></td>
                <td>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <select name="status" onchange="this.form.submit()"
                            style="background:var(--surface);border:1px solid var(--border);color:var(--text);padding:4px 8px;border-radius:6px;font-size:13px">
                      <?php foreach(['pending','processing','completed','cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $row['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                </td>
                <td><?= htmlspecialchars($row['notes'] ?? '—') ?></td>
                <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                <td>
                  <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <button type="button" class="btn btn-outline btn-sm"
                      data-edit-id="<?= $row['id'] ?>"
                      data-edit-customer="<?= $row['customer_id'] ?>"
                      data-edit-amount="<?= $row['amount'] ?>"
                      data-edit-status="<?= htmlspecialchars($row['status'], ENT_QUOTES) ?>"
                      data-edit-notes="<?= htmlspecialchars($row['notes'] ?? '', ENT_QUOTES) ?>"
                      onclick="openEditOrder(this)">Edit</button>
                    <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm"
                       data-confirm="Delete order #<?= $sn - 1 ?>?">Delete</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:32px">No orders yet</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Order Modal -->
<div class="modal-overlay" id="add-order-modal">
  <div class="modal">
    <div class="modal-title">New Order</div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Customer *</label>
          <select name="customer_id" required>
            <option value="">Select customer…</option>
            <?php
              mysqli_data_seek($customers, 0);
              while ($c = mysqli_fetch_assoc($customers)):
            ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group-inline">
          <label>Amount (₹) *</label>
          <input type="number" name="amount" step="0.01" min="0" required placeholder="0.00">
        </div>
        <div class="form-group-inline">
          <label>Status</label>
          <select name="status">
            <option value="pending">Pending</option>
            <option value="processing">Processing</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div class="form-group-inline">
          <label>Notes</label>
          <input type="text" name="notes" placeholder="Optional notes…">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Create Order</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Order Modal -->
<div class="modal-overlay" id="edit-order-modal">
  <div class="modal">
    <div class="modal-title">Edit Order</div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="eo-id">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Customer *</label>
          <select name="customer_id" id="eo-customer" required>
            <option value="">Select customer…</option>
            <?php
              mysqli_data_seek($customers, 0);
              while ($c = mysqli_fetch_assoc($customers)):
            ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group-inline">
          <label>Amount (₹) *</label>
          <input type="number" name="amount" id="eo-amount" step="0.01" min="0" required>
        </div>
        <div class="form-group-inline">
          <label>Status</label>
          <select name="status" id="eo-status">
            <option value="pending">Pending</option>
            <option value="processing">Processing</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div class="form-group-inline">
          <label>Notes</label>
          <input type="text" name="notes" id="eo-notes">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>
<script>
function openEditOrder(btn) {
  document.getElementById('eo-id').value     = btn.dataset.editId;
  document.getElementById('eo-amount').value = btn.dataset.editAmount;
  document.getElementById('eo-notes').value  = btn.dataset.editNotes;
  const cSel = document.getElementById('eo-customer');
  for (let o of cSel.options) o.selected = (o.value == btn.dataset.editCustomer);
  const sSel = document.getElementById('eo-status');
  for (let o of sSel.options) o.selected = (o.value === btn.dataset.editStatus);
  document.getElementById('edit-order-modal').classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>
