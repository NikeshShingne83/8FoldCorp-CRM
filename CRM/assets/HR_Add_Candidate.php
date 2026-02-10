<?php
// Database configuration - cPanel credentials
$host = 'localhost';
$dbname = 'foldcorp_8Fold_Corp_CRM';
$username = 'foldcorp_CRM';
$password = '8foldcorp@2025';

// Success/Error messages
$success_message = '';
$error_message = '';

// Handle form submission
if ($_POST) {
    try {
        // Database connection using PDO
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Sanitize and validate data
        $candidate_type = trim($_POST['candidate_type']);
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $mobile = trim($_POST['mobile']);
        $applied_position = trim($_POST['applied_position']);
        $department = trim($_POST['department'] ?? '');
        $work_mode = trim($_POST['work_mode'] ?? '');
        $experience = !empty($_POST['experience']) ? (float)$_POST['experience'] : null;
        $current_ctc = trim($_POST['current_ctc'] ?? '');
        $expected_ctc = trim($_POST['expected_ctc']);
        $notice_period = !empty($_POST['notice_period']) ? (int)$_POST['notice_period'] : null;
        $source = trim($_POST['source'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');

        // Validation
        $errors = [];
        if (empty($candidate_type) || empty($full_name) || empty($email) || 
            empty($mobile) || empty($applied_position) || empty($expected_ctc)) {
            $errors[] = "Please fill all required fields (*)";
        }
        
        if (!preg_match('/^\d{10}$/', $mobile)) {
            $errors[] = "Mobile number must be 10 digits";
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }

        if (empty($errors)) {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM HR_added_candidates_table WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $error_message = "Email already exists in database!";
            } else {
                // Insert data using prepared statement
                $sql = "INSERT INTO HR_added_candidates_table (
                    candidate_type, full_name, email, mobile, applied_position, 
                    department, work_mode, experience, current_ctc, expected_ctc, 
                    notice_period, source, remarks
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $candidate_type, $full_name, $email, $mobile, $applied_position,
                    $department, $work_mode, $experience, $current_ctc, $expected_ctc,
                    $notice_period, $source, $remarks
                ]);
                
                $success_message = "✅ Candidate added successfully! Record ID: " . $pdo->lastInsertId();
            }
        } else {
            $error_message = implode('<br>', $errors);
        }

    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Add Candidate</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial; background: #f2f2f2; }
        .form-box { width: 750px; margin: 30px auto; background: #ffffff; padding: 25px; border-radius: 6px; }
        h2 { text-align: center; }
        label { font-weight: bold; display: block; margin-top: 12px; }
        .star { color: red; }
        input, select, textarea { width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ccc; border-radius: 4px; }
        button { margin-top: 20px; width: 100%; padding: 10px; background: #0d6efd; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #084298; }
        .success { color: green; text-align: center; margin-top: 15px; font-weight: bold; }
        .error { color: #dc3545; text-align: center; margin-top: 15px; font-weight: bold; background: #f8d7da; padding: 10px; border-radius: 4px; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <div class="form-box">
        <h2>Add Candidate</h2>

        <!-- Display Messages -->
        <?php if ($success_message): ?>
            <div class="success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form id="candidateForm" method="POST" action="">
            <label>Candidate Type <span class="star">*</span></label>
            <select id="candidate_type" name="candidate_type" required>
                <option value="">Select</option>
                <option value="Fresher" <?php echo isset($_POST['candidate_type']) && $_POST['candidate_type']=='Fresher' ? 'selected' : ''; ?>>Fresher</option>
                <option value="Experienced" <?php echo isset($_POST['candidate_type']) && $_POST['candidate_type']=='Experienced' ? 'selected' : ''; ?>>Experienced</option>
            </select>

            <label>Full Name <span class="star">*</span></label>
            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>

            <label>Email <span class="star">*</span></label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>

            <label>Mobile Number <span class="star">*</span></label>
            <input type="text" id="mobile" name="mobile" value="<?php echo htmlspecialchars($_POST['mobile'] ?? ''); ?>" required>

            <label>Applied Position <span class="star">*</span></label>
            <input type="text" id="applied_position" name="applied_position" value="<?php echo htmlspecialchars($_POST['applied_position'] ?? ''); ?>" required>

            <label>Department</label>
            <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($_POST['department'] ?? ''); ?>">

            <label>Work Mode</label>
            <select id="work_mode" name="work_mode">
                <option value="">Select</option>
                <option value="Onsite" <?php echo ($_POST['work_mode'] ?? '') == 'Onsite' ? 'selected' : ''; ?>>Onsite</option>
                <option value="Hybrid" <?php echo ($_POST['work_mode'] ?? '') == 'Hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                <option value="Remote" <?php echo ($_POST['work_mode'] ?? '') == 'Remote' ? 'selected' : ''; ?>>Remote</option>
            </select>

            <label>Total Experience (Years)</label>
            <input type="number" id="experience" name="experience" step="0.01" value="<?php echo htmlspecialchars($_POST['experience'] ?? ''); ?>">

            <label>Current CTC</label>
            <input type="text" id="current_ctc" name="current_ctc" value="<?php echo htmlspecialchars($_POST['current_ctc'] ?? ''); ?>">

            <label>Expected CTC <span class="star">*</span></label>
            <input type="text" id="expected_ctc" name="expected_ctc" value="<?php echo htmlspecialchars($_POST['expected_ctc'] ?? ''); ?>" required>

            <label>Notice Period (Days)</label>
            <input type="number" id="notice_period" name="notice_period" value="<?php echo htmlspecialchars($_POST['notice_period'] ?? ''); ?>">

            <label>Source</label>
            <select id="source" name="source">
                <option value="">Select</option>
                <option value="LinkedIn" <?php echo ($_POST['source'] ?? '') == 'LinkedIn' ? 'selected' : ''; ?>>LinkedIn</option>
                <option value="Naukri" <?php echo ($_POST['source'] ?? '') == 'Naukri' ? 'selected' : ''; ?>>Naukri</option>
                <option value="Referral" <?php echo ($_POST['source'] ?? '') == 'Referral' ? 'selected' : ''; ?>>Referral</option>
                <option value="Walk-in" <?php echo ($_POST['source'] ?? '') == 'Walk-in' ? 'selected' : ''; ?>>Walk-in</option>
                <option value="Campus" <?php echo ($_POST['source'] ?? '') == 'Campus' ? 'selected' : ''; ?>>Campus</option>
                <option value="Other" <?php echo ($_POST['source'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
            </select>

            <label>Remarks</label>
            <textarea id="remarks" name="remarks" rows="3"><?php echo htmlspecialchars($_POST['remarks'] ?? ''); ?></textarea>

            <button type="submit">Save Candidate</button>
        </form>
    </div>
</body>
</html>
