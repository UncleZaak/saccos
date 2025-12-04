<?php
/**
 * ================================================
 * APPROVE AND DISBURSE LOAN
 * ================================================
 * Admin-only page to approve pending loans
 */

require_once '../../config/database.php';
// checkAdmin(); // Only admins can approve loans

$conn = getDatabaseConnection();
$message = '';
$error = '';

// Get loan ID from URL
$loan_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($loan_id <= 0) {
    header('Location: view_loans.php?error=Invalid loan ID');
    exit();
}

// Get loan details
$loan_query = "
    SELECT l.*, m.member_number, m.first_name, m.last_name, m.phone, m.email
    FROM loans l
    JOIN members m ON l.member_id = m.member_id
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'approve') {
        // Approve the loan
        $approval_date = date('Y-m-d');
        $approved_by = $_SESSION['user_id'];
        
        $approve_stmt = $conn->prepare("UPDATE loans SET status = 'approved', approval_date = ?, approved_by = ? WHERE loan_id = ?");
        $approve_stmt->bind_param("sii", $approval_date, $approved_by, $loan_id);
        
        if ($approve_stmt->execute()) {
            logAudit($conn, $_SESSION['user_id'], 'Loan Approved', 'loans', $loan_id, "Approved loan: " . $loan['loan_number']);
            $message = "Loan approved successfully!";
        } else {
            $error = "Error approving loan: " . $conn->error;
        }
        $approve_stmt->close();
        
    } elseif ($action == 'disburse') {
        // Disburse the loan
        $disbursement_date = sanitizeInput($conn, $_POST['disbursement_date']);
        $disbursed_by = $_SESSION['user_id'];
        
        $disburse_stmt = $conn->prepare("UPDATE loans SET status = 'active', disbursement_date = ?, disbursed_by = ? WHERE loan_id = ?");
        $disburse_stmt->bind_param("sii", $disbursement_date, $disbursed_by, $loan_id);
        
        if ($disburse_stmt->execute()) {
            logAudit($conn, $_SESSION['user_id'], 'Loan Disbursed', 'loans', $loan_id, "Disbursed loan: " . $loan['loan_number'] . " - " . formatCurrency($loan['principal_amount']));
            
            header("Location: view_loans.php?success=Loan disbursed successfully");
            exit();
        } else {
            $error = "Error disbursing loan: " . $conn->error;
        }
        $disburse_stmt->close();
        
    } elseif ($action == 'reject') {
        $rejection_reason = sanitizeInput($conn, $_POST['rejection_reason']);
        
        $reject_stmt = $conn->prepare("UPDATE loans SET status = 'rejected' WHERE loan_id = ?");
        $reject_stmt->bind_param("i", $loan_id);
        
        if ($reject_stmt->execute()) {
            logAudit($conn, $_SESSION['user_id'], 'Loan Rejected', 'loans', $loan_id, "Rejected loan: " . $loan['loan_number'] . " - Reason: $rejection_reason");
            
            header("Location: view_loans.php?success=Loan rejected");
            exit();
        } else {
            $error = "Error rejecting loan: " . $conn->error;
        }
        $reject_stmt->close();
    }
    
    // Refresh loan data
    $stmt = $conn->prepare($loan_query);
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $loan = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$page_title = 'Approve Loan';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Loan Approval</h1>
        <p>Review and approve loan application</p>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($message): ?>
        <?php echo showSuccess($message); ?>
    <?php endif; ?>
    
    <!-- Loan Details Card -->
    <div class="card">
        <h2>Loan Details</h2>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
            <div>
                <strong>Loan Number:</strong><br>
                <span style="font-size: 18px; color: #667eea;"><?php echo htmlspecialchars($loan['loan_number']); ?></span>
            </div>
            <div>
                <strong>Application Date:</strong><br>
                <?php echo formatDate($loan['application_date']); ?>
            </div>
            <div>
                <strong>Member Name:</strong><br>
                <?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?>
            </div>
            <div>
                <strong>Member Number:</strong><br>
                <?php echo htmlspecialchars($loan['member_number']); ?>
            </div>
            <div>
                <strong>Loan Type:</strong><br>
                <?php echo ucfirst($loan['loan_type']); ?>
            </div>
            <div>
                <strong>Status:</strong><br>
                <span class="badge badge-warning"><?php echo ucfirst($loan['status']); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Loan Financial Details -->
    <div class="card">
        <h2>Financial Details</h2>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-top: 20px;">
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Principal Amount:</strong><br>
                <span style="font-size: 24px; color: #2196F3;"><?php echo formatCurrency($loan['principal_amount']); ?></span>
            </div>
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Interest Rate:</strong><br>
                <span style="font-size: 24px; color: #FF9800;"><?php echo $loan['interest_rate']; ?>% per year</span>
            </div>
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Duration:</strong><br>
                <span style="font-size: 24px; color: #4CAF50;"><?php echo $loan['duration_months']; ?> months</span>
            </div>
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Monthly Payment:</strong><br>
                <span style="font-size: 24px; color: #9C27B0;"><?php echo formatCurrency($loan['monthly_payment']); ?></span>
            </div>
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Total Payable:</strong><br>
                <span style="font-size: 24px; color: #f44336;"><?php echo formatCurrency($loan['total_payable']); ?></span>
            </div>
            <div style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <strong>Due Date:</strong><br>
                <span style="font-size: 18px;"><?php echo formatDate($loan['due_date']); ?></span>
            </div>
        </div>
        
        <div style="margin-top: 20px;">
            <strong>Loan Purpose:</strong><br>
            <p style="margin-top: 10px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <?php echo nl2br(htmlspecialchars($loan['purpose'])); ?>
            </p>
        </div>
    </div>
    
    <!-- Action Forms -->
    <?php if ($loan['status'] == 'pending'): ?>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <!-- Approve Form -->
            <div class="card">
                <h2 style="color: #4CAF50;">Approve Loan</h2>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="approve">
                    <p>Click below to approve this loan application. After approval, you can disburse the funds.</p>
                    <button type="submit" class="btn btn-success" style="margin-top: 20px; width: 100%;">
                        ✓ Approve Loan
                    </button>
                </form>
            </div>
            
            <!-- Reject Form -->
            <div class="card">
                <h2 style="color: #f44336;">Reject Loan</h2>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="reject">
                    <div class="form-group">
                        <label for="rejection_reason">Reason for Rejection *</label>
                        <textarea id="rejection_reason" name="rejection_reason" rows="3" required placeholder="Enter reason for rejecting this loan"></textarea>
                    </div>
                    <button type="submit" class="btn btn-danger" style="width: 100%;">
                        ✗ Reject Loan
                    </button>
                </form>
            </div>
        </div>
    <?php elseif ($loan['status'] == 'approved'): ?>
        <!-- Disburse Form -->
        <div class="card">
            <h2 style="color: #2196F3;">Disburse Loan</h2>
            <p>This loan has been approved. Enter the disbursement date to activate the loan and release funds to the member.</p>
            <form method="POST" action="" style="margin-top: 20px;">
                <input type="hidden" name="action" value="disburse">
                <div class="form-group">
                    <label for="disbursement_date">Disbursement Date *</label>
                    <input type="date" id="disbursement_date" name="disbursement_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    💰 Disburse Loan
                </button>
            </form>
        </div>
    <?php else: ?>
        <div class="card">
            <?php echo showInfo('This loan has already been processed. Status: ' . ucfirst($loan['status'])); ?>
        </div>
    <?php endif; ?>
    
    <div style="margin-top: 20px; text-align: center;">
        <a href="view_loans.php" class="btn btn-secondary">← Back to Loans</a>
    </div>
</div>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>