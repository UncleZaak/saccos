<?php
// This file will fix the paths in the system
// Add this at the top of database.php, right after the DB settings

// Calculate the base URL and path
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$baseURL = $protocol . $host . dirname($_SERVER['PHP_SELF']);
if(substr($baseURL, -1) !== '/') {
    $baseURL .= '/';
}

// Define the base URL if not already defined
if (!defined('BASE_URL')) {
    define('BASE_URL', $baseURL);
}

// Define the base path if not already defined
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__FILE__));
}
?>