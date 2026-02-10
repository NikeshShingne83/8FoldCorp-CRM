<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

/* DEBUG BLOCK: KEEP COMMENTED OUT for production */
/*
echo '<pre>';
echo "POST:\n";
var_dump($_POST);
echo "\n\nFILES:\n";
var_dump($_FILES);
echo '</pre>';
// exit;
*/
/* END DEBUG BLOCK */

$servername = "localhost";   // previously it was 8foldcorp.com 
$username   = "foldcorp_CRM";
$password   = "8foldcorp@2025";
$dbname     = "foldcorp_8Fold_Corp_CRM";

// --- Database Connection ---
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("DB Error: " . $conn->connect_error);

// --- Function to Generate Unique Employee ID ---
function generateUniqueEmployeeID($conn) {
    do {
        $employee_id = sprintf("%06d", rand(100000, 999999));
        $check = $conn->prepare(
            "SELECT Employee_ID FROM Employee_Info WHERE Employee_ID = ?"
        );
        $check->bind_param("s", $employee_id);
        $check->execute();
        $result = $check->get_result();
        $check->close();
    } while ($result->num_rows > 0);
    return $employee_id;
}

$Employee_ID = generateUniqueEmployeeID($conn);

/* --------- VALIDATION ---------- */
$required = [
    'first_name','last_name','email','phone','position',
    'street','city','state','country','zip_code'
];

$errors = [];
foreach ($required as $field) {
    if (empty(trim($_POST[$field] ?? ''))) {
        $errors[] = $field;
    }
}

$age = (int)($_POST['age'] ?? 0);
if ($age < 18 || $age > 100) {
    $errors[] = "age";
}

if (!isset($_FILES['profile_image']) ||
    $_FILES['profile_image']['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = "profile_image";
}

if (!empty($errors)) {
    echo "<script>alert('Missing / invalid fields: " . implode(', ', $errors) . "'); history.back();</script>";
    exit;
}

/* --------- UNIQUE EMAIL CHECK ---------- */
$email_check = $conn->prepare(
    "SELECT Employee_ID FROM Employee_Info WHERE email = ?"
);
$email_check->bind_param("s", trim($_POST['email']));
$email_check->execute();
if ($email_check->get_result()->num_rows > 0) {
    echo "<script>alert('Email already exists'); history.back();</script>";
    exit;
}
$email_check->close();

/* --------- PREPARE DATA FOR INSERT ---------- */
$company     = trim($_POST['company']   ?? 'N/A');
$domain      = trim($_POST['Domain']    ?? 'N/A');
$linkedin    = trim($_POST['linkedin']  ?? '');
$description = trim($_POST['description'] ?? '');

/* --------- INSERT INTO Employee_Info ---------- */
$stmt = $conn->prepare(
"INSERT INTO Employee_Info
 (Employee_ID, first_name, last_name, email, phone, age,
  company, position, Domain, linkedin,
  street, city, state, country, zip_code, description)
 VALUES
 (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
);

$stmt->bind_param(
    "ssssisssssssssss",
    $Employee_ID,
    $_POST['first_name'],
    $_POST['last_name'],
    $_POST['email'],
    $_POST['phone'],
    $age,
    $company,
    $_POST['position'],
    $domain,
    $linkedin,
    $_POST['street'],
    $_POST['city'],
    $_POST['state'],
    $_POST['country'],
    $_POST['zip_code'],
    $description
);

// Execute the DB insert and check for success
if ($stmt->execute()) {
    $db_success = true;
    $msg = "Employee added successfully (ID: $Employee_ID).";
} else {
    $db_success = false;
    $msg = "❌ Error adding employee to database: " . $conn->error;
}
$stmt->close();


/* --------- IMAGE UPLOAD TO FOLDER (Only proceed if DB insert was successful) ---------- */
if ($db_success && 
    isset($_FILES['profile_image']) &&
    $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {

    // ... (Your image upload logic remains the same) ...

    $upload_dir = __DIR__ . "/Employee_img/"; 
    
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            $msg .= "\\n❌ WARNING: DB saved, but could not create upload directory. Check parent folder permissions.";
        }
    }

    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);

    $tmp_name   = $_FILES['profile_image']['tmp_name'];
    $file_size  = $_FILES['profile_image']['size'];
    $ext        = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));

    $image_info = @getimagesize($tmp_name);
    if ($image_info === false ||
        !in_array($ext, ['jpg','jpeg','png','gif']) ||
        $file_size > 5 * 1024 * 1024) {

        $msg .= "\\n❌ DB saved, but image validation failed (JPG/PNG/GIF, <= 5MB).";
    } else {

        $safeFirst = preg_replace('/[^A-Za-z0-9_-]/', '', $first_name);
        $safeLast  = preg_replace('/[^A-Za-z0-9_-]/', '', $last_name);

        $base_name = $Employee_ID . '_' . $safeFirst . '_' . $safeLast;
        $file_name = $base_name . '.' . $ext;
        $target    = $upload_dir . $file_name;

        $i = 1;
        while (file_exists($target)) {
            $file_name = $base_name . '_' . $i . '.' . $ext;
            $target    = $upload_dir . $file_name;
            $i++;
        }

        // --- THE CRITICAL MOVE OPERATION ---
        if (move_uploaded_file($tmp_name, $target)) {
            
            // store reference in Added_Employee_Image
            $rel_path = "Employee_img/" . $file_name; 

            $img_stmt = $conn->prepare(
                "INSERT INTO Added_Employee_Image
                 (Employee_ID, first_name, last_name, image_filename)
                 VALUES (?,?,?,?)"
            );
            $img_stmt->bind_param(
                "ssss",
                $Employee_ID,
                $first_name,
                $last_name,
                $rel_path
            );
            $img_stmt->execute();
            $img_stmt->close();

            $msg .= "\\n✅ Image file saved.";
        } else {
            $msg .= "\\n❌ DB saved, but failed to move image. Check folder permissions (should be 775/777).";
        }
    }
} elseif($db_success) {
    // This case handles a successful DB insert but a file error not caught by initial validation
    $err = $_FILES['profile_image']['error'] ?? 'N/A';
    $msg .= "\\nℹ DB saved, but image failed with file error #$err. Image upload failed or skipped.";
}


/* --------- REDIRECT WITH ALERT ---------- */
echo "<script>
alert('$msg');
window.location.href = 'Add_Employee.html';
</script>";

$conn->close();
?>