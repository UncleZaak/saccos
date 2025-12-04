<?php
/**
 * ================================================
 * LOAN CALCULATOR
 * ================================================
 * Calculate loan repayments before application
 */

require_once 'config/database.php';
checkLogin();

$conn = getDatabaseConnection();

// Get default interest rate
$default_rate_query = "SELECT setting_value FROM system_settings WHERE setting_key = 'default_interest_rate'";
$default_rate = $conn->query($default_rate_query)->fetch_assoc()['setting_value'];

$page_title = 'Loan Calculator';
include 'includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Loan Calculator</h1>
        <p>Calculate your loan repayments before applying</p>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <!-- Calculator Form -->
        <div class="card">
            <h2>Loan Details</h2>
            
            <form id="calculatorForm" onsubmit="return false;">
                <div class="form-group">
                    <label for="principal">Loan Amount (UGX)</label>
                    <input type="number" id="principal" step="1000" min="1000" value="1000000" oninput="calculateLoan()">
                </div>
                
                <div class="form-group">
                    <label for="rate">Annual Interest Rate (%)</label>
                    <input type="number" id="rate" step="0.01" min="0" value="<?php echo $default_rate; ?>" oninput="calculateLoan()">
                </div>
                
                <div class="form-group">
                    <label for="duration">Loan Duration (Months)</label>
                    <input type="number" id="duration" min="1" max="60" value="12" oninput="calculateLoan()">
                </div>
                
                <div class="form-group">
                    <label for="loan_type">Loan Type</label>
                    <select id="loan_type">
                        <option value="personal">Personal Loan</option>
                        <option value="business">Business Loan</option>
                        <option value="emergency">Emergency Loan</option>
                        <option value="development">Development Loan</option>
                    </select>
                </div>
                
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <strong>Quick Select:</strong><br>
                    <div style="display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap;">
                        <button type="button" class="btn btn-sm btn-secondary" onclick="setAmount(500000)">500K</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="setAmount(1000000)">1M</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="setAmount(2000000)">2M</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="setAmount(5000000)">5M</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="setAmount(10000000)">10M</button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Results Display -->
        <div class="card">
            <h2>Loan Summary</h2>
            
            <div id="results" style="margin-top: 20px;">
                <div style="padding: 20px; background: #E3F2FD; border-radius: 8px; margin-bottom: 15px;">
                    <div style="color: #1976D2; font-size: 14px; margin-bottom: 5px;">Principal Amount</div>
                    <div id="displayPrincipal" style="font-size: 28px; font-weight: bold; color: #1565C0;">UGX 0.00</div>
                </div>
                
                <div style="padding: 20px; background: #FFF3E0; border-radius: 8px; margin-bottom: 15px;">
                    <div style="color: #F57C00; font-size: 14px; margin-bottom: 5px;">Interest Amount</div>
                    <div id="displayInterest" style="font-size: 28px; font-weight: bold; color: #E65100;">UGX 0.00</div>
                </div>
                
                <div style="padding: 20px; background: #FCE4EC; border-radius: 8px; margin-bottom: 15px;">
                    <div style="color: #C2185B; font-size: 14px; margin-bottom: 5px;">Total Payable</div>
                    <div id="displayTotal" style="font-size: 32px; font-weight: bold; color: #880E4F;">UGX 0.00</div>
                </div>
                
                <div style="padding: 20px; background: #E8F5E9; border-radius: 8px; margin-bottom: 15px;">
                    <div style="color: #388E3C; font-size: 14px; margin-bottom: 5px;">Monthly Payment</div>
                    <div id="displayMonthly" style="font-size: 32px; font-weight: bold; color: #1B5E20;">UGX 0.00</div>
                </div>
                
                <div style="padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <table style="width: 100%; font-size: 14px;">
                        <tr>
                            <td style="padding: 8px 0; border-bottom: 1px solid #ddd;"><strong>Duration:</strong></td>
                            <td style="padding: 8px 0; border-bottom: 1px solid #ddd; text-align: right;" id="displayDuration">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; border-bottom: 1px solid #ddd;"><strong>Interest Rate:</strong></td>
                            <td style="padding: 8px 0; border-bottom: 1px solid #ddd; text-align: right;" id="displayRate">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0;"><strong>Loan Type:</strong></td>
                            <td style="padding: 8px 0; text-align: right;" id="displayType">-</td>
                        </tr>
                    </table>
                </div>
                
                <div style="margin-top: 20px; text-align: center;">
                    <a href="modules/loans/apply_loan.php" class="btn btn-success" style="width: 100%;">Apply for This Loan</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Amortization Schedule -->
    <div class="card">
        <h2>Payment Schedule</h2>
        <div id="scheduleTable" style="margin-top: 20px;"></div>
    </div>
    
    <!-- Information -->
    <div class="card">
        <h2>How Loan Interest is Calculated</h2>
        <div style="margin-top: 15px; line-height: 1.8;">
            <p><strong>Formula:</strong> Simple Interest Calculation</p>
            <p style="padding: 15px; background: #f8f9fa; border-radius: 5px; margin: 15px 0; font-family: monospace;">
                Interest = (Principal × Rate × Time) / 100<br>
                Total = Principal + Interest<br>
                Monthly Payment = Total / Duration
            </p>
            <p><strong>Example:</strong></p>
            <ul style="margin-left: 30px; margin-top: 10px;">
                <li>Principal: UGX 1,000,000</li>
                <li>Rate: 12% per year</li>
                <li>Duration: 12 months</li>
                <li>Interest = (1,000,000 × 12 × 1) / 100 = UGX 120,000</li>
                <li>Total Payable = 1,000,000 + 120,000 = UGX 1,120,000</li>
                <li>Monthly Payment = 1,120,000 / 12 = UGX 93,333.33</li>
            </ul>
        </div>
    </div>
