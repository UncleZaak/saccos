<?php
/**
 * ================================================
 * VIEW LOAN DETAILS
 * ================================================
 * Display complete loan information and payment history
 */

require_once '../../config/database.php';
checkLogin();

$conn = getDatabaseConnection();

// Get loan ID from URL
$loan_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($loan_id <= 0) {
    header('Location: view_loans.php?error=Invalid loan ID');
    exit();
}

// Get loan details with member info
$loan_query = "
    SELECT l.*, 
           m.member_number, m.first_name, m.last_name, m.phone, m.email,
           u1.full_name as approved_by_name,
           u2.full_name as disbursed_by_name
    FROM loans l
    JOIN members m ON l.member_id = m.member_id
    LEFT JOIN users u1 ON l.approved_by = u1.user_id
    LEFT JOIN users u2 ON l.disbursed_by = u2.user_id
    WHERE l.loan_id = ?
";
$stmt = $conn->prepare($loan_query);
$stmt->bind_param("i", $loan_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: view_loans.php?error=Loan not found');
    exit();
}

$loan = $result->fetch_assoc();
$stmt->close();

// Get payment history
$payments_query = "
    SELECT lp.*, u.full_name as processed_by_name
    FROM loan_payments lp
    JOIN users u ON lp.processed_by = u.user_id
    WHERE lp.loan_id = ?
    ORDER BY lp.payment_date DESC
";
$payments_stmt = $conn->prepare($payments_query);
$payments_stmt->bind_param("i", $loan_id);
$payments_stmt->execute();
$payments = $payments_stmt->get_result();

// Calculate payment statistics
$total_paid = $loan['amount_paid'];
$remaining_balance = $loan['balance'];
$payment_progress = ($loan['total_payable'] > 0) ? ($total_paid / $loan['total_payable']) * 100 : 0;

