<?php
/**
 * ================================================
 * HEADER INCLUDE FILE
 * ================================================
 * This file contains the navigation and header
 * Include this at the top of every page
 */

// Make sure session is started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Get current page name for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <style>
        /* ============================================ */
        /* GLOBAL STYLES */
        /* ============================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        
        /* ============================================ */
        /* NAVIGATION BAR */
        /* ============================================ */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .navbar-top {
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar-brand {
            font-size: 24px;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }
        
        .navbar-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info {
            text-align: right;
        }
        
        .user-name {
            font-weight: bold;
            display: block;
        }
        
        .user-role {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .btn-logout {
            padding: 8px 20px;
            background: rgba(255,255,255,0.2);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: 1px solid rgba(255,255,255,0.3);
            transition: all 0.3s;
        }
        
        .btn-logout:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .navbar-menu {
            background: rgba(0,0,0,0.1);
            padding: 0;
        }
        
        .navbar-menu ul {
            list-style: none;
            display: flex;
            margin: 0;
            padding: 0;
        }
        
        .navbar-menu li {
            position: relative;
        }
        
        .navbar-menu a {
            display: block;
            padding: 15px 25px;
            color: white;
            text-decoration: none;
            transition: background 0.3s;
        }
        
        .navbar-menu a:hover,
        .navbar-menu a.active {
            background: rgba(255,255,255,0.2);
        }
        
        /* Dropdown menu */
        .dropdown {
            position: relative;
        }
        
        .dropdown-content {
            display: none;
            position: absolute;
            background: white;
            min-width: 200px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            z-index: 1000;
            top: 100%;
            left: 0;
        }
        
        .dropdown:hover .dropdown-content {
            display: block;
        }
        
        .dropdown-content a {
            color: #333;
            padding: 12px 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .dropdown-content a:hover {
            background: #f5f5f5;
        }
        
        /* ============================================ */
        /* CONTAINER AND LAYOUT */
        /* ============================================ */
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-size: 32px;
            color: #333;
            margin-bottom: 10px;
        }
        
        .page-header p {
            color: #666;
            font-size: 16px;
        }
        
        /* ============================================ */
        /* CARDS AND BOXES */
        /* ============================================ */
        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .card h2 {
            margin-bottom: 20px;
            color: #333;
            font-size: 24px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        /* Stats Grid for Dashboard */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
        }
        
        .stat-content h3 {
            font-size: 28px;
            margin-bottom: 5px;
            color: #333;
        }
        
        .stat-content p {
            color: #666;
            font-size: 14px;
        }
        
        /* ============================================ */
        /* FORMS */
        /* ============================================ */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        /* ============================================ */
        /* BUTTONS */
        /* ============================================ */
        .btn {
            display: inline-block;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-warning:hover {
            background: #e0a800;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 12px;
        }
        
        /* ============================================ */
        /* TABLES */
        /* ============================================ */
        .data-table {
            width: 100%;
            background: white;
            border-collapse: collapse;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .data-table thead {
            background: #667eea;
            color: white;
        }
        
        .data-table th {
            padding: 15px;
            text-align: left;
            font-weight: bold;
        }
        
        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .data-table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .data-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        /* ============================================ */
        /* BADGES */
        /* ============================================ */
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .badge-primary {
            background: #cce5ff;
            color: #004085;
        }
        
        /* ============================================ */
        /* DASHBOARD SPECIFIC */
        /* ============================================ */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .dashboard-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .dashboard-section h2 {
            margin-bottom: 20px;
            color: #333;
            font-size: 20px;
        }
        
        .quick-actions {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .quick-actions h2 {
            margin-bottom: 20px;
        }
        
        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .action-btn {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
        }
        
        .action-btn:hover {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .action-icon {
            font-size: 32px;
        }
        
        /* ============================================ */
        /* UTILITIES */
        /* ============================================ */
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .mt-20 {
            margin-top: 20px;
        }
        
        .mb-20 {
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .navbar-menu ul {
                flex-direction: column;
            }
            
            .stats-grid,
            .dashboard-grid,
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .navbar-top {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-top">
            <a href="dashboard.php" class="navbar-brand"><?php echo SITE_NAME; ?></a>
            <div class="navbar-user">
                <div class="user-info">
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <span class="user-role"><?php echo ucfirst($_SESSION['role']); ?></span>
                </div>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        <div class="navbar-menu">
            <ul>
                <li><a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
                
                <li class="dropdown">
                    <a href="#">Members</a>
                    <div class="dropdown-content">
                        <a href="modules/members/add_member.php">Add Member</a>
                        <a href="modules/members/view_members.php">View Members</a>
                    </div>
                </li>
                
                <li class="dropdown">
                    <a href="#">Savings</a>
                    <div class="dropdown-content">
                        <a href="modules/savings/deposit.php">Record Deposit</a>
                        <a href="modules/savings/withdrawal.php">Record Withdrawal</a>
                        <a href="modules/savings/view_accounts.php">View Accounts</a>
                        <a href="modules/savings/view_transactions.php">View Transactions</a>
                    </div>
                </li>
                
                <li class="dropdown">
                    <a href="#">Loans</a>
                    <div class="dropdown-content">
                        <a href="modules/loans/apply_loan.php">New Application</a>
                        <a href="modules/loans/view_loans.php">View Loans</a>
                        <a href="modules/loans/pending_approvals.php">Pending Approvals</a>
                    </div>
                </li>
                
                <li class="dropdown">
                    <a href="#">Payments</a>
                    <div class="dropdown-content">
                        <a href="modules/payments/record_payment.php">Record Payment</a>
                        <a href="modules/payments/view_payments.php">View Payments</a>
                    </div>
                </li>
                
                <li class="dropdown">
                    <a href="#">Reports</a>
                    <div class="dropdown-content">
                        <a href="modules/reports/savings_report.php">Savings Report</a>
                        <a href="modules/reports/loans_report.php">Loans Report</a>
                        <a href="modules/reports/payments_report.php">Payments Report</a>
                        <a href="modules/reports/members_report.php">Members Report</a>
                    </div>
                </li>
                
                <?php if ($_SESSION['role'] == 'admin'): ?>
                <li class="dropdown">
                    <a href="#">Admin</a>
                    <div class="dropdown-content">
                        <a href="modules/admin/users.php">Manage Users</a>
                        <a href="modules/admin/settings.php">System Settings</a>
                        <a href="modules/admin/audit_trail.php">Audit Trail</a>
                    </div>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    <div class="container">
        <div class="page-header">
            <h1><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></h1>
            <?php if (isset($page_subtitle)): ?>
                <p><?php echo $page_subtitle; ?></p>
            <?php endif; ?>
        </div>
<?php
