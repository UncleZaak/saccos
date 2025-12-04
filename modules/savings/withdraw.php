<?php
/**
 * ================================================
 * RECORD SAVINGS WITHDRAWAL
 * ================================================
 * This page records withdrawals from member savings accounts
 */

require_once '../../config/database.php';
// checkLogin();

$conn = getDatabaseConnection();
$message = '';
$error = '';

// Get all active members with their savings accounts
$members_query = "
    SELECT m.member_id, m.member_number, m.first_name, m.last_name, 
           sa.account_id, sa.account_number, sa.balance
    FROM members m
    JOIN savings_accounts sa ON m.member_id = sa.member_id
    WHERE m.status = 'active' AND sa.status = 'active'
    ORDER BY m.first_name, m.last_name
";
$members_result = $conn->query($members_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $account_id = intval($_POST['account_id']);
    $amount = floatval($_POST['amount']);
    $transaction_date = sanitizeInput($conn, $_POST['transaction_date']);
    $description = sanitizeInput($conn, $_POST['description']);
    
    // Validate inputs
    if ($account_id <= 0 || $amount <= 0) {
        $error = 'Please select an account and enter a valid amount';
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Get current balance
            $balance_query = "SELECT balance FROM savings_accounts WHERE account_id = ?";
            $balance_stmt = $conn->prepare($balance_query);
            $balance_stmt->bind_param("i", $account_id);
            $balance_stmt->execute();
            $balance_result = $balance_stmt->get_result();
            $current_balance = $balance_result->fetch_assoc()['balance'];
            $balance_stmt->close();
            
            // Check if sufficient balance
            if ($amount > $current_balance) {
                throw new Exception('Insufficient balance for withdrawal');
            }
            
            // Calculate new balance
            $new_balance = $current_balance - $amount;
            
            // Update savings account balance
            $update_stmt = $conn->prepare("UPDATE savings_accounts SET balance = ? WHERE account_id = ?");
            $update_stmt->bind_param("di", $new_balance, $account_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            // Generate receipt number
            $receipt_number = generateReceiptNumber('WTH');
            
            // Record transaction
            $transaction_type = 'withdrawal';
            $insert_stmt = $conn->prepare("
                INSERT INTO savings_transactions 
                (account_id, transaction_type, amount, balance_before, balance_after, transaction_date, description, processed_by, receipt_number) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insert_stmt->bind_param("isdddssis", $account_id, $transaction_type, $amount, $current_balance, $new_balance, $transaction_date, $description, $_SESSION['user_id'], $receipt_number);
            $insert_stmt->execute();
            $transaction_id = $conn->insert_id;
            $insert_stmt->close();
            
            // Log this action
            logAudit($conn, $_SESSION['user_id'], 'Savings Withdrawal', 'savings_transactions', $transaction_id, "Withdrew " . formatCurrency($amount) . " - Receipt: $receipt_number");
            
            // Commit transaction
            $conn->commit();
            
            $message = "Withdrawal recorded successfully! Receipt Number: $receipt_number";
            
            // Redirect to prevent form resubmission
            header("Location: view_transactions.php?success=Withdrawal recorded - Receipt: $receipt_number");
            exit();
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $error = 'Error recording withdrawal: ' . $e->getMessage();
        }
    }
}

$page_title = 'Record Withdrawal';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Record Savings Withdrawal</h1>
        <p>Withdraw money from a member's savings account</p>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($message): ?>
        <?php echo showSuccess($message); ?>
    <?php endif; ?>
    
    <div class="card">
        <form method="POST" action="" id="withdrawalForm">
            <div class="form-group">
                <label for="account_id">Select Member/Account *</label>
                <select id="account_id" name="account_id" required onchange="updateAccountInfo()">
                    <option value="">-- Select Member --</option>
                    <?php while ($member = $members_result->fetch_assoc()): ?>
                        <option value="<?php echo $member['account_id']; ?>" 
                                data-balance="<?php echo $member['balance']; ?>"
                                data-account="<?php echo $member['account_number']; ?>">
                            <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name'] . ' (' . $member['member_number'] . ')'); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <!-- Account Information Display -->
            <div id="accountInfo" style="display: none; padding: 15px; background: #f8f9fa; border-radius: 5px; margin-bottom: 20px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <strong>Account Number:</strong><br>
                        <span id="displayAccountNumber">-</span>
                    </div>
                    <div>
                        <strong>Available Balance:</strong><br>
                        <span id="displayBalance" style="color: #28a745; font-size: 18px; font-weight: bold;">UGX 0.00</span>
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="amount">Withdrawal Amount (UGX) *</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0.01" required placeholder="0.00">
                    <small style="color: #666;">Maximum: <span id="maxAmount">0.00</span></small>
                </div>
                
                <div class="form-group">
                    <label for="transaction_date">Transaction Date *</label>
                    <input type="date" id="transaction_date" name="transaction_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Description/Notes</label>
                <textarea id="description" name="description" rows="3" placeholder="Optional notes about this withdrawal"></textarea>
            </div>
            
            <div style="margin-top: 30px; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-warning">Record Withdrawal</button>
                <button type="reset" class="btn btn-secondary">Clear Form</button>
                <a href="view_transactions.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
var currentBalance = 0;

// Update account information when member is selected
function updateAccountInfo() {
    var select = document.getElementById('account_id');
    var selectedOption = select.options[select.selectedIndex];
    var accountInfo = document.getElementById('accountInfo');
    
    if (select.value) {
        currentBalance = parseFloat(selectedOption.getAttribute('data-balance'));
        var accountNumber = selectedOption.getAttribute('data-account');
        
        document.getElementById('displayAccountNumber').textContent = accountNumber;
        document.getElementById('displayBalance').textContent = 'UGX ' + currentBalance.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        document.getElementById('maxAmount').textContent = 'UGX ' + currentBalance.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        
        // Set max attribute on amount input
        document.getElementById('amount').setAttribute('max', currentBalance);
        
        accountInfo.style.display = 'block';
    } else {
        accountInfo.style.display = 'none';
    }
}

// Validate withdrawal amount
document.getElementById('withdrawalForm').addEventListener('submit', function(e) {
    var amount = parseFloat(document.getElementById('amount').value);
    if (amount > currentBalance) {
        e.preventDefault();
        alert('Withdrawal amount cannot exceed available balance of UGX ' + currentBalance.toLocaleString('en-US', {minimumFractionDigits: 2}));
    }
});
</script>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>