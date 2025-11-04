<?php
// setup_database.php - Run this once to create database
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS sports_rental_db");
    $pdo->exec("USE sports_rental_db");
    
    // Run the schema from database_schema.sql
    $sql = file_get_contents('database_schema.sql');
    $pdo->exec($sql);
    
    echo "<h2>Database setup successful!</h2>";
    echo "<p>Database 'sports_rental_db' created with sample data.</p>";
    echo "<a href='index.php'>Go to Website</a>";
    
} catch (PDOException $e) {
    die("Database setup failed: " . $e->getMessage());
}
?>