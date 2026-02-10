<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// DB Connection
$servername = "localhost";
$username   = "foldcorp_CRM";
$password   = "8foldcorp@2025";
$dbname     = "foldcorp_8Fold_Corp_CRM";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Database connection failed");
}

// Fetch sales
$sql = "SELECT *, (Quantity * UnitPrice) AS TotalAmount 
        FROM sales 
        ORDER BY SaleDate DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Sales - CRM</title>

<style>
body{
    background:#f4f7f9;
    font-family:Arial, sans-serif;
    padding:20px;
}
.container{
    background:#fff;
    padding:25px;
    border-radius:10px;
    box-shadow:0 4px 15px rgba(0,0,0,0.08);
}
h2{text-align:center;margin-bottom:20px;}
table{
    width:100%;
    border-collapse:collapse;
    font-size:14px;
}
th, td{
    padding:10px;
    border:1px solid #ddd;
    text-align:center;
}
th{
    background:#007bff;
    color:#fff;
}
.total{
    font-weight:bold;
    color:#28a745;
}
</style>
</head>

<body>

<div class="container">
<h2>Sales Records</h2>

<table>
<thead>
<tr>
    <th>#</th>
    <th>Customer</th>
    <th>Product / Service</th>
    <th>Qty</th>
    <th>Unit Price (₹)</th>
    <th>Total (₹)</th>
    <th>Sale Date</th>
</tr>
</thead>
<tbody>

<?php
if ($result && $result->num_rows > 0) {
    $i = 1;
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
            <td>{$i}</td>
            <td>{$row['CustomerName']}</td>
            <td>{$row['ProductService']}</td>
            <td>{$row['Quantity']}</td>
            <td>{$row['UnitPrice']}</td>
            <td class='total'>".number_format($row['TotalAmount'],2)."</td>
            <td>{$row['SaleDate']}</td>
        </tr>";
        $i++;
    }
} else {
    echo "<tr><td colspan='7'>No sales records found</td></tr>";
}
?>

</tbody>
</table>
</div>

</body>
</html>
