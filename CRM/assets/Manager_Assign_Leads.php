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

if (!isset($_POST['submitLead'])) {
    header("Location: Manager_Assign_Leads.html");
    exit;
}

$lead_name = trim($_POST['lead_name']);
$company   = trim($_POST['company']);
$email     = trim($_POST['email']);
$phone     = trim($_POST['phone']);
$status    = trim($_POST['followup_status']);
$assign_date = trim($_POST['assign_date']);

if (
    empty($lead_name) || empty($company) || empty($email) ||
    empty($phone) || empty($status) || empty($assign_date)
) {
    echo "<script>alert('All required fields are mandatory');window.history.back();</script>";
    exit;
}

$stmt = $conn->prepare(
"INSERT INTO manager_assign_leads
(lead_name, company, email, phone, followup_status, assign_date)
VALUES (?, ?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "ssssss",
    $lead_name,
    $company,
    $email,
    $phone,
    $status,
    $assign_date
);

if ($stmt->execute()) {
    echo "<script>alert('Lead saved successfully');window.location='Manager_Assign_Leads.html';</script>";
} else {
    echo "Error: " . $conn->error;
}

$stmt->close();
$conn->close();
?>
