<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";
$username = "foldcorp_CRM";
$password = "8foldcorp@2025";
$dbname = "foldcorp_8Fold_Corp_CRM";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['error' => 'Connection failed']);
    exit;
}

// Create Assigned_Roles table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS Assigned_Roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    Employee_ID INT,
    role VARCHAR(50),
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_employee_role (Employee_ID, role)
)");

// NEW: Get existing roles for specific employee
if (isset($_GET['action']) && $_GET['action'] === 'get_roles' && isset($_GET['Employee_ID'])) {
    $Employee_ID = intval($_GET['Employee_ID']);
    $result = $conn->query("SELECT role FROM Assigned_Roles WHERE Employee_ID = $Employee_ID");
    $roles = [];
    while ($row = $result->fetch_assoc()) {
        $roles[] = $row['role'];
    }
    echo json_encode(['success' => true, 'roles' => $roles]);
    $conn->close();
    exit;
}

// Handle GET (load employees) or POST (assign roles)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Load employees list
    $result = $conn->query("SELECT Employee_ID, first_name, last_name FROM Employee_Info ORDER BY first_name");
    $employees = [];
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
    echo json_encode($employees);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Assign roles (existing code remains the same)
    $Employee_ID = intval($_POST['Employee_ID']);
    $roles = isset($_POST['roles']) ? $_POST['roles'] : [];
    
    if (empty($roles)) {
        echo json_encode(['success' => false, 'message' => 'No roles selected']);
        exit;
    }
    
    $conn->query("DELETE FROM Assigned_Roles WHERE Employee_ID = $Employee_ID");
    
    $success = true;
    foreach ($roles as $role) {
        $role = $conn->real_escape_string(trim($role));
        if (!empty($role)) {
            $result = $conn->query("INSERT INTO Assigned_Roles (Employee_ID, role) VALUES ($Employee_ID, '$role')");
            if (!$result) $success = false;
        }
    }
    
    if ($conn->error || !$success) {
        echo json_encode(['success' => false, 'message' => $conn->error ?: 'Insert failed']);
    } else {
        echo json_encode(['success' => true]);
    }
}

$conn->close();
?>
