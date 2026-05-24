<?php
include '../includes/header.php';
include '../config/db.php';

$msg = '';
$uid = (int)$_SESSION['user_id'];

$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/customers/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Add customer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name   = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email  = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone  = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $address= mysqli_real_escape_string($conn, trim($_POST['address']));

    $photo = '';
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $filename = 'cust_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $photo = '/uploads/customers/' . $filename;
            }
        } else {
            $msg = ['type' => 'error', 'text' => 'Photo must be JPG/PNG/WebP and under 2MB.'];
        }
    }

    if (!$msg) {
        $photo_esc = mysqli_real_escape_string($conn, $photo);
        mysqli_query($conn, "INSERT INTO customers (user_id, name, email, phone, address, photo) VALUES ($uid,'$name','$email','$phone','$address','$photo_esc')");
        $msg = ['type' => 'success', 'text' => 'Customer added successfully!'];
    }
}

// Move customer to another module
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'move') {
    $id   = (int)$_POST['id'];
    $dest = $_POST['destination'] ?? '';
    $cust = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM customers WHERE id=$id AND user_id=$uid"));

    if ($cust) {
        $n = mysqli_real_escape_string($conn, $cust['name']);
        $p = mysqli_real_escape_string($conn, $cust['phone']);
        $e = mysqli_real_escape_string($conn, $cust['email']);
        $ph = mysqli_real_escape_string($conn, $cust['photo'] ?? '');

        $moved = false;
        if ($dest === 'new_prospects') {
            mysqli_query($conn, "INSERT INTO new_prospects (user_id, name, phone, email, photo, source) VALUES ($uid,'$n','$p','$e','$ph','referral')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($cust['name']) . ' moved to New Prospects.'];
            $moved = true;
        } elseif ($dest === 'followup') {
            $today = date('Y-m-d');
            mysqli_query($conn, "INSERT INTO followups (user_id, name, phone, email, photo, followup_date, type) VALUES ($uid,'$n','$p','$e','$ph','$today','call')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($cust['name']) . ' moved to Follow Up.'];
            $moved = true;
        } elseif ($dest === 'associates') {
            mysqli_query($conn, "INSERT INTO associates (user_id, name, phone, email, photo, type) VALUES ($uid,'$n','$p','$e','$ph','referral')");
            $msg = ['type' => 'success', 'text' => htmlspecialchars($cust['name']) . ' moved to Associates.'];
            $moved = true;
        }
        if ($moved) {
            mysqli_query($conn, "DELETE FROM customers WHERE id=$id AND user_id=$uid");
        }
    }
}

// Edit customer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id      = (int)$_POST['id'];
    $name    = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email   = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone   = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    $photo_sql = '';
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $filename = 'cust_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $p = mysqli_real_escape_string($conn, '/uploads/customers/' . $filename);
                $photo_sql = ", photo='$p'";
            }
        }
    }
    mysqli_query($conn, "UPDATE customers SET name='$name', email='$email', phone='$phone', address='$address'$photo_sql WHERE id=$id AND user_id=$uid");
    $msg = ['type' => 'success', 'text' => 'Customer updated.'];
}

// Delete customer
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM customers WHERE id = $id AND user_id = $uid");
    $msg = ['type' => 'success', 'text' => 'Customer deleted.'];
}

