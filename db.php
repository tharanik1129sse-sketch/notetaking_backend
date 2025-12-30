<?php
// db.php - Database connection file

$host = "localhost";      // Database host
$username = "root";       // Database username
$password = "";           // Database password
$dbname = "note taking";       // Database name

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: Set charset to utf8mb4 for better unicode support
$conn->set_charset("utf8mb4");
?>
