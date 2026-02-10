<?php
class Database {
    private $pdo;
    
    public function __construct() {
        $servername = "localhost";
        $username = "foldcorp_CRM";
        $password = "8foldcorp@2025";
        $dbname = "foldcorp_8Fold_Corp_CRM";
        
        // DEBUG: Test connection
        echo "<script>console.log('Attempting DB connection...');</script>";
        
        try {
            $dsn = "mysql:host=$servername;dbname=$dbname;charset=utf8mb4";
            $this->pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            echo "<script>console.log('✅ DB Connected Successfully');</script>";
        } catch(PDOException $e) {
            echo "<script>console.log('❌ DB Error: " . addslashes($e->getMessage()) . "');</script>";
            $this->pdo = null;
        }
    }
    
    public function getEmployees($limit = 100) {
        echo "<script>console.log('Fetching " . $limit . " employees...');</script>";
        
        if (!$this->pdo) {
            echo "<script>console.log('No DB connection, returning empty');</script>";
            return [];
        }
        
        try {
            $sql = "SELECT Employee_ID, first_name, last_name, email, phone, position, company 
                    FROM Employee_Info 
                    WHERE Employee_ID IS NOT NULL 
                    AND Employee_ID != '' 
                    AND first_name IS NOT NULL 
                    AND first_name != ''
                    ORDER BY first_name ASC, last_name ASC 
                    LIMIT ?";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$limit]);
            $employees = $stmt->fetchAll();
            
            echo "<script>console.log('Found ' + " . count($employees) . " employees');</script>";
            return $employees;
            
        } catch(PDOException $e) {
            echo "<script>console.log('Query Error: " . addslashes($e->getMessage()) . "');</script>";
            return [];
        }
    }
}

$db = new Database();
$employees = $db->getEmployees(100);

echo "<script>
    console.log('Total employees loaded: ' + " . count($employees) . ");
    console.log('Employees data:', " . json_encode($employees) . ");
</script>";
?>