// Search
$search = '';
$where  = "WHERE user_id = $uid";
if (!empty($_GET['q'])) {
    $search = mysqli_real_escape_string($conn, $_GET['q']);
    $where .= " AND (name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}

$customers = mysqli_query($conn, "SELECT * FROM customers $where ORDER BY id DESC");
$total     = mysqli_num_rows($customers);
?>

<div class="topbar">
  <div>
    <div class="page-title">Customers</div>
    <div class="page-sub"><?= $total ?> total customers</div>
  </div>
  <button class="btn btn-primary btn-sm" data-modal="add-customer-modal">+ Add Customer</button>
</div>

<div class="content">

  <?php if ($msg): ?>
    <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <span class="card-title">👥 Customer List</span>
      <form method="GET" class="search-bar" style="margin:0">
        <input type="text" name="q" placeholder="Search name, email, phone…" value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-outline btn-sm">Search</button>
        <?php if ($search): ?><a href="customers.php" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Photo</th><th>Name</th><th>Email</th><th>Phone</th><th>Address</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($total > 0): $sn = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($customers)): ?>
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
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= htmlspecialchars($row['phone']) ?></td>
                <td><?= htmlspecialchars($row['address']) ?></td>
                <td>
                  <div class="table-actions-container">
                    <button type="button" class="btn btn-outline btn-sm"
                      data-edit-id="<?= $row['id'] ?>"
                      data-edit-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"
                      data-edit-email="<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>"
                      data-edit-phone="<?= htmlspecialchars($row['phone'], ENT_QUOTES) ?>"
                      data-edit-address="<?= htmlspecialchars($row['address'], ENT_QUOTES) ?>"
                      onclick="openEditCustomer(this)">Edit</button>
                    <div class="dropdown-wrap" style="position:relative;display:inline-block">
                      <button type="button" class="btn btn-outline btn-sm dropdown-toggle" onclick="this.parentElement.classList.toggle('open')">Move ▾</button>
                      <div class="dropdown-menu">
                        <form method="POST" style="margin:0">
                          <input type="hidden" name="action" value="move">
                          <input type="hidden" name="id" value="<?= $row['id'] ?>">
                          <button type="submit" name="destination" value="new_prospects" class="dropdown-item">🌱 New Prospects</button>
                          <button type="submit" name="destination" value="followup" class="dropdown-item">📞 Follow Up</button>
                          <button type="submit" name="destination" value="associates" class="dropdown-item">🤝 Associates</button>
                        </form>
                      </div>
                    </div>
                    <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm"
                       onclick="return confirm('Delete <?= htmlspecialchars($row['name']) ?>?')">Delete</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:32px">No customers found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Customer Modal -->
<div class="modal-overlay" id="add-customer-modal">
  <div class="modal">
    <div class="modal-title">Add New Customer</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Full Name *</label>
          <input type="text" name="name" required placeholder="Arjun Sharma">
        </div>
        <div class="form-group-inline">
          <label>Phone *</label>
          <input type="text" name="phone" required placeholder="98401 23456">
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" placeholder="arjun@email.com">
        </div>
        <div class="form-group-inline">
          <label>Address</label>
          <input type="text" name="address" placeholder="Coimbatore, Tamil Nadu">
        </div>
        <div class="form-group-inline form-full">
          <label>Photo</label>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:6px 0">
          <small style="color:var(--muted)">JPG, PNG or WebP — max 2MB</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Add Customer</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Customer Modal -->
<div class="modal-overlay" id="edit-customer-modal">
  <div class="modal">
    <div class="modal-title">Edit Customer</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="ec-id">
      <div class="form-grid">
        <div class="form-group-inline">
          <label>Full Name *</label>
          <input type="text" name="name" id="ec-name" required>
        </div>
        <div class="form-group-inline">
          <label>Phone *</label>
          <input type="text" name="phone" id="ec-phone" required>
        </div>
        <div class="form-group-inline">
          <label>Email</label>
          <input type="email" name="email" id="ec-email">
        </div>
        <div class="form-group-inline">
          <label>Address</label>
          <input type="text" name="address" id="ec-address">
        </div>
        <div class="form-group-inline form-full">
          <label>Photo (leave blank to keep existing)</label>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:6px 0">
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
function openEditCustomer(btn) {
  document.getElementById('ec-id').value      = btn.dataset.editId;
  document.getElementById('ec-name').value    = btn.dataset.editName;
  document.getElementById('ec-email').value   = btn.dataset.editEmail;
  document.getElementById('ec-phone').value   = btn.dataset.editPhone;
  document.getElementById('ec-address').value = btn.dataset.editAddress;
  document.getElementById('edit-customer-modal').classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>
