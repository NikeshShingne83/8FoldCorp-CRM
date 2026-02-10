<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ----------------------
// DB CONNECTION
// ----------------------
$servername = "localhost";   // previously it was 8foldcorp.com 
$username   = "foldcorp_CRM";
$password   = "8foldcorp@2025";
$dbname     = "foldcorp_8Fold_Corp_CRM";   // ✔ Correct database name

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("❌ Database Connection Failed: " . $conn->connect_error);
}

// ----------------------
// FORM SUBMISSION
// ----------------------
if (isset($_POST['saveSale'])) {

    $customerName   = trim($_POST['customerName']);
    $productService = trim($_POST['productService']);
    $quantity       = intval($_POST['qty']);
    $unitPrice      = floatval($_POST['unitPrice']);
    $saleDate       = trim($_POST['saleDate']);

    if ($customerName == "" || $productService == "" || $quantity < 1 || $unitPrice <= 0 || $saleDate == "") {
        die("❌ Error: Required fields missing.");
    }

    $sql = "INSERT INTO sales (CustomerName, ProductService, Quantity, UnitPrice, SaleDate)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("❌ Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("ssids", $customerName, $productService, $quantity, $unitPrice, $saleDate);

    if ($stmt->execute()) {
        echo "✅ Sale saved successfully!";
    } else {
        echo "❌ Insert failed: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();

} else {
    echo "❌ Invalid Request.";
}
?>
