<?php
include '../includes/header.php';
include '../config/db.php';

$msg = '';
$uid = (int)$_SESSION['user_id'];

$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/followups/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    $name      = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone     = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email     = mysqli_real_escape_string($conn, trim($_POST['email']));
    $followup_date = mysqli_real_escape_string($conn, $_POST['followup_date']);
    $type      = mysqli_real_escape_string($conn, $_POST['type']);
    $notes     = mysqli_real_escape_string($conn, trim($_POST['notes']));

    $photo = '';
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $filename = 'fu_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $photo = '/uploads/followups/' . $filename;
            }
        } else {
            $msg = ['type' => 'error', 'text' => 'Photo must be JPG/PNG/WebP and under 2MB.'];
        }
    }

    if (!$msg) {
        $photo_esc = mysqli_real_escape_string($conn, $photo);
        mysqli_query($conn, "INSERT INTO followups (user_id, name, phone, email, followup_date, type, notes, photo) VALUES ($uid,'$name','$phone','$email','$followup_date','$type','$notes','$photo_esc')");
        $msg = ['type' => 'success', 'text' => 'Follow-up scheduled!'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $id            = (int)$_POST['id'];
    $name          = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone         = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email         = mysqli_real_escape_string($conn, trim($_POST['email']));
    $type          = mysqli_real_escape_string($conn, $_POST['type']);
    $followup_date = mysqli_real_escape_string($conn, $_POST['followup_date']);
    $notes         = mysqli_real_escape_string($conn, trim($_POST['notes']));
    $photo_sql = '';
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $filename = 'fu_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $pf = mysqli_real_escape_string($conn, '/uploads/followups/' . $filename);
                $photo_sql = ", photo='$pf'";
            }
        }
    }
    mysqli_query($conn, "UPDATE followups SET name='$name', phone='$phone', email='$email', type='$type', followup_date='$followup_date', notes='$notes'$photo_sql WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Follow-up updated.'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'done') {
    $id = (int)$_POST['id'];
    mysqli_query($conn, "UPDATE followups SET status='done' WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Marked as done.'];
}

// Move to another module
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'move') {
    $id   = (int)$_POST['id'];
    $dest = $_POST['destination'] ?? '';
    $row2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM followups WHERE id=$id AND user_id=$uid"));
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
        } elseif ($dest === 'customers') {
            mysqli_query($conn, "INSERT INTO customers (user_id, name, phone, email, photo) VALUES ($uid,'$n','$p','$e','$ph')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($row2['name']) . ' moved to Customers.'];
            $moved = true;
        } elseif ($dest === 'associates') {
            mysqli_query($conn, "INSERT INTO associates (user_id, name, phone, email, photo, type) VALUES ($uid,'$n','$p','$e','$ph','referral')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($row2['name']) . ' moved to Associates.'];
            $moved = true;
        }
        if ($moved) {
            mysqli_query($conn, "DELETE FROM followups WHERE id=$id AND user_id=$uid");
        }
    }
}

if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM followups WHERE id=" . (int)$_GET['delete'] . " AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Follow-up removed.'];
}

$filter = $_GET['filter'] ?? 'pending';
$where  = "WHERE user_id=$uid AND status='pending'";
if ($filter === 'done')     $where = "WHERE user_id=$uid AND status='done'";
if ($filter === 'all')      $where = "WHERE user_id=$uid";
if ($filter === 'overdue')  $where = "WHERE user_id=$uid AND status='pending' AND followup_date < CURDATE()";
if ($filter === 'today')    $where = "WHERE user_id=$uid AND status='pending' AND followup_date = CURDATE()";

$followups = mysqli_query($conn, "SELECT * FROM followups $where ORDER BY followup_date ASC, id DESC");
$total     = mysqli_num_rows($followups);

// Counts for tabs
$cnt_pending = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM followups WHERE user_id=$uid AND status='pending'"))[0];
$cnt_today   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM followups WHERE user_id=$uid AND status='pending' AND followup_date = CURDATE()"))[0];
$cnt_overdue = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM followups WHERE user_id=$uid AND status='pending' AND followup_date < CURDATE()"))[0];
?>

