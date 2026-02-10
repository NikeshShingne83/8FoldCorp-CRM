<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$conn = new mysqli(
    "localhost",
    "foldcorp_CRM",
    "8foldcorp@2025",
    "foldcorp_8Fold_Corp_CRM"
);

if ($conn->connect_error) {
    die("Database Connection Failed");
}

if (!isset($_POST['submitPerformance'])) {
    header("Location: Manager_Track_Performance.html");
    exit;
}

$executive_name   = trim($_POST['executive_name']);
$employee_id      = trim($_POST['employee_id']);
$tasks_assigned   = (int)$_POST['tasks_assigned'];
$tasks_completed  = (int)$_POST['tasks_completed'];
$tasks_pending    = (int)$_POST['tasks_pending'];
$tasks_delayed    = (int)$_POST['tasks_delayed'];
$manager_comments = trim($_POST['manager_comments']);

if (
    empty($executive_name) ||
    empty($employee_id) ||
    $tasks_assigned <= 0
) {
    echo "<script>alert('All required fields are mandatory');window.history.back();</script>";
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO manager_employee_performance
    (executive_name, employee_id, tasks_assigned, tasks_completed, tasks_pending, tasks_delayed, manager_comments)
    VALUES (?, ?, ?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "ssiiiis",
    $executive_name,
    $employee_id,
    $tasks_assigned,
    $tasks_completed,
    $tasks_pending,
    $tasks_delayed,
    $manager_comments
);

if ($stmt->execute()) {
    echo "<script>alert('Performance saved successfully');window.location='Manager_Track_Performance.html';</script>";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
