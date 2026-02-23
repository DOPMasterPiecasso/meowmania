<?php
// Database Configuration
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASSWORD = '';
const DB_NAME = 'meowdb';

// Disable mysqli exception throwing
mysqli_report(MYSQLI_REPORT_OFF);

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

// Check connection and provide feedback
if ($conn->connect_error) {
    error_log('Database connection error: ' . $conn->connect_error);
    // Set a flag that DB is unavailable
    define('DB_AVAILABLE', false);
    $conn = null;
} else {
    define('DB_AVAILABLE', true);
    // Set charset to utf8
    $conn->set_charset("utf8mb4");
}
?>
