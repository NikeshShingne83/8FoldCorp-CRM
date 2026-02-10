<?php
header('Content-Type: application/json');

$conn = new mysqli(
    "localhost",
    "foldcorp_CRM",
    "8foldcorp@2025",
    "foldcorp_8Fold_Corp_CRM"
);

if ($conn->connect_error) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT * FROM approve_reject_tasks ORDER BY id DESC";
$result = $conn->query($sql);

$data = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}

echo json_encode($data);
$conn->close();
