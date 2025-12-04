<?php
/**
 * ================================================
 * DASHBOARD PAGE
 * ================================================
 * Main landing page after login
 * Shows system statistics and quick links
 */

// Check if user is logged in
require_once 'config/database.php';
checkLogin();

// Get database connection
$conn = getDatabaseConnection();

// Get statistics from database
// Count total members
$total_members_query = "SELECT COUNT(*) as total FROM members WHERE status = 'active'";
$total_members = $conn->query($total_members_query)->fetch_assoc()['total'];

// Count total savings accounts
$total_savings_query = "SELECT COUNT(*) as total FROM savings_accounts WHERE status = 'active'";
$total_savings = $conn->query($total_savings_query)->fetch_assoc()['total'];

// Get total savings balance
$total_savings_balance_query = "SELECT SUM(balance) as total FROM savings_accounts WHERE status = 'active'";
$total_savings_balance = $conn->query($total_savings_balance_query)->fetch_assoc()['total'] ?? 0;

// Count active loans
$active_loans_query = "SELECT COUNT(*) as total FROM loans WHERE status IN ('active', 'disbursed')";
$active_loans = $conn->query($active_loans_query)->fetch_assoc()['total'];

// Get total loans issued
$total_loans_issued_query = "SELECT SUM(principal_amount) as total FROM loans WHERE status IN ('active', 'disbursed', 'completed')";
$total_loans_issued = $conn->query($total_loans_issued_query)->fetch_assoc()['total'] ?? 0;

// Get total outstanding loans
$outstanding_loans_query = "SELECT SUM(balance) as total FROM loans WHERE status IN ('active', 'disbursed')";
$outstanding_loans = $conn->query($outstanding_loans_query)->fetch_assoc()['total'] ?? 0;

// Get recent transactions (last 5)
$recent_transactions_query = "
    SELECT st.transaction_id, st.transaction_type, st.amount, st.transaction_date, 
           m.first_name, m.last_name, m.member_number
    FROM savings_transactions st
    JOIN savings_accounts sa ON st.account_id = sa.account_id
    JOIN members m ON sa.member_id = m.member_id
    ORDER BY st.created_at DESC
    LIMIT 5
";
$recent_transactions = $conn->query($recent_transactions_query);

// Get pending loan applications
$pending_loans_query = "
    SELECT l.loan_id, l.loan_number, l.principal_amount, l.application_date,
           m.first_name, m.last_name, m.member_number
    FROM loans l
    JOIN members m ON l.member_id = m.member_id
    WHERE l.status = 'pending'
    ORDER BY l.application_date DESC
    LIMIT 5
";
$pending_loans = $conn->query($pending_loans_query);

// Include header
include 'includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Dashboard</h1>
        <p>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
    </div>
    
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: #4CAF50;">👥</div>
            <div class="stat-content">
                <h3><?php echo number_format($total_members); ?></h3>
                <p>Active Members</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #2196F3;">💰</div>
            <div class="stat-content">
                <h3><?php echo formatCurrency($total_savings_balance); ?></h3>
                <p>Total Savings</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #FF9800;">📊</div>
            <div class="stat-content">
                <h3><?php echo number_format($active_loans); ?></h3>
                <p>Active Loans</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #f44336;">💳</div>
            <div class="stat-content">
                <h3><?php echo formatCurrency($outstanding_loans); ?></h3>
                <p>Outstanding Balance</p>
            </div>
        </div>
    </div>
    
    <!-- Two Column Layout -->
    <div class="dashboard-grid">
        <!-- Recent Transactions -->
        <div class="dashboard-section">
            <h2>Recent Transactions</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Member</th>
                        <th>Type</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_transactions->num_rows > 0): ?>
                        <?php while ($transaction = $recent_transactions->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo formatDate($transaction['transaction_date']); ?></td>
                                <td><?php echo htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $transaction['transaction_type'] == 'deposit' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($transaction['transaction_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatCurrency($transaction['amount']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No recent transactions</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div style="margin-top: 15px; text-align: center;">
                <a href="modules/savings/view_transactions.php" class="btn btn-secondary">View All Transactions</a>
            </div>
        </div>
        
        <!-- Pending Loan Applications -->
        <div class="dashboard-section">
            <h2>Pending Loan Applications</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Loan No.</th>
                        <th>Member</th>
                        <th>Amount</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pending_loans->num_rows > 0): ?>
                        <?php while ($loan = $pending_loans->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($loan['loan_number']); ?></td>
                                <td><?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?></td>
                                <td><?php echo formatCurrency($loan['principal_amount']); ?></td>
                                <td><?php echo formatDate($loan['application_date']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No pending applications</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div style="margin-top: 15px; text-align: center;">
                <a href="modules/loans/view_loans.php" class="btn btn-secondary">View All Loans</a>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="quick-actions">
        <h2>Quick Actions</h2>
        <div class="action-buttons">
            <a href="modules/members/add_member.php" class="action-btn">
                <span class="action-icon">➕</span>
                <span>Add New Member</span>
            </a>
            <a href="modules/savings/deposit.php" class="action-btn">
                <span class="action-icon">💵</span>
                <span>Record Deposit</span>
            </a>
            <a href="modules/loans/apply_loan.php" class="action-btn">
                <span class="action-icon">📝</span>
                <span>New Loan Application</span>
            </a>
            <a href="modules/payments/record_payment.php" class="action-btn">
                <span class="action-icon">💳</span>
                <span>Record Payment</span>
            </a>
            <a href="modules/reports/generate.php" class="action-btn">
                <span class="action-icon">📊</span>
                <span>Generate Reports</span>
            </a>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';

// Close database connection
closeDatabaseConnection($conn);
?>