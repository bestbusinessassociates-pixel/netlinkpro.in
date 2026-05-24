<?php
include 'config/db.php';

$queries = [
    "CREATE TABLE IF NOT EXISTS new_prospects (
      id         INT AUTO_INCREMENT PRIMARY KEY,
      name       VARCHAR(100) NOT NULL,
      phone      VARCHAR(20),
      email      VARCHAR(100),
      source     VARCHAR(50) DEFAULT 'other',
      status     ENUM('new','contacted','converted') DEFAULT 'new',
      notes      TEXT,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    "CREATE TABLE IF NOT EXISTS followups (
      id            INT AUTO_INCREMENT PRIMARY KEY,
      name          VARCHAR(100) NOT NULL,
      phone         VARCHAR(20),
      email         VARCHAR(100),
      type          ENUM('call','visit','meeting','email') DEFAULT 'call',
      followup_date DATE NOT NULL,
      status        ENUM('pending','done') DEFAULT 'pending',
      notes         TEXT,
      created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    "CREATE TABLE IF NOT EXISTS associates (
      id         INT AUTO_INCREMENT PRIMARY KEY,
      name       VARCHAR(100) NOT NULL,
      phone      VARCHAR(20),
      email      VARCHAR(100),
      area       VARCHAR(100),
      type       ENUM('referral','dealer','reseller','partner') DEFAULT 'referral',
      status     ENUM('active','inactive') DEFAULT 'active',
      notes      TEXT,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
];

echo "<h2 style='font-family:sans-serif'>NetLinkPro — Table Migration</h2>";
$ok = 0;
foreach ($queries as $sql) {
    preg_match('/CREATE TABLE IF NOT EXISTS (\w+)/', $sql, $m);
    $table = $m[1];
    if (mysqli_query($conn, $sql)) {
        echo "<p style='color:green;font-family:monospace'>✅ Table <b>$table</b> — OK</p>";
        $ok++;
    } else {
        echo "<p style='color:red;font-family:monospace'>❌ Table <b>$table</b> — " . mysqli_error($conn) . "</p>";
    }
}
echo "<p style='font-family:sans-serif;margin-top:20px'><b>$ok/3 tables created.</b> Delete this file after running.</p>";
?>
