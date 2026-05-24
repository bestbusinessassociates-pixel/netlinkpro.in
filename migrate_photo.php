<?php
include 'config/db.php';
$sql = "ALTER TABLE customers ADD COLUMN IF NOT EXISTS photo VARCHAR(255) DEFAULT NULL AFTER address";
if (mysqli_query($conn, $sql)) {
    echo "OK — photo column added to customers table.";
} else {
    $err = mysqli_error($conn);
    if (strpos($err, 'Duplicate column') !== false) {
        echo "OK — photo column already exists.";
    } else {
        echo "Error: " . $err;
    }
}
?>
