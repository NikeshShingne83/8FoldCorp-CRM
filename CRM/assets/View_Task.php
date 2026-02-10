<?php
// Prevent ANY output before JSON
ob_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

try {
    // ✅ FIXED: cPanel uses localhost [web:27]
    $servername = "localhost";  
    $username = "foldcorp_CRM";
    $password = "8foldcorp@2025";
    $dbname = "foldcorp_8Fold_Corp_CRM";

    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception('DB connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");

    function cleanupCompletedTasks($conn) {
        // ✅ Check if completed_at column exists first
        $check_col = $conn->query("SHOW COLUMNS FROM Task_Table LIKE 'completed_at'");
        if ($check_col->num_rows === 0) {
            return; // Skip cleanup if column missing
        }
        
        $sql = "SELECT id FROM Task_Table WHERE status = 'Completed' AND completed_at IS NOT NULL AND completed_at <= DATE_SUB(NOW(), INTERVAL 10 DAY)";
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // Skip history table creation for now
                $del_stmt = $conn->prepare("DELETE FROM Task_Table WHERE id = ?");
                $del_stmt->bind_param('i', $row['id']);
                $del_stmt->execute();
                $del_stmt->close();
            }
        }
    }

    cleanupCompletedTasks($conn);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];

        if (isset($_POST['status']) && !isset($_POST['subject'])) {
            // Drag & drop status update ONLY (2 params)
            $status = trim($_POST['status']);
            $allowed = ['Not Started', 'Deferred', 'In Progress', 'Completed', 'Wait for Input'];
            
            if (!in_array($status, $allowed, true)) {
                throw new Exception('Invalid status: ' . $status);
            }

            // ✅ Check if completed_at column exists
            $check_col = $conn->query("SHOW COLUMNS FROM Task_Table LIKE 'completed_at'");
            if ($status === 'Completed' && $check_col->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE Task_Table SET status = ?, completed_at = NOW() WHERE id = ?");
                $stmt->bind_param('si', $status, $id);
            } else {
                $stmt = $conn->prepare("UPDATE Task_Table SET status = ?, completed_at = NULL WHERE id = ?");
                $stmt->bind_param('si', $status, $id);
            }
        } else {
            // Full edit update (8 params)
            $subject = trim($_POST['subject'] ?? '');
            $due_date = trim($_POST['due_date'] ?? '');
            $task_owner = trim($_POST['task_owner'] ?? '');
            $contact = trim($_POST['contact'] ?? '');
            $account = trim($_POST['account'] ?? '');
            $status = trim($_POST['status'] ?? '');
            $priority = trim($_POST['priority'] ?? '');

            $allowed_statuses = ['Not Started', 'Deferred', 'In Progress', 'Completed', 'Wait for Input'];
            $allowed_priorities = ['High', 'Medium', 'Low'];

            if (empty($subject) || empty($due_date) || empty($task_owner)) {
                throw new Exception('Missing required fields');
            }
            if (!in_array($status, $allowed_statuses, true)) {
                throw new Exception('Invalid status: ' . $status);
            }
            if (!in_array($priority, $allowed_priorities, true)) {
                throw new Exception('Invalid priority: ' . $priority);
            }

            // ✅ Check completed_at column before update
            $check_col = $conn->query("SHOW COLUMNS FROM Task_Table LIKE 'completed_at'");
            if ($status === 'Completed' && $check_col->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE Task_Table SET subject=?,due_date=?,task_owner=?,contact=?,account=?,status=?,priority=?,completed_at=NOW() WHERE id=?");
                $stmt->bind_param('sssssssi', $subject, $due_date, $task_owner, $contact, $account, $status, $priority, $id);
            } else {
                $stmt = $conn->prepare("UPDATE Task_Table SET subject=?,due_date=?,task_owner=?,contact=?,account=?,status=?,priority=?,completed_at=NULL WHERE id=?");
                $stmt->bind_param('sssssssi', $subject, $due_date, $task_owner, $contact, $account, $status, $priority, $id);
            }
        }

        if (!$stmt->execute()) {
            throw new Exception('Update failed: ' . $stmt->error);
        }
        $stmt->close();
        
        ob_clean();
        echo json_encode(['success' => true]);
        exit;
    } else {
        // ✅ FIXED: Safe GET query (works even without completed_at)
        $check_col = $conn->query("SHOW COLUMNS FROM Task_Table LIKE 'completed_at'");
        if ($check_col->num_rows > 0) {
            $sql = "SELECT id,task_owner,subject,due_date,contact,account,status,priority 
                    FROM Task_Table 
                    WHERE status != 'Completed' OR (status = 'Completed' AND (completed_at IS NULL OR completed_at > DATE_SUB(NOW(), INTERVAL 10 DAY)))
                    ORDER BY due_date ASC";
        } else {
            $sql = "SELECT id,task_owner,subject,due_date,contact,account,status,priority 
                    FROM Task_Table ORDER BY due_date ASC";
        }
        
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception('Query failed: ' . $conn->error);
        }

        $tasks = [];
        while ($row = $result->fetch_assoc()) {
            $tasks[] = $row;
        }
        
        ob_clean();
        echo json_encode($tasks);
    }

} catch (Exception $e) {
    ob_clean();
    echo json_encode(['error' => $e->getMessage()]);
} catch (Error $e) {
    ob_clean();
    echo json_encode(['error' => 'PHP Error: ' . $e->getMessage()]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

ob_end_flush();
?>
