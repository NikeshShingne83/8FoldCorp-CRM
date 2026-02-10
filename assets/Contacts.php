<?php
echo "PHP is running...<br>";

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


$servername = "localhost";   // previously it was 8foldcorp.com 
$username   = "foldcorp_CRM";
$password   = "8foldcorp@2025";
$dbname     = "foldcorp_8Fold_Corp_CRM";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Retrieve POST data safely
    $full_name       = $_POST['full_name'];
    $company_name    = $_POST['company_name'];
    $job_title       = $_POST['job_title'];
    $department      = $_POST['department'];
    $email           = $_POST['email'];
    $phone_number    = $_POST['phone_number'];
    $alternate_phone = $_POST['alternate_phone'];
    $city_state      = $_POST['city_state'];
    $contact_source  = $_POST['contact_source'];
    $contact_owner   = $_POST['contact_owner'];
    $last_contacted  = $_POST['last_contacted'];
    $notes           = $_POST['notes'];

    // Prepare SQL statement
    $stmt = $conn->prepare("INSERT INTO New_Contacts 
        (full_name, company_name, job_title, department, email, phone_number, alternate_phone, city_state, contact_source, contact_owner, last_contacted, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    // Bind parameters (s = string, i = integer, d = double, etc.)
    $stmt->bind_param(
        "ssssssssssss",
        $full_name,
        $company_name,
        $job_title,
        $department,
        $email,
        $phone_number,
        $alternate_phone,
        $city_state,
        $contact_source,
        $contact_owner,
        $last_contacted,
        $notes
    );

    // Execute statement
    if ($stmt->execute()) {
        echo "<script>
            alert('✅ Lead created successfully in New_Contacts!');
            window.location.href = 'Contacts.html';
        </script>";
    } else {
        echo "<script>
            alert('❌ Error saving lead: " . addslashes($stmt->error) . "');
            window.history.back();
        </script>";
    }

    $stmt->close();
}

$conn->close();
?>
