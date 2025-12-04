<?php
$password = "admin123";
$stored_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

echo "Testing password verification:\n";
echo "Password: " . $password . "\n";
echo "Stored Hash: " . $stored_hash . "\n";
echo "Verification result: " . (password_verify($password, $stored_hash) ? "TRUE" : "FALSE") . "\n";

// Generate a new hash for reference
echo "\nGenerating new hash for the same password:\n";
echo password_hash($password, PASSWORD_DEFAULT) . "\n";
?>