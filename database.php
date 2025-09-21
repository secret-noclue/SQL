<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'gmaxx_tailoring';
    private $username = 'root';
    private $password = '';
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, 
                                $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
}

// Create connection instance
$database = new Database();
$pdo = $database->getConnection();

// Session configuration
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
