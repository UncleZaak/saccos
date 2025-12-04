<?php
/**
 * ================================================
 * SAVINGS REPORT
 * ================================================
 * Generate comprehensive savings reports
 */

require_once '../../config/database.php';
// checkLogin();

$conn = getDatabaseConnection();

// Get date range from form or use current month
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Get summary statistics
$total_savings_query = "SELECT SUM(balance) as total FROM savings_accounts WHERE status = 'active'";
$total_savings = $conn->query($total_savings_query)->fetch_assoc()['total'] ?? 0;

$total_accounts_query = "SELECT COUNT(*) as total FROM savings_accounts WHERE status = 'active'";
$total_accounts = $conn->query($total_accounts_query)->fetch_assoc()['total'];

// Get transactions in date range
$transactions_query = "
    SELECT st.*, sa.account_number, m.first_name, m.last_name, m.member_number
    FROM savings_transactions st
    JOIN savings_accounts sa ON st.account_id = sa.account_id
    JOIN members m ON sa.member_id = m.member_id
    WHERE st.transaction_date BETWEEN ? AND ?
    ORDER BY st.transaction_date DESC, st.created_at DESC
";
$stmt = $conn->prepare($transactions_query);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$transactions = $stmt->get_result();

// Calculate totals for the period
$deposits_total = 0;
$withdrawals_total = 0;

$totals_query = "
    SELECT 
        SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE 0 END) as deposits,
        SUM(CASE WHEN transaction_type = 'withdrawal' THEN amount ELSE 0 END) as withdrawals
    FROM savings_transactions
    WHERE transaction_date BETWEEN ? AND ?
";
$totals_stmt = $conn->prepare($totals_query);
$totals_stmt->bind_param("ss", $start_date, $end_date);
$totals_stmt->execute();
$totals = $totals_stmt->get_result()->fetch_assoc();
$deposits_total = $totals['deposits'] ?? 0;
$withdrawals_total = $totals['withdrawals'] ?? 0;

$page_title = 'Savings Report';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Savings Report</h1>
        <p>Comprehensive savings analysis and transactions</p>
    </div>
    
    <div class="card">
        <!-- Date Filter Form -->
        <form method="GET" action="" style="margin-bottom: 30px;">
            <div style="display: flex; gap: 10px; align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="end_date">End Date</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                
                <button type="submit" class="btn btn-primary">Generate Report</button>
                <button type="button" class="btn btn-secondary" onclick="window.print()">Print Report</button>
                <button type="button" class="btn btn-success" onclick="exportToCSV()">Export CSV</button>
            </div>
        </form>
        
        <!-- Summary Statistics -->
        <div class="stats-grid" style="margin-bottom: 30px;">
            <div class="stat-card">
                <div class="stat-icon" style="background: #4CAF50;">💰</div>
                <div class="stat-content">
                    <h3><?php echo formatCurrency($total_savings); ?></h3>
                    <p>Total Savings Balance</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #2196F3;">📊</div>
                <div class="stat-content">
                    <h3><?php echo number_format($total_accounts); ?></h3>
                    <p>Active Accounts</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #4CAF50;">⬆️</div>
                <div class="stat-content">
                    <h3><?php echo formatCurrency($deposits_total); ?></h3>
                    <p>Period Deposits</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #f44336;">⬇️</div>
                <div class="stat-content">
                    <h3><?php echo formatCurrency($withdrawals_total); ?></h3>
                    <p>Period Withdrawals</p>
                </div>
            </div>
        </div>
        
        <h2>Transactions from <?php echo formatDate($start_date); ?> to <?php echo formatDate($end_date); ?></h2>
        
        <!-- Transactions Table -->
        <div style="overflow-x: auto;">
            <table class="data-table" id="reportTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receipt No.</th>
                        <th>Member</th>
                        <th>Account No.</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Balance After</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($transactions->num_rows > 0): ?>
                        <?php while ($trans = $transactions->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo formatDate($trans['transaction_date']); ?></td>
                                <td><?php echo htmlspecialchars($trans['receipt_number']); ?></td>
                                <td><?php echo htmlspecialchars($trans['first_name'] . ' ' . $trans['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($trans['account_number']); ?></td>
                                <td>
                                    <span class="badge <?php echo $trans['transaction_type'] == 'deposit' ? 'badge-success' : 'badge-warning'; ?>">
                                        <?php echo ucfirst($trans['transaction_type']); ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <strong style="color: <?php echo $trans['transaction_type'] == 'deposit' ? '#4CAF50' : '#f44336'; ?>">
                                        <?php echo formatCurrency($trans['amount']); ?>
                                    </strong>
                                </td>
                                <td style="text-align: right;"><?php echo formatCurrency($trans['balance_after']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px;">
                                No transactions found for the selected period
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #f8f9fa; font-weight: bold;">
                        <td colspan="5" style="text-align: right;">Period Totals:</td>
                        <td style="text-align: right; color: #4CAF50;">
                            Deposits: <?php echo formatCurrency($deposits_total); ?><br>
                            Withdrawals: <?php echo formatCurrency($withdrawals_total); ?>
                        </td>
                        <td style="text-align: right;">
                            Net: <?php echo formatCurrency($deposits_total - $withdrawals_total); ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
// Export table to CSV
function exportToCSV() {
    var csv = [];
    var rows = document.querySelectorAll("#reportTable tr");
    
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll("td, th");
        
        for (var j = 0; j < cols.length; j++) {
            // Get text content and escape quotes
            var data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, '').replace(/"/g, '""');
            row.push('"' + data + '"');
        }
        
        csv.push(row.join(","));
    }
    
    // Download CSV file
    var csvFile = new Blob([csv.join("\n")], { type: "text/csv" });
    var downloadLink = document.createElement("a");
    downloadLink.download = "savings_report_<?php echo $start_date; ?>_to_<?php echo $end_date; ?>.csv";
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>

<style media="print">
    .navbar, .btn, form { display: none !important; }
    .card { box-shadow: none; border: 1px solid #ddd; }
</style>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>