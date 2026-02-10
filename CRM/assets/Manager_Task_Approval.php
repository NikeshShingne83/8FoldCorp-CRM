<?php
session_start();
ini_set('display_errors',1);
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

if (!isset($_POST['submitTask'])) {
    header("Location: Manager_Task_Approval.html");
    exit;
}

$task_name        = trim($_POST['task_name']);
$employee_name    = trim($_POST['employee_name']);
$department       = trim($_POST['department']);
$task_description = trim($_POST['task_description']);
$status           = trim($_POST['status']);
$manager_remarks  = trim($_POST['manager_remarks']);
$action_date      = trim($_POST['action_date']);

if (
    empty($task_name) || empty($employee_name) ||
    empty($task_description) || empty($status) ||
    empty($manager_remarks) || empty($action_date)
) {
    echo "<script>alert('Please fill all required fields');window.history.back();</script>";
    exit;
}

$stmt = $conn->prepare(
"INSERT INTO approve_reject_tasks
(task_name, employee_name, department, task_description, status, manager_remarks, action_date)
VALUES (?,?,?,?,?,?,?)"
);

$stmt->bind_param(
"sssssss",
$task_name,
$employee_name,
$department,
$task_description,
$status,
$manager_remarks,
$action_date
);

if ($stmt->execute()) {
    echo "<script>alert('Task decision saved successfully');window.location='Manager_Task_Approval.html';</script>";
} else {
    echo "Error: ".$conn->error;
}

$stmt->close();
$conn->close();
?>
