<?php
include '../includes/header.php';
include '../config/db.php';

$msg = '';
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    $name    = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email   = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone   = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $company = mysqli_real_escape_string($conn, trim($_POST['company']));
    mysqli_query($conn, "INSERT INTO suppliers (user_id, name, email, phone, company) VALUES ($uid,'$name','$email','$phone','$company')");
    $msg = ['type' => 'success', 'text' => 'Supplier added!'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $id      = (int)$_POST['id'];
    $name    = mysqli_real_escape_string($conn, trim($_POST['name']));
    $company = mysqli_real_escape_string($conn, trim($_POST['company']));
    $email   = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone   = mysqli_real_escape_string($conn, trim($_POST['phone']));
    mysqli_query($conn, "UPDATE suppliers SET name='$name', company='$company', email='$email', phone='$phone' WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Supplier updated.'];
}

if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM suppliers WHERE id=" . (int)$_GET['delete'] . " AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Supplier deleted.'];
}

$suppliers = mysqli_query($conn, "SELECT * FROM suppliers WHERE user_id=$uid ORDER BY id DESC");
$total     = mysqli_num_rows($suppliers);
?>

<div class="topbar">
  <div>
    <div class="page-title">Suppliers</div>
    <div class="page-sub"><?= $total ?> suppliers</div>
  </div>
  <button class="btn btn-primary btn-sm" data-modal="add-supplier-modal">+ Add Supplier</button>
</div>

<div class="content">
  <?php if ($msg): ?>
    <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header"><span class="card-title">🏭 Supplier List</span></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Name</th><th>Company</th><th>Email</th><th>Phone</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($total > 0): $sn = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($suppliers)): ?>
              <tr>
                <td><?= $sn++ ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['company']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= htmlspecialchars($row['phone']) ?></td>
                <td>
                  <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <button type="button" class="btn btn-outline btn-sm"
                      data-edit-id="<?= $row['id'] ?>"
                      data-edit-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"
                      data-edit-company="<?= htmlspecialchars($row['company'], ENT_QUOTES) ?>"
                      data-edit-email="<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>"
                      data-edit-phone="<?= htmlspecialchars($row['phone'], ENT_QUOTES) ?>"
                      onclick="openEditSupplier(this)">Edit</button>
                    <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm"
                       data-confirm="Delete <?= htmlspecialchars($row['name']) ?>?">Delete</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:32px">No suppliers yet</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Supplier Modal -->
<div class="modal-overlay" id="add-supplier-modal">
  <div class="modal">
    <div class="modal-title">Add Supplier</div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Name *</label>
          <input type="text" name="name" required placeholder="Supplier Name">
        </div>
        <div class="form-group-inline">
          <label>Company</label>
          <input type="text" name="company" placeholder="Company Pvt Ltd">
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" placeholder="supplier@company.com">
        </div>
        <div class="form-group-inline">
          <label>Phone</label>
          <input type="text" name="phone" placeholder="98401 23456">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Add Supplier</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Supplier Modal -->
<div class="modal-overlay" id="edit-supplier-modal">
  <div class="modal">
    <div class="modal-title">Edit Supplier</div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="es-id">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Name *</label>
          <input type="text" name="name" id="es-name" required>
        </div>
        <div class="form-group-inline">
          <label>Company</label>
          <input type="text" name="company" id="es-company">
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" id="es-email">
        </div>
        <div class="form-group-inline">
          <label>Phone</label>
          <input type="text" name="phone" id="es-phone">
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
function openEditSupplier(btn) {
  document.getElementById('es-id').value      = btn.dataset.editId;
  document.getElementById('es-name').value    = btn.dataset.editName;
  document.getElementById('es-company').value = btn.dataset.editCompany;
  document.getElementById('es-email').value   = btn.dataset.editEmail;
  document.getElementById('es-phone').value   = btn.dataset.editPhone;
  document.getElementById('edit-supplier-modal').classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>
