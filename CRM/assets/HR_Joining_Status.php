<?php
// HR_Joining_Status.php - Updated Database handler
if ($_POST) {
    $host = 'localhost';
    $dbname = 'foldcorp_8Fold_Corp_CRM';
    $username = 'foldcorp_CRM';
    $password = '8foldcorp@2025';
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $pdo->prepare("
            INSERT INTO HR_joining_status (
                full_name, email, phone, address, job_position, 
                department, hiring_manager, start_date, employment_type, 
                base_salary, benefits, time_bond, documents_verified,
                joining_status, offer_status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([
            trim($_POST['full_name']),
            trim($_POST['email']),
            trim($_POST['phone']),
            trim($_POST['address']),
            trim($_POST['job_position']),
            trim($_POST['department']),
            trim($_POST['hiring_manager']),
            $_POST['start_date'],
            $_POST['employment_type'],
            !empty($_POST['base_salary']) ? (float)$_POST['base_salary'] : null,
            trim($_POST['benefits']),
            $_POST['time_bond'],
            $_POST['documents_verified'],
            $_POST['joining_status'],
            $_POST['offer_status']
        ]);
        
        if ($result) {
            header('Location: HR_Joining_Status.html?success=1');
            exit;
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Success - HR Joining Status</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif; 
            background: white;
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            margin: 0; padding: 20px;
        }
        .success-container {
            background: white; border-radius: 15px; padding: 60px 40px; 
            text-align: center; box-shadow: 0 20px 40px rgba(0,0,0,0.1); max-width: 500px; width: 100%;
        }
        h1 { color: #27ae60; margin-bottom: 15px; font-size: 2em; }
        p { color: #2c3e50; font-size: 1.1em; margin-bottom: 30px; }
        .btn { 
            background: #27ae60; 
            color: white; border: none; padding: 15px 40px; 
            border-radius: 10px; font-size: 1.1em; font-weight: 600; 
            cursor: pointer; text-decoration: none; display: inline-block;
            text-transform: uppercase; letter-spacing: 1px;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <h1>Success!</h1>
        <p>New employee joining status has been recorded successfully.</p>
        <a href="HR_Joining_Status.html" class="btn">Add Another Record</a>
    </div>
</body>
</html>
