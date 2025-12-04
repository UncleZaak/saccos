<?php
/**
 * ================================================
 * VIEW ALL LOANS
 * ================================================
 * Display list of all loans with filtering
 */

require_once '../../config/database.php';
// checkLogin();

$conn = getDatabaseConnection();

// Handle filters
$where_clause = "WHERE 1=1";

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = sanitizeInput($conn, $_GET['status']);
    $where_clause .= " AND l.status = '$status'";
}

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = sanitizeInput($conn, $_GET['search']);
    $where_clause .= " AND (l.loan_number LIKE '%$search%' OR m.first_name LIKE '%$search%' OR m.last_name LIKE '%$search%')";
}

// Get all loans
$sql = "
    SELECT l.*, 
           m.member_number, m.first_name, m.last_name,
           u.full_name as approved_by_name
    FROM loans l
    JOIN members m ON l.member_id = m.member_id
    LEFT JOIN users u ON l.approved_by = u.user_id
    $where_clause
    ORDER BY l.application_date DESC
";
$result = $conn->query($sql);

$page_title = 'View Loans';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>All Loans</h1>
        <p>Manage loan applications and active loans</p>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
        <?php echo showSuccess($_GET['success']); ?>
    <?php endif; ?>
    
    <div class="card">
        <!-- Filter Form -->
        <form method="GET" action="" style="margin-bottom: 20px;">
            <div style="display: flex; gap: 10px; align-items: end;">
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                    <label for="search">Search Loans</label>
                    <input type="text" id="search" name="search" placeholder="Search by loan number or member name..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                </div>
                
                <div class="form-group" style="width: 200px; margin-bottom: 0;">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo (isset($_GET['status']) && $_GET['status'] == 'approved') ? 'selected' : ''; ?>>Approved</option>
                        <option value="disbursed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'disbursed') ? 'selected' : ''; ?>>Disbursed</option>
                        <option value="active" <?php echo (isset($_GET['status']) && $_GET['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="completed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                        <option value="defaulted" <?php echo (isset($_GET['status']) && $_GET['status'] == 'defaulted') ? 'selected' : ''; ?>>Defaulted</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="view_loans.php" class="btn btn-secondary">Clear</a>
                <a href="apply_loan.php" class="btn btn-success">+ New Loan</a>
            </div>
        </form>
        
        <!-- Loans Table -->
        <div style="overflow-x: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Loan No.</th>
                        <th>Member</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Balance</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($loan = $result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($loan['loan_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?></td>
                                <td><?php echo ucfirst($loan['loan_type']); ?></td>
                                <td><?php echo formatCurrency($loan['principal_amount']); ?></td>
                                <td>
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
                                        'disbursed' => 'badge-primary',
                                        'active' => 'badge-primary',
                                        'completed' => 'badge-success',
                                        'defaulted' => 'badge-danger',
                                        'rejected' => 'badge-danger'
                                    ];
                                    $badge_class = $badge_map[$loan['status']] ?? 'badge-info';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo ucfirst($loan['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view_loan.php?id=<?php echo $loan['loan_id']; ?>" class="btn btn-sm btn-primary">View</a>
                                    <?php if ($loan['status'] == 'pending' && $_SESSION['role'] == 'admin'): ?>
                                        <a href="approve_loan.php?id=<?php echo $loan['loan_id']; ?>" class="btn btn-sm btn-success">Approve</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 30px;">
                                No loans found. <a href="apply_loan.php">Create a new loan application</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top: 20px; text-align: center; color: #666;">
            Total Loans: <strong><?php echo $result->num_rows; ?></strong>
        </div>
    </div>
</div>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>