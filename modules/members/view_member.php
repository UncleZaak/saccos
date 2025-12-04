<?php
/**
 * ================================================
 * VIEW MEMBER DETAILS
 * ================================================
 * Display complete member information and related accounts
 */

require_once '../../config/database.php';
// checkLogin();

$conn = getDatabaseConnection();

// Get member ID from URL
$member_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($member_id <= 0) {
    header('Location: view_members.php?error=Invalid member ID');
    exit();
}

// Get member details
$member_query = "
    SELECT m.*, u.full_name as created_by_name
    FROM members m
    LEFT JOIN users u ON m.created_by = u.user_id
    WHERE m.member_id = ?
";
$stmt = $conn->prepare($member_query);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: view_members.php?error=Member not found');
    exit();
}

$member = $result->fetch_assoc();
$stmt->close();

// Get savings accounts
$savings_query = "SELECT * FROM savings_accounts WHERE member_id = ?";
$savings_stmt = $conn->prepare($savings_query);
$savings_stmt->bind_param("i", $member_id);
$savings_stmt->execute();
$savings_accounts = $savings_stmt->get_result();

// Get loans
$loans_query = "SELECT * FROM loans WHERE member_id = ? ORDER BY application_date DESC";
$loans_stmt = $conn->prepare($loans_query);
$loans_stmt->bind_param("i", $member_id);
$loans_stmt->execute();
$loans = $loans_stmt->get_result();

// Calculate totals
$total_savings = 0;
$total_loans = 0;
$outstanding_loans = 0;

$savings_stmt = $conn->prepare("SELECT SUM(balance) as total FROM savings_accounts WHERE member_id = ? AND status = 'active'");
$savings_stmt->bind_param("i", $member_id);
$savings_stmt->execute();
$total_savings = $savings_stmt->get_result()->fetch_assoc()['total'] ?? 0;

$loans_stmt = $conn->prepare("SELECT SUM(principal_amount) as total, SUM(balance) as outstanding FROM loans WHERE member_id = ? AND status IN ('active', 'disbursed', 'completed')");
$loans_stmt->bind_param("i", $member_id);
$loans_stmt->execute();
$loan_totals = $loans_stmt->get_result()->fetch_assoc();
$total_loans = $loan_totals['total'] ?? 0;
$outstanding_loans = $loan_totals['outstanding'] ?? 0;

