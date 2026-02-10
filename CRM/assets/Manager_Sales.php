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

if (!isset($_POST['submitSale'])) {
    header("Location: Manager_Sales.html");
    exit;
}

$client_name  = trim($_POST['client_name']);
$product_name = trim($_POST['product_name']);
$amount       = trim($_POST['amount']);
$sale_date    = trim($_POST['sale_date']);
$status       = trim($_POST['status']);

if (
    empty($client_name) || empty($product_name) ||
    empty($amount) || empty($sale_date) || empty($status)
) {
    echo "<script>alert('All fields are required');window.history.back();</script>";
    exit;
}

$stmt = $conn->prepare(
"INSERT INTO manager_sales
(client_name, product_name, amount, sale_date, status)
VALUES (?,?,?,?,?)"
);

$stmt->bind_param(
"ssiss",
$client_name,
$product_name,
$amount,
$sale_date,
$status
);

if ($stmt->execute()) {
    echo "<script>alert('Sales record saved successfully');window.location='Manager_Sales.html';</script>";
} else {
    echo "Error: ".$stmt->error;
}

$stmt->close();
$conn->close();
?>
