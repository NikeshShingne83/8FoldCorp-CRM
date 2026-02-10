<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$conn = new mysqli("localhost","foldcorp_CRM","8foldcorp@2025","foldcorp_8Fold_Corp_CRM");
if ($conn->connect_error) die("DB Error");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $invoiceNo = $_POST['invoiceNo'];
    $amount    = $_POST['amount'];
    $method    = $_POST['method'];
    $date      = $_POST['date'];

    if ($amount <= 0 || empty($method) || empty($date)) {
        die("Invalid payment data");
    }

    $stmt = $conn->prepare(
        "INSERT INTO payments (InvoiceNumber, Amount, Method, PaymentDate)
         VALUES (?, ?, ?, ?)"
    );

    $stmt->bind_param("sdss", $invoiceNo, $amount, $method, $date);

    if ($stmt->execute()) {
        header("Location: view_payments.php");
    } else {
        echo "Error saving payment";
    }

    $stmt->close();
}
$conn->close();
?>
