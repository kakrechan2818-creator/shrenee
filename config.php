<?php
// Database Configuration
$servername = "localhost";
$username   = "root";      // Default XAMPP username
$password   = "";          // Default XAMPP password (empty)
$dbname     = "shrenee_db"; // Database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Set charset to utf8mb4 for proper character encoding (Gujarati, symbols, etc.)
$conn->set_charset("utf8mb4");
?>
