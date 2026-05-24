<?php
include '../includes/header.php';
include '../config/db.php';

$msg = '';
$uid = (int)$_SESSION['user_id'];

$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/prospects/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    $name   = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone  = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email  = mysqli_real_escape_string($conn, trim($_POST['email']));
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $notes  = mysqli_real_escape_string($conn, trim($_POST['notes']));

    $photo = '';
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $filename = 'pros_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $photo = '/uploads/prospects/' . $filename;
            }
        } else {
            $msg = ['type' => 'error', 'text' => 'Photo must be JPG/PNG/WebP and under 2MB.'];
        }
    }

    if (!$msg) {
        $photo_esc = mysqli_real_escape_string($conn, $photo);
        mysqli_query($conn, "INSERT INTO prospects (user_id, name, phone, email, status, notes, photo) VALUES ($uid,'$name','$phone','$email','$status','$notes','$photo_esc')");
        $msg = ['type' => 'success', 'text' => 'Prospect added!'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $id     = (int)$_POST['id'];
    $name   = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone  = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email  = mysqli_real_escape_string($conn, trim($_POST['email']));
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $notes  = mysqli_real_escape_string($conn, trim($_POST['notes']));
    $photo_sql = '';
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $filename = 'pros_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $p = mysqli_real_escape_string($conn, '/uploads/prospects/' . $filename);
                $photo_sql = ", photo='$p'";
            }
        }
    }
    mysqli_query($conn, "UPDATE prospects SET name='$name', phone='$phone', email='$email', status='$status', notes='$notes'$photo_sql WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Prospect updated.'];
}

if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM prospects WHERE id=" . (int)$_GET['delete'] . " AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Prospect removed.'];
}

$prospects = mysqli_query($conn, "SELECT * FROM prospects WHERE user_id=$uid ORDER BY id DESC");
$total     = mysqli_num_rows($prospects);
?>

<div class="topbar">
  <div>
    <div class="page-title">Prospects</div>
    <div class="page-sub"><?= $total ?> prospects tracked</div>
  </div>
  <button class="btn btn-primary btn-sm" data-modal="add-prospect-modal">+ Add Prospect</button>
</div>

<div class="content">
  <?php if ($msg): ?>
    <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header"><span class="card-title">🎯 Prospect List</span></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Photo</th><th>Name</th><th>Phone</th><th>Email</th><th>Status</th><th>Notes</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($total > 0): $sn = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($prospects)): ?>
              <?php
                $badge = match($row['status']) {
                    'converted' => 'badge-green',
                    'lost'      => 'badge-red',
                    'followup'  => 'badge-blue',
                    default     => 'badge-yellow'
                };
              ?>
              <tr>
                <td><?= $sn++ ?></td>
                <td>
                  <?php if (!empty($row['photo'])): ?>
                    <img src="<?= htmlspecialchars($row['photo']) ?>" alt="" class="table-avatar-img">
                  <?php else: ?>
                    <div class="table-avatar-placeholder"><?= strtoupper(substr($row['name'],0,1)) ?></div>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['phone']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><span class="badge <?= $badge ?>"><?= ucfirst($row['status']) ?></span></td>
                <td><?= htmlspecialchars($row['notes'] ?? '—') ?></td>
                <td>
                  <div class="table-actions-container">
                    <button type="button" class="btn btn-outline btn-sm"
                      data-edit-id="<?= $row['id'] ?>"
                      data-edit-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"
                      data-edit-phone="<?= htmlspecialchars($row['phone'], ENT_QUOTES) ?>"
                      data-edit-email="<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>"
                      data-edit-status="<?= htmlspecialchars($row['status'], ENT_QUOTES) ?>"
                      data-edit-notes="<?= htmlspecialchars($row['notes'] ?? '', ENT_QUOTES) ?>"
                      onclick="openEditProspect(this)">Edit</button>
                    <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm"
                       data-confirm="Remove prospect?">Delete</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:32px">No prospects yet</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Prospect Modal -->
<div class="modal-overlay" id="add-prospect-modal">
  <div class="modal">
    <div class="modal-title">Add Prospect</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Name *</label>
          <input type="text" name="name" required placeholder="Prospect Name">
        </div>
        <div class="form-group-inline">
          <label>Phone *</label>
          <input type="text" name="phone" required placeholder="98401 23456">
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" placeholder="prospect@email.com">
        </div>
        <div class="form-group-inline">
          <label>Status</label>
          <select name="status">
            <option value="new">New</option>
            <option value="followup">Follow Up</option>
            <option value="converted">Converted</option>
            <option value="lost">Lost</option>
          </select>
        </div>
        <div class="form-group-inline form-full">
          <label>Photo</label>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:6px 0">
          <small style="color:var(--muted)">JPG, PNG or WebP — max 2MB</small>
        </div>
        <div class="form-group-inline form-full">
          <label>Notes</label>
          <textarea name="notes" rows="3" placeholder="Any notes about this prospect…"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Add Prospect</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Prospect Modal -->
<div class="modal-overlay" id="edit-prospect-modal">
  <div class="modal">
    <div class="modal-title">Edit Prospect</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="ep-id">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Name *</label>
          <input type="text" name="name" id="ep-name" required>
        </div>
        <div class="form-group-inline">
          <label>Phone *</label>
          <input type="text" name="phone" id="ep-phone" required>
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" id="ep-email">
        </div>
        <div class="form-group-inline">
          <label>Status</label>
          <select name="status" id="ep-status">
            <option value="new">New</option>
            <option value="followup">Follow Up</option>
            <option value="converted">Converted</option>
            <option value="lost">Lost</option>
          </select>
        </div>
        <div class="form-group-inline form-full">
          <label>Photo (leave blank to keep existing)</label>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:6px 0">
        </div>
        <div class="form-group-inline form-full">
          <label>Notes</label>
          <textarea name="notes" id="ep-notes" rows="3"></textarea>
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
function openEditProspect(btn) {
  document.getElementById('ep-id').value    = btn.dataset.editId;
  document.getElementById('ep-name').value  = btn.dataset.editName;
  document.getElementById('ep-phone').value = btn.dataset.editPhone;
  document.getElementById('ep-email').value = btn.dataset.editEmail;
  document.getElementById('ep-notes').value = btn.dataset.editNotes;
  const sel = document.getElementById('ep-status');
  for (let o of sel.options) o.selected = (o.value === btn.dataset.editStatus);
  document.getElementById('edit-prospect-modal').classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>
