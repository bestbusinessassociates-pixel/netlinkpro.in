<?php
// ─────────────────────────────────────────────────────
//  NetLinkPro — Email Configuration
//  Update with your Hostinger email details
//  hPanel → Emails → Create Email Account
// ─────────────────────────────────────────────────────

define('MAIL_FROM',     'no-reply@netlinkpro.in');   // your email
define('MAIL_FROM_NAME','NetLinkPro');
define('SITE_URL',      'https://netlinkpro.in');    // no trailing slash
define('SITE_NAME',     'NetLinkPro');

// ─── Send email using PHP mail() ──────────────────────
function sendMail($to, $subject, $body_html) {
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">\r\n";
    $headers .= "Reply-To: " . MAIL_FROM . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    return mail($to, $subject, $body_html, $headers);
}

// ─── Email template wrapper ────────────────────────────
function emailTemplate($title, $content) {
    return '<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: Arial, sans-serif; background:#0d0f14; margin:0; padding:20px; }
    .wrap { max-width:520px; margin:40px auto; background:#1a1e2e; border-radius:16px; overflow:hidden; }
    .head { background:linear-gradient(135deg,#4f7cff,#7c3aed); padding:32px; text-align:center; }
    .head h1 { color:#fff; font-size:22px; margin:0; }
    .body { padding:32px; color:#e8eaf0; }
    .body p { line-height:1.7; color:#9ca3af; margin-bottom:16px; }
    .btn { display:inline-block; background:linear-gradient(135deg,#4f7cff,#7c3aed); color:#fff;
           padding:14px 32px; border-radius:10px; text-decoration:none; font-weight:bold; margin:20px 0; }
    .footer { text-align:center; padding:20px; color:#6b7280; font-size:12px; border-top:1px solid #252a3a; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="head"><h1>' . SITE_NAME . '</h1></div>
    <div class="body">
      <h2 style="color:#e8eaf0;margin-top:0">' . $title . '</h2>
      ' . $content . '
    </div>
    <div class="footer">&copy; ' . date('Y') . ' ' . SITE_NAME . ' &nbsp;|&nbsp; This is an automated email, please do not reply.</div>
  </div>
</body>
</html>';
}
?>
