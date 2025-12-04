<?php
require_once 'config/database.php';

// Test database connection
$conn = getDatabaseConnection();

// Check if users table exists and has records
$sql = "SHOW TABLES LIKE 'users'";
$result = $conn->query($sql);

echo "<h2>Database Test Results:</h2>";

if ($result->num_rows > 0) {
    echo "✓ Users table exists<br>";
    
    // Check user records
    $sql = "SELECT username, password FROM users WHERE username IN ('admin', 'teller')";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        echo "Found " . $result->num_rows . " user(s):<br>";
        while ($row = $result->fetch_assoc()) {
            echo "<br>Username: " . $row['username'] . "<br>";
            echo "Password hash length: " . strlen($row['password']) . "<br>";
            
            // Test password verification
            $test_password = ($row['username'] == 'admin') ? 'admin123' : 'teller123';
            $verify_result = password_verify($test_password, $row['password']);
            echo "Password verification: " . ($verify_result ? "✓ WORKS" : "✗ FAILS") . "<br>";
            
            // Generate correct hash for reference
            $correct_hash = password_hash($test_password, PASSWORD_DEFAULT);
            echo "Reference correct hash: " . $correct_hash . "<br>";
        }
    } else {
        echo "✗ No admin or teller users found in database<br>";
    }
} else {
    echo "✗ Users table does not exist<br>";
}

closeDatabaseConnection($conn);
?>