<?php
// Manager_Calendar.php - COMPLETE WITH CORRECTED TABLE COLUMNS & ALL 9 EVENT TYPES
header('Content-Type: text/html; charset=utf-8');

// Database configs - auto-detect
$configs = [
    ['host' => 'localhost', 'dbname' => 'foldcorp_8Fold_Corp_CRM', 'user' => 'foldcorp_CRM', 'pass' => '8foldcorp@2025'],
    ['host' => '8foldcorp.com', 'dbname' => 'foldcorp_8Fold_Corp_CRM', 'user' => 'foldcorp_CRM', 'pass' => '8foldcorp@2025']
];

// POST: Save meeting/event (uses calendar-meeting-table)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subject'])) {
    header('Content-Type: application/json');
    $pdo = null;
    foreach ($configs as $config) {
        try {
            $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']}", $config['user'], $config['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            break;
        } catch (PDOException $e) { continue; }
    }
    if (!$pdo) { echo json_encode(['success' => false, 'error' => 'DB unavailable']); exit; }
    
    // Create tables if missing
    $pdo->exec("CREATE TABLE IF NOT EXISTS `calendar-meeting-table` (
        id INT AUTO_INCREMENT PRIMARY KEY, subject VARCHAR(255), event_date DATE, 
        start_time TIME, end_time TIME, owner VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $stmt = $pdo->prepare("INSERT INTO `calendar-meeting-table` (subject, event_date, start_time, end_time, owner) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$_POST['subject'], $_POST['date'], $_POST['start'] ?? null, $_POST['end'] ?? null, $_POST['owner'] ?? '']);
    echo json_encode(['success' => true]); exit;
}

// GET: Load calendar - CORRECTED TABLE STRUCTURE
$pdo = null;
foreach ($configs as $config) {
    try {
        $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']}", $config['user'], $config['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        break;
    } catch (PDOException $e) { continue; }
}

if (!$pdo) {
    echo "<tr><td colspan='7' style='color:#e74c3c;padding:40px;text-align:center;'><strong>Database Error</strong></td></tr>"; exit;
}

$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('n');
$firstDay = new DateTime("$year-$month-01");
$lastDay = clone $firstDay; $lastDay->modify('last day of this month');
$eventsByDate = [];

// 1. EMPLOYEES (Green #27ae60) - Employee_Info table
try {
    $stmt = $pdo->query("SELECT Employee_ID, first_name, last_name, email, phone, position, company,
                        CASE WHEN LENGTH(CONCAT(first_name, ' ', last_name)) > 12 THEN 
                             CONCAT(first_name, ' ', SUBSTRING(last_name,1,1), '.')
                        ELSE CONCAT(first_name, ' ', last_name) END as short_title,
                        DATE(created_at) as event_date
                        FROM Employee_Info WHERE created_at BETWEEN '{$firstDay->format('Y-m-d')}' AND '{$lastDay->format('Y-m-d')}'");
    while ($row = $stmt->fetch()) {
        $tooltip = "<strong>Employee:</strong> {$row['first_name']} {$row['last_name']}<br>
                    <strong>Email:</strong> {$row['email']}<br>
                    <strong>Phone:</strong> {$row['phone']}<br>
                    <strong>Position:</strong> {$row['position']}<br>
                    <strong>Company:</strong> {$row['company']}";
        $eventsByDate[$row['event_date']][] = [
            'type' => 'employee',
            'short_title' => $row['short_title'],
            'tooltip' => $tooltip,
            'id' => $row['Employee_ID']
        ];
    }
} catch (Exception $e) {}

// 2. DEALS (Orange #f39c12) - Single-Deals-Table
try {
    $stmt = $pdo->query("SELECT id, deal_name, deal_amount, customer, expected_close,
                        CASE WHEN LENGTH(deal_name) > 12 THEN CONCAT(SUBSTRING(deal_name,1,12),'...')
                             ELSE deal_name END as short_title,
                        DATE(expected_close) as event_date
                        FROM `Single-Deals-Table` WHERE expected_close BETWEEN '{$firstDay->format('Y-m-d')}' AND '{$lastDay->format('Y-m-d')}'");
    while ($row = $stmt->fetch()) {
        $tooltip = "<strong>Deal:</strong> {$row['deal_name']}<br>
                    <strong>Amount:</strong> {$row['deal_amount']}<br>
                    <strong>Customer:</strong> {$row['customer']}";
        $eventsByDate[$row['event_date']][] = [
            'type' => 'deal',
            'short_title' => $row['short_title'],
            'tooltip' => $tooltip,
            'id' => $row['id']
        ];
    }
} catch (Exception $e) {}

// 3. TASKS (Red #e74c3c) - Task_Table
try {
    $stmt = $pdo->query("SELECT id, subject, task_owner, status,
                        CASE WHEN LENGTH(subject) > 12 THEN CONCAT(SUBSTRING(subject,1,12),'...')
                             ELSE subject END as short_title,
                        DATE(due_date) as event_date
                        FROM Task_Table WHERE due_date BETWEEN '{$firstDay->format('Y-m-d')}' AND '{$lastDay->format('Y-m-d')}'");
    while ($row = $stmt->fetch()) {
        $tooltip = "<strong>Task:</strong> {$row['subject']}<br>
                    <strong>Owner:</strong> {$row['task_owner']}<br>
                    <strong>Status:</strong> {$row['status']}";
        $eventsByDate[$row['event_date']][] = [
            'type' => 'task',
            'short_title' => $row['short_title'],
            'tooltip' => $tooltip,
            'id' => $row['id']
        ];
    }
} catch (Exception $e) {}

// 4. LEADS (Dark Blue #0353a4) - Leads table
try {
    $stmt = $pdo->query("SELECT id, lead_name, company_name, email, phone, lead_status,
                        CASE WHEN LENGTH(lead_name) > 12 THEN CONCAT(SUBSTRING(lead_name,1,12),'...')
                             ELSE lead_name END as short_title,
                        DATE(created_date) as event_date
                        FROM Leads WHERE created_date BETWEEN '{$firstDay->format('Y-m-d')}' AND '{$lastDay->format('Y-m-d')}'");
    while ($row = $stmt->fetch()) {
        $tooltip = "<strong>Lead:</strong> {$row['lead_name']}<br>
                    <strong>Company:</strong> {$row['company_name']}<br>
                    <strong>Email:</strong> {$row['email']}<br>
                    <strong>Phone:</strong> {$row['phone']}<br>
                    <strong>Status:</strong> {$row['lead_status']}";
        $eventsByDate[$row['event_date']][] = [
            'type' => 'lead',
            'short_title' => $row['short_title'],
            'tooltip' => $tooltip,
            'id' => $row['id']
        ];
    }
} catch (Exception $e) {}

// 5. CONTACTS (Gray #a5a58d) - manager_contacts
try {
    $stmt = $pdo->query("SELECT id, full_name, company_name, email, phone_number, job_title,
                        CASE WHEN LENGTH(full_name) > 12 THEN CONCAT(SUBSTRING(full_name,1,12),'...')
                             ELSE full_name END as short_title,
                        DATE(last_contacted) as event_date
                        FROM manager_contacts WHERE last_contacted BETWEEN '{$firstDay->format('Y-m-d')}' AND '{$lastDay->format('Y-m-d')}'");
    while ($row = $stmt->fetch()) {
        $tooltip = "<strong>Contact:</strong> {$row['full_name']}<br>
                    <strong>Company:</strong> {$row['company_name']}<br>
                    <strong>Email:</strong> {$row['email']}<br>
                    <strong>Phone:</strong> {$row['phone_number']}<br>
                    <strong>Title:</strong> {$row['job_title']}";
        $eventsByDate[$row['event_date']][] = [
            'type' => 'contact',
            'short_title' => $row['short_title'],
            'tooltip' => $tooltip,
            'id' => $row['id']
        ];
    }
} catch (Exception $e) {}

// 6. SALES (Purple #6a4c93) - manager_sales
try {
    $stmt = $pdo->query("SELECT id, client_name, product_name, amount, status,
                        CASE WHEN LENGTH(client_name) > 12 THEN CONCAT(SUBSTRING(client_name,1,12),'...')
                             ELSE client_name END as short_title,
                        DATE(sale_date) as event_date
                        FROM manager_sales WHERE sale_date BETWEEN '{$firstDay->format('Y-m-d')}' AND '{$lastDay->format('Y-m-d')}'");
    while ($row = $stmt->fetch()) {
        $tooltip = "<strong>Sale:</strong> {$row['client_name']}<br>
                    <strong>Product:</strong> {$row['product_name']}<br>
                    <strong>Amount:</strong> {$row['amount']}<br>
                    <strong>Status:</strong> {$row['status']}";
        $eventsByDate[$row['event_date']][] = [
            'type' => 'sales',
            'short_title' => $row['short_title'],
            'tooltip' => $tooltip,
            'id' => $row['id']
        ];
    }
} catch (Exception $e) {}

// 7. REPORTS (Light Blue #778da9) - manager_reports
try {
    $stmt = $pdo->query("SELECT id, report_title, report_type, report_period, generated_for,
                        CASE WHEN LENGTH(report_title) > 12 THEN CONCAT(SUBSTRING(report_title,1,12),'...')
                             ELSE report_title END as short_title,
                        DATE(report_date) as event_date
                        FROM manager_reports WHERE report_date BETWEEN '{$firstDay->format('Y-m-d')}' AND '{$lastDay->format('Y-m-d')}'");
    while ($row = $stmt->fetch()) {
        $tooltip = "<strong>Report:</strong> {$row['report_title']}<br>
                    <strong>Type:</strong> {$row['report_type']}<br>
                    <strong>Period:</strong> {$row['report_period']}<br>
                    <strong>For:</strong> {$row['generated_for']}";
        $eventsByDate[$row['event_date']][] = [
            'type' => 'report',
            'short_title' => $row['short_title'],
            'tooltip' => $tooltip,
            'id' => $row['id']
        ];
    }
} catch (Exception $e) {}

// 8. MEETINGS (Green #27ae60) - calendar-meeting-table
try {
    $stmt = $pdo->query("SELECT id, subject, owner,
                        CASE WHEN LENGTH(subject) > 12 THEN CONCAT(SUBSTRING(subject,1,12),'...')
                             ELSE subject END as short_title,
                        DATE(event_date) as event_date
                        FROM `calendar-meeting-table` WHERE event_date BETWEEN '{$firstDay->format('Y-m-d')}' AND '{$lastDay->format('Y-m-d')}'");
    while ($row = $stmt->fetch()) {
        $tooltip = "<strong>Meeting:</strong> {$row['subject']}<br><strong>Owner:</strong> {$row['owner']}";
        $eventsByDate[$row['event_date']][] = [
            'type' => 'meeting',
            'short_title' => $row['short_title'],
            'tooltip' => $tooltip,
            'id' => $row['id']
        ];
    }
} catch (Exception $e) {}

// 9. EVENTS (Light Blue #5dade2) - calendar-event-table
try {
    $stmt = $pdo->query("SELECT id, subject, owner,
                        CASE WHEN LENGTH(subject) > 12 THEN CONCAT(SUBSTRING(subject,1,12),'...')
                             ELSE subject END as short_title,
                        DATE(event_date) as event_date
                        FROM `calendar-event-table` WHERE event_date BETWEEN '{$firstDay->format('Y-m-d')}' AND '{$lastDay->format('Y-m-d')}'");
    while ($row = $stmt->fetch()) {
        $tooltip = "<strong>Event:</strong> {$row['subject']}<br><strong>Owner:</strong> {$row['owner']}";
        $eventsByDate[$row['event_date']][] = [
            'type' => 'custom',
            'short_title' => $row['short_title'],
            'tooltip' => $tooltip,
            'id' => $row['id']
        ];
    }
} catch (Exception $e) {}

// GENERATE CALENDAR HTML
$calendarStart = clone $firstDay; $calendarStart->modify('first day of this month')->modify('previous sunday');
$calendarEnd = clone $lastDay; $calendarEnd->modify('next saturday');
$current = clone $calendarStart;

while ($current <= $calendarEnd) {
    echo "<tr>";
    for ($i = 0; $i < 7; $i++) {
        $dateStr = $current->format('Y-m-d');
        $dayNum = $current->format('j');
        $isCurrentMonth = $current->format('n') == $month;
        
        echo '<td class="' . ($isCurrentMonth ? '' : 'other-month') . '">';
        echo '<div class="day-number">' . $dayNum . '</div>';
        
        if (isset($eventsByDate[$dateStr])) {
            $dailyEvents = array_slice($eventsByDate[$dateStr], 0, 5);
            foreach ($dailyEvents as $event) {
                echo '<div class="event-label ' . htmlspecialchars($event['type']) . '" 
                          data-meta="' . htmlspecialchars($event['tooltip'], ENT_QUOTES, 'UTF-8') . '">';
                echo '<span>' . htmlspecialchars($event['short_title']) . '</span>';
                echo '<div class="event-tooltip">' . $event['tooltip'] . '</div>';
                echo '</div>';
            }
            if (count($eventsByDate[$dateStr]) > 5) {
                echo '<div style="font-size:10px;color:#888;">+' . (count($eventsByDate[$dateStr]) - 5) . ' more</div>';
            }
        }
        echo '</td>';
        $current->modify('+1 day');
    }
    echo "</tr>";
}
?>
