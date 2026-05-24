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
    $email = trim(mysqli_real_escape_string($conn, $_POST['email']));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $user = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM users WHERE email='$email' LIMIT 1"
        ));

        // Always show success (security: don't reveal if email exists)
        $success = "If this email is registered, you will receive a password reset link shortly.";

        if ($user) {
            // Create reset token (expires in 1 hour)
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Clear old tokens for this user
            mysqli_query($conn, "DELETE FROM password_resets WHERE email='$email'");

            // Save new token
            mysqli_query($conn,
                "INSERT INTO password_resets (email, token, expires_at)
                 VALUES ('$email', '$token', '$expires')"
            );

            // Send email
            $reset_link = SITE_URL . "/reset_password.php?token=$token";
            $body = emailTemplate("Reset Your Password", "
                <p>Hi <strong>{$user['name']}</strong>,</p>
                <p>We received a request to reset your password. Click the button below to set a new one:</p>
                <p style='text-align:center'>
                  <a href='$reset_link' class='btn'>Reset Password</a>
                </p>
                <p>This link will expire in <strong>1 hour</strong>.</p>
                <p>If you didn't request this, you can safely ignore this email. Your password will not be changed.</p>
                <p style='font-size:12px;color:#6b7280'>Or copy this link: $reset_link</p>
            ");

            sendMail($email, "Password Reset Request — " . SITE_NAME, $body);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Forgot Password — NetLinkPro</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-box">
    <div class="login-logo">NetLinkPro</div>
    <p class="login-sub">Reset your password</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" required placeholder="Enter your registered email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <button type="submit" class="btn btn-primary">Send Reset Link →</button>
    </form>
    <?php else: ?>
      <p style="color:var(--muted);font-size:14px;text-align:center">
        Check your spam folder if you don't see it within a few minutes.
      </p>
    <?php endif; ?>

    <div style="margin-top:20px;text-align:center;font-size:14px;color:var(--muted)">
      <a href="/login.php" style="color:var(--accent);text-decoration:none">← Back to Login</a>
    </div>
  </div>
</div>
</body>
</html>
