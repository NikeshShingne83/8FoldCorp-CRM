<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

/* ===== Database Connection ===== */
$servername = "localhost";   // previously it was 8foldcorp.com 
$username   = "foldcorp_CRM";
$password   = "8foldcorp@2025";
$dbname     = "foldcorp_8Fold_Corp_CRM";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Database connection failed");
}

/* ===== Check Form Submit ===== */
if (!isset($_POST['submitFollowUp'])) {
    die("Form not submitted properly");
}

/* ===== Get & Sanitize Data ===== */
$task_id          = trim($_POST['task_id']);
$employee_name    = trim($_POST['employee_name']);
$client_name      = trim($_POST['client_name']);
$follow_type      = trim($_POST['follow_type']);
$follow_date      = trim($_POST['follow_date']);
$remarks          = trim($_POST['remarks']);
$next_follow_date = trim($_POST['next_follow_date']);

/* ===== Validation ===== */
if (
    empty($task_id) ||
    empty($employee_name) ||
    empty($client_name) ||
    empty($follow_type) ||
    empty($follow_date) ||
    empty($remarks) ||
    empty($next_follow_date)
) {
    echo "<script>alert('All fields are required');window.history.back();</script>";
    exit;
}

/* ===== Insert Query ===== */
$stmt = $conn->prepare(
    "INSERT INTO manager_follow_ups
    (task_id, employee_name, client_name, follow_type, follow_date, remarks, next_follow_date)
    VALUES (?, ?, ?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "sssssss",
    $task_id,
    $employee_name,
    $client_name,
    $follow_type,
    $follow_date,
    $remarks,
    $next_follow_date
);

/* ===== Execute ===== */
if ($stmt->execute()) {
    echo "<script>
            alert('Follow-Up saved successfully');
            window.location='Manager_FollowUps.html';
          </script>";
} else {
    echo "Error: " . $stmt->error;
}

/* ===== Close ===== */
$stmt->close();
$conn->close();
?>
