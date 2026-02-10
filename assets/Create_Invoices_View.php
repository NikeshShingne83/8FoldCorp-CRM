<?php
$conn = new mysqli("localhost","foldcorp_CRM","8foldcorp@2025","foldcorp_8Fold_Corp_CRM");
$result = $conn->query("SELECT * FROM invoices ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>View Invoices</title>
<style>
table { width:100%; border-collapse: collapse; }
th, td { padding:10px; border:1px solid #ddd; }
th { background:#f2f2f2; }
</style>
</head>
<body>

<h2>Invoices</h2>

<table>
<tr>
<th>Invoice No</th>
<th>Customer</th>
<th>Amount</th>
<th>Due Date</th>
<th>Status</th>
</tr>

<?php while($row = $result->fetch_assoc()) { ?>
<tr>
<td><?= $row['InvoiceNumber'] ?></td>
<td><?= $row['CustomerName'] ?></td>
<td>₹<?= $row['Amount'] ?></td>
<td><?= $row['DueDate'] ?></td>
<td><?= $row['Status'] ?></td>
</tr>
<?php } ?>

</table>
</body>
</html>
