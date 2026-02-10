

<?php
// Update_Employee.php - ULTIMATE DEBUG MODE
ob_start();
header('Content-Type: application/json; charset=utf-8');

// === YOUR DB SETTINGS ===
$servername = "localhost";   // previously it was 8foldcorp.com 
$username = "foldcorp_CRM";
$password = "8foldcorp@2025";
$dbname = "foldcorp_8Fold_Corp_CRM";
$table_name = "Employee_Info";

$response = ['debug' => []];

try {
    // 1. TEST DB CONNECTION
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception('DB FAILED: ' . $conn->connect_error);
    }
    $response['debug'][] = '✅ DB Connected';

    // 2. TEST TABLE EXISTS
    $result = $conn->query("SHOW TABLES LIKE '$table_name'");
    if ($result->num_rows == 0) {
        throw new Exception("❌ Table '$table_name' NOT FOUND");
    }
    $response['debug'][] = '✅ Table exists';

    // 3. SHOW ALL COLUMNS
    $columns = $conn->query("DESCRIBE `$table_name`");
    $col_list = [];
    while($row = $columns->fetch_assoc()) {
        $col_list[] = $row['Field'] . '(' . $row['Type'] . ')';
    }
    $response['debug'][] = 'Columns: ' . implode(', ', $col_list);

    // 4. TEST Employee_ID DATA
    $sample_ids = $conn->query("SELECT Employee_ID FROM `$table_name` LIMIT 5");
    $ids = [];
    while($row = $sample_ids->fetch_assoc()) {
        $ids[] = $row['Employee_ID'];
    }
    $response['debug'][] = 'Sample IDs: ' . implode(', ', $ids);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $empId = isset($_GET['Employee_ID']) ? trim($_GET['Employee_ID']) : '';
        $response['debug'][] = "🔍 Searching for ID: '$empId' (type: " . gettype($empId) . ")";

        if (empty($empId)) {
            $response['exists'] = false;
            $response['message'] = 'ID required';
        } else {
            // 5. EXACT QUERY TEST
            $empIdInt = (int)$empId;
            $response['debug'][] = "Querying as INT: $empIdInt";
            
            $stmt = $conn->prepare("SELECT * FROM `$table_name` WHERE Employee_ID = ? LIMIT 1");
            $stmt->bind_param("i", $empIdInt);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $employee = $result->fetch_assoc();
                ob_end_clean();
                echo json_encode([
                    'exists' => true,
                    'employee' => $employee,
                    'debug' => $response['debug']
                ]);
                exit;
            } else {
                $response['exists'] = false;
                $response['message'] = "ID $empIdInt not found";
            }
            $stmt->close();
        }
    }

} catch (Exception $e) {
    $response['error'] = $e->getMessage();
} 

ob_end_clean();
echo json_encode($response);
?>
