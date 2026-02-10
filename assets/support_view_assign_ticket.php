<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

$host = 'localhost';
$dbname = 'foldcorp_8Fold_Corp_CRM';
$username = 'foldcorp_CRM';
$password = '8foldcorp@2025';

// Test database connection first
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    // Get POST data safely
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';
    $team = isset($_POST['team']) ? trim($_POST['team']) : '';

    // Simple query - YOUR exact table columns
    $sql = "SELECT ticket_subject, issue_description, category, priority, raised_by_name, email, assign_to, attachment, NOW() as created_at FROM support_tickets WHERE 1=1";
    $params = [];

    if (!empty($team)) {
        $sql .= " AND assign_to LIKE ?";
        $params[] = "%$team%";
    }

    if (!empty($search)) {
        $sql .= " AND (ticket_subject LIKE ? OR raised_by_name LIKE ? OR email LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    $sql .= " ORDER BY ticket_subject ASC LIMIT 50";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();

    echo json_encode($tickets);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DB Error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>
