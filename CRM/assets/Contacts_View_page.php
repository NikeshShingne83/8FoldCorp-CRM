<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// DB connection
$conn = new mysqli(
    "localhost",
    "foldcorp_CRM",
    "8foldcorp@2025",
    "foldcorp_8Fold_Corp_CRM"
);

if ($conn->connect_error) {
    die("Database connection failed");
}

// Fetch contacts
$sql = "SELECT * FROM New_Contacts ORDER BY id DESC";
$result = $conn->query($sql);
?>

<div class="container">
<h2>Contact List</h2>

<table class="table table-bordered table-hover">
<thead>
<tr>
    <th>#</th>
    <th>Full Name</th>
    <th>Company</th>
    <th>Email</th>
    <th>Phone</th>
    <th>Job Title</th>
    <th>Department</th>
    <th>Source</th>
    <th>Owner</th>
    <th>City / State</th>
    <th>Last Contacted</th>
</tr>
</thead>
<tbody>

<?php
if ($result && $result->num_rows > 0) {
    $i = 1;
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
            <td>{$i}</td>
            <td>{$row['full_name']}</td>
            <td>{$row['company_name']}</td>
            <td>{$row['email']}</td>
            <td>{$row['phone_number']}</td>
            <td>{$row['job_title']}</td>
            <td>{$row['department']}</td>
            <td>{$row['contact_source']}</td>
            <td>{$row['contact_owner']}</td>
            <td>{$row['city_state']}</td>
            <td>{$row['last_contacted']}</td>
        </tr>";
        $i++;
    }
} else {
    echo "<tr><td colspan='11'>No Contacts Found</td></tr>";
}

$conn->close();
?>

</tbody>
</table>
</div>
