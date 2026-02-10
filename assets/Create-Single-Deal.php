<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";
$username = "foldcorp_CRM";
$password = "8foldcorp@2025";
$dbname = "foldcorp_8Fold_Corp_CRM";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $dealName = trim($_POST['dealName']);
    $dealAmount = floatval($_POST['dealAmount'] ?? 0);
    $customer = trim($_POST['customer']);
    $contact = trim($_POST['contact'] ?? '');
    $pipeline = trim($_POST['pipeline'] ?? '');
    $stage = trim($_POST['stage']);
    $source = trim($_POST['source'] ?? '');
    $expectedClose = $_POST['expectedClose'] ?? null;
    $comments = trim($_POST['comments'] ?? '');

    if (empty($dealName) || empty($customer) || empty($stage)) {
        $error = "Please fill required fields";
        echo "<h2 style='color:red'>$error</h2>";
    } else {
        // Generate unique ID
        do {
            $dealId = 'DL-' . date('Ymd') . '-' . substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6);
            $check = $conn->prepare("SELECT id FROM `Single-Deals-Table` WHERE deal_id = ?");
            $check->bind_param("s", $dealId);
            $check->execute();
            $result = $check->get_result();
        } while ($result->num_rows > 0);
        $check->close();

        // Insert
        $stmt = $conn->prepare("INSERT INTO `Single-Deals-Table` (deal_id, deal_name, deal_amount, customer, contact, pipeline, stage, source, expected_close, comments) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdsssssss", $dealId, $dealName, $dealAmount, $customer, $contact, $pipeline, $stage, $source, $expectedClose, $comments);

        if ($stmt->execute()) {
            echo "<h2 style='color:green; text-align:center; margin: 40px 0;'>✅ Deal '$dealName' created successfully!</h2>";
            
            // Display deal ID centered with black font, 16px
            echo "<div style='text-align: center; margin: 20px 0;'>";
            echo "<div style='display: inline-block; background: #f3f4f6; padding: 15px 30px; border-radius: 8px; font-size: 16px; font-weight: bold; color: black; border: 2px solid #d1d5db;'>Deal ID: $dealId</div>";
            echo "</div>";

            echo "<div style='text-align: center; margin-top: 30px;'>";
            echo "</div>";
        } else {
            echo "<h2 style='color:red'>Error: " . $stmt->error . "</h2>";
        }
        $stmt->close();
    }
} else {
    echo "<h2>Invalid request</h2>";
}

$conn->close();
?>
