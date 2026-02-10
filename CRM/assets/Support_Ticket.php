<?php
$host = 'localhost';
$dbname = 'foldcorp_8Fold_Corp_CRM';
$username = 'foldcorp_CRM';
$password = '8foldcorp@2025';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $ticket_subject    = $_POST['ticket_subject'];
        $issue_description = $_POST['issue_description'];
        $category          = $_POST['category'];
        $priority          = $_POST['priority'];
        $raised_by_name    = $_POST['raised_by_name'];
        $email             = $_POST['email'];
        $assign_to         = $_POST['assign_to'];

        $attachment = "";
        if (!empty($_FILES['attachment']['name'])) {
            $attachment = time() . "_" . $_FILES['attachment']['name'];
            move_uploaded_file(
                $_FILES['attachment']['tmp_name'],
                "uploads/" . $attachment
            );
        }

        $sql = "INSERT INTO support_tickets
        (ticket_subject, issue_description, category, priority,
         raised_by_name, email, assign_to, attachment)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $ticket_subject,
            $issue_description,
            $category,
            $priority,
            $raised_by_name,
            $email,
            $assign_to,
            $attachment
        ]);

        echo "✅ Ticket Created Successfully";
    }

} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage();
}
?>
