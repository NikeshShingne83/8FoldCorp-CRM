<?php
header('Content-Type: application/json');

$servername = "localhost";   // previously it was 8foldcorp.com 
$username   = "foldcorp_CRM";
$password   = "8foldcorp@2025";
$dbname     = "foldcorp_8Fold_Corp_CRM";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT * FROM manager_reports ORDER BY id DESC";
$result = $conn->query($sql);

$reports = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
}

echo json_encode($reports);
$conn->close();


