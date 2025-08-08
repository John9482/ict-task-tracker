<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: users.php");
    exit();
}

$user_id = $_GET['id'];
$error = '';
$success = '';

// Get user data
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows != 1) {
    header("Location: users.php");
    exit();
}

$user = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone_number = trim($_POST['phone_number']);
    $start_date = trim($_POST['start_date']);
    $end_date = !empty($_POST['end_date']) ? trim($_POST['end_date']) : null;
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    
    // Check if password is being changed
    $change_password = !empty($_POST['password']);
    
    // Validation
    if (empty($full_name) || empty($email) || empty($phone_number) || empty($start_date)) {
        $error = "All fields except end date are required";
    } elseif ($change_password && $_POST['password'] !== $_POST['confirm_password']) {
        $error = "Passwords do not match";
    } elseif ($change_password && strlen($_POST['password']) < 8) {
        $error = "Password must be at least 8 characters long";
    } else {
        // Check if email exists (excluding current user)
        $stmt = $conn->prepare("SELECT email FROM users WHERE email = ? AND user_id != ?");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error = "Email already exists";
        } else {
            if ($change_password) {
                // Update with password
                $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone_number = ?, password = ?, start_date = ?, end_date = ?, is_admin = ? WHERE user_id = ?");
                $stmt->bind_param("ssssssii", $full_name, $email, $phone_number, $hashed_password, $start_date, $end_date, $is_admin, $user_id);
            } else {
                // Update without password
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone_number = ?, start_date = ?, end_date = ?, is_admin = ? WHERE user_id = ?");
                $stmt->bind_param("sssssii", $full_name, $email, $phone_number, $start_date, $end_date, $is_admin, $user_id);
            }
            
            if ($stmt->execute()) {
                $success = "User updated successfully!";
                header("refresh:2;url=users.php");
            } else {
                $error = "Error updating user. Please try again.";
            }
        }
    }
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <div class="content">
        <h2>Edit User: <?php echo $user['full_name']; ?></h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php else: ?>
            <form method="POST" action="edit_user.php?id=<?php echo $user_id; ?>">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="phone_number">Phone Number</label>
                    <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password">New Password (Leave blank to keep current)</label>
                    <input type="password" id="password" name="password">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password">
                </div>
                
                <div class="form-group">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo $user['start_date']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="end_date">End Date (Optional)</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo $user['end_date']; ?>">
                </div>
                
                <div class="form-group checkbox">
                    <input type="checkbox" id="is_admin" name="is_admin" <?php echo $user['is_admin'] ? 'checked' : ''; ?>>
                    <label for="is_admin">Admin User</label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update User</button>
                    <a href="users.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>

<?php include '../includes/footer.php'; ?>