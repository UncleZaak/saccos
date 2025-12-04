<?php
/**
 * ================================================
 * PENDING LOAN APPROVALS
 * ================================================
 * Display all pending loan applications for approval
 */

require_once '../../config/database.php';
checkLogin();

$conn = getDatabaseConnection();

// Get all pending loans
$pending_query = "
    SELECT l.*, m.member_number, m.first_name, m.last_name, m.phone
    FROM loans l
    JOIN members m ON l.member_id = m.member_id
    WHERE l.status = 'pending'
    ORDER BY l.application_date ASC
";
$pending_loans = $conn->query($pending_query);

$page_title = 'Pending Loan Approvals';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Pending Loan Approvals</h1>
        <p>Review and process loan applications awaiting approval</p>
    </div>
    
    <?php if ($pending_loans->num_rows > 0): ?>
        <?php while ($loan = $pending_loans->fetch_assoc()): ?>
            <div class="card" style="margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div style="flex: 1;">
                        <h2 style="margin-bottom: 15px;">
                            <?php echo htmlspecialchars($loan['loan_number']); ?>
                            <span class="badge badge-warning">Pending</span>
                        </h2>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px;">
                            <div>
                                <strong>Member:</strong><br>
                                <?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?><br>
                                <small style="color: #666;"><?php echo htmlspecialchars($loan['member_number']); ?></small>
                            </div>
                            <div>
                                <strong>Phone:</strong><br>
                                <?php echo htmlspecialchars($loan['phone']); ?>
                            </div>
                            <div>
                                <strong>Application Date:</strong><br>
                                <?php echo formatDate($loan['application_date']); ?>
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 20px; margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                            <div>
                                <strong>Loan Type:</strong><br>
                                <?php echo ucfirst($loan['loan_type']); ?>
                            </div>
                            <div>
                                <strong>Principal:</strong><br>
                                <span style="font-size: 18px; color: #2196F3;"><?php echo formatCurrency($loan['principal_amount']); ?></span>
                            </div>
                            <div>
                                <strong>Duration:</strong><br>
                                <?php echo $loan['duration_months']; ?> months
                            </div>
                            <div>
                                <strong>Monthly Payment:</strong><br>
                                <span style="font-size: 18px; color: #4CAF50;"><?php echo formatCurrency($loan['monthly_payment']); ?></span>
                            </div>
                        </div>
                        
                        <div style="margin-top: 15px;">
                            <strong>Purpose:</strong><br>
                            <p style="margin-top: 5px; color: #666;">
                                <?php echo nl2br(htmlspecialchars(substr($loan['purpose'], 0, 200))); ?>
                                <?php if (strlen($loan['purpose']) > 200) echo '...'; ?>
                            </p>
                        </div>
                    </div>
                    
                    <div style="margin-left: 20px; display: flex; flex-direction: column; gap: 10px;">
                        <a href="view_loan.php?id=<?php echo $loan['loan_id']; ?>" class="btn btn-primary">View Details</a>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                            <a href="approve_loan.php?id=<?php echo $loan['loan_id']; ?>" class="btn btn-success">Process Application</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="card">
            <div style="text-align: center; padding: 50px;">
                <div style="font-size: 64px; margin-bottom: 20px;">✓</div>
                <h2 style="color: #4CAF50;">All Caught Up!</h2>
                <p style="color: #666; margin-top: 10px;">There are no pending loan applications at this time.</p>
                <a href="view_loans.php" class="btn btn-secondary" style="margin-top: 20px;">View All Loans</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>