$page_title = 'Loan Details';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Loan Details</h1>
        <p>Loan Number: <strong><?php echo htmlspecialchars($loan['loan_number']); ?></strong></p>
    </div>
    
    <!-- Loan Status Badge -->
    <div style="text-align: center; margin-bottom: 30px;">
        <?php
        $status_colors = [
            'pending' => 'background: #FF9800;',
            'approved' => 'background: #2196F3;',
            'disbursed' => 'background: #9C27B0;',
            'active' => 'background: #4CAF50;',
            'completed' => 'background: #4CAF50;',
            'defaulted' => 'background: #f44336;',
            'rejected' => 'background: #f44336;'
        ];
        $status_color = $status_colors[$loan['status']] ?? 'background: #666;';
        ?>
        <div style="display: inline-block; padding: 15px 40px; <?php echo $status_color; ?> color: white; border-radius: 50px; font-size: 20px; font-weight: bold;">
            Status: <?php echo ucfirst($loan['status']); ?>
        </div>
    </div>
    
    <!-- Payment Progress Bar -->
    <?php if ($loan['status'] == 'active' || $loan['status'] == 'disbursed' || $loan['status'] == 'completed'): ?>
    <div class="card">
        <h2>Payment Progress</h2>
        <div style="margin-top: 20px;">
            <div style="background: #f0f0f0; border-radius: 10px; height: 40px; overflow: hidden;">
                <div style="background: linear-gradient(90deg, #4CAF50, #8BC34A); height: 100%; width: <?php echo $payment_progress; ?>%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; transition: width 0.3s;">
                    <?php echo number_format($payment_progress, 1); ?>%
                </div>
            </div>
            <div style="display: flex; justify-content: space-between; margin-top: 10px; color: #666;">
                <span>Paid: <?php echo formatCurrency($total_paid); ?></span>
                <span>Remaining: <?php echo formatCurrency($remaining_balance); ?></span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Member Information -->
    <div class="card">
        <h2>Member Information</h2>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
            <div>
                <strong>Member Name:</strong><br>
                <a href="../members/view_member.php?id=<?php echo $loan['member_id']; ?>" style="color: #667eea; text-decoration: none;">
                    <?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?>
                </a>
            </div>
            <div>
                <strong>Member Number:</strong><br>
                <?php echo htmlspecialchars($loan['member_number']); ?>
            </div>
            <div>
                <strong>Phone:</strong><br>
                <?php echo htmlspecialchars($loan['phone']); ?>
            </div>
            <div>
                <strong>Email:</strong><br>
                <?php echo htmlspecialchars($loan['email'] ?? 'Not provided'); ?>
            </div>
        </div>
    </div>
    
    <!-- Loan Details -->
    <div class="card">
        <h2>Loan Information</h2>
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-top: 20px;">
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Total Payable:</strong><br>
                <span style="font-size: 20px; color: #f44336;"><?php echo formatCurrency($loan['total_payable']); ?></span>
            </div>
        </div>
        
        <div style="margin-top: 20px;">
            <strong>Loan Purpose:</strong><br>
            <p style="margin-top: 10px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <?php echo nl2br(htmlspecialchars($loan['purpose'])); ?>
            </p>
        </div>
    </div>
    
    <!-- Important Dates -->
    <div class="card">
        <h2>Important Dates</h2>
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 20px; margin-top: 20px;">
            <div>
                <strong>Application Date:</strong><br>
                <?php echo formatDate($loan['application_date']); ?>
            </div>
            <div>
                <strong>Approval Date:</strong><br>
                <?php echo $loan['approval_date'] ? formatDate($loan['approval_date']) : 'Not yet approved'; ?>
            </div>
            <div>
                <strong>Disbursement Date:</strong><br>
                <?php echo $loan['disbursement_date'] ? formatDate($loan['disbursement_date']) : 'Not yet disbursed'; ?>
            </div>
            <div>
                <strong>Due Date:</strong><br>
                <strong style="color: #f44336;"><?php echo formatDate($loan['due_date']); ?></strong>
            </div>
        </div>
        
        <?php if ($loan['approved_by_name'] || $loan['disbursed_by_name']): ?>
        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
            <?php if ($loan['approved_by_name']): ?>
                <p><strong>Approved By:</strong> <?php echo htmlspecialchars($loan['approved_by_name']); ?></p>
            <?php endif; ?>
            <?php if ($loan['disbursed_by_name']): ?>
                <p><strong>Disbursed By:</strong> <?php echo htmlspecialchars($loan['disbursed_by_name']); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Payment History -->
    <div class="card">
        <h2>Payment History</h2>
        
        <?php if ($payments->num_rows > 0): ?>
            <table class="data-table" style="margin-top: 20px;">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receipt No.</th>
                        <th>Amount Paid</th>
                        <th>Principal</th>
                        <th>Interest</th>
                        <th>Penalty</th>
                        <th>Balance After</th>
                        <th>Method</th>
                        <th>Processed By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($payment = $payments->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo formatDate($payment['payment_date']); ?></td>
                            <td><strong><?php echo htmlspecialchars($payment['receipt_number']); ?></strong></td>
                            <td style="text-align: right;">
                                <strong style="color: #4CAF50;"><?php echo formatCurrency($payment['payment_amount']); ?></strong>
                            </td>
                            <td style="text-align: right;"><?php echo formatCurrency($payment['principal_paid']); ?></td>
                            <td style="text-align: right;"><?php echo formatCurrency($payment['interest_paid']); ?></td>
                            <td style="text-align: right;"><?php echo formatCurrency($payment['penalty_paid']); ?></td>
                            <td style="text-align: right;">
                                <strong style="color: <?php echo $payment['balance_after'] > 0 ? '#f44336' : '#4CAF50'; ?>">
                                    <?php echo formatCurrency($payment['balance_after']); ?>
                                </strong>
                            </td>
                            <td>
                                <span class="badge badge-info">
                                    <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($payment['processed_by_name']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #f8f9fa; font-weight: bold;">
                        <td colspan="2" style="text-align: right;">Totals:</td>
                        <td style="text-align: right; color: #4CAF50;"><?php echo formatCurrency($total_paid); ?></td>
                        <td colspan="3"></td>
                        <td style="text-align: right; color: #f44336;"><?php echo formatCurrency($remaining_balance); ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        <?php else: ?>
            <div style="text-align: center; padding: 30px; color: #666;">
                No payments recorded yet
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Action Buttons -->
    <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: center;">
        <?php if ($loan['status'] == 'active' || $loan['status'] == 'disbursed'): ?>
            <a href="../payments/record_payment.php?loan=<?php echo $loan_id; ?>" class="btn btn-success">Record Payment</a>
        <?php endif; ?>
        
        <?php if ($loan['status'] == 'pending' && $_SESSION['role'] == 'admin'): ?>
            <a href="approve_loan.php?id=<?php echo $loan_id; ?>" class="btn btn-primary">Approve/Reject Loan</a>
        <?php endif; ?>
        
        <button onclick="window.print()" class="btn btn-secondary">Print Details</button>
        <a href="view_loans.php" class="btn btn-secondary">← Back to Loans</a>
    </div>
</div>

<style media="print">
    .navbar, .btn, button { display: none !important; }
    .card { box-shadow: none; border: 1px solid #ddd; page-break-inside: avoid; }
</style>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>; border-radius: 5px;">
                <strong>Loan Type:</strong><br>
                <span style="font-size: 18px;"><?php echo ucfirst($loan['loan_type']); ?></span>
            </div>
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Principal Amount:</strong><br>
                <span style="font-size: 20px; color: #2196F3;"><?php echo formatCurrency($loan['principal_amount']); ?></span>
            </div>
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Interest Rate:</strong><br>
                <span style="font-size: 20px; color: #FF9800;"><?php echo $loan['interest_rate']; ?>%</span>
            </div>
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Duration:</strong><br>
                <span style="font-size: 20px; color: #9C27B0;"><?php echo $loan['duration_months']; ?> months</span>
            </div>
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Monthly Payment:</strong><br>
                <span style="font-size: 20px; color: #4CAF50;"><?php echo formatCurrency($loan['monthly_payment']); ?></span>
            </div>
            <div style="padding: 15px; background: #f8f9fa ; border-radius: 5px;">
                <strong>Interest Amount:</strong><br>
                <span style="font-size: 20px; color: #FF5722;"><?php echo formatCurrency($loan['interest_amount']); ?></span>
            </div>
        </div>
    </div>

    <!-- Important Dates -->
    <div class="card">
        <h2>Important Dates</h2>
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 20px; margin-top: 20px;">
            <div>
                <strong>Application Date:</strong><br>
                <?php echo formatDate($loan['application_date']); ?>
            </div>
            <div>
                <strong>Approval Date:</strong><br>
                <?php echo $loan['approval_date'] ? formatDate($loan['approval_date']) : 'Not yet approved'; ?>
            </div>
            <div>
                <strong>Disbursement Date:</strong><br>
                <?php echo $loan['disbursement_date'] ? formatDate($loan['disbursement_date']) : 'Not yet disbursed'; ?>
            </div>
            <div>
                <strong>Due Date:</strong><br>
                <strong style="color: #f44336;"><?php echo formatDate($loan['due_date']); ?></strong>
            </div>
        </div>
        
        <?php if ($loan['approved_by_name'] || $loan['disbursed_by_name']): ?>
        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
            <?php if ($loan['approved_by_name']): ?>
                <p><strong>Approved By:</strong> <?php echo htmlspecialchars($loan['approved_by_name']); ?></p>
            <?php endif; ?>
            <?php if ($loan['disbursed_by_name']): ?>
                <p><strong>Disbursed By:</strong> <?php echo htmlspecialchars($loan['disbursed_by_name']); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Payment History -->
    <div class="card">
        <h2>Payment History</h2>
        
        <?php if ($payments->num_rows > 0): ?>
            <table class="data-table" style="margin-top: 20px;">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receipt No.</th>
                        <th>Amount Paid</th>
                        <th>Principal</th>
                        <th>Interest</th>
                        <th>Penalty</th>
                        <th>Balance After</th>
                        <th>Method</th>
                        <th>Processed By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($payment = $payments->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo formatDate($payment['payment_date']); ?></td>
                            <td><strong><?php echo htmlspecialchars($payment['receipt_number']); ?></strong></td>
                            <td style="text-align: right;">
                                <strong style="color: #4CAF50;"><?php echo formatCurrency($payment['payment_amount']); ?></strong>
                            </td>
                            <td style="text-align: right;"><?php echo formatCurrency($payment['principal_paid']); ?></td>
                            <td style="text-align: right;"><?php echo formatCurrency($payment['interest_paid']); ?></td>
                            <td style="text-align: right;"><?php echo formatCurrency($payment['penalty_paid']); ?></td>
                            <td style="text-align: right;">
                                <strong style="color: <?php echo $payment['balance_after'] > 0 ? '#f44336' : '#4CAF50'; ?>">
                                    <?php echo formatCurrency($payment['balance_after']); ?>
                                </strong>
                            </td>
                            <td>
                                <span class="badge badge-info">
                                    <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($payment['processed_by_name']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #f8f9fa; font-weight: bold;">
                        <td colspan="2" style="text-align: right;">Totals:</td>
                        <td style="text-align: right; color: #4CAF50;"><?php echo formatCurrency($total_paid); ?></td>
                        <td colspan="3"></td>
                        <td style="text-align: right; color: #f44336;"><?php echo formatCurrency($remaining_balance); ?></td>
                        <td colspan="2"></td>   
                    </tr>
                </tfoot>
            </table>
        <?php else: ?>
            <div style="text-align: center; padding: 30px; color: #666;">
                No payments recorded yet
            </div>
        <?php endif; ?>
    </div>

    <!-- Action Buttons -->
    <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: center;">
        <?php if ($loan['status'] == 'active' || $loan['status'] == 'disbursed'): ?>
            <a href="../payments/record_payment.php?loan=<?php echo $loan_id; ?>" class="btn btn-success">Record Payment</a>
        <?php endif; ?>
        
        <?php if ($loan['status'] == 'pending' && $_SESSION['role'] == 'admin'): ?>
            <a href="approve_loan.php?id=<?php echo $loan_id; ?>" class="btn btn-primary">Approve/Reject Loan</a>
        <?php endif; ?>
        
        <button onclick="window.print()" class="btn btn-secondary">Print Details</button>
        <a href="view_loans.php" class="btn btn-secondary">← Back to Loans</a>
    </div>
</div>
<style media="print">
    .navbar, .btn, button { display: none !important; }
    .card { box-shadow: none; border: 1px solid #ddd; page-break-inside: avoid; }   
</style>
<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>
<div class="container">
    <div class="page-header">
        <h1>Loan Details</h1>
        <p>Loan Number: <strong><?php echo htmlspecialchars($loan['loan_number']); ?></strong></p>
    </div>
    
    <!-- Loan Status Badge -->
    <div style="text-align: center; margin-bottom: 30px;">
        <?php
        $status_colors = [
            'pending' => 'background: #FF9800;',
            'approved' => 'background: #2196F3;',
            'disbursed' => 'background: #9C27B0;',
            'active' => 'background: #4CAF50;',
            'completed' => 'background: #4CAF50;',
            'defaulted' => 'background: #f44336;',
            'rejected' => 'background: #f44336;'
        ];
        $status_color = $status_colors[$loan['status']] ?? 'background: #666;';
        ?>
        <div style="display: inline-block; padding: 15px 40px; <?php echo $status_color; ?> color: white; border-radius: 50px; font-size: 20px; font-weight: bold;">
            Status: <?php echo ucfirst($loan['status']); ?>
        </div>
    </div>
    
    <!-- Payment Progress Bar -->
    <?php if ($loan['status'] == 'active' || $loan['status'] == 'disbursed' || $loan['status'] == 'completed'): ?>
    <div class="card">
        <h2>Payment Progress</h2>
        <div style="margin-top: 20px;">
            <div style="background: #f0f0f0; border-radius: 10px; height: 40px; overflow: hidden;">
                <div style="background: linear-gradient(90deg, #4CAF50, #8BC34A); height: 100%; width: <?php echo $payment_progress; ?>%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; transition: width 0.3s;">
                    <?php echo number_format($payment_progress, 1); ?>%
                </div>
            </div>
            <div style="display: flex; justify-content: space-between; margin-top: 10px; color: #666;">
                <span>Paid: <?php echo formatCurrency($total_paid); ?></span>
                <span>Remaining: <?php echo formatCurrency($remaining_balance); ?></span>   
            </div>
        </div>
    </div>
    <?php endif; ?>