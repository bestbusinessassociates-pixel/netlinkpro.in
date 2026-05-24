<?php
include 'config/db.php';

$tables = ['prospects', 'new_prospects', 'followups', 'associates'];
$ok = 0;

echo "<h2 style='font-family:sans-serif'>Add photo column to all tables</h2>";
foreach ($tables as $t) {
    $sql = "ALTER TABLE $t ADD COLUMN photo VARCHAR(255) DEFAULT NULL";
    if (mysqli_query($conn, $sql)) {
        echo "<p style='color:green;font-family:monospace'>✅ <b>$t</b> — photo column added</p>";
        $ok++;
    } else {
        $err = mysqli_error($conn);
        if (strpos($err, 'Duplicate column') !== false) {
            echo "<p style='color:green;font-family:monospace'>✅ <b>$t</b> — already exists</p>";
            $ok++;
        } else {
            echo "<p style='color:red;font-family:monospace'>❌ <b>$t</b> — $err</p>";
        }
    }
}
echo "<p style='font-family:sans-serif;margin-top:20px'><b>$ok/4 done.</b> Delete this file now.</p>";
?>
