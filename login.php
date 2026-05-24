<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: /dashboard.php");
    exit();
}
include 'config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $password = $_POST['password'];

    $result = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' LIMIT 1");
    $user   = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] === 'pending') {
            $error = "Your account is pending approval. Please check your email.";
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];
            header("Location: /dashboard.php");
            exit();
        }
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#060a13">
  <title>Login — NetLinkPro</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-box">
    <div class="login-logo">NetLinkPro</div>
    <p class="login-sub">Sign in to manage your business</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['registered'])): ?>
      <div class="alert alert-success">Account created! You can now log in.</div>
    <?php endif; ?>
    <?php if (isset($_GET['reset'])): ?>
      <div class="alert alert-success">Password reset successfully. Please log in.</div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" required placeholder="you@example.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" required placeholder="Enter your password">
      </div>
      <button type="submit" class="btn btn-primary" style="margin-top:6px">Sign In</button>
    </form>

    <div style="margin-top:24px;text-align:center;font-size:13px;color:var(--muted)">
      <a href="/forgot_password.php" style="color:var(--accent-light);text-decoration:none;font-weight:500;transition:color .2s">Forgot password?</a>
      <span style="margin:0 10px;color:var(--border-light)">|</span>
      <a href="/signup.php" style="color:var(--accent-light);text-decoration:none;font-weight:500;transition:color .2s">Create account</a>
    </div>
  </div>
</div>
</body>
</html>
