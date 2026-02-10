<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "PAYMENT VIEW LOADED<br>";

$conn = new mysqli(
    "localhost",
    "foldcorp_CRM",
    "8foldcorp@2025",
    "foldcorp_8Fold_Corp_CRM"
);

if ($conn->connect_error) {
    die("DB CONNECTION FAILED: " . $conn->connect_error);
}

echo "DB CONNECTED<br>";

$sql = "SELECT * FROM payments";
$result = $conn->query($sql);

if (!$result) {
    die("QUERY ERROR: " . $conn->error);
}

echo "ROWS FOUND: " . $result->num_rows;
exit;
