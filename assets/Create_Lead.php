<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$servername = "localhost";   // previously it was 8foldcorp.com 
$username = "foldcorp_CRM";
$password = "8foldcorp@2025";
$dbname = "foldcorp_8Fold_Corp_CRM";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("<script>alert('Database connection failed!'); window.history.back();</script>");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize input data
    $lead_name = trim($_POST['leadName']);
    $company_name = trim($_POST['companyName']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $lead_source = trim($_POST['leadSource']);
    $lead_status = trim($_POST['leadStatus']);
    $lead_owner = trim($_POST['leadOwner']);
    $amount = floatval($_POST['amount']);
    $notes = trim($_POST['notes']);

    // Secure insert with prepared statement
    $sql = "INSERT INTO Leads (lead_name, company_name, email, phone, lead_source, lead_status, lead_owner, amount, notes, created_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssds", $lead_name, $company_name, $email, $phone, $lead_source, $lead_status, $lead_owner, $amount, $notes);
    
    if ($stmt->execute()) {
        echo "<script>
            alert('✅ Lead created successfully!');
            window.location.href = 'Create_Lead.html';
        </script>";
    } else {
        echo "<script>alert('❌ Error saving lead: " . addslashes($stmt->error) . "'); window.history.back();</script>";
    }
    
    $stmt->close();
}

$conn->close();
?>
