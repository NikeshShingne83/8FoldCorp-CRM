<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $servername = "8foldcorp.com";
    $username = "foldcorp_CRM";
    $password = "8foldcorp@2025";
    $dbname = "foldcorp_8Fold_Corp_CRM";
    
    try {
        $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $taskOwner = trim($_POST['taskOwner'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $dueDate = $_POST['dueDate'] ?? '';
        $status = $_POST['status'] ?? '';
        $priority = $_POST['priority'] ?? '';
        
        if (empty($taskOwner) || empty($subject) || empty($dueDate)) {
            header('Location: Create_Task.html?error=Required+fields+missing');
            exit;
        }
        
        $reminderJson = null;
        if (!empty($_POST['reminder_date'])) {
            $reminderData = [
                'date' => $_POST['reminder_date'],
                'time' => $_POST['reminder_time'] ?? '',
                'method' => $_POST['reminder_method'] ?? 'popup'
            ];
            $reminderJson = json_encode($reminderData);
        }
        
        $sql = "INSERT INTO Task_Table (task_owner, subject, due_date, contact, account, status, priority, description, reminder_data, created_at) 
                VALUES (:task_owner, :subject, :due_date, :contact, :account, :status, :priority, :description, :reminder_data, NOW())";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':task_owner' => $taskOwner,
            ':subject' => $subject,
            ':due_date' => $dueDate,
            ':contact' => trim($_POST['contact'] ?? ''),
            ':account' => trim($_POST['account'] ?? ''),
            ':status' => $status,
            ':priority' => $priority,
            ':description' => trim($_POST['description'] ?? ''),
            ':reminder_data' => $reminderJson
        ]);
        
        // UPDATED: Redirect to renamed HTML file
        header('Location: Create_Task.html?success=1');
        exit;
        
    } catch (Exception $e) {
        // UPDATED: Redirect to renamed HTML file
        header('Location: Create_Task.html?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    echo "POST method required. File found at: " . __FILE__;
}
?>
