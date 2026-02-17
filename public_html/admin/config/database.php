<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'unlimited_capitalchainhub');
define('DB_PASS', '24QQuJ8kddHYzd3dMm7b');
define('DB_NAME', 'unlimited_capitalchainhub');

// Create database connection
function getConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        return $conn;
    } catch (Exception $e) {
        error_log("Database Error: " . $e->getMessage());
        return null;
    }
}

?>