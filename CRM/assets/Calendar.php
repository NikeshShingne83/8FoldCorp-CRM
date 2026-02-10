<?php
header('Content-Type: text/html; charset=utf-8');

// Handle AJAX delete (events & meetings)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['event_id'])) {
    $servername = "localhost";
    $username   = "foldcorp_CRM";
    $password   = "8foldcorp@2025";
    $dbname     = "foldcorp_8Fold_Corp_CRM";

    try {
        $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $event_id = (int)$_POST['event_id'];
        $table_name = $_POST['table'] ?? 'calendar-event-table';
        
        $sql = "DELETE FROM `$table_name` WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $event_id]);
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'deleted_rows' => $stmt->rowCount()]);
        exit;
    } catch (Exception $e) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Handle AJAX save (events & meetings)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subject'])) {
    $servername = "localhost";
    $username   = "foldcorp_CRM";
    $password   = "8foldcorp@2025";
    $dbname     = "foldcorp_8Fold_Corp_CRM";

    try {
        $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        
        $subject = trim($_POST['subject'] ?? '');
        $date = $_POST['date'] ?? '';
        $start = $_POST['start'] ?? null;
        $end = $_POST['end'] ?? null;
        $owner = trim($_POST['owner'] ?? '');
        $type = $_POST['type'] ?? 'event';
        
        if (empty($subject) || empty($date)) {
            throw new Exception('Subject and date are required');
        }
        
        $table_name = ($type === 'meeting') ? 'calander-meeting-table' : 'calendar-event-table';
        $sql = "INSERT INTO `$table_name` (subject, event_date, start_time, end_time, owner) VALUES (:subject, :date, :start, :end, :owner)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([ ':subject' => $subject, ':date' => $date, ':start' => $start, ':end' => $end, ':owner' => $owner ]);
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'table' => $table_name]);
        exit;
    } catch (Exception $e) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Main calendar display
$servername = "localhost";
$username   = "foldcorp_CRM";
$password   = "8foldcorp@2025";
$dbname     = "foldcorp_8Fold_Corp_CRM";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    echo "<tr><td colspan='7' style='color:red;padding:40px;text-align:center;font-family:monospace;'><strong>DB Error:</strong> " . htmlspecialchars($e->getMessage()) . "</td></tr>";
    exit;
}

$year  = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');

$firstDay = new DateTime("$year-$month-01");
$lastDay  = (clone $firstDay)->modify('last day of this month');

$sql = "
SELECT * FROM (
    SELECT 'employee' AS event_type, Employee_ID AS ref_id, 'Employee_Info' AS source_table, DATE(created_at) AS event_date,
           CONCAT(first_name, ' ', last_name) AS title, CONCAT(first_name, ' ', SUBSTRING(last_name,1,1), '.') AS short_title,
           CONCAT('<strong>Type:</strong> Employee<br><strong>Name:</strong> ', first_name, ' ', last_name, '<br><strong>Email:</strong> ', COALESCE(email,'N/A'), '<br><strong>Position:</strong> ', COALESCE(Position,'N/A')) AS tooltip_content
    FROM Employee_Info
    UNION ALL
    SELECT 'deal' AS event_type, id AS ref_id, 'Single-Deals-Table' AS source_table, DATE(expected_close) AS event_date,
           deal_name AS title, CASE WHEN LENGTH(deal_name) > 15 THEN CONCAT(SUBSTRING(deal_name,1,15),'...') ELSE deal_name END AS short_title,
           CONCAT('<strong>Type:</strong> Deal<br><strong>Deal:</strong> ', COALESCE(deal_name,''), '<br><strong>Customer:</strong> ', COALESCE(customer,'N/A'), '<br><strong>Amount:</strong> ', COALESCE(deal_amount,'N/A')) AS tooltip_content
    FROM `Single-Deals-Table`
    UNION ALL
    SELECT 'task' AS event_type, id AS ref_id, 'Task_Table' AS source_table, DATE(due_date) AS event_date,
           subject AS title, CASE WHEN LENGTH(subject) > 15 THEN CONCAT(SUBSTRING(subject,1,15),'...') ELSE subject END AS short_title,
           CONCAT('<strong>Type:</strong> Task<br><strong>Subject:</strong> ', COALESCE(subject,''), '<br><strong>Owner:</strong> ', COALESCE(task_owner,'N/A'), '<br><strong>Due:</strong> ', COALESCE(due_date,'N/A')) AS tooltip_content
    FROM Task_Table
    UNION ALL
    SELECT 'custom' AS event_type, id AS ref_id, 'calendar-event-table' AS source_table, DATE(event_date) AS event_date,
           subject AS title, CASE WHEN LENGTH(subject) > 15 THEN CONCAT(SUBSTRING(subject,1,15),'...') ELSE subject END AS short_title,
           CONCAT('<strong>Type:</strong> Event<br><strong>Subject:</strong> ', COALESCE(subject,''), '<br><strong>Owner:</strong> ', COALESCE(owner,'N/A'), '<br><strong>Start:</strong> ', COALESCE(start_time,'N/A')) AS tooltip_content
    FROM `calendar-event-table`
    UNION ALL
    SELECT 'meeting' AS event_type, id AS ref_id, 'calander-meeting-table' AS source_table, DATE(event_date) AS event_date,
           subject AS title, CASE WHEN LENGTH(subject) > 15 THEN CONCAT(SUBSTRING(subject,1,15),'...') ELSE subject END AS short_title,
           CONCAT('<strong>Type:</strong> Meeting<br><strong>Subject:</strong> ', COALESCE(subject,''), '<br><strong>Owner:</strong> ', COALESCE(owner,'N/A'), '<br><strong>Start:</strong> ', COALESCE(start_time,'N/A')) AS tooltip_content
    FROM `calander-meeting-table`
) AS ev WHERE event_date BETWEEN :start AND :end ORDER BY event_date, event_type";

$stmt = $pdo->prepare($sql);
$stmt->execute([ ':start' => $firstDay->format('Y-m-d'), ':end' => $lastDay->format('Y-m-d') ]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$eventsByDate = [];
foreach ($events as $e) $eventsByDate[$e['event_date']][] = $e;

$start = (clone $firstDay)->modify('first day of this month')->modify('previous sunday');
$end = (clone $lastDay)->modify('next saturday');
$current = clone $start;

while ($current <= $end) {
    echo "<tr>";
    for ($i = 0; $i < 7; $i++) {
        $dateStr = $current->format('Y-m-d');
        $dayNum = $current->format('j');
        $isCurrentMonth = ($current->format('n') == $month);

        echo '<td class="' . ($isCurrentMonth ? '' : 'other-month') . '">';
        echo '<div class="day-number">' . $dayNum . '</div>';

        if (isset($eventsByDate[$dateStr])) {
            foreach ($eventsByDate[$dateStr] as $ev) {
                echo '<div class="event-label ' . htmlspecialchars($ev['event_type']) . '" data-id="' . htmlspecialchars($ev['ref_id']) . '" data-table="' . htmlspecialchars($ev['source_table']) . '" data-meta="' . htmlspecialchars($ev['tooltip_content'], ENT_QUOTES, 'UTF-8') . '"><span>' . htmlspecialchars($ev['short_title']) . '</span><div class="event-tooltip">' . $ev['tooltip_content'] . '</div></div>';
            }
        }
        echo '</td>';
        $current->modify('+1 day');
    }
    echo "</tr>\n";
}
?>
