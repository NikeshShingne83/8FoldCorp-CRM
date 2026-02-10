<?php
// Database configuration
$host = 'localhost';
$dbname = 'foldcorp_8Fold_Corp_CRM';
$username = 'foldcorp_CRM';
$password = '8foldcorp@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Search and Filter parameters
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$candidate_type = trim($_GET['candidate_type'] ?? '');
$department = trim($_GET['department'] ?? '');
$source = trim($_GET['source'] ?? '');

// Build WHERE clause
$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(full_name LIKE ? OR email LIKE ? OR applied_position LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($candidate_type) {
    $where_conditions[] = "candidate_type = ?";
    $params[] = $candidate_type;
}

if ($department) {
    $where_conditions[] = "department = ?";
    $params[] = $department;
}

if ($source) {
    $where_conditions[] = "source = ?";
    $params[] = $source;
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
$params[] = $limit;
$params[] = $offset;

// Get candidates with pagination
$query = "SELECT * FROM HR_added_candidates_table $where_clause ORDER BY id DESC LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$candidates = $stmt->fetchAll();

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM HR_added_candidates_table $where_clause";
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute(array_slice($params, 0, -2)); // Remove LIMIT/OFFSET params
$total_records = $count_stmt->fetch()['total'];
$total_pages = ceil($total_records / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>HR View Candidates</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: linear-gradient(135deg, #0d6efd 0%, #084298 100%); color: white; padding: 20px; }
        .header h1 { margin: 0; font-size: 28px; display: flex; align-items: center; gap: 10px; }
        .search-box { background: white; padding: 25px; border-bottom: 1px solid #eee; }
        .search-row { display: flex; gap: 15px; flex-wrap: wrap; align-items: end; }
        .search-group { flex: 1; min-width: 200px; }
        .search-group label { display: block; font-weight: 600; margin-bottom: 5px; color: #333; }
        .search-group input, .search-group select { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 14px; }
        .search-group input:focus, .search-group select:focus { outline: none; border-color: #0d6efd; }
        .btn { padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary { background: #0d6efd; color: white; }
        .btn-outline { background: transparent; color: #0d6efd; border: 2px solid #0d6efd; }
        .btn-danger { background: #dc3545; color: white; padding: 8px 12px; font-size: 12px; }
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 0; }
        th, td { padding: 16px 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; color: #333; font-size: 14px; position: sticky; top: 0; z-index: 10; }
        tr:nth-child(even) { background: #f8f9fa; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-fresher { background: #d1ecf1; color: #0c5460; }
        .badge-experienced { background: #d4edda; color: #155724; }
        .actions { white-space: nowrap; }
        .pagination { padding: 20px 25px; background: #f8f9fa; display: flex; justify-content: space-between; align-items: center; }
        .stats { background: #e3f2fd; padding: 15px 25px; border-bottom: 1px solid #eee; display: flex; gap: 30px; font-size: 14px; }
        .stat-item { display: flex; align-items: center; gap: 8px; }
        @media (max-width: 768px) {
            .search-row { flex-direction: column; }
            .stats { flex-direction: column; gap: 15px; text-align: center; }
            .pagination { flex-direction: column; gap: 10px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-users"></i> HR Candidates Dashboard</h1>
        </div>

        <div class="stats">
            <div class="stat-item"><i class="fas fa-list"></i> Total: <?php echo number_format($total_records); ?></div>
            <div class="stat-item"><i class="fas fa-file-alt"></i> Page <?php echo $page; ?> of <?php echo $total_pages; ?></div>
        </div>

        <div class="search-box">
            <form method="GET" class="search-row">
                <div class="search-group">
                    <label><i class="fas fa-search"></i> Search (Name/Email/Position)</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Enter search term...">
                </div>
                <div class="search-group">
                    <label>Candidate Type</label>
                    <select name="candidate_type">
                        <option value="">All Types</option>
                        <option value="Fresher" <?php echo $candidate_type === 'Fresher' ? 'selected' : ''; ?>>Fresher</option>
                        <option value="Experienced" <?php echo $candidate_type === 'Experienced' ? 'selected' : ''; ?>>Experienced</option>
                    </select>
                </div>
                <div class="search-group">
                    <label>Department</label>
                    <input type="text" name="department" value="<?php echo htmlspecialchars($department); ?>" placeholder="Any department">
                </div>
                <div class="search-group">
                    <label>Source</label>
                    <select name="source">
                        <option value="">All Sources</option>
                        <option value="LinkedIn" <?php echo $source === 'LinkedIn' ? 'selected' : ''; ?>>LinkedIn</option>
                        <option value="Naukri" <?php echo $source === 'Naukri' ? 'selected' : ''; ?>>Naukri</option>
                        <option value="Referral" <?php echo $source === 'Referral' ? 'selected' : ''; ?>>Referral</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                    <a href="?page=1" class="btn btn-outline"><i class="fas fa-refresh"></i> Reset</a>
                </div>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Candidate Type</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Mobile</th>
                        <th>Position</th>
                        <th>Department</th>
                        <th>Experience</th>
                        <th>Expected CTC</th>
                        <th>Source</th>
                        <th>Date Added</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($candidates)): ?>
                        <tr>
                            <td colspan="12" style="text-align: center; padding: 40px; color: #666;">
                                <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                                No candidates found matching your criteria
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($candidates as $candidate): ?>
                        <tr>
                            <td><strong>#<?php echo $candidate['id']; ?></strong></td>
                            <td>
                                <span class="status-badge badge-<?php echo strtolower($candidate['candidate_type']); ?>">
                                    <?php echo htmlspecialchars($candidate['candidate_type']); ?>
                                </span>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($candidate['full_name']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($candidate['email']); ?></td>
                            <td><?php echo htmlspecialchars($candidate['mobile']); ?></td>
                            <td><?php echo htmlspecialchars($candidate['applied_position']); ?></td>
                            <td><?php echo htmlspecialchars($candidate['department'] ?: '-'); ?></td>
                            <td><?php echo $candidate['experience'] ? $candidate['experience'] . ' yrs' : '-'; ?></td>
                            <td><?php echo htmlspecialchars($candidate['expected_ctc']); ?></td>
                            <td>
                                <i class="fas fa-<?php 
                                    echo match($candidate['source']) {
                                        'LinkedIn' => 'fab fa-linkedin-in',
                                        'Naukri' => 'fa-graduation-cap',
                                        'Referral' => 'fa-user-friends',
                                        'Walk-in' => 'fa-walking',
                                        default => 'fa-globe'
                                    }; 
                                ?>"></i> <?php echo htmlspecialchars($candidate['source'] ?: '-'); ?>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($candidate['created_at'] ?? 'now')); ?></td>
                            <td class="actions">
                                <a href="#" class="btn btn-primary" title="View Details"><i class="fas fa-eye"></i></a>
                                <a href="#" class="btn btn-success" title="Edit"><i class="fas fa-edit"></i></a>
                                <button class="btn btn-danger" onclick="confirmDelete(<?php echo $candidate['id']; ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <div>Total: <?php echo number_format($total_records); ?> candidates</div>
            
            <div class="pagination-nav">
                <?php if ($page > 1): ?>
                    <a href="?page=1&search=<?php echo urlencode($search); ?>&candidate_type=<?php echo urlencode($candidate_type); ?>&department=<?php echo urlencode($department); ?>&source=<?php echo urlencode($source); ?>" class="btn btn-outline">
                        <i class="fas fa-angle-double-left"></i> First
                    </a>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&candidate_type=<?php echo urlencode($candidate_type); ?>&department=<?php echo urlencode($department); ?>&source=<?php echo urlencode($source); ?>" class="btn btn-outline">
                        <i class="fas fa-angle-left"></i> Prev
                    </a>
                <?php endif; ?>

                <?php
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                for ($i = $start_page; $i <= $end_page; $i++): 
                ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&candidate_type=<?php echo urlencode($candidate_type); ?>&department=<?php echo urlencode($department); ?>&source=<?php echo urlencode($source); ?>" 
                       class="btn <?php echo $i === $page ? 'btn-primary' : 'btn-outline'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&candidate_type=<?php echo urlencode($candidate_type); ?>&department=<?php echo urlencode($department); ?>&source=<?php echo urlencode($source); ?>" class="btn btn-outline">
                        Next <i class="fas fa-angle-right"></i>
                    </a>
                    <a href="?page=<?php echo $total_pages; ?>&search=<?php echo urlencode($search); ?>&candidate_type=<?php echo urlencode($candidate_type); ?>&department=<?php echo urlencode($department); ?>&source=<?php echo urlencode($source); ?>" class="btn btn-outline">
                        Last <i class="fas fa-angle-double-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function confirmDelete(id) {
            if (confirm('Are you sure you want to delete this candidate? This action cannot be undone.')) {
                // TODO: Implement delete functionality
                window.location.href = `HR_Delete_Candidate.php?id=${id}`;
            }
        }
    </script>
</body>
</html>