</div>

<script>
// Calculate loan on page load
window.onload = function() {
    calculateLoan();
};

// Set quick amount
function setAmount(amount) {
    document.getElementById('principal').value = amount;
    calculateLoan();
}

// Calculate loan details
function calculateLoan() {
    var principal = parseFloat(document.getElementById('principal').value) || 0;
    var rate = parseFloat(document.getElementById('rate').value) || 0;
    var months = parseInt(document.getElementById('duration').value) || 0;
    var loanType = document.getElementById('loan_type').options[document.getElementById('loan_type').selectedIndex].text;
    
    if (principal > 0 && months > 0) {
        // Calculate interest (Simple Interest)
        var years = months / 12;
        var interest = (principal * rate * years) / 100;
        var total = principal + interest;
        var monthly = total / months;
        
        // Update display
        document.getElementById('displayPrincipal').textContent = 'UGX ' + principal.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('displayInterest').textContent = 'UGX ' + interest.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('displayTotal').textContent = 'UGX ' + total.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('displayMonthly').textContent = 'UGX ' + monthly.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('displayDuration').textContent = months + ' months';
        document.getElementById('displayRate').textContent = rate + '% per year';
        document.getElementById('displayType').textContent = loanType;
        
        // Generate payment schedule
        generateSchedule(months, monthly, total);
    }
}

// Generate amortization schedule
function generateSchedule(months, monthlyPayment, totalAmount) {
    var html = '<table class="data-table">';
    html += '<thead><tr><th>Month</th><th>Payment</th><th>Balance</th><th>Status</th></tr></thead>';
    html += '<tbody>';
    
    var balance = totalAmount;
    
    for (var i = 1; i <= months; i++) {
        balance -= monthlyPayment;
        if (balance < 0) balance = 0;
        
        html += '<tr>';
        html += '<td><strong>Month ' + i + '</strong></td>';
        html += '<td style="text-align: right;">UGX ' + monthlyPayment.toLocaleString('en-US', {minimumFractionDigits: 2}) + '</td>';
        html += '<td style="text-align: right;">UGX ' + balance.toLocaleString('en-US', {minimumFractionDigits: 2}) + '</td>';
        html += '<td>' + (balance == 0 ? '<span class="badge badge-success">Cleared</span>' : '<span class="badge badge-warning">Pending</span>') + '</td>';
        html += '</tr>';
    }
    
    html += '</tbody></table>';
    
    document.getElementById('scheduleTable').innerHTML = html;
}
</script>

<?php
include 'includes/footer.php';
closeDatabaseConnection($conn);
?>