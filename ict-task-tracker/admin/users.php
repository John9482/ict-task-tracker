<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

// Handle user deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    // Check if user exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        // Prevent deleting admin user
        if ($user['is_admin']) {
            $_SESSION['error'] = "Cannot delete admin user";
        } else {
            // Delete user
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "User deleted successfully";
            } else {
                $_SESSION['error'] = "Error deleting user";
            }
        }
    } else {
        $_SESSION['error'] = "User not found";
    }
    
    header("Location: users.php");
    exit();
}

// Get all users
$stmt = $conn->prepare("SELECT * FROM users ORDER BY is_admin DESC, full_name ASC");
$stmt->execute();
$users = $stmt->get_result();
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <div class="content">
        <div class="page-header">
            <h2>Manage Users</h2>
            <a href="add_user.php" class="btn btn-primary">Add New User</a>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $user['user_id']; ?></td>
                        <td><?php echo $user['full_name']; ?></td>
                        <td><?php echo $user['email']; ?></td>
                        <td><?php echo $user['phone_number']; ?></td>
                        <td><?php echo date('d M Y', strtotime($user['start_date'])); ?></td>
                        <td><?php echo $user['end_date'] ? date('d M Y', strtotime($user['end_date'])) : 'N/A'; ?></td>
                        <td>
                            <span class="role-badge <?php echo $user['is_admin'] ? 'admin' : 'user'; ?>">
                                <?php echo $user['is_admin'] ? 'Admin' : 'User'; ?>
                            </span>
                        </td>
                        <td class="actions">
                            <a href="edit_user.php?id=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-edit">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <?php if (!$user['is_admin']): ?>
                                <a href="users.php?delete=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-delete" onclick="return confirm('Are you sure you want to delete this user?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>