<div class="topbar">
  <div>
    <div class="page-title">Follow Up</div>
    <div class="page-sub"><?= $cnt_pending ?> pending · <?= $cnt_today ?> today · <?= $cnt_overdue ?> overdue</div>
  </div>
  <button class="btn btn-primary btn-sm" data-modal="add-followup-modal">+ Schedule Follow-up</button>
</div>

<div class="content">
  <?php if ($msg): ?>
    <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
  <?php endif; ?>

  <!-- Filter Tabs -->
  <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap">
    <?php
      $tabs = [
        'pending' => ['label' => 'Pending', 'count' => $cnt_pending],
        'today'   => ['label' => 'Today',   'count' => $cnt_today],
        'overdue' => ['label' => 'Overdue', 'count' => $cnt_overdue],
        'done'    => ['label' => 'Done',    'count' => null],
        'all'     => ['label' => 'All',     'count' => null],
      ];
      foreach ($tabs as $key => $tab):
        $active = ($filter === $key) ? 'btn-primary' : 'btn-outline';
    ?>
    <a href="?filter=<?= $key ?>" class="btn <?= $active ?> btn-sm">
      <?= $tab['label'] ?>
      <?php if ($tab['count'] !== null): ?>
        <span style="background:rgba(255,255,255,0.25);border-radius:10px;padding:0 6px;margin-left:4px;font-size:11px"><?= $tab['count'] ?></span>
      <?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <div class="card-header"><span class="card-title">📞 Follow-up List</span></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Photo</th><th>Name</th><th>Phone</th><th>Email</th><th>Type</th><th>Date</th><th>Status</th><th>Notes</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($total > 0): $sn = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($followups)): ?>
              <?php
                $today    = date('Y-m-d');
                $fdate    = $row['followup_date'];
                $overdue  = ($row['status'] === 'pending' && $fdate < $today);
                $isToday  = ($row['status'] === 'pending' && $fdate === $today);
                $badge    = match(true) {
                    $row['status'] === 'done' => 'badge-green',
                    $overdue                  => 'badge-red',
                    $isToday                  => 'badge-blue',
                    default                   => 'badge-yellow'
                };
                $label = match(true) {
                    $row['status'] === 'done' => 'Done',
                    $overdue                  => 'Overdue',
                    $isToday                  => 'Today',
                    default                   => 'Pending'
                };
                $typeBadge = match($row['type']) {
                    'call'    => '📞 Call',
                    'visit'   => '🚗 Visit',
                    'email'   => '✉️ Email',
                    'meeting' => '🤝 Meeting',
                    default   => ucfirst($row['type'])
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
                <td><?= $typeBadge ?></td>
                <td><?= date('d M Y', strtotime($fdate)) ?></td>
                <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
                <td><?= htmlspecialchars($row['notes'] ?? '—') ?></td>
                <td>
                  <div class="table-actions-container">
                    <button type="button" class="btn btn-outline btn-sm"
                      data-edit-id="<?= $row['id'] ?>"
                      data-edit-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"
                      data-edit-phone="<?= htmlspecialchars($row['phone'], ENT_QUOTES) ?>"
                      data-edit-email="<?= htmlspecialchars($row['email'] ?? '', ENT_QUOTES) ?>"
                      data-edit-type="<?= htmlspecialchars($row['type'], ENT_QUOTES) ?>"
                      data-edit-date="<?= $row['followup_date'] ?>"
                      data-edit-notes="<?= htmlspecialchars($row['notes'] ?? '', ENT_QUOTES) ?>"
                      onclick="openEditFollowup(this)">Edit</button>
                    <div class="dropdown-wrap" style="position:relative;display:inline-block">
                      <button type="button" class="btn btn-outline btn-sm" onclick="this.parentElement.classList.toggle('open')">Move ▾</button>
                      <div class="dropdown-menu">
                        <form method="POST" style="margin:0">
                          <input type="hidden" name="action" value="move">
                          <input type="hidden" name="id" value="<?= $row['id'] ?>">
                          <button type="submit" name="destination" value="new_prospects" class="dropdown-item">🌱 New Prospects</button>
                          <button type="submit" name="destination" value="customers" class="dropdown-item">👥 Customers</button>
                          <button type="submit" name="destination" value="associates" class="dropdown-item">🤝 Associates</button>
                        </form>
                      </div>
                    </div>
                    <?php if ($row['status'] !== 'done'): ?>
                    <form method="POST" style="margin:0">
                      <input type="hidden" name="action" value="done">
                      <input type="hidden" name="id" value="<?= $row['id'] ?>">
                      <button type="submit" class="btn btn-outline btn-sm">✓ Done</button>
                    </form>
                    <?php endif; ?>
                    <a href="?delete=<?= $row['id'] ?>&filter=<?= $filter ?>" class="btn btn-danger btn-sm"
                       onclick="return confirm('Remove this follow-up?')">Delete</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:32px">No follow-ups found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="add-followup-modal">
  <div class="modal">
    <div class="modal-title">Schedule Follow-up</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Name *</label>
          <input type="text" name="name" required placeholder="Contact Name">
        </div>
        <div class="form-group-inline">
          <label>Phone *</label>
          <input type="text" name="phone" required placeholder="98401 23456">
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" placeholder="contact@email.com">
        </div>
        <div class="form-group-inline">
          <label>Type</label>
          <select name="type">
            <option value="call">📞 Call</option>
            <option value="visit">🚗 Visit</option>
            <option value="meeting">🤝 Meeting</option>
            <option value="email">✉️ Email</option>
          </select>
        </div>
        <div class="form-group-inline">
          <label>Follow-up Date *</label>
          <input type="date" name="followup_date" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group-inline form-full">
          <label>Photo</label>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:6px 0">
          <small style="color:var(--muted)">JPG, PNG or WebP — max 2MB</small>
        </div>
        <div class="form-group-inline form-full">
          <label>Notes</label>
          <textarea name="notes" rows="3" placeholder="What to discuss or follow up on…"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Schedule</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Follow-up Modal -->
<div class="modal-overlay" id="edit-followup-modal">
  <div class="modal">
    <div class="modal-title">Edit Follow-up</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="ef-id">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Name *</label>
          <input type="text" name="name" id="ef-name" required>
        </div>
        <div class="form-group-inline">
          <label>Phone *</label>
          <input type="text" name="phone" id="ef-phone" required>
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" id="ef-email">
        </div>
        <div class="form-group-inline">
          <label>Type</label>
          <select name="type" id="ef-type">
            <option value="call">Call</option>
            <option value="visit">Visit</option>
            <option value="meeting">Meeting</option>
            <option value="email">Email</option>
          </select>
        </div>
        <div class="form-group-inline">
          <label>Follow-up Date *</label>
          <input type="date" name="followup_date" id="ef-date" required>
        </div>
        <div class="form-group-inline form-full">
          <label>Photo (leave blank to keep existing)</label>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:6px 0">
        </div>
        <div class="form-group-inline form-full">
          <label>Notes</label>
          <textarea name="notes" id="ef-notes" rows="3"></textarea>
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
function openEditFollowup(btn) {
  document.getElementById('ef-id').value    = btn.dataset.editId;
  document.getElementById('ef-name').value  = btn.dataset.editName;
  document.getElementById('ef-phone').value = btn.dataset.editPhone;
  document.getElementById('ef-email').value = btn.dataset.editEmail;
  document.getElementById('ef-date').value  = btn.dataset.editDate;
  document.getElementById('ef-notes').value = btn.dataset.editNotes;
  const sel = document.getElementById('ef-type');
  for (let o of sel.options) o.selected = (o.value === btn.dataset.editType);
  document.getElementById('edit-followup-modal').classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>
