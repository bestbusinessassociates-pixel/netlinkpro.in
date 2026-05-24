<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ─────────────────────────────────────────
//  NetLinkPro — Database Configuration
//  Update these values from hPanel → MySQL
// ─────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'u961359661_phpMyAdmin');   // ← your DB username
define('DB_PASS', 'Alsk@1092');     // ← password you created
define('DB_NAME', 'u961359661_netlinkpro_db');    // ← your DB name

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("<h3 style='color:red;font-family:sans-serif;padding:20px'>
        Database connection failed: " . mysqli_connect_error() . "
        <br><small>Check your config/db.php settings</small>
    </h3>");
}

mysqli_set_charset($conn, 'utf8mb4');
?>
