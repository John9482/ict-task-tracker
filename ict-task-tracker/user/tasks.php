<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireLogin();

$user_id = getUserId();

// Handle status update
if (isset($_POST['update_status'])) {
    $task_id = $_POST['task_id'];
    $status = $_POST['status'];
    $remarks = $_POST['remarks'];
    
    $stmt = $conn->prepare("UPDATE tasks SET status = ?, remarks = ? WHERE task_id = ? AND assigned_to = ?");
    $stmt->bind_param("ssii", $status, $remarks, $task_id, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Task status updated successfully";
        
        // If task is marked as completed, update issue_solved and date_solved
        if ($status == 'Completed') {
            $update_stmt = $conn->prepare("UPDATE tasks SET issue_solved = 'Yes', date_solved = CURDATE() WHERE task_id = ?");
            $update_stmt->bind_param("i", $task_id);
            $update_stmt->execute();
            
            // Create notification for admin
            $task_stmt = $conn->prepare("SELECT assigned_by, task_detail FROM tasks WHERE task_id = ?");
            $task_stmt->bind_param("i", $task_id);
            $task_stmt->execute();
            $task_result = $task_stmt->get_result();
            
            if ($task_result->num_rows == 1) {
                $task = $task_result->fetch_assoc();
                $message = "Task marked as completed: " . substr($task['task_detail'], 0, 50) . "...";
                
                $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $notif_stmt->bind_param("is", $task['assigned_by'], $message);
                $notif_stmt->execute();
            }
        }
    } else {
        $_SESSION['error'] = "Error updating task status";
    }
    
    header("Location: tasks.php");
    exit();
}

// Get all tasks for the user with filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

$query = "
    SELECT t.*, u.full_name as assigned_by_name 
    FROM tasks t
    JOIN users u ON t.assigned_by = u.user_id
    WHERE t.assigned_to = ?
";

$params = array($user_id);
$types = "i";

if (!empty($status_filter)) {
    $query .= " AND t.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($date_from)) {
    $query .= " AND t.date_reported >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $query .= " AND t.date_reported <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$query .= " ORDER BY t.date_reported DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$tasks = $stmt->get_result();
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <div class="content">
        <h2>My Tasks</h2>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <div class="filters">
            <form method="GET" action="tasks.php">
                <div class="filter-group">
                    <label for="status">Status:</label>
                    <select id="status" name="status">
                        <option value="">All</option>
                        <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="In Progress" <?php echo $status_filter == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="Completed" <?php echo $status_filter == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="date_from">From:</label>
                    <input type="date" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                
                <div class="filter-group">
                    <label for="date_to">To:</label>
                    <input type="date" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                
                <button type="submit" class="btn btn-filter">Filter</button>
                <a href="tasks.php" class="btn btn-reset">Reset</a>
            </form>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Task ID</th>
                        <th>Room No</th>
                        <th>Task Detail</th>
                        <th>Assigned By</th>
                        <th>Date Reported</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($tasks->num_rows > 0): ?>
                        <?php while ($task = $tasks->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $task['task_id']; ?></td>
                            <td><?php echo $task['room_number']; ?></td>
                            <td><?php echo substr($task['task_detail'], 0, 30) . '...'; ?></td>
                            <td><?php echo $task['assigned_by_name']; ?></td>
                            <td><?php echo date('d M Y', strtotime($task['date_reported'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo strtolower(str_replace(' ', '-', $task['status'])); ?>">
                                    <?php echo $task['status']; ?>
                                </span>
                            </td>
                            <td class="actions">
                                <a href="view_task.php?id=<?php echo $task['task_id']; ?>" class="btn btn-sm btn-view">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <button class="btn btn-sm btn-update" onclick="openStatusModal(<?php echo $task['task_id']; ?>, '<?php echo $task['status']; ?>')">
                                    <i class="fas fa-edit"></i> Update
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-tasks">No tasks found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeStatusModal()">&times;</span>
            <h3>Update Task Status</h3>
            <form method="POST" action="tasks.php">
                <input type="hidden" id="modal_task_id" name="task_id">
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="modal_status" name="status" required>
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="remarks">Remarks</label>
                    <textarea id="modal_remarks" name="remarks" rows="3"></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Get the modal
        const modal = document.getElementById('statusModal');
        
        // Function to open modal and set current values
        function openStatusModal(task_id, current_status) {
            document.getElementById('modal_task_id').value = task_id;
            document.getElementById('modal_status').value = current_status;
            modal.style.display = 'block';
        }
        
        // Function to close modal
        function closeStatusModal() {
            modal.style.display = 'none';
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            if (event.target == modal) {
                closeStatusModal();
            }
        }
    </script>

<?php include '../includes/footer.php'; ?>