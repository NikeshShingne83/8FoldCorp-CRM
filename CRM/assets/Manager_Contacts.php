<?php
$servername = "8foldcorp.com";
$username   = "foldcorp_CRM";
$password   = "8foldcorp@2025";
$dbname     = "foldcorp_8Fold_Corp_CRM";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("DB Connection Failed");
}

$full_name      = $_POST['full_name'];
$company_name   = $_POST['company_name'];
$email          = $_POST['email'];
$phone_number   = $_POST['phone_number'];
$contact_source = $_POST['contact_source'];
$contact_owner  = $_POST['contact_owner'];
$city_state     = $_POST['city_state'];
$remarks        = $_POST['remarks'];

$stmt = $conn->prepare("
INSERT INTO manager_contacts
(full_name, company_name, email, phone_number, contact_source, contact_owner, city_state, remarks)
VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "ssssssss",
    $full_name,
    $company_name,
    $email,
    $phone_number,
    $contact_source,
    $contact_owner,
    $city_state,
    $remarks
);

if($stmt->execute()){
    echo "success";
}else{
    echo "error";
}

$stmt->close();
$conn->close();
?>
