<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
$offset = ($page - 1) * $limit;

$servername = "localhost";   // previously it was 8foldcorp.com 
$username = "foldcorp_CRM";
$password = "8foldcorp@2025";
$dbname = "foldcorp_8Fold_Corp_CRM";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Get total count
    $count_sql = "SELECT COUNT(*) as total FROM `Single-Deals-Table`";
    $count_result = $conn->query($count_sql);
    $total_deals = $count_result->fetch_assoc()['total'];

    // Get total amount
    $total_sql = "SELECT SUM(deal_amount) as total_amount FROM `Single-Deals-Table`";
    $total_result = $conn->query($total_sql);
    $total_amount = floatval($total_result->fetch_assoc()['total_amount'] ?? 0);

    // Fetch paginated deals
    $sql = "SELECT deal_id, deal_name, deal_amount, customer, contact, pipeline, stage, source, expected_close, comments 
            FROM `Single-Deals-Table` 
            ORDER BY expected_close DESC, deal_name ASC 
            LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $deals = [];
    while ($row = $result->fetch_assoc()) {
        $deals[] = [
            'deal_id' => $row['deal_id'],
            'deal_name' => htmlspecialchars($row['deal_name']),
            'deal_amount' => floatval($row['deal_amount']),
            'customer' => htmlspecialchars($row['customer']),
            'contact' => htmlspecialchars($row['contact']),
            'pipeline' => $row['pipeline'],
            'stage' => $row['stage'],
            'source' => $row['source'],
            'expected_close' => $row['expected_close'],
            'comments' => htmlspecialchars($row['comments'])
        ];
    }

    echo json_encode([
        'success' => true,
        'total_deals' => $total_deals,
        'total_amount' => $total_amount,
        'deals' => $deals,
        'current_page' => $page
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) $conn->close();
    if (isset($stmt)) $stmt->close();
}
?>
