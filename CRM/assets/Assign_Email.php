<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration
$servername = "localhost";   // previously it was 8foldcorp.com 
$username   = "foldcorp_CRM";
$password   = "8foldcorp@2025";
$dbname     = "foldcorp_8Fold_Corp_CRM";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Handle GET request - SHOW Assigned_Email table + check Employee_Info existence
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get all assigned emails
        $stmt = $pdo->prepare("SELECT first_name, last_name, email, assigned_at FROM Assigned_Email ORDER BY assigned_at DESC");
        $stmt->execute();
        $assignedEmails = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Check which employees exist in Employee_Info
        $assignedWithStatus = [];
        foreach ($assignedEmails as $emp) {
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM Employee_Info WHERE LOWER(first_name) = LOWER(?) AND LOWER(last_name) = LOWER(?)");
            $checkStmt->execute([$emp['first_name'], $emp['last_name']]);
            $existsInEmployeeInfo = $checkStmt->fetchColumn() > 0;
            
            $status = $existsInEmployeeInfo ? 'Existing Employee' : 'New Employee';
            $assignedWithStatus[] = [
                'first_name' => $emp['first_name'],
                'last_name' => $emp['last_name'],
                'email' => $emp['email'],
                'assigned_at' => date('Y-m-d H:i', strtotime($emp['assigned_at'])),
                'status' => $status
            ];
        }
        
        echo json_encode(['assigned' => $assignedWithStatus]);
        exit;
    }
    
    // Handle POST request - SAVE to Assigned_Email + CHECK Employee_Info
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['first_name']) || !isset($input['last_name']) || !isset($input['email'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required fields']);
            exit;
        }
        
        $firstName = trim($input['first_name']);
        $lastName = trim($input['last_name']);
        $email = trim($input['email']);
        
        if (empty($firstName) || empty($lastName) || empty($email)) {
            http_response_code(400);
            echo json_encode(['error' => 'Fields cannot be empty']);
            exit;
        }
        
        // 1. Check if email already assigned in Assigned_Email
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM Assigned_Email WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetchColumn() > 0) {
            http_response_code(409);
            echo json_encode(['error' => 'This email is already assigned']);
            exit;
        }
        
        // 2. Employee_Info is READ ONLY - just check existence (no insert/update)
        $empCheckStmt = $pdo->prepare("SELECT COUNT(*) FROM Employee_Info WHERE LOWER(first_name) = LOWER(?) AND LOWER(last_name) = LOWER(?)");
        $empCheckStmt->execute([$firstName, $lastName]);
        $existsInEmployeeInfo = $empCheckStmt->fetchColumn() > 0;
        
        // 3. Insert into Assigned_Email regardless of Employee_Info status
        $stmt = $pdo->prepare("INSERT INTO Assigned_Email (first_name, last_name, email, assigned_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$firstName, $lastName, $email]);
        
        $status = $existsInEmployeeInfo ? 'Existing Employee' : 'New Employee';
        echo json_encode([
            'success' => true, 
            'id' => $pdo->lastInsertId(), 
            'email' => $email,
            'status' => $status
        ]);
        exit;
    }
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
