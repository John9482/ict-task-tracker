<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: tasks.php");
    exit();
}

$task_id = $_GET['id'];
$error = '';
$success = '';

// Get task data
$stmt = $conn->prepare("
    SELECT t.*, u.full_name as assigned_to_name 
    FROM tasks t
    JOIN users u ON t.assigned_to = u.user_id
    WHERE t.task_id = ?
");
$stmt->bind_param("i", $task_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows != 1) {
    header("Location: tasks.php");
    exit();
}

$task = $result->fetch_assoc();

// Get all users for assignment
$users_stmt = $conn->query("SELECT user_id, full_name FROM users WHERE is_admin = FALSE ORDER BY full_name");
$users = $users_stmt->fetch_all(MYSQLI_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $room_number = trim($_POST['room_number']);
    $task_detail = trim($_POST['task_detail']);
    $assigned_to = trim($_POST['assigned_to']);
    $date_reported = trim($_POST['date_reported']);
    $status = trim($_POST['status']);
    $issue_solved = trim($_POST['issue_solved']);
    $date_solved = !empty($_POST['date_solved']) ? trim($_POST['date_solved']) : null;
    $remarks = !empty($_POST['remarks']) ? trim($_POST['remarks']) : null;
    
    // Validation
    if (empty($room_number) || empty($task_detail) || empty($assigned_to) || empty($date_reported) || empty($status)) {
        $error = "Required fields are missing";
    } else {
        // Update task
        $stmt = $conn->prepare("
            UPDATE tasks 
            SET room_number = ?, task_detail = ?, assigned_to = ?, date_reported = ?, 
                status = ?, issue_solved = ?, date_solved = ?, remarks = ? 
            WHERE task_id = ?
        ");
        $stmt->bind_param("ssisssssi", $room_number, $task_detail, $assigned_to, $date_reported, 
            $status, $issue_solved, $date_solved, $remarks, $task_id);
        
        if ($stmt->execute()) {
            // If task was reassigned, create notification
            if ($task['assigned_to'] != $assigned_to) {
                $message = "Task reassigned to you: " . substr($task_detail, 0, 50) . "...";
                $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $notif_stmt->bind_param("is", $assigned_to, $message);
                $notif_stmt->execute();
            }
            
            // If status changed to completed, create notification
            if ($status == 'Completed' && $task['status'] != 'Completed') {
                $message = "Task marked as completed: " . substr($task_detail, 0, 50) . "...";
                $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $notif_stmt->bind_param("is", $task['assigned_by'], $message);
                $notif_stmt->execute();
            }
            
            $success = "Task updated successfully!";
            header("refresh:2;url=tasks.php");
        } else {
            $error = "Error updating task. Please try again.";
        }
    }
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <div class="content">
        <h2>Edit Task: <?php echo $task['room_number']; ?></h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php else: ?>
            <form method="POST" action="edit_task.php?id=<?php echo $task_id; ?>">
                <div class="form-group">
                    <label for="room_number">Room Number</label>
                    <input type="text" id="room_number" name="room_number" value="<?php echo htmlspecialchars($task['room_number']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="task_detail">Task Details</label>
                    <textarea id="task_detail" name="task_detail" rows="4" required><?php echo htmlspecialchars($task['task_detail']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="assigned_to">Assigned To</label>
                    <select id="assigned_to" name="assigned_to" required>
                        <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['user_id']; ?>" <?php echo $user['user_id'] == $task['assigned_to'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user['full_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date_reported">Date Reported</label>
                    <input type="date" id="date_reported" name="date_reported" value="<?php echo $task['date_reported']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="Pending" <?php echo $task['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="In Progress" <?php echo $task['status'] == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="Completed" <?php echo $task['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="issue_solved">Issue Solved</label>
                    <select id="issue_solved" name="issue_solved" required>
                        <option value="Yes" <?php echo $task['issue_solved'] == 'Yes' ? 'selected' : ''; ?>>Yes</option>
                        <option value="No" <?php echo $task['issue_solved'] == 'No' ? 'selected' : ''; ?>>No</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date_solved">Date Solved (if applicable)</label>
                    <input type="date" id="date_solved" name="date_solved" value="<?php echo $task['date_solved']; ?>">
                </div>
                
                <div class="form-group">
                    <label for="remarks">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="3"><?php echo isset($task['remarks']) ? htmlspecialchars($task['remarks']) : ''; ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Task</button>
                    <a href="tasks.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>

<?php include '../includes/footer.php'; ?>