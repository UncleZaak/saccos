<?php
/**
 * ================================================
 * ADD NEW MEMBER
 * ================================================
 * This page allows adding new members to the SACCO
 */

require_once '../../config/database.php';
// checkLogin();

$conn = getDatabaseConnection();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize form data
    $first_name = sanitizeInput($conn, $_POST['first_name']);
    $last_name = sanitizeInput($conn, $_POST['last_name']);
    $id_number = sanitizeInput($conn, $_POST['id_number']);
    $phone = sanitizeInput($conn, $_POST['phone']);
    $email = sanitizeInput($conn, $_POST['email']);
    $address = sanitizeInput($conn, $_POST['address']);
    $date_of_birth = sanitizeInput($conn, $_POST['date_of_birth']);
    $gender = sanitizeInput($conn, $_POST['gender']);
    $occupation = sanitizeInput($conn, $_POST['occupation']);
    $registration_date = sanitizeInput($conn, $_POST['registration_date']);
    
    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($id_number) || empty($phone) || empty($registration_date)) {
        $error = 'Please fill in all required fields';
    } else {
        // Check if ID number already exists
        $check_stmt = $conn->prepare("SELECT member_id FROM members WHERE id_number = ?");
        $check_stmt->bind_param("s", $id_number);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = 'A member with this ID number already exists';
        } else {
            // Generate unique member number
            $member_number = generateMemberNumber($conn);
            
            // Insert new member
            $stmt = $conn->prepare("INSERT INTO members (member_number, first_name, last_name, id_number, phone, email, address, date_of_birth, gender, occupation, registration_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssssssi", $member_number, $first_name, $last_name, $id_number, $phone, $email, $address, $date_of_birth, $gender, $occupation, $registration_date, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $member_id = $conn->insert_id;
                
                // Create a savings account for the new member
                $account_number = generateAccountNumber($conn);
                $account_stmt = $conn->prepare("INSERT INTO savings_accounts (member_id, account_number, opening_date) VALUES (?, ?, ?)");
                $account_stmt->bind_param("iss", $member_id, $account_number, $registration_date);
                $account_stmt->execute();
                $account_stmt->close();
                
                // Log this action
                logAudit($conn, $_SESSION['user_id'], 'Member Added', 'members', $member_id, "Added new member: $first_name $last_name");
                
                $message = "Member successfully added! Member Number: $member_number";
                
                // Clear form by redirecting
                header("Location: view_members.php?success=Member added successfully");
                exit();
            } else {
                $error = 'Error adding member: ' . $conn->error;
            }
            
            $stmt->close();
        }
        
        $check_stmt->close();
    }
}

$page_title = 'Add New Member';
include '../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Add New Member</h1>
        <p>Register a new member to the SACCO</p>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($message): ?>
        <?php echo showSuccess($message); ?>
    <?php endif; ?>
    
    <div class="card">
        <form method="POST" action="">
            <h2>Personal Information</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input type="text" id="first_name" name="first_name" required value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="last_name">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" required value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="id_number">ID/Passport Number *</label>
                    <input type="text" id="id_number" name="id_number" required value="<?php echo isset($_POST['id_number']) ? htmlspecialchars($_POST['id_number']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="date_of_birth">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo isset($_POST['date_of_birth']) ? htmlspecialchars($_POST['date_of_birth']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender">
                        <option value="">Select Gender</option>
                        <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="occupation">Occupation</label>
                    <input type="text" id="occupation" name="occupation" value="<?php echo isset($_POST['occupation']) ? htmlspecialchars($_POST['occupation']) : ''; ?>">
                </div>
            </div>
            
            <h2 style="margin-top: 30px;">Contact Information</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="address">Physical Address</label>
                <textarea id="address" name="address" rows="3"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
            </div>
            
            <h2 style="margin-top: 30px;">Registration Details</h2>
            
            <div class="form-group">
                <label for="registration_date">Registration Date *</label>
                <input type="date" id="registration_date" name="registration_date" required value="<?php echo isset($_POST['registration_date']) ? htmlspecialchars($_POST['registration_date']) : date('Y-m-d'); ?>">
            </div>
            
            <div style="margin-top: 30px; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary">Add Member</button>
                <a href="view_members.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php
include '../../includes/footer.php';
closeDatabaseConnection($conn);
?>