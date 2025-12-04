<?php
/**
 * ================================================
 * LOGOUT SCRIPT
 * ================================================
 * This file logs out the user and destroys the session
 */

// Start session
session_start();

// Include database configuration
require_once 'config/database.php';

// Log the logout action if user is logged in
if (isset($_SESSION['user_id'])) {
    $conn = getDatabaseConnection();
    logAudit($conn, $_SESSION['user_id'], 'User Logout', 'users', $_SESSION['user_id'], 'User logged out of system');
    closeDatabaseConnection($conn);
}

// Destroy all session data
session_destroy();

// Redirect to login page
header('Location: login.php');
exit();
?>