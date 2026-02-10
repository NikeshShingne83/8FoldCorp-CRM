<?php
session_start();

// Handle DELETE first
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];
    
    $servername = "localhost";
    $username = "foldcorp_CRM";
    $password = "8foldcorp@2025";
    $dbname = "foldcorp_8Fold_Corp_CRM";

    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if (!$conn->connect_error) {
        $stmt = $conn->prepare("DELETE FROM HR_Schedule_Interview_table WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $_SESSION['success'] = "Interview deleted successfully.";
        $stmt->close();
    }
    $conn->close();
    
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Fetch interviews
$servername = "localhost";
$username = "foldcorp_CRM";
$password = "8foldcorp@2025";
$dbname = "foldcorp_8Fold_Corp_CRM";

$conn = new mysqli($servername, $username, $password, $dbname);
$interviews = [];

if (!$conn->connect_error) {
    $stmt = $conn->prepare("
        SELECT id, candidate_name, contact_info, email, phone, location, zipcode, 
               role_applied, medium, interviewer_name, date_time, agenda, status, created_at 
        FROM HR_Schedule_Interview_table 
        ORDER BY date_time DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    $interviews = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Scheduled Interviews - CRM</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8f9fa; padding: 20px; line-height: 1.6; }
        .container { max-width: 1400px; margin: 0 auto; background: white; box-shadow: 0 0 20px rgba(0,0,0,0.1); border-radius: 10px; overflow: hidden; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
        .header h1 { font-size: 2.2em; margin-bottom: 10px; }
        .header p { font-size: 1.1em; opacity: 0.9; }
        .alert { padding: 15px 20px; margin: 20px; border-radius: 8px; font-weight: 500; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .interviews-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 25px; padding: 40px; }
        .interview-card { background: white; border: 2px solid #e9ecef; border-radius: 12px; padding: 25px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .candidate-name { font-size: 1.4em; font-weight: 700; color: #333; margin-bottom: 10px; }
        .delete-section { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; margin-bottom: 20px; }
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85em; font-weight: 600; text-transform: uppercase; }
        .status-scheduled { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; }
        .status-rescheduled, .status-canceled { background: #f8d7da; color: #721c24; }
        .delete-btn { background: #dc3545; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 0.9em; font-weight: 600; }
        .delete-btn:hover { background: #c82333; }
        .date-time { font-size: 1.1em; font-weight: 600; color: #495057; margin-bottom: 15px; }
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; font-size: 0.95em; }
        .detail-item strong { color: #667eea; }
        .agenda { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #667eea; margin-bottom: 20px; line-height: 1.5; }
        .no-interviews { text-align: center; padding: 60px 40px; color: #6c757d; font-size: 1.2em; }
        .no-interviews a { color: #667eea; text-decoration: none; }
        .no-interviews a:hover { text-decoration: underline; }
        @media (max-width: 768px) { .interviews-grid { grid-template-columns: 1fr; padding: 20px; } .details-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Scheduled Interviews</h1>
            <p>View and manage all scheduled interviews</p>
            <a href="HR_Schedule_Interview.html" style="color: white; text-decoration: none; background: rgba(255,255,255,0.2); padding: 10px 20px; border-radius: 5px; display: inline-block; margin-top: 10px;">+ Schedule New</a>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <div class="interviews-grid">
            <?php if (empty($interviews)): ?>
                <div class="no-interviews">
                    <h3>🎉 No scheduled interviews found</h3>
                    <p><a href="HR_Schedule_Interview.html">← Schedule your first interview</a></p>
                </div>
            <?php else: ?>
                <?php foreach ($interviews as $interview): ?>
                    <div class="interview-card">
                        <div class="candidate-name">
                            👤 <?php echo htmlspecialchars($interview['candidate_name']); ?>
                        </div>
                        
                        <div class="delete-section">
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this interview? This cannot be undone.');">
                                <input type="hidden" name="delete_id" value="<?php echo $interview['id']; ?>">
                                <button type="submit" class="delete-btn">🗑️ Delete</button>
                            </form>
                            <span class="status-badge status-<?php echo strtolower($interview['status']); ?>">
                                <?php echo htmlspecialchars($interview['status']); ?>
                            </span>
                        </div>
                        
                        <div class="date-time">
                            📅 <?php echo date('M d, Y g:i A', strtotime($interview['date_time'])); ?>
                        </div>
                        
                        <div class="details-grid">
                            <div class="detail-item"><strong>Role:</strong> <?php echo htmlspecialchars($interview['role_applied']); ?></div>
                            <div class="detail-item"><strong>Interviewer:</strong> <?php echo htmlspecialchars($interview['interviewer_name']); ?></div>
                            <div class="detail-item"><strong>Email:</strong> <?php echo htmlspecialchars($interview['email']); ?></div>
                            <div class="detail-item"><strong>Phone:</strong> <?php echo htmlspecialchars($interview['phone']); ?></div>
                            <div class="detail-item"><strong>Medium:</strong> <?php echo htmlspecialchars($interview['medium']); ?></div>
                            <?php if (!empty($interview['location']) && $interview['location'] !== 'None'): ?>
                                <div class="detail-item"><strong>Location:</strong> <?php echo htmlspecialchars($interview['location']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($interview['zipcode'])): ?>
                                <div class="detail-item"><strong>Zip:</strong> <?php echo htmlspecialchars($interview['zipcode']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (!empty($interview['agenda'])): ?>
                            <div class="agenda">
                                <strong>📋 Agenda:</strong><br>
                                <?php echo nl2br(htmlspecialchars($interview['agenda'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div style="font-size: 0.85em; color: #6c757d; margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">
                            Created: <?php echo date('M d, Y g:i A', strtotime($interview['created_at'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
