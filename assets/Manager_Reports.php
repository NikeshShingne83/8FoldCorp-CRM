<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";   // previously it was 8foldcorp.com 
$username   = "foldcorp_CRM";
$password   = "8foldcorp@2025";
$dbname     = "foldcorp_8Fold_Corp_CRM";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Database Connection Failed");
}

if (!isset($_POST['submitReport'])) {
    header("Location: Manager_Reports.html");
    exit;
}

$report_type   = trim($_POST['report_type']);
$report_title  = trim($_POST['report_title']);
$report_period = trim($_POST['report_period']);
$generated_for = trim($_POST['generated_for']);
$remarks       = trim($_POST['remarks']);
$created_by    = trim($_POST['created_by']);
$report_date   = trim($_POST['report_date']);

if (
    empty($report_type) || empty($report_title) || empty($report_period) ||
    empty($generated_for) || empty($created_by) || empty($report_date)
) {
    echo "<script>alert('All required fields are mandatory');window.history.back();</script>";
    exit;
}

$stmt = $conn->prepare(
"INSERT INTO manager_reports
(report_type, report_title, report_period, generated_for, remarks, created_by, report_date)
VALUES (?, ?, ?, ?, ?, ?, ?)"
);

$stmt->bind_param(
"sssssss",
$report_type,
$report_title,
$report_period,
$generated_for,
$remarks,
$created_by,
$report_date
);

if ($stmt->execute()) {
    echo "<script>alert('Report saved successfully');window.location='Manager_Reports.html';</script>";
} else {
    echo "Error: ".$conn->error;
}

$stmt->close();
$conn->close();
?>
