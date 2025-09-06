<?php
$host = 'localhost';
$dbname = 'learnpath_db'; // Updated to correct database name
$username = 'root';
$password = ''; // Update if you set a password
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    error_log("Database connection successful: $dbname");
} catch (PDOException $e) {
    error_log("Connection failed: " . $e->getMessage());
    echo "Connection failed: " . htmlspecialchars($e->getMessage()); // Display for immediate feedback
    $pdo = null;
} catch (Exception $e) {
    error_log("Unexpected error: " . $e->getMessage());
    echo "Unexpected error: " . htmlspecialchars($e->getMessage());
    $pdo = null;
}
?>