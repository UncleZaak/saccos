<?php
/**
 * ================================================
 * DATABASE CONFIGURATION FILE
 * ================================================
 * This file contains database connection settings
 * Modify these values to match your local setup
 */

// Database connection parameters
define('DB_HOST', 'localhost');        // Database server (usually localhost)
define('DB_USER', 'root');             // Database username (default: root for XAMPP)
define('DB_PASS', '@Uncle_Zaac256');                 // Database password (empty for XAMPP by default)
define('DB_NAME', 'sacco_system');     // Database name

// System settings
define('SITE_NAME', 'SACCO Management System');
define('SITE_URL', 'http://localhost/sacco_system/');

// Timezone setting
date_default_timezone_set('Africa/Nairobi');

/**
 * Create database connection using MySQLi
 * This function establishes connection to the database
 * 
 * @return mysqli Database connection object
 */
function getDatabaseConnection() {
    // Create new MySQLi connection
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check if connection was successful
    if ($conn->connect_error) {
        // If connection fails, stop execution and show error
        die("Database Connection Failed: " . $conn->connect_error);
    }
    
    // Set character set to UTF-8 for proper encoding
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

/**
 * Close database connection
 * Always close connections when done to free up resources
 * 
 * @param mysqli $conn Database connection to close
 */
function closeDatabaseConnection($conn) {
    if ($conn) {
        $conn->close();
    }
}

/**
 * Sanitize user input to prevent SQL injection
 * Always use this function before using user input in queries
 * 
 * @param mysqli $conn Database connection
 * @param string $data User input data
 * @return string Sanitized data
 */
function sanitizeInput($conn, $data) {
    // Remove whitespace from beginning and end
    $data = trim($data);
    
    // Remove backslashes
    $data = stripslashes($data);
    
    // Convert special characters to HTML entities
    $data = htmlspecialchars($data);
    
    // Escape special characters for SQL
    $data = $conn->real_escape_string($data);
    
    return $data;
}

/**
 * Log audit trail for important actions
 * Keeps track of who did what and when
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id ID of user performing action
 * @param string $action Description of action
 * @param string $table_name Table affected
 * @param int $record_id Record ID affected
 * @param string $description Additional details
 */
function logAudit($conn, $user_id, $action, $table_name = null, $record_id = null, $description = null) {
    // Get user's IP address
    $ip_address = $_SERVER['REMOTE_ADDR'];
    
    // Prepare SQL statement to insert audit log
    $stmt = $conn->prepare("INSERT INTO audit_trail (user_id, action, table_name, record_id, description, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    
    // Bind parameters to prevent SQL injection
    $stmt->bind_param("ississ", $user_id, $action, $table_name, $record_id, $description, $ip_address);
    
    // Execute the statement
    $stmt->execute();
    
    // Close statement
    $stmt->close();
}

/**
 * Format currency for display
 * Converts numbers to readable currency format
 * 
 * @param float $amount Amount to format
 * @return string Formatted currency string
 */
function formatCurrency($amount) {
    return 'UGX ' . number_format($amount, 2);
}

/**
 * Format date for display
 * Converts date to readable format
 * 
 * @param string $date Date string
 * @return string Formatted date
 */
function formatDate($date) {
    if (empty($date) || $date == '0000-00-00') {
        return 'N/A';
    }
    return date('d M Y', strtotime($date));
}

/**
 * Generate unique member number
 * Creates a unique identifier for new members
 * 
 * @param mysqli $conn Database connection
 * @return string Unique member number
 */
function generateMemberNumber($conn) {
    // Get current year
    $year = date('Y');
    
    // Get count of members this year
    $sql = "SELECT COUNT(*) as count FROM members WHERE YEAR(registration_date) = $year";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $count = $row['count'] + 1;
    
    // Format: MEM-YYYY-0001
    return 'MEM-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
}

/**
 * Generate unique account number for savings
 * 
 * @param mysqli $conn Database connection
 * @return string Unique account number
 */
function generateAccountNumber($conn) {
    // Get count of all savings accounts
    $sql = "SELECT COUNT(*) as count FROM savings_accounts";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $count = $row['count'] + 1;
    
    // Format: SAV-000001
    return 'SAV-' . str_pad($count, 6, '0', STR_PAD_LEFT);
}

/**
 * Generate unique loan number
 * 
 * @param mysqli $conn Database connection
 * @return string Unique loan number
 */
function generateLoanNumber($conn) {
    $year = date('Y');
    
    // Get count of loans this year
    $sql = "SELECT COUNT(*) as count FROM loans WHERE YEAR(application_date) = $year";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $count = $row['count'] + 1;
    
    // Format: LN-YYYY-0001
    return 'LN-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
}

/**
 * Generate unique receipt number
 * 
 * @param string $prefix Prefix for receipt (SAV or LN)
 * @return string Unique receipt number
 */
function generateReceiptNumber($prefix = 'REC') {
    // Format: PREFIX-YYYYMMDD-HHMMSS
    return $prefix . '-' . date('Ymd-His');
}

/**
 * Check if user is logged in
 * Redirects to login page if not logged in
 */
function checkLogin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['user_id'])) {
        // Get the relative path to the root
        $rootPath = str_replace('\\', '/', dirname(dirname(__FILE__)));
        $currentPath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME']));
        $relativePath = '';
        
        // If we're in a subdirectory, calculate the path back to root
        if ($rootPath !== $currentPath) {
            $relativePath = str_repeat('../', substr_count(substr($currentPath, strlen($rootPath) + 1), '/'));
        }
        
        header('Location: ' . $relativePath . 'login.php');
        exit();
    }
}

/**
 * Check if user has admin role
 * Redirects to dashboard if not admin
 */
function checkAdmin() {
    checkLogin();
    if ($_SESSION['role'] != 'admin') {
        header('Location: dashboard.php');
        exit();
    }
}

/**
 * Display success message
 * 
 * @param string $message Message to display
 */
function showSuccess($message) {
    return '<div style="padding: 15px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 20px;">' . $message . '</div>';
}

/**
 * Display error message
 * 
 * @param string $message Message to display
 */
function showError($message) {
    return '<div style="padding: 15px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 20px;">' . $message . '</div>';
}

/**
 * Display info message
 * 
 * @param string $message Message to display
 */
function showInfo($message) {
    return '<div style="padding: 15px; background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; border-radius: 5px; margin-bottom: 20px;">' . $message . '</div>';
}
?>