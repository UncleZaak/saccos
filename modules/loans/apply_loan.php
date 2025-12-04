<?php
/**
 * ================================================
 * LOAN APPLICATION
 * ================================================
 * This page handles new loan applications
 */

require_once '../../config/database.php';
// checkLogin();

$conn = getDatabaseConnection();
$message = '';
$error = '';

// Get active members
$members_query = "SELECT member_id, member_number, first_name, last_name FROM members WHERE status = 'active' ORDER BY first_name, last_name";
$members_result = $conn->query($members_query);

// Get default interest rate from settings
$settings_query = "SELECT setting_value FROM system_settings WHERE setting_key = 'default_interest_rate'";
$default_rate = $conn->query($settings_query)->fetch_assoc()['setting_value'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $member_id = intval($_POST['member_id']);
    $principal_amount = floatval($_POST['principal_amount']);
    $interest_rate = floatval($_POST['interest_rate']);
    $duration_months = intval($_POST['duration_months']);
    $loan_type = sanitizeInput($conn, $_POST['loan_type']);
    $purpose = sanitizeInput($conn, $_POST['purpose']);
    $application_date = sanitizeInput($conn, $_POST['application_date']);
    
    // Validate inputs
    if ($member_id <= 0 || $principal_amount <= 0 || $duration_months <= 0) {
        $error = 'Please fill in all required fields with valid values';
    } else {
        // Calculate loan details
        // Simple interest calculation: Total Interest = (P × R × T) / 100
        $total_interest = ($principal_amount * $interest_rate * ($duration_months / 12)) / 100;
        $total_payable = $principal_amount + $total_interest;
        $monthly_payment = $total_payable / $duration_months;
        
        // Calculate due date (application date + duration in months)
        $due_date = date('Y-m-d', strtotime($application_date . " + $duration_months months"));
        
        // Generate loan number
        $loan_number = generateLoanNumber($conn);
        
        // Insert loan application
        $stmt = $conn->prepare("
            INSERT INTO loans 
            (member_id, loan_number, loan_type, principal_amount, interest_rate, duration_months, 
             monthly_payment, total_payable, balance, application_date, due_date, purpose, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->bind_param("issddidd dsss", $member_id, $loan_number, $loan_type, $principal_amount, 
                          $interest_rate, $duration_months, $monthly_payment, $total_payable, 
                          $total_payable, $application_date, $due_date, $purpose);
        
        if ($stmt->execute()) {
            $loan_id = $conn->insert_id;
            
            // Log this action
            logAudit($conn, $_SESSION['user_id'], 'Loan Application', 'loans', $loan_id, 
                    "New loan application: $loan_number for " . formatCurrency($principal_amount));
            
            $message = "Loan application submitted successfully! Loan Number: $loan_number";
            
            // Redirect
            header("Location: view_loans.php?success=Loan application submitted - Loan No: $loan_number");
            exit();
        } else {
            $error = 'Error submitting loan application: ' . $conn->error;
        }
        
        $stmt->close();
    }
}

$page_title = 'Apply for Loan';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>New Loan Application</h1>
        <p>Submit a loan application for a member</p>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($message): ?>
        <?php echo showSuccess($message); ?>
    <?php endif; ?>
    
    <div class="card">
        <form method="POST" action="" id="loanForm">
            <h2>Member Information</h2>
            
            <div class="form-group">
                <label for="member_id">Select Member *</label>
                <select id="member_id" name="member_id" required>
                    <option value="">-- Select Member --</option>
                    <?php while ($member = $members_result->fetch_assoc()): ?>
                        <option value="<?php echo $member['member_id']; ?>">
                            <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name'] . ' (' . $member['member_number'] . ')'); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <h2 style="margin-top: 30px;">Loan Details</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="loan_type">Loan Type *</label>
                    <select id="loan_type" name="loan_type" required>
                        <option value="personal">Personal Loan</option>
                        <option value="business">Business Loan</option>
                        <option value="emergency">Emergency Loan</option>
                        <option value="development">Development Loan</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="application_date">Application Date *</label>
                    <input type="date" id="application_date" name="application_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="principal_amount">Loan Amount (UGX) *</label>
                    <input type="number" id="principal_amount" name="principal_amount" step="1000" min="1000" required placeholder="0.00" onchange="calculateLoan()">
                </div>
                
                <div class="form-group">
                    <label for="duration_months">Duration (Months) *</label>
                    <input type="number" id="duration_months" name="duration_months" min="1" max="60" required placeholder="12" onchange="calculateLoan()">
                </div>
            </div>
            
            <div class="form-group">
                <label for="interest_rate">Annual Interest Rate (%) *</label>
                <input type="number" id="interest_rate" name="interest_rate" step="0.01" min="0" required value="<?php echo $default_rate; ?>" onchange="calculateLoan()">
                <small style="color: #666;">Default rate: <?php echo $default_rate; ?>% per year</small>
            </div>
            
            <div class="form-group">
                <label for="purpose">Loan Purpose *</label>
                <textarea id="purpose" name="purpose" rows="3" required placeholder="Describe the purpose of this loan"></textarea>
            </div>
            
            <!-- Loan Calculation Display -->
            <div id="loanCalculation" style="display: none; padding: 20px; background: #f8f9fa; border-radius: 5px; margin-top: 20px;">
                <h3 style="margin-bottom: 15px; color: #333;">Loan Summary</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <strong>Principal Amount:</strong><br>
                        <span id="displayPrincipal" style="font-size: 18px;">UGX 0.00</span>
                    </div>
                    <div>
                        <strong>Interest Amount:</strong><br>
                        <span id="displayInterest" style="font-size: 18px; color: #ff9800;">UGX 0.00</span>
                    </div>
                    <div>
                        <strong>Total Payable:</strong><br>
                        <span id="displayTotal" style="font-size: 20px; color: #f44336; font-weight: bold;">UGX 0.00</span>
                    </div>
                    <div>
                        <strong>Monthly Payment:</strong><br>
                        <span id="displayMonthly" style="font-size: 20px; color: #4CAF50; font-weight: bold;">UGX 0.00</span>
                    </div>
                </div>
                <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
                    <strong>Due Date:</strong> <span id="displayDueDate">-</span>
                </div>
            </div>
            
            <div style="margin-top: 30px; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary">Submit Application</button>
                <button type="reset" class="btn btn-secondary" onclick="document.getElementById('loanCalculation').style.display='none'">Clear Form</button>
                <a href="view_loans.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
// Calculate loan details when inputs change
function calculateLoan() {
    var principal = parseFloat(document.getElementById('principal_amount').value) || 0;
    var rate = parseFloat(document.getElementById('interest_rate').value) || 0;
    var months = parseInt(document.getElementById('duration_months').value) || 0;
    var appDate = document.getElementById('application_date').value;
    
    if (principal > 0 && rate >= 0 && months > 0) {
        // Calculate interest: (P × R × T) / 100
        var years = months / 12;
        var interest = (principal * rate * years) / 100;
        var total = principal + interest;
        var monthly = total / months;
        
        // Calculate due date
        var dueDate = new Date(appDate);
        dueDate.setMonth(dueDate.getMonth() + months);
        var dueDateStr = dueDate.toLocaleDateString('en-GB', {day: '2-digit', month: 'short', year: 'numeric'});
        
        // Update display
        document.getElementById('displayPrincipal').textContent = 'UGX ' + principal.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('displayInterest').textContent = 'UGX ' + interest.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('displayTotal').textContent = 'UGX ' + total.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('displayMonthly').textContent = 'UGX ' + monthly.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('displayDueDate').textContent = dueDateStr;
        
        document.getElementById('loanCalculation').style.display = 'block';
    } else {
        document.getElementById('loanCalculation').style.display = 'none';
    }
}
</script>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>