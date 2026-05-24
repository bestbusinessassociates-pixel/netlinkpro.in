<?php
include '../includes/header.php';
include '../config/db.php';

$msg = '';
$uid = (int)$_SESSION['user_id'];

$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/associates/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    $name    = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone   = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email   = mysqli_real_escape_string($conn, trim($_POST['email']));
    $area    = mysqli_real_escape_string($conn, trim($_POST['area']));
    $type    = mysqli_real_escape_string($conn, $_POST['type']);
    $notes   = mysqli_real_escape_string($conn, trim($_POST['notes']));

    $photo = '';
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $filename = 'assoc_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $photo = '/uploads/associates/' . $filename;
            }
        } else {
            $msg = ['type' => 'error', 'text' => 'Photo must be JPG/PNG/WebP and under 2MB.'];
        }
    }

    if (!$msg) {
        $photo_esc = mysqli_real_escape_string($conn, $photo);
        mysqli_query($conn, "INSERT INTO associates (user_id, name, phone, email, area, type, notes, photo) VALUES ($uid,'$name','$phone','$email','$area','$type','$notes','$photo_esc')");
        $msg = ['type' => 'success', 'text' => 'Associate added!'];
    }
}

// Move to another module
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'move') {
    $id   = (int)$_POST['id'];
    $dest = $_POST['destination'] ?? '';
    $row2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM associates WHERE id=$id AND user_id=$uid"));
    if ($row2) {
        $n  = mysqli_real_escape_string($conn, $row2['name']);
        $p  = mysqli_real_escape_string($conn, $row2['phone']);
        $e  = mysqli_real_escape_string($conn, $row2['email']);
        $ph = mysqli_real_escape_string($conn, $row2['photo'] ?? '');
        $moved = false;
        if ($dest === 'new_prospects') {
            mysqli_query($conn, "INSERT INTO new_prospects (user_id, name, phone, email, photo, source) VALUES ($uid,'$n','$p','$e','$ph','referral')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($row2['name']) . ' moved to New Prospects.'];
            $moved = true;
        } elseif ($dest === 'followup') {
            $today = date('Y-m-d');
            mysqli_query($conn, "INSERT INTO followups (user_id, name, phone, email, photo, followup_date, type) VALUES ($uid,'$n','$p','$e','$ph','$today','call')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($row2['name']) . ' moved to Follow Up.'];
            $moved = true;
        } elseif ($dest === 'customers') {
            mysqli_query($conn, "INSERT INTO customers (user_id, name, phone, email, photo) VALUES ($uid,'$n','$p','$e','$ph')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($row2['name']) . ' moved to Customers.'];
            $moved = true;
        }
        if ($moved) {
            mysqli_query($conn, "DELETE FROM associates WHERE id=$id AND user_id=$uid");
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'toggle_status') {
    $id  = (int)$_POST['id'];
    $new = mysqli_real_escape_string($conn, $_POST['new_status']);
    mysqli_query($conn, "UPDATE associates SET status='$new' WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Status updated.'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $id    = (int)$_POST['id'];
    $name  = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $area  = mysqli_real_escape_string($conn, trim($_POST['area']));
    $type  = mysqli_real_escape_string($conn, $_POST['type']);
    $notes = mysqli_real_escape_string($conn, trim($_POST['notes']));
    $photo_sql = '';
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $filename = 'assoc_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $p = mysqli_real_escape_string($conn, '/uploads/associates/' . $filename);
                $photo_sql = ", photo='$p'";
            }
        }
    }
    mysqli_query($conn, "UPDATE associates SET name='$name', phone='$phone', email='$email', area='$area', type='$type', notes='$notes'$photo_sql WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Associate updated.'];
}

if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM associates WHERE id=" . (int)$_GET['delete'] . " AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Associate removed.'];
}

$search = '';
$where  = "WHERE user_id=$uid";
if (!empty($_GET['q'])) {
    $search = mysqli_real_escape_string($conn, $_GET['q']);
    $where .= " AND (name LIKE '%$search%' OR phone LIKE '%$search%' OR area LIKE '%$search%')";
}
if (!empty($_GET['type']) && $_GET['type'] !== 'all') {
    $t = mysqli_real_escape_string($conn, $_GET['type']);
    $where .= " AND type='$t'";
}

$associates = mysqli_query($conn, "SELECT * FROM associates $where ORDER BY id DESC");
$total      = mysqli_num_rows($associates);
$type_filter = $_GET['type'] ?? 'all';
?>

<div class="topbar">
  <div>
    <div class="page-title">Associates</div>
    <div class="page-sub"><?= $total ?> associates</div>
  </div>
  <button class="btn btn-primary btn-sm" data-modal="add-associate-modal">+ Add Associate</button>
</div>

<div class="content">
  <?php if ($msg): ?>
    <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <span class="card-title">🤝 Associate List</span>
      <form method="GET" class="search-bar" style="margin:0">
        <input type="text" name="q" placeholder="Search name, phone, area…" value="<?= htmlspecialchars($search) ?>">
        <select name="type">
          <option value="all" <?= ($type_filter==='all')?'selected':'' ?>>All Types</option>
          <option value="referral" <?= ($type_filter==='referral')?'selected':'' ?>>Referral</option>
          <option value="dealer" <?= ($type_filter==='dealer')?'selected':'' ?>>Dealer</option>
          <option value="reseller" <?= ($type_filter==='reseller')?'selected':'' ?>>Reseller</option>
          <option value="partner" <?= ($type_filter==='partner')?'selected':'' ?>>Partner</option>
        </select>
        <button type="submit" class="btn btn-outline btn-sm">Filter</button>
        <a href="associates.php" class="btn btn-outline btn-sm">Clear</a>
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Photo</th><th>Name</th><th>Phone</th><th>Email</th><th>Area</th><th>Type</th><th>Status</th><th>Notes</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($total > 0): $sn = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($associates)): ?>
              <?php
                $typeBadge = match($row['type']) {
                    'referral' => 'badge-blue',
                    'dealer'   => 'badge-green',
                    'reseller' => 'badge-yellow',
                    'partner'  => 'badge-red',
                    default    => 'badge-yellow'
                };
                $statusBadge = $row['status'] === 'active' ? 'badge-green' : 'badge-red';
                $toggleStatus = $row['status'] === 'active' ? 'inactive' : 'active';
                $toggleLabel  = $row['status'] === 'active' ? 'Deactivate' : 'Activate';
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
                <td><?= htmlspecialchars($row['email'] ?? '—') ?></td>
                <td><?= htmlspecialchars($row['area'] ?? '—') ?></td>
                <td><span class="badge <?= $typeBadge ?>"><?= ucfirst($row['type']) ?></span></td>
                <td><span class="badge <?= $statusBadge ?>"><?= ucfirst($row['status']) ?></span></td>
                <td><?= htmlspecialchars($row['notes'] ?? '—') ?></td>
                <td>
                  <div class="table-actions-container">
                    <button type="button" class="btn btn-outline btn-sm"
                      data-edit-id="<?= $row['id'] ?>"
                      data-edit-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"
                      data-edit-phone="<?= htmlspecialchars($row['phone'], ENT_QUOTES) ?>"
                      data-edit-email="<?= htmlspecialchars($row['email'] ?? '', ENT_QUOTES) ?>"
                      data-edit-area="<?= htmlspecialchars($row['area'] ?? '', ENT_QUOTES) ?>"
                      data-edit-type="<?= htmlspecialchars($row['type'], ENT_QUOTES) ?>"
                      data-edit-notes="<?= htmlspecialchars($row['notes'] ?? '', ENT_QUOTES) ?>"
                      onclick="openEditAssociate(this)">Edit</button>
                    <div class="dropdown-wrap" style="position:relative;display:inline-block">
                      <button type="button" class="btn btn-outline btn-sm dropdown-toggle" onclick="this.parentElement.classList.toggle('open')">Move ▾</button>
                      <div class="dropdown-menu">
                        <form method="POST" style="margin:0">
                          <input type="hidden" name="action" value="move">
                          <input type="hidden" name="id" value="<?= $row['id'] ?>">
                          <button type="submit" name="destination" value="new_prospects" class="dropdown-item">🌱 New Prospects</button>
                          <button type="submit" name="destination" value="followup" class="dropdown-item">📞 Follow Up</button>
                          <button type="submit" name="destination" value="customers" class="dropdown-item">👥 Customers</button>
                        </form>
                      </div>
                    </div>
                    <form method="POST" style="margin:0">
                      <input type="hidden" name="action" value="toggle_status">
                      <input type="hidden" name="id" value="<?= $row['id'] ?>">
                      <input type="hidden" name="new_status" value="<?= $toggleStatus ?>">
                      <button type="submit" class="btn btn-outline btn-sm"><?= $toggleLabel ?></button>
                    </form>
                    <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm"
                       onclick="return confirm('Remove this associate?')">Delete</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:32px">No associates found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="add-associate-modal">
  <div class="modal">
    <div class="modal-title">Add Associate</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Name *</label>
          <input type="text" name="name" required placeholder="Associate Name">
        </div>
        <div class="form-group-inline">
          <label>Phone *</label>
          <input type="text" name="phone" required placeholder="98401 23456">
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" placeholder="associate@email.com">
        </div>
        <div class="form-group-inline">
          <label>Area / Location</label>
          <input type="text" name="area" placeholder="Chennai, Tamil Nadu">
        </div>
        <div class="form-group-inline">
          <label>Type</label>
          <select name="type">
            <option value="referral">Referral</option>
            <option value="dealer">Dealer</option>
            <option value="reseller">Reseller</option>
            <option value="partner">Partner</option>
          </select>
        </div>
        <div class="form-group-inline form-full">
          <label>Photo</label>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:6px 0">
          <small style="color:var(--muted)">JPG, PNG or WebP — max 2MB</small>
        </div>
        <div class="form-group-inline form-full">
          <label>Notes</label>
          <textarea name="notes" rows="3" placeholder="Any notes about this associate…"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Add Associate</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Associate Modal -->
<div class="modal-overlay" id="edit-associate-modal">
  <div class="modal">
    <div class="modal-title">Edit Associate</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="ea-id">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Name *</label>
          <input type="text" name="name" id="ea-name" required>
        </div>
        <div class="form-group-inline">
          <label>Phone *</label>
          <input type="text" name="phone" id="ea-phone" required>
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" id="ea-email">
        </div>
        <div class="form-group-inline">
          <label>Area / Location</label>
          <input type="text" name="area" id="ea-area">
        </div>
        <div class="form-group-inline">
          <label>Type</label>
          <select name="type" id="ea-type">
            <option value="referral">Referral</option>
            <option value="dealer">Dealer</option>
            <option value="reseller">Reseller</option>
            <option value="partner">Partner</option>
          </select>
        </div>
        <div class="form-group-inline form-full">
          <label>Photo (leave blank to keep existing)</label>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:6px 0">
        </div>
        <div class="form-group-inline form-full">
          <label>Notes</label>
          <textarea name="notes" id="ea-notes" rows="3"></textarea>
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
function openEditAssociate(btn) {
  document.getElementById('ea-id').value    = btn.dataset.editId;
  document.getElementById('ea-name').value  = btn.dataset.editName;
  document.getElementById('ea-phone').value = btn.dataset.editPhone;
  document.getElementById('ea-email').value = btn.dataset.editEmail;
  document.getElementById('ea-area').value  = btn.dataset.editArea;
  document.getElementById('ea-notes').value = btn.dataset.editNotes;
  const sel = document.getElementById('ea-type');
  for (let o of sel.options) o.selected = (o.value === btn.dataset.editType);
  document.getElementById('edit-associate-modal').classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>
