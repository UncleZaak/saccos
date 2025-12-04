<?php
/**
 * ================================================
 * LOANS REPORT
 * ================================================
 * Generate comprehensive loans reports
 */

require_once '../../config/database.php';
checkLogin();

$conn = getDatabaseConnection();

// Get date range from form or use current month
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build WHERE clause
$where_clause = "WHERE l.application_date BETWEEN '$start_date' AND '$end_date'";
if (!empty($status_filter)) {
    $where_clause .= " AND l.status = '$status_filter'";
}

// Get loans summary statistics
$summary_query = "
    SELECT 
        COUNT(*) as total_loans,
        SUM(principal_amount) as total_principal,
        SUM(amount_paid) as total_paid,
        SUM(balance) as total_outstanding,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
        COUNT(CASE WHEN status = 'active' OR status = 'disbursed' THEN 1 END) as active_count,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
        COUNT(CASE WHEN status = 'defaulted' THEN 1 END) as defaulted_count
    FROM loans l
    $where_clause
";
$summary = $conn->query($summary_query)->fetch_assoc();

// Get detailed loans list
$loans_query = "
    SELECT l.*, m.member_number, m.first_name, m.last_name
    FROM loans l
    JOIN members m ON l.member_id = m.member_id
    $where_clause
    ORDER BY l.application_date DESC
";
$loans = $conn->query($loans_query);

$page_title = 'Loans Report';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Loans Report</h1>
        <p>Comprehensive loan portfolio analysis</p>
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
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="defaulted" <?php echo $status_filter == 'defaulted' ? 'selected' : ''; ?>>Defaulted</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">Generate Report</button>
                <button type="button" class="btn btn-secondary" onclick="window.print()">Print Report</button>
                <button type="button" class="btn btn-success" onclick="exportToCSV()">Export CSV</button>
            </div>
        </form>
        
        <!-- Summary Statistics -->
        <div class="stats-grid" style="margin-bottom: 30px;">
            <div class="stat-card">
                <div class="stat-icon" style="background: #2196F3;">📊</div>
                <div class="stat-content">
                    <h3><?php echo number_format($summary['total_loans']); ?></h3>
                    <p>Total Loans</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #4CAF50;">💰</div>
                <div class="stat-content">
                    <h3><?php echo formatCurrency($summary['total_principal']); ?></h3>
                    <p>Total Disbursed</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #9C27B0;">💳</div>
                <div class="stat-content">
                    <h3><?php echo formatCurrency($summary['total_paid']); ?></h3>
                    <p>Total Collected</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #f44336;">⚠️</div>
                <div class="stat-content">
                    <h3><?php echo formatCurrency($summary['total_outstanding']); ?></h3>
                    <p>Outstanding Balance</p>
                </div>
            </div>
        </div>
        
        <!-- Status Breakdown -->
        <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px; margin-bottom: 30px;">
            <div style="padding: 15px; background: #FFF3CD; border-radius: 8px; text-align: center;">
                <div style="font-size: 28px; font-weight: bold; color: #856404;"><?php echo $summary['pending_count']; ?></div>
                <div style="color: #856404;">Pending</div>
            </div>
            <div style="padding: 15px; background: #D1ECF1; border-radius: 8px; text-align: center;">
                <div style="font-size: 28px; font-weight: bold; color: #0C5460;"><?php echo $summary['approved_count']; ?></div>
                <div style="color: #0C5460;">Approved</div>
            </div>
            <div style="padding: 15px; background: #CCE5FF; border-radius: 8px; text-align: center;">
                <div style="font-size: 28px; font-weight: bold; color: #004085;"><?php echo $summary['active_count']; ?></div>
                <div style="color: #004085;">Active</div>
            </div>
            <div style="padding: 15px; background: #D4EDDA; border-radius: 8px; text-align: center;">
                <div style="font-size: 28px; font-weight: bold; color: #155724;"><?php echo $summary['completed_count']; ?></div>
                <div style="color: #155724;">Completed</div>
            </div>
            <div style="padding: 15px; background: #F8D7DA; border-radius: 8px; text-align: center;">
                <div style="font-size: 28px; font-weight: bold; color: #721C24;"><?php echo $summary['defaulted_count']; ?></div>
                <div style="color: #721C24;">Defaulted</div>
            </div>
        </div>
        
        <h2>Detailed Loans List (<?php echo formatDate($start_date); ?> to <?php echo formatDate($end_date); ?>)</h2>
        
        <!-- Loans Table -->
        <div style="overflow-x: auto;">
            <table class="data-table" id="reportTable">
                <thead>
                    <tr>
                        <th>Loan No.</th>
                        <th>Member</th>
                        <th>Type</th>
                        <th>Principal</th>
                        <th>Total Payable</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Application Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($loans->num_rows > 0): ?>
                        <?php while ($loan = $loans->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($loan['loan_number']); ?></td>
                                <td><?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?></td>
                                <td><?php echo ucfirst($loan['loan_type']); ?></td>
                                <td style="text-align: right;"><?php echo formatCurrency($loan['principal_amount']); ?></td>
                                <td style="text-align: right;"><?php echo formatCurrency($loan['total_payable']); ?></td>
                                <td style="text-align: right; color: #4CAF50;"><?php echo formatCurrency($loan['amount_paid']); ?></td>
                                <td style="text-align: right;">
                                    <strong style="color: <?php echo $loan['balance'] > 0 ? '#f44336' : '#4CAF50'; ?>">
                                        <?php echo formatCurrency($loan['balance']); ?>
                                    </strong>
                                </td>
                                <td><?php echo $loan['duration_months']; ?> months</td>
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
                                <td><?php echo formatDate($loan['application_date']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 30px;">
                                No loans found for the selected period
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #f8f9fa; font-weight: bold;">
                        <td colspan="3" style="text-align: right;">Totals:</td>
                        <td style="text-align: right;"><?php echo formatCurrency($summary['total_principal']); ?></td>
                        <td></td>
                        <td style="text-align: right; color: #4CAF50;"><?php echo formatCurrency($summary['total_paid']); ?></td>
                        <td style="text-align: right; color: #f44336;"><?php echo formatCurrency($summary['total_outstanding']); ?></td>
                        <td colspan="3"></td>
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
            var data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, '').replace(/"/g, '""');
            row.push('"' + data + '"');
        }
        
        csv.push(row.join(","));
    }
    
    var csvFile = new Blob([csv.join("\n")], { type: "text/csv" });
    var downloadLink = document.createElement("a");
    downloadLink.download = "loans_report_<?php echo $start_date; ?>_to_<?php echo $end_date; ?>.csv";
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