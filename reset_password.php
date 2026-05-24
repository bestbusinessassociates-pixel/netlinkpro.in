<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: /dashboard.php");
    exit();
}
include 'config/db.php';

$error   = '';
$success = '';
$token   = trim($_GET['token'] ?? $_POST['token'] ?? '');
$valid   = false;
$user    = null;

// Validate token
if ($token) {
    $safe_token = mysqli_real_escape_string($conn, $token);
    $reset      = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM password_resets
         WHERE token='$safe_token' AND expires_at > NOW()
         LIMIT 1"
    ));

    if ($reset) {
        $valid = true;
        $user  = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM users WHERE email='{$reset['email']}' LIMIT 1"
        ));
    }
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $email  = mysqli_real_escape_string($conn, $reset['email']);

        // Update password & activate account
        mysqli_query($conn,
            "UPDATE users SET password='$hashed', status='active' WHERE email='$email'"
        );

        // Delete used token
        mysqli_query($conn, "DELETE FROM password_resets WHERE token='$safe_token'");

        header("Location: /login.php?reset=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reset Password — NetLinkPro</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-box">
    <div class="login-logo">NetLinkPro</div>
    <p class="login-sub">Set a new password</p>

    <?php if (!$token || !$valid): ?>
      <div class="alert alert-error">
        This reset link is invalid or has expired.
        <a href="/forgot_password.php" style="color:var(--accent)">Request a new one →</a>
      </div>

    <?php else: ?>
      <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <p style="color:var(--muted);font-size:14px;margin-bottom:20px">
        Resetting password for <strong style="color:var(--text)"><?= htmlspecialchars($user['email']) ?></strong>
      </p>

      <form method="POST">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <div class="form-group">
          <label>New Password *</label>
          <input type="password" name="password" required placeholder="Min. 6 characters">
        </div>
        <div class="form-group">
          <label>Confirm New Password *</label>
          <input type="password" name="confirm_password" required placeholder="Repeat new password">
        </div>
        <button type="submit" class="btn btn-primary">Set New Password →</button>
      </form>
    <?php endif; ?>

    <div style="margin-top:20px;text-align:center;font-size:14px">
      <a href="/login.php" style="color:var(--accent);text-decoration:none">← Back to Login</a>
    </div>
  </div>
</div>
</body>
</html>
