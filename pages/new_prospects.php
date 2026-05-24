<?php
include '../includes/header.php';
include '../config/db.php';

$msg = '';
$uid = (int)$_SESSION['user_id'];

$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/new_prospects/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    $name   = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone  = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email  = mysqli_real_escape_string($conn, trim($_POST['email']));
    $source = mysqli_real_escape_string($conn, trim($_POST['source']));
    $notes  = mysqli_real_escape_string($conn, trim($_POST['notes']));

    $photo = '';
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $filename = 'np_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $photo = '/uploads/new_prospects/' . $filename;
            }
        } else {
            $msg = ['type' => 'error', 'text' => 'Photo must be JPG/PNG/WebP and under 2MB.'];
        }
    }

    if (!$msg) {
        $photo_esc = mysqli_real_escape_string($conn, $photo);
        mysqli_query($conn, "INSERT INTO new_prospects (user_id, name, phone, email, source, notes, photo) VALUES ($uid,'$name','$phone','$email','$source','$notes','$photo_esc')");
        $msg = ['type' => 'success', 'text' => 'New prospect added!'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'convert') {
    $id = (int)$_POST['id'];
    mysqli_query($conn, "UPDATE new_prospects SET status='converted' WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Prospect marked as converted.'];
}

// Move to another module
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'move') {
    $id   = (int)$_POST['id'];
    $dest = $_POST['destination'] ?? '';
    $row2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM new_prospects WHERE id=$id AND user_id=$uid"));
    if ($row2) {
        $n  = mysqli_real_escape_string($conn, $row2['name']);
        $p  = mysqli_real_escape_string($conn, $row2['phone']);
        $e  = mysqli_real_escape_string($conn, $row2['email']);
        $ph = mysqli_real_escape_string($conn, $row2['photo'] ?? '');
        $moved = false;
        if ($dest === 'customers') {
            mysqli_query($conn, "INSERT INTO customers (user_id, name, phone, email, photo) VALUES ($uid,'$n','$p','$e','$ph')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($row2['name']) . ' moved to Customers.'];
            $moved = true;
        } elseif ($dest === 'followup') {
            $today = date('Y-m-d');
            mysqli_query($conn, "INSERT INTO followups (user_id, name, phone, email, photo, followup_date, type) VALUES ($uid,'$n','$p','$e','$ph','$today','call')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($row2['name']) . ' moved to Follow Up.'];
            $moved = true;
        } elseif ($dest === 'associates') {
            mysqli_query($conn, "INSERT INTO associates (user_id, name, phone, email, photo, type) VALUES ($uid,'$n','$p','$e','$ph','referral')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($row2['name']) . ' moved to Associates.'];
            $moved = true;
        }
        if ($moved) {
            mysqli_query($conn, "DELETE FROM new_prospects WHERE id=$id AND user_id=$uid");
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $id     = (int)$_POST['id'];
    $name   = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone  = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email  = mysqli_real_escape_string($conn, trim($_POST['email']));
    $source = mysqli_real_escape_string($conn, trim($_POST['source']));
    $notes  = mysqli_real_escape_string($conn, trim($_POST['notes']));
    $photo_sql = '';
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $filename = 'np_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $p = mysqli_real_escape_string($conn, '/uploads/new_prospects/' . $filename);
                $photo_sql = ", photo='$p'";
            }
        }
    }
    mysqli_query($conn, "UPDATE new_prospects SET name='$name', phone='$phone', email='$email', source='$source', notes='$notes'$photo_sql WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Lead updated.'];
}

if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM new_prospects WHERE id=" . (int)$_GET['delete'] . " AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Prospect removed.'];
}

$search = '';
$where  = "WHERE user_id=$uid AND status != 'converted'";
if (!empty($_GET['q'])) {
    $search = mysqli_real_escape_string($conn, $_GET['q']);
    $where .= " AND (name LIKE '%$search%' OR phone LIKE '%$search%' OR email LIKE '%$search%')";
}
if (!empty($_GET['status']) && $_GET['status'] !== 'all') {
    $s = mysqli_real_escape_string($conn, $_GET['status']);
    $where = "WHERE user_id=$uid AND status='$s'";
    if (!empty($_GET['q'])) {
        $where .= " AND (name LIKE '%$search%' OR phone LIKE '%$search%' OR email LIKE '%$search%')";
    }
}

$prospects = mysqli_query($conn, "SELECT * FROM new_prospects $where ORDER BY id DESC");
$total     = mysqli_num_rows($prospects);
$filter    = $_GET['status'] ?? 'active';
?>

<div class="topbar">
  <div>
    <div class="page-title">New Prospects</div>
    <div class="page-sub"><?= $total ?> fresh leads</div>
  </div>
  <button class="btn btn-primary btn-sm" data-modal="add-new-prospect-modal">+ Add Lead</button>
</div>

<div class="content">
  <?php if ($msg): ?>
    <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <span class="card-title">🌱 New Leads</span>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <form method="GET" class="search-bar" style="margin:0">
          <input type="text" name="q" placeholder="Search…" value="<?= htmlspecialchars($search) ?>">
          <select name="status">
            <option value="all" <?= ($filter==='all')?'selected':'' ?>>All</option>
            <option value="new" <?= ($filter==='new')?'selected':'' ?>>New</option>
            <option value="contacted" <?= ($filter==='contacted')?'selected':'' ?>>Contacted</option>
            <option value="converted" <?= ($filter==='converted')?'selected':'' ?>>Converted</option>
          </select>
          <button type="submit" class="btn btn-outline btn-sm">Filter</button>
          <a href="new_prospects.php" class="btn btn-outline btn-sm">Clear</a>
        </form>
      </div>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Photo</th><th>Name</th><th>Phone</th><th>Email</th><th>Source</th><th>Status</th><th>Notes</th><th>Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($total > 0): $sn = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($prospects)): ?>
              <?php
                $badge = match($row['status']) {
                    'contacted'  => 'badge-blue',
                    'converted'  => 'badge-green',
                    default      => 'badge-yellow'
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
                <td><?= htmlspecialchars($row['email'] ?? '—') ?></td>
                <td><?= htmlspecialchars($row['source'] ?? '—') ?></td>
                <td><span class="badge <?= $badge ?>"><?= ucfirst($row['status']) ?></span></td>
                <td><?= htmlspecialchars($row['notes'] ?? '—') ?></td>
                <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                <td>
                  <div class="table-actions-container">
                    <button type="button" class="btn btn-outline btn-sm"
                      data-edit-id="<?= $row['id'] ?>"
                      data-edit-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"
                      data-edit-phone="<?= htmlspecialchars($row['phone'], ENT_QUOTES) ?>"
                      data-edit-email="<?= htmlspecialchars($row['email'] ?? '', ENT_QUOTES) ?>"
                      data-edit-source="<?= htmlspecialchars($row['source'] ?? '', ENT_QUOTES) ?>"
                      data-edit-notes="<?= htmlspecialchars($row['notes'] ?? '', ENT_QUOTES) ?>"
                      onclick="openEditNewProspect(this)">Edit</button>
                    <div class="dropdown-wrap" style="position:relative;display:inline-block">
                      <button type="button" class="btn btn-outline btn-sm" onclick="this.parentElement.classList.toggle('open')">Move ▾</button>
                      <div class="dropdown-menu">
                        <form method="POST" style="margin:0">
                          <input type="hidden" name="action" value="move">
                          <input type="hidden" name="id" value="<?= $row['id'] ?>">
                          <button type="submit" name="destination" value="customers" class="dropdown-item">👥 Customers</button>
                          <button type="submit" name="destination" value="followup" class="dropdown-item">📞 Follow Up</button>
                          <button type="submit" name="destination" value="associates" class="dropdown-item">🤝 Associates</button>
                        </form>
                      </div>
                    </div>
                    <?php if ($row['status'] !== 'converted'): ?>
                    <form method="POST" style="margin:0">
                      <input type="hidden" name="action" value="convert">
                      <input type="hidden" name="id" value="<?= $row['id'] ?>">
                      <button type="submit" class="btn btn-outline btn-sm">✓ Convert</button>
                    </form>
                    <?php endif; ?>
                    <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm"
                       onclick="return confirm('Remove this lead?')">Delete</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:32px">No leads found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="add-new-prospect-modal">
  <div class="modal">
    <div class="modal-title">Add New Lead</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Name *</label>
          <input type="text" name="name" required placeholder="Lead Name">
        </div>
        <div class="form-group-inline">
          <label>Phone *</label>
          <input type="text" name="phone" required placeholder="98401 23456">
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" placeholder="lead@email.com">
        </div>
        <div class="form-group-inline">
          <label>Source</label>
          <select name="source">
            <option value="referral">Referral</option>
            <option value="walk-in">Walk-in</option>
            <option value="social media">Social Media</option>
            <option value="website">Website</option>
            <option value="cold call">Cold Call</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="form-group-inline form-full">
          <label>Photo</label>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:6px 0">
          <small style="color:var(--muted)">JPG, PNG or WebP — max 2MB</small>
        </div>
        <div class="form-group-inline form-full">
          <label>Notes</label>
          <textarea name="notes" rows="3" placeholder="Any notes about this lead…"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Add Lead</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit New Prospect Modal -->
<div class="modal-overlay" id="edit-new-prospect-modal">
  <div class="modal">
    <div class="modal-title">Edit Lead</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="enp-id">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Name *</label>
          <input type="text" name="name" id="enp-name" required>
        </div>
        <div class="form-group-inline">
          <label>Phone *</label>
          <input type="text" name="phone" id="enp-phone" required>
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" id="enp-email">
        </div>
        <div class="form-group-inline">
          <label>Source</label>
          <select name="source" id="enp-source">
            <option value="referral">Referral</option>
            <option value="walk-in">Walk-in</option>
            <option value="social media">Social Media</option>
            <option value="website">Website</option>
            <option value="cold call">Cold Call</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="form-group-inline form-full">
          <label>Photo (leave blank to keep existing)</label>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:6px 0">
        </div>
        <div class="form-group-inline form-full">
          <label>Notes</label>
          <textarea name="notes" id="enp-notes" rows="3"></textarea>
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
function openEditNewProspect(btn) {
  document.getElementById('enp-id').value    = btn.dataset.editId;
  document.getElementById('enp-name').value  = btn.dataset.editName;
  document.getElementById('enp-phone').value = btn.dataset.editPhone;
  document.getElementById('enp-email').value = btn.dataset.editEmail;
  document.getElementById('enp-notes').value = btn.dataset.editNotes;
  const sel = document.getElementById('enp-source');
  for (let o of sel.options) o.selected = (o.value === btn.dataset.editSource);
  document.getElementById('edit-new-prospect-modal').classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>
