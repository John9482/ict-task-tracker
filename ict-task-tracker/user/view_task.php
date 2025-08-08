<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireLogin();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: tasks.php");
    exit();
}

$task_id = $_GET['id'];
$user_id = getUserId();

// Get task details
$stmt = $conn->prepare("
    SELECT t.*, u1.full_name as assigned_to_name, u2.full_name as assigned_by_name 
    FROM tasks t
    JOIN users u1 ON t.assigned_to = u1.user_id
    JOIN users u2 ON t.assigned_by = u2.user_id
    WHERE t.task_id = ? AND t.assigned_to = ?
");
$stmt->bind_param("ii", $task_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows != 1) {
    header("Location: tasks.php");
    exit();
}

$task = $result->fetch_assoc();
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <div class="content">
        <h2>Task Details</h2>
        
        <div class="task-details">
            <div class="detail-row">
                <span class="detail-label">Task ID:</span>
                <span class="detail-value"><?php echo $task['task_id']; ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Room Number:</span>
                <span class="detail-value"><?php echo $task['room_number']; ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Task Detail:</span>
                <span class="detail-value"><?php echo $task['task_detail']; ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Assigned To:</span>
                <span class="detail-value"><?php echo $task['assigned_to_name']; ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Assigned By:</span>
                <span class="detail-value"><?php echo $task['assigned_by_name']; ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Date Reported:</span>
                <span class="detail-value"><?php echo date('d M Y', strtotime($task['date_reported'])); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Status:</span>
                <span class="detail-value">
                    <span class="status-badge <?php echo strtolower(str_replace(' ', '-', $task['status'])); ?>">
                        <?php echo $task['status']; ?>
                    </span>
                </span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Issue Solved:</span>
                <span class="detail-value"><?php echo $task['issue_solved']; ?></span>
            </div>
            
            <?php if ($task['date_solved']): ?>
            <div class="detail-row">
                <span class="detail-label">Date Solved:</span>
                <span class="detail-value"><?php echo date('d M Y', strtotime($task['date_solved'])); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($task['remarks']): ?>
            <div class="detail-row">
                <span class="detail-label">Remarks:</span>
                <span class="detail-value"><?php echo $task['remarks']; ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="task-actions">
            <a href="tasks.php" class="btn btn-secondary">Back to Tasks</a>
            <button class="btn btn-primary" onclick="openStatusModal(<?php echo $task['task_id']; ?>, '<?php echo $task['status']; ?>')">
                Update Status
            </button>
        </div>
    </div>
    
    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeStatusModal()">&times;</span>
            <h3>Update Task Status</h3>
            <form method="POST" action="tasks.php">
                <input type="hidden" name="task_id" value="<?php echo $task['task_id']; ?>">
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="Pending" <?php echo $task['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="In Progress" <?php echo $task['status'] == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="Completed" <?php echo $task['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="remarks">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="3"><?php echo htmlspecialchars($task['remarks']); ?></textarea>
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
        
        // Function to open modal
        function openStatusModal(task_id, current_status) {
            document.getElementById('status').value = current_status;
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