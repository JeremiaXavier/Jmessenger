<?php
// db_connect.php
$host = 'localhost';
$db   = 'message'; // Change this
$user = 'root';              // Change this
$pass = 'toor';     // Change this
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Log the error details (DO NOT display $e->getMessage() in production)
     error_log("Database Connection Failed: " . $e->getMessage());
     
     http_response_code(500);
     echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
     exit;
}
?>