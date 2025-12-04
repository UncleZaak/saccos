<?php
require_once 'config/database.php';

try {
    $conn = getDatabaseConnection();
    echo "Database connection successful!\n";
    
    // Test users table
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $row = $result->fetch_assoc();
    echo "Number of users in database: " . $row['count'] . "\n";
    
    closeDatabaseConnection($conn);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>