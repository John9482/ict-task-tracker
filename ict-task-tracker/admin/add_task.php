<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

$error = '';
$success = '';

// Get all users for assignment
$users_stmt = $conn->query("SELECT user_id, full_name FROM users WHERE is_admin = FALSE ORDER BY full_name");
$users = $users_stmt->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $room_number = trim($_POST['room_number']);
    $task_detail = trim($_POST['task_detail']);
    $assigned_to = trim($_POST['assigned_to']);
    $date_reported = trim($_POST['date_reported']);
    $status = trim($_POST['status']);
    $assigned_by = getUserId();
    
    // Validation
    if (empty($room_number) || empty($task_detail) || empty($assigned_to) || empty($date_reported) || empty($status)) {
        $error = "All fields are required";
    } else {
        // Insert task
        $stmt = $conn->prepare("INSERT INTO tasks (room_number, task_detail, assigned_to, assigned_by, date_reported, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisss", $room_number, $task_detail, $assigned_to, $assigned_by, $date_reported, $status);
        
        if ($stmt->execute()) {
            $task_id = $stmt->insert_id;
            
            // Create notification for assigned user
            $message = "New task assigned to you: " . substr($task_detail, 0, 50) . "...";
            $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            $notif_stmt->bind_param("is", $assigned_to, $message);
            $notif_stmt->execute();
            
            $success = "Task added successfully!";
            header("refresh:2;url=tasks.php");
        } else {
            $error = "Error adding task. Please try again.";
        }
    }
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <div class="content">
        <h2>Add New Task</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php else: ?>
            <form method="POST" action="add_task.php">
                <div class="form-group">
                    <label for="room_number">Room Number</label>
                    <input type="text" id="room_number" name="room_number" required>
                </div>
                
                <div class="form-group">
                    <label for="task_detail">Task Details</label>
                    <textarea id="task_detail" name="task_detail" rows="4" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="assigned_to">Assigned To</label>
                    <select id="assigned_to" name="assigned_to" required>
                        <option value="">Select User</option>
                        <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['user_id']; ?>"><?php echo $user['full_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date_reported">Date Reported</label>
                    <input type="date" id="date_reported" name="date_reported" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Add Task</button>
                    <a href="tasks.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>

<?php include '../includes/footer.php'; ?>