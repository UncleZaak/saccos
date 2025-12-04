<?php
/**
 * ================================================
 * VIEW ALL MEMBERS
 * ================================================
 * Display list of all SACCO members with search
 */

require_once '../../config/database.php';
// checkLogin();

$conn = getDatabaseConnection();

// Handle search
$search = '';
$where_clause = "WHERE 1=1";
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = sanitizeInput($conn, $_GET['search']);
    $where_clause .= " AND (member_number LIKE '%$search%' OR first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR phone LIKE '%$search%' OR id_number LIKE '%$search%')";
}

// Handle status filter
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = sanitizeInput($conn, $_GET['status']);
    $where_clause .= " AND status = '$status'";
}

// Get all members
$sql = "SELECT m.*, u.full_name as created_by_name 
        FROM members m
        LEFT JOIN users u ON m.created_by = u.user_id
        $where_clause
        ORDER BY m.created_at DESC";
$result = $conn->query($sql);

$page_title = 'View Members';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>All Members</h1>
        <p>Manage SACCO members</p>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
        <?php echo showSuccess($_GET['success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_GET['error'])): ?>
        <?php echo showError($_GET['error']); ?>
    <?php endif; ?>
    
    <div class="card">
        <!-- Search and Filter Form -->
        <form method="GET" action="" style="margin-bottom: 20px;">
            <div style="display: flex; gap: 10px; align-items: end;">
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                    <label for="search">Search Members</label>
                    <input type="text" id="search" name="search" placeholder="Search by name, number, phone, or ID..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group" style="width: 200px; margin-bottom: 0;">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All Status</option>
                        <option value="active" <?php echo (isset($_GET['status']) && $_GET['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo (isset($_GET['status']) && $_GET['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        <option value="suspended" <?php echo (isset($_GET['status']) && $_GET['status'] == 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="view_members.php" class="btn btn-secondary">Clear</a>
                <a href="add_member.php" class="btn btn-success">+ Add Member</a>
            </div>
        </form>
        
        <!-- Members Table -->
        <div style="overflow-x: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Member No.</th>
                        <th>Name</th>
                        <th>ID Number</th>
                        <th>Phone</th>
                        <th>Registration Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($member = $result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($member['member_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($member['id_number']); ?></td>
                                <td><?php echo htmlspecialchars($member['phone']); ?></td>
                                <td><?php echo formatDate($member['registration_date']); ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'badge-success';
                                    if ($member['status'] == 'inactive') $badge_class = 'badge-warning';
                                    if ($member['status'] == 'suspended') $badge_class = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo ucfirst($member['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view_member.php?id=<?php echo $member['member_id']; ?>" class="btn btn-sm btn-primary">View</a>
                                    <a href="edit_member.php?id=<?php echo $member['member_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px;">
                                No members found. <a href="add_member.php">Add your first member</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top: 20px; text-align: center; color: #666;">
            Total Members: <strong><?php echo $result->num_rows; ?></strong>
        </div>
    </div>
</div>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>