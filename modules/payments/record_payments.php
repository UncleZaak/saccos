<?php
/**
 * ================================================
 * RECORD LOAN PAYMENT
 * ================================================
 * This page records loan repayments
 */

require_once '../../config/database.php';
// checkLogin();

$conn = getDatabaseConnection();
$message = '';
$error = '';

// Get active loans
$loans_query = "
    SELECT l.loan_id, l.loan_number, l.principal_amount, l.balance, l.monthly_payment,
           m.member_number, m.first_name, m.last_name
    FROM loans l
    JOIN members m ON l.member_id = m.member_id
    WHERE l.status IN ('active', 'disbursed') AND l.balance > 0
    ORDER BY m.first_name, m.last_name
";
$loans_result = $conn->query($loans_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $loan_id = intval($_POST['loan_id']);
    $payment_amount = floatval($_POST['payment_amount']);
    $payment_date = sanitizeInput($conn, $_POST['payment_date']);
    $payment_method = sanitizeInput($conn, $_POST['payment_method']);
    $notes = sanitizeInput($conn, $_POST['notes']);
    
    // Validate inputs
    if ($loan_id <= 0 || $payment_amount <= 0) {
        $error = 'Please select a loan and enter a valid payment amount';
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Get loan details
            $loan_query = "SELECT balance, principal_amount, interest_rate, duration_months, total_payable FROM loans WHERE loan_id = ?";
            $loan_stmt = $conn->prepare($loan_query);
            $loan_stmt->bind_param("i", $loan_id);
            $loan_stmt->execute();
            $loan_result = $loan_stmt->get_result();
            $loan = $loan_result->fetch_assoc();
            $loan_stmt->close();
            
            $current_balance = $loan['balance'];
            
            // Check if payment exceeds balance
            if ($payment_amount > $current_balance) {
                throw new Exception('Payment amount cannot exceed loan balance');
            }
            
            // Calculate principal and interest portions
            // Simple calculation: proportional split based on original loan structure
            $total_payable = $loan['total_payable'];
            $principal_amount = $loan['principal_amount'];
            $interest_portion_rate = ($total_payable - $principal_amount) / $total_payable;
            
            $interest_paid = $payment_amount * $interest_portion_rate;
            $principal_paid = $payment_amount - $interest_paid;
            
            // Calculate new balance
            $new_balance = $current_balance - $payment_amount;
            
            // Update loan balance and amount paid
            $update_loan = "UPDATE loans SET balance = ?, amount_paid = amount_paid + ? WHERE loan_id = ?";
            $update_stmt = $conn->prepare($update_loan);
            $update_stmt->bind_param("ddi", $new_balance, $payment_amount, $loan_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            // If loan is fully paid, mark as completed
            if ($new_balance <= 0.01) {
                $complete_stmt = $conn->prepare("UPDATE loans SET status = 'completed' WHERE loan_id = ?");
                $complete_stmt->bind_param("i", $loan_id);
                $complete_stmt->execute();
                $complete_stmt->close();
            }
            
            // Generate receipt number
            $receipt_number = generateReceiptNumber('LN');
            
            // Record payment
            $insert_payment = "
                INSERT INTO loan_payments 
                (loan_id, payment_amount, principal_paid, interest_paid, balance_before, balance_after, 
                 payment_date, payment_method, receipt_number, processed_by, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $payment_stmt = $conn->prepare($insert_payment);
            $payment_stmt->bind_param("iddddsssis", $loan_id, $payment_amount, $principal_paid, $interest_paid, 
                                      $current_balance, $new_balance, $payment_date, $payment_method, 
                                      $receipt_number, $_SESSION['user_id'], $notes);
            $payment_stmt->execute();
            $payment_id = $conn->insert_id;
            $payment_stmt->close();
            
            // Log this action
            logAudit($conn, $_SESSION['user_id'], 'Loan Payment', 'loan_payments', $payment_id, 
                    "Loan payment of " . formatCurrency($payment_amount) . " - Receipt: $receipt_number");
            
            // Commit transaction
            $conn->commit();
            
            $message = "Payment recorded successfully! Receipt Number: $receipt_number";
            
            // Redirect
            header("Location: view_payments.php?success=Payment recorded - Receipt: $receipt_number");
            exit();
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $error = 'Error recording payment: ' . $e->getMessage();
        }
    }
}

$page_title = 'Record Loan Payment';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Record Loan Payment</h1>
        <p>Process loan repayment from a member</p>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($message): ?>
        <?php echo showSuccess($message); ?>
    <?php endif; ?>
    
    <div class="card">
        <form method="POST" action="" id="paymentForm">
            <div class="form-group">
                <label for="loan_id">Select Loan *</label>
                <select id="loan_id" name="loan_id" required onchange="updateLoanInfo()">
                    <option value="">-- Select Loan --</option>
                    <?php while ($loan = $loans_result->fetch_assoc()): ?>
                        <option value="<?php echo $loan['loan_id']; ?>" 
                                data-balance="<?php echo $loan['balance']; ?>"
                                data-monthly="<?php echo $loan['monthly_payment']; ?>"
                                data-loan-number="<?php echo $loan['loan_number']; ?>">
                            <?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name'] . ' - ' . $loan['loan_number']); ?>
                            (Balance: <?php echo formatCurrency($loan['balance']); ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <!-- Loan Information Display -->
            <div id="loanInfo" style="display: none; padding: 15px; background: #f8f9fa; border-radius: 5px; margin-bottom: 20px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                    <div>
                        <strong>Loan Number:</strong><br>
                        <span id="displayLoanNumber">-</span>
                    </div>
                    <div>
                        <strong>Outstanding Balance:</strong><br>
                        <span id="displayBalance" style="color: #f44336; font-size: 18px; font-weight: bold;">UGX 0.00</span>
                    </div>
                    <div>
                        <strong>Monthly Payment:</strong><br>
                        <span id="displayMonthly" style="color: #4CAF50; font-size: 18px; font-weight: bold;">UGX 0.00</span>
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="payment_amount">Payment Amount (UGX) *</label>
                    <input type="number" id="payment_amount" name="payment_amount" step="0.01" min="0.01" required placeholder="0.00">
                    <button type="button" class="btn btn-sm btn-secondary" onclick="setMonthlyAmount()" style="margin-top: 10px;">Use Monthly Amount</button>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="setFullBalance()" style="margin-top: 10px;">Pay Full Balance</button>
                </div>
                
                <div class="form-group">
                    <label for="payment_date">Payment Date *</label>
                    <input type="date" id="payment_date" name="payment_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="payment_method">Payment Method *</label>
                <select id="payment_method" name="payment_method" required>
                    <option value="cash">Cash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="mobile_money">Mobile Money</option>
                    <option value="check">Check</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="notes">Notes/Reference</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Optional payment notes or reference number"></textarea>
            </div>
            
            <div style="margin-top: 30px; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-success">Record Payment</button>
                <button type="reset" class="btn btn-secondary">Clear Form</button>
                <a href="view_payments.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
var currentBalance = 0;
var monthlyPayment = 0;

// Update loan information when loan is selected
function updateLoanInfo() {
    var select = document.getElementById('loan_id');
    var selectedOption = select.options[select.selectedIndex];
    var loanInfo = document.getElementById('loanInfo');
    
    if (select.value) {
        currentBalance = parseFloat(selectedOption.getAttribute('data-balance'));
        monthlyPayment = parseFloat(selectedOption.getAttribute('data-monthly'));
        var loanNumber = selectedOption.getAttribute('data-loan-number');
        
        document.getElementById('displayLoanNumber').textContent = loanNumber;
        document.getElementById('displayBalance').textContent = 'UGX ' + currentBalance.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('displayMonthly').textContent = 'UGX ' + monthlyPayment.toLocaleString('en-US', {minimumFractionDigits: 2});
        
        loanInfo.style.display = 'block';
    } else {
        loanInfo.style.display = 'none';
    }
}

// Set monthly payment amount
function setMonthlyAmount() {
    if (monthlyPayment > 0) {
        document.getElementById('payment_amount').value = monthlyPayment.toFixed(2);
    }
}

// Set full balance amount
function setFullBalance() {
    if (currentBalance > 0) {
        document.getElementById('payment_amount').value = currentBalance.toFixed(2);
    }
}
</script>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>