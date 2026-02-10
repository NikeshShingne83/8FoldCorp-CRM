<?php
// HR_Schedule_Interview.php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $candidate_name = trim($_POST['candidate_name'] ?? '');
    $contact_info = trim($_POST['contact_info'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $zipcode = trim($_POST['zipcode'] ?? '');
    $role_applied = trim($_POST['role_applied'] ?? '');
    $medium = trim($_POST['medium'] ?? '');
    $other_medium = trim($_POST['other_medium'] ?? '');
    $interviewer_name = trim($_POST['interviewer_name'] ?? '');
    $date_time = trim($_POST['date_time'] ?? '');
    $agenda = trim($_POST['agenda'] ?? '');
    $status = trim($_POST['status'] ?? '');

    $errors = [];
    if (empty($candidate_name) || empty($email) || empty($phone) || empty($role_applied) || 
        empty($medium) || empty($interviewer_name) || empty($date_time) || empty($status)) {
        $errors[] = "All required fields must be filled.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        header('Location: HR_Schedule_Interview.html');
        exit;
    }

    if ($medium === 'others' && !empty($other_medium)) {
        $medium = $other_medium;
    }

    // Production Database Configuration
    $servername = "localhost";
    $username = "foldcorp_CRM";
    $password = "8foldcorp@2025";
    $dbname = "foldcorp_8Fold_Corp_CRM";

    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        $_SESSION['errors'] = ["Database connection failed: " . $conn->connect_error];
        header('Location: HR_Schedule_Interview.html');
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO HR_Schedule_Interview_table (candidate_name, contact_info, email, phone, location, zipcode, role_applied, medium, interviewer_name, date_time, agenda, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
    $stmt->bind_param("ssssssssssss", 
        $candidate_name, $contact_info, $email, $phone, $location, $zipcode, 
        $role_applied, $medium, $interviewer_name, $date_time, $agenda, $status
    );

    if ($stmt->execute()) {
        $_SESSION['success'] = "Interview scheduled successfully! ID: " . $stmt->insert_id;
    } else {
        $_SESSION['errors'] = ["Error scheduling interview: " . $stmt->error];
    }

    $stmt->close();
    $conn->close();

    header('Location: HR_Schedule_Interview.html');
    exit;
} else {
    header('Location: HR_Schedule_Interview.html');
    exit;
}
?>
