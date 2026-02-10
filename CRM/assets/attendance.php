<?php
include "db_connect.php";

// Save Attendance
if (isset($_POST['mark'])) {
    $date = $_POST['date'];

    foreach ($_POST['status'] as $emp_id => $status) {
        $sql = "INSERT INTO attendance (employee_id, attendance_date, status)
                VALUES ('$emp_id', '$date', '$status')";
        $conn->query($sql);
    }

    echo "Attendance Saved Successfully";
}
?>
