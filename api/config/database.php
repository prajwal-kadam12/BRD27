<?php
/**
 * Database Configuration for XAMPP MySQL Connection
 * 
 * Update these credentials according to your XAMPP setup:
 * - Default XAMPP MySQL username: root
 * - Default XAMPP MySQL password: (empty string)
 * - Default MySQL port: 3306
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CORS headers for React frontend - Allow credentials for session-based auth
header('Access-Control-Allow-Origin: http://localhost:5173'); // Vite dev server
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-User-Role');
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database connection parameters
define('DB_HOST', 'localhost');
define('DB_NAME', 'reqgen_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP password is empty

class Database {
    private $connection;
    
    public function __construct() {
        $this->connect();
    }
    
    private function connect() {
        try {
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode([
                'error' => 'Database connection failed: ' . $e->getMessage()
            ]);
            exit();
        }
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode([
                'error' => 'Query failed: ' . $e->getMessage()
            ]);
            exit();
        }
    }
    
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
}

// Start session for authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
