<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: /dashboard.php");
    exit();
}
include 'config/db.php';
include 'config/mail.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $email    = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $phone    = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    // Validate
    if (strlen($name) < 2) {
        $error = "Please enter your full name.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = "An account with this email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $token  = bin2hex(random_bytes(32));

            mysqli_query($conn,
                "INSERT INTO users (name, email, phone, password, role, status, verify_token)
                 VALUES ('$name', '$email', '$phone', '$hashed', 'member', 'pending', '$token')"
            );

            // Send welcome email
            $verify_link = SITE_URL . "/verify_email.php?token=$token";
            $body = emailTemplate("Welcome to " . SITE_NAME . "!", "
                <p>Hi <strong>$name</strong>,</p>
                <p>Your account has been created. Click the button below to verify your email address:</p>
                <p style='text-align:center'>
                  <a href='$verify_link' class='btn'>Verify Email Address</a>
                </p>
                <p>If you didn't create this account, you can safely ignore this email.</p>
            ");

            sendMail($email, "Verify your email — " . SITE_NAME, $body);

            $success = "Account created! Please check your email to verify your account.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#060a13">
  <title>Sign Up — NetLinkPro</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-box" style="max-width:460px">
    <div class="login-logo">NetLinkPro</div>
    <p class="login-sub">Create your account</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST">
      <div class="form-group">
        <label>Full Name *</label>
        <input type="text" name="name" required placeholder="Arjun Sharma"
               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Email Address *</label>
        <input type="email" name="email" required placeholder="you@example.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Phone Number</label>
        <input type="text" name="phone" placeholder="98401 23456"
               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Password *</label>
        <input type="password" name="password" required placeholder="Min. 6 characters">
      </div>
      <div class="form-group">
        <label>Confirm Password *</label>
        <input type="password" name="confirm_password" required placeholder="Repeat password">
      </div>
      <button type="submit" class="btn btn-primary" style="margin-top:6px">Create Account</button>
    </form>
    <?php endif; ?>

    <div style="margin-top:24px;text-align:center;font-size:13px;color:var(--muted)">
      Already have an account?
      <a href="/login.php" style="color:var(--accent-light);text-decoration:none;font-weight:500">Sign in</a>
    </div>
  </div>
</div>
</body>
</html>
