<?php
echo "<h1>PHP is Working!</h1>";
echo "<p>Server: " . $_SERVER['SERVER_SOFTWARE'] . "</p>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Current Directory: " . __DIR__ . "</p>";

// Test database connection
try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    echo "<p style='color: green;'>Database: Connected successfully</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database: Connection failed - " . $e->getMessage() . "</p>";
}

// Test file permissions
$files = ['index.php', 'includes/config.php', 'includes/db.php'];
foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>File exists: $file</p>";
    } else {
        echo "<p style='color: red;'>File missing: $file</p>";
    }
}
?>