<?php
//Debug lines to view error
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Establish connection
$servername = "localhost";   // previously it was 8foldcorp.com 
$username = "foldcorp_CRM";
$password = "8foldcorp@2025";
$dbname = "foldcorp_8Fold_Corp_CRM";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_GET['id'], $_GET['first_name'], $_GET['last_name']) && is_numeric($_GET['id'])) {
    $employee_id = intval($_GET['id']);
    $first_name = trim($_GET['first_name']);
    $last_name = trim($_GET['last_name']);

    // Step 1: FIRST check if employee exists with EXACT match of ID, First Name, Last Name
    $check_stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM Employee_Info 
        WHERE Employee_ID = ? AND First_Name = ? AND Last_Name = ?
    ");
    $check_stmt->bind_param("iss", $employee_id, $first_name, $last_name);
    $check_stmt->execute();
    $check_stmt->bind_result($count);
    $check_stmt->fetch();
    $check_stmt->close();

    // If NO exact match found, stop here
    if ($count == 0) {
        echo "<script>alert('Employee ID, First Name, and Last Name do not match any record.'); window.history.back();</script>";
        exit();
    }

    // Step 2: Employee confirmed - Now safely delete (handle foreign keys)
    mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=0");
    
    // Delete main employee record
    $del_stmt = $conn->prepare("
        DELETE FROM Employee_Info 
        WHERE Employee_ID = ? AND First_Name = ? AND Last_Name = ?
    ");
    $del_stmt->bind_param("iss", $employee_id, $first_name, $last_name);
    
    if ($del_stmt->execute()) {
        mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=1");
        echo "<script>alert('Employee deleted successfully!'); window.location.href='Delete_Employee.html';</script>";
    } else {
        mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=1");
        echo "<script>alert('Error deleting employee: " . $conn->error . "'); window.history.back();</script>";
    }
    $del_stmt->close();
    
} else {
    echo "<script>alert('Please provide valid Employee ID, First Name, and Last Name.'); window.history.back();</script>";
}

$conn->close();
?>
