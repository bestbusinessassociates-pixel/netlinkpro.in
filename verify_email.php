<?php
session_start();
include 'config/db.php';

$msg   = '';
$type  = 'error';

if (!empty($_GET['token'])) {
    $token = mysqli_real_escape_string($conn, $_GET['token']);
    $user  = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM users WHERE verify_token='$token' AND status='pending' LIMIT 1"
    ));

    if ($user) {
        mysqli_query($conn,
            "UPDATE users SET status='active', verify_token=NULL WHERE id={$user['id']}"
        );
        $msg  = "Email verified! Your account is now active. You can log in.";
        $type = 'success';
    } else {
        $msg = "Invalid or already used verification link.";
    }
} else {
    $msg = "No verification token provided.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Verify Email — NetLinkPro</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-box" style="text-align:center">
    <div class="login-logo">NetLinkPro</div>
    <p style="font-size:48px;margin:20px 0"><?= $type === 'success' ? '✅' : '❌' ?></p>
    <div class="alert alert-<?= $type === 'success' ? 'success' : 'error' ?>">
      <?= htmlspecialchars($msg) ?>
    </div>
    <a href="/login.php" class="btn btn-primary" style="margin-top:10px">Go to Login →</a>
  </div>
</div>
</body>
</html>