$page_title = 'Member Details';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></h1>
        <p>Member Number: <strong><?php echo htmlspecialchars($member['member_number']); ?></strong></p>
    </div>
    
    <!-- Member Summary Statistics -->
    <div class="stats-grid" style="margin-bottom: 30px;">
        <div class="stat-card">
            <div class="stat-icon" style="background: #4CAF50;">💰</div>
            <div class="stat-content">
                <h3><?php echo formatCurrency($total_savings); ?></h3>
                <p>Total Savings</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #2196F3;">📊</div>
            <div class="stat-content">
                <h3><?php echo formatCurrency($total_loans); ?></h3>
                <p>Total Loans Taken</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #f44336;">💳</div>
            <div class="stat-content">
                <h3><?php echo formatCurrency($outstanding_loans); ?></h3>
                <p>Outstanding Balance</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #FF9800;">⭐</div>
            <div class="stat-content">
                <h3>
                    <span class="badge <?php echo $member['status'] == 'active' ? 'badge-success' : 'badge-warning'; ?>">
                        <?php echo ucfirst($member['status']); ?>
                    </span>
                </h3>
                <p>Member Status</p>
            </div>
        </div>
    </div>
    
    <!-- Personal Information -->
    <div class="card">
        <h2>Personal Information</h2>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
            <div>
                <strong>Full Name:</strong><br>
                <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
            </div>
            <div>
                <strong>Member Number:</strong><br>
                <?php echo htmlspecialchars($member['member_number']); ?>
            </div>
            <div>
                <strong>ID Number:</strong><br>
                <?php echo htmlspecialchars($member['id_number']); ?>
            </div>
            <div>
                <strong>Date of Birth:</strong><br>
                <?php echo formatDate($member['date_of_birth']); ?>
            </div>
            <div>
                <strong>Gender:</strong><br>
                <?php echo htmlspecialchars($member['gender'] ?? 'Not specified'); ?>
            </div>
            <div>
                <strong>Occupation:</strong><br>
                <?php echo htmlspecialchars($member['occupation'] ?? 'Not specified'); ?>
            </div>
        </div>
    </div>
    
    <!-- Contact Information -->
    <div class="card">
        <h2>Contact Information</h2>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
            <div>
                <strong>Phone Number:</strong><br>
                <?php echo htmlspecialchars($member['phone']); ?>
            </div>
            <div>
                <strong>Email Address:</strong><br>
                <?php echo htmlspecialchars($member['email'] ?? 'Not provided'); ?>
            </div>
            <div style="grid-column: 1 / -1;">
                <strong>Physical Address:</strong><br>
                <?php echo nl2br(htmlspecialchars($member['address'] ?? 'Not provided')); ?>
            </div>
        </div>
    </div>
    
    <!-- Savings Accounts -->
    <div class="card">
        <h2>Savings Accounts</h2>
        
        <table class="data-table">
            <thead>
                <tr>
                    <th>Account Number</th>
                    <th>Account Type</th>
                    <th>Balance</th>
                    <th>Opening Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $savings_stmt->execute();
                $savings_accounts = $savings_stmt->get_result();
                if ($savings_accounts->num_rows > 0): 
                ?>
                    <?php while ($account = $savings_accounts->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($account['account_number']); ?></strong></td>
                            <td><?php echo ucfirst($account['account_type']); ?></td>
                            <td><strong style="color: #4CAF50;"><?php echo formatCurrency($account['balance']); ?></strong></td>
                            <td><?php echo formatDate($account['opening_date']); ?></td>
                            <td>
                                <span class="badge <?php echo $account['status'] == 'active' ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo ucfirst($account['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="../savings/deposit.php?account=<?php echo $account['account_id']; ?>" class="btn btn-sm btn-success">Deposit</a>
                                <a href="../savings/withdrawal.php?account=<?php echo $account['account_id']; ?>" class="btn btn-sm btn-warning">Withdraw</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">No savings accounts found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Loans -->
    <div class="card">
        <h2>Loan History</h2>
        
        <table class="data-table">
            <thead>
                <tr>
                    <th>Loan Number</th>
                    <th>Type</th>
                    <th>Principal</th>
                    <th>Balance</th>
                    <th>Application Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $loans_stmt->execute();
                $loans = $loans_stmt->get_result();
                if ($loans->num_rows > 0): 
                ?>
                    <?php while ($loan = $loans->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($loan['loan_number']); ?></strong></td>
                            <td><?php echo ucfirst($loan['loan_type']); ?></td>
                            <td><?php echo formatCurrency($loan['principal_amount']); ?></td>
                            <td>
                                <strong style="color: <?php echo $loan['balance'] > 0 ? '#f44336' : '#4CAF50'; ?>">
                                    <?php echo formatCurrency($loan['balance']); ?>
                                </strong>
                            </td>
                            <td><?php echo formatDate($loan['application_date']); ?></td>
                            <td>
                                <?php
                                $badge_map = [
                                    'pending' => 'badge-warning',
                                    'approved' => 'badge-info',
                                    'active' => 'badge-primary',
                                    'completed' => 'badge-success',
                                    'defaulted' => 'badge-danger'
                                ];
                                ?>
                                <span class="badge <?php echo $badge_map[$loan['status']] ?? 'badge-info'; ?>">
                                    <?php echo ucfirst($loan['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="../loans/view_loan.php?id=<?php echo $loan['loan_id']; ?>" class="btn btn-sm btn-primary">View</a>
                                <?php if ($loan['status'] == 'active' || $loan['status'] == 'disbursed'): ?>
                                    <a href="../payments/record_payment.php?loan=<?php echo $loan['loan_id']; ?>" class="btn btn-sm btn-success">Pay</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">No loans found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Registration Details -->
    <div class="card">
        <h2>Registration Details</h2>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
            <div>
                <strong>Registration Date:</strong><br>
                <?php echo formatDate($member['registration_date']); ?>
            </div>
            <div>
                <strong>Registered By:</strong><br>
                <?php echo htmlspecialchars($member['created_by_name'] ?? 'System'); ?>
            </div>
            <div>
                <strong>Created On:</strong><br>
                <?php echo date('d M Y H:i', strtotime($member['created_at'])); ?>
            </div>
            <div>
                <strong>Last Updated:</strong><br>
                <?php echo date('d M Y H:i', strtotime($member['updated_at'])); ?>
            </div>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div style="margin-top: 20px; display: flex; gap: 10px;">
        <a href="edit_member.php?id=<?php echo $member_id; ?>" class="btn btn-warning">Edit Member</a>
        <a href="../savings/deposit.php" class="btn btn-success">Make Deposit</a>
        <a href="../loans/apply_loan.php" class="btn btn-primary">Apply for Loan</a>
        <a href="view_members.php" class="btn btn-secondary">← Back to Members</a>
    </div>
</div>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>