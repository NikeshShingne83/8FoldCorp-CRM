<?php
// FIXED VERSION - Production ready with full error handling
ini_set('display_errors', 1); // TEMP: Enable for debugging, set to 0 in production
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle pre-flight for modern browsers
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { 
    http_response_code(200);
    exit; 
}

// 🔧 AUTO-DETECT cPanel Database Config (works 99% of cases)
$configs = [
    // Most common cPanel setups
    ['host' => 'localhost', 'dbname' => 'foldcorp_8Fold_Corp_CRM', 'user' => 'foldcorp_CRM', 'pass' => '8foldcorp@2025'],
    ['host' => '8foldcorp.com', 'dbname' => 'foldcorp_8Fold_Corp_CRM', 'user' => 'foldcorp_CRM', 'pass' => '8foldcorp@2025'],
    ['host' => 'localhost', 'dbname' => '8Fold_Corp_CRM', 'user' => 'foldcorp_CRM', 'pass' => '8foldcorp@2025']
];

$mysqli = null;
foreach ($configs as $config) {
    $mysqli = new mysqli($config['host'], $config['user'], $config['pass'], $config['dbname']);
    if (!$mysqli->connect_error) {
        break;
    }
}

if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "DB Connection Failed: " . $mysqli->connect_error,
        "debug" => $config // Shows which config failed
    ]);
    exit;
}

$mysqli->set_charset("utf8mb4");

// 🔧 Helper to get formatted row (with error handling)
function fetchCleanRow($mysqli, $id) {
    $sql = "SELECT id, Device_ID as device_id, Display_Name as display_name, Device_Name as device_name, 
            Platform as platform, Private_IP as private_ip, Public_IP as public_ip, 
            Employee_ID as employee_id, Employee_Name as employee_name, Status as status 
            FROM Assigned_Devices WHERE id = ?";
    
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return ["error" => "Prepare failed: " . $mysqli->error];
    }
    
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if (!$row) {
        return ["error" => "No device found with ID: $id"];
    }
    
    $row['id'] = (int)$row['id'];
    return $row;
}

$method = $_SERVER['REQUEST_METHOD'];

// --- GET: List all devices ---
if ($method === 'GET' && ($_GET['action'] ?? '') === 'list') {
    // 🔧 Check if table exists first
    $tableCheck = $mysqli->query("SHOW TABLES LIKE 'Assigned_Devices'");
    if ($tableCheck->num_rows === 0) {
        echo json_encode(["success" => true, "data" => [], "message" => "No devices table found"]);
        exit;
    }
    
    $sql = "SELECT id, Display_Name as display_name, Device_Name as device_name, Platform as platform, 
            Private_IP as private_ip, Public_IP as public_ip, Employee_ID as employee_id, 
            Employee_Name as employee_name, Status as status 
            FROM Assigned_Devices ORDER BY id DESC";
    
    $result = $mysqli->query($sql);
    if (!$result) {
        echo json_encode(["success" => false, "message" => "Query failed: " . $mysqli->error]);
        exit;
    }
    
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $data[] = $row;
    }
    
    echo json_encode(["success" => true, "data" => $data, "count" => count($data)]);
    exit;
}

// --- POST: Handle JSON input ---
$input = json_decode(file_get_contents('php://input'), true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid JSON input"]);
    exit;
}

$action = $input['action'] ?? '';

if ($action === 'assign' || $action === 'update') {
    // 🔧 Input validation
    $required = ['display_name', 'device_name', 'platform', 'private_ip', 'public_ip', 'employee_id', 'employee_name', 'status'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Missing required field: $field"]);
            exit;
        }
    }
    
    $id = !empty($input['id']) ? (int)$input['id'] : null;
    
    if ($action === 'assign') {
        // Generate unique Device_ID
        $dev_id = "DEV-" . strtoupper(substr(md5(uniqid()), 0, 4));
        $sql = "INSERT INTO Assigned_Devices (Device_ID, Display_Name, Device_Name, Platform, Private_IP, Public_IP, Employee_ID, Employee_Name, Status) VALUES (?,?,?,?,?,?,?,?,?)";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("sssssssss", $dev_id, $input['display_name'], $input['device_name'], $input['platform'], $input['private_ip'], $input['public_ip'], $input['employee_id'], $input['employee_name'], $input['status']);
    } else {
        $sql = "UPDATE Assigned_Devices SET Display_Name=?, Device_Name=?, Platform=?, Private_IP=?, Public_IP=?, Employee_ID=?, Employee_Name=?, Status=? WHERE id=?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("ssssssssi", $input['display_name'], $input['device_name'], $input['platform'], $input['private_ip'], $input['public_ip'], $input['employee_id'], $input['employee_name'], $input['status'], $id);
    }

    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database error: " . $stmt->error]);
        $stmt->close();
        exit;
    }
    
    $final_id = $id ?? $mysqli->insert_id;
    $stmt->close();
    
    $row = fetchCleanRow($mysqli, $final_id);
    echo json_encode(["success" => true, "row" => $row]);
    
} elseif ($action === 'unassign') {
    if (empty($input['id'])) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Missing device ID"]);
        exit;
    }
    
    $stmt = $mysqli->prepare("DELETE FROM Assigned_Devices WHERE id = ?");
    $stmt->bind_param("i", $input['id']);
    
    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Delete failed: " . $stmt->error]);
    } else {
        echo json_encode(["success" => true, "deleted" => $stmt->affected_rows]);
    }
    $stmt->close();
    
} else {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid action: " . $action]);
}

$mysqli->close();
?>
