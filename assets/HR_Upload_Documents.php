<?php
/**
 * HR Document Processor
 * Path: CRM/assets/HR_Upload_Documents.php
 */

// 1. Database Credentials
$servername = "localhost";
$username = "foldcorp_CRM";
$password = "8foldcorp@2025";
$dbname = "foldcorp_8Fold_Corp_CRM";

// Create connection
$conn = mysqli_connect($servername, $username, $password, $dbname);

// Check connection
if (!$conn) {
    die(json_encode(["error" => "Database connection failed"]));
}

// --- TASK A: API FOR THE SEARCH LIST ---
if (isset($_GET['action']) && $_GET['action'] == 'get_employees') {
    $sql = "SELECT Employee_ID, first_name, last_name, email, phone, company, position, Domain FROM Employee_Info ORDER BY first_name ASC";
    $result = mysqli_query($conn, $sql);
    
    $employees = [];
    while($row = mysqli_fetch_assoc($result)) {
        $employees[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode($employees);
    exit;
}

// --- TASK B: FILE UPLOAD & FOLDER CREATION ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $emp_id = $_POST['employee_id'];
    // Clean name for folder creation (removes spaces/special chars)
    $raw_name = $_POST['employee_name'];
    $clean_name = preg_replace("/[^a-zA-Z0-9]/", "_", $raw_name);
    
    // Target directory: CRM/assets/Employee Documents/[Name_ID]
    $base_path = "Employee Documents/"; 
    $sub_folder = $clean_name . "_" . $emp_id . "/";
    $target_dir = $base_path . $sub_folder;
    
    // Create folder if not exists with 0775 permissions
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0775, true);
    }

    $files_to_process = [
        'resume'  => 'Resume',
        'pan'     => 'PAN_Card',
        'aadhaar' => 'Aadhaar_Card',
        'cover'   => 'Cover_Letter',
        'other'   => 'Other_Doc'
    ];

    $uploaded_count = 0;

    foreach ($files_to_process as $key => $label) {
        if (isset($_FILES[$key]) && $_FILES[$key]['error'] == 0) {
            $ext = pathinfo($_FILES[$key]['name'], PATHINFO_EXTENSION);
            // Filename format: Resume_20260127.pdf
            $final_name = $label . "_" . date("Ymd_His") . "." . $ext;
            
            if (move_uploaded_file($_FILES[$key]['tmp_name'], $target_dir . $final_name)) {
                $uploaded_count++;
            }
        }
    }

    // Redirect back with status
    echo "<script>
        alert('Success! Folder created and $uploaded_count files uploaded to: $target_dir');
        window.location.href = 'HR_Upload_Documents.html';
    </script>";
}
?>