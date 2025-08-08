<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

// Handle task deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $task_id = $_GET['delete'];
    
    $stmt = $conn->prepare("DELETE FROM tasks WHERE task_id = ?");
    $stmt->bind_param("i", $task_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Task deleted successfully";
    } else {
        $_SESSION['error'] = "Error deleting task";
    }
    
    header("Location: tasks.php");
    exit();
}

// Build the base query
$query = "
    SELECT t.*, 
           u1.full_name as assigned_to_name, 
           u2.full_name as assigned_by_name 
    FROM tasks t
    JOIN users u1 ON t.assigned_to = u1.user_id
    JOIN users u2 ON t.assigned_by = u2.user_id
";

// Initialize where clauses and parameters
$where = [];
$params = [];
$types = '';

// Add filters if they exist
if (!empty($_GET['status'])) {
    $where[] = "t.status = ?";
    $params[] = $_GET['status'];
    $types .= 's';
}

if (!empty($_GET['assigned_to'])) {
    $where[] = "t.assigned_to = ?";
    $params[] = $_GET['assigned_to'];
    $types .= 'i';
}

if (!empty($_GET['assigned_by'])) {
    $where[] = "t.assigned_by = ?";
    $params[] = $_GET['assigned_by'];
    $types .= 'i';
}

if (!empty($_GET['room_number'])) {
    $where[] = "t.room_number LIKE ?";
    $params[] = '%' . $_GET['room_number'] . '%';
    $types .= 's';
}

if (!empty($_GET['date_from'])) {
    $where[] = "t.date_reported >= ?";
    $params[] = $_GET['date_from'];
    $types .= 's';
}

if (!empty($_GET['date_to'])) {
    $where[] = "t.date_reported <= ?";
    $params[] = $_GET['date_to'];
    $types .= 's';
}

// Add search term if it exists
if (!empty($_GET['search'])) {
    $search = $_GET['search'];
    $where[] = "(t.task_detail LIKE ? OR t.room_number LIKE ? OR u1.full_name LIKE ? OR u2.full_name LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%"]);
    $types .= 'ssss';
}

// Complete the query
if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}
$query .= " ORDER BY t.date_reported DESC";

// Prepare and execute the query
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$tasks = $stmt->get_result();
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <div class="content">
        <div class="page-header">
            <h2>Manage Tasks</h2>
            <a href="add_task.php" class="btn btn-primary">Add New Task</a>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <div class="search-filter-container">
            <div class="search-box">
                <form method="GET" action="tasks.php">
                    <div class="search-input-group">
                        <input type="text" name="search" placeholder="Search tasks..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Search</button>
                    </div>
                </form>
            </div>
            
            <div class="filters">
                <form method="GET" action="tasks.php">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="Pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="In Progress" <?php echo (isset($_GET['status']) && $_GET['status'] == 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                                <option value="Completed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="assigned_to">Assigned To</label>
                            <select id="assigned_to" name="assigned_to">
                                <option value="">All Users</option>
                                <?php
                                $users_stmt = $conn->query("SELECT user_id, full_name FROM users ORDER BY full_name");
                                while ($user = $users_stmt->fetch_assoc()):
                                ?>
                                <option value="<?php echo $user['user_id']; ?>" <?php echo (isset($_GET['assigned_to']) && $_GET['assigned_to'] == $user['user_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['full_name']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="assigned_by">Assigned By</label>
                            <select id="assigned_by" name="assigned_by">
                                <option value="">All Users</option>
                                <?php
                                $users_stmt->data_seek(0); // Reset pointer to reuse the same result set
                                while ($user = $users_stmt->fetch_assoc()):
                                ?>
                                <option value="<?php echo $user['user_id']; ?>" <?php echo (isset($_GET['assigned_by']) && $_GET['assigned_by'] == $user['user_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['full_name']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="room_number">Room Number</label>
                            <input type="text" id="room_number" name="room_number" placeholder="Room number" value="<?php echo isset($_GET['room_number']) ? htmlspecialchars($_GET['room_number']) : ''; ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label for="date_from">From Date</label>
                            <input type="date" id="date_from" name="date_from" value="<?php echo isset($_GET['date_from']) ? htmlspecialchars($_GET['date_from']) : ''; ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label for="date_to">To Date</label>
                            <input type="date" id="date_to" name="date_to" value="<?php echo isset($_GET['date_to']) ? htmlspecialchars($_GET['date_to']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="tasks.php" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="task-table">
                <thead>
                    <tr>
                        <th>Task ID</th>
                        <th>Room No</th>
                        <th>Task Detail</th>
                        <th>Assigned To</th>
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
                            <td><?php echo htmlspecialchars($task['room_number']); ?></td>
                            <td><?php echo htmlspecialchars(substr($task['task_detail'], 0, 50)); ?><?php echo strlen($task['task_detail']) > 50 ? '...' : ''; ?></td>
                            <td><?php echo htmlspecialchars($task['assigned_to_name']); ?></td>
                            <td><?php echo htmlspecialchars($task['assigned_by_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($task['date_reported'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo strtolower(str_replace(' ', '-', $task['status'])); ?>">
                                    <?php echo $task['status']; ?>
                                </span>
                            </td>
                            <td class="actions">
                                <a href="edit_task.php?id=<?php echo $task['task_id']; ?>" class="btn-action btn-edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="tasks.php?delete=<?php echo $task['task_id']; ?>" class="btn-action btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this task?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="no-results">No tasks found matching your criteria</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <style>
        .content {
            padding: 25px;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        h2 {
            color: #333;
            margin: 0;
            font-size: 24px;
        }
        
        .btn {
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-primary {
            background-color: #4a67d6;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #3a56c6;
        }
        
        .btn-secondary {
            background-color: #f0f0f0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background-color: #e0e0e0;
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .search-filter-container {
            margin-bottom: 25px;
        }
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .search-input-group {
            display: flex;
            max-width: 600px;
        }
        
        .search-box input {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 4px 0 0 4px;
            flex: 1;
            font-size: 14px;
            border-right: none;
        }
        
        .btn-search {
            padding: 10px 20px;
            background-color: #4a67d6;
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            transition: all 0.3s;
        }
        
        .btn-search:hover {
            background-color: #3a56c6;
        }
        
        .filters {
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .filter-row {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .filter-group {
            flex: 1;
            min-width: 0;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
            font-size: 14px;
        }
        
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            background-color: white;
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .table-responsive {
            overflow-x: auto;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            background-color: white;
        }
        
        .task-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        .task-table th {
            background-color: #f5f5f5;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #eee;
        }
        
        .task-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        
        .task-table tr:hover td {
            background-color: #f9f9f9;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-badge.pending {
            background-color: #ffebee;
            color: #c62828;
        }
        
        .status-badge.in-progress {
            background-color: #fff8e1;
            color: #ff8f00;
        }
        
        .status-badge.completed {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        .actions {
            white-space: nowrap;
        }
        
        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 4px;
            color: white;
            text-decoration: none;
            margin-right: 5px;
            transition: all 0.2s;
        }
        
        .btn-edit {
            background-color: #2196F3;
        }
        
        .btn-edit:hover {
            background-color: #0b7dda;
            transform: translateY(-1px);
        }
        
        .btn-delete {
            background-color: #f44336;
        }
        
        .btn-delete:hover {
            background-color: #da190b;
            transform: translateY(-1px);
        }
        
        .no-results {
            text-align: center;
            padding: 30px;
            color: #777;
            font-style: italic;
        }

        @media (max-width: 768px) {
            .filter-row {
                flex-direction: column;
                gap: 15px;
            }
            
            .search-input-group {
                flex-direction: column;
            }
            
            .search-box input {
                border-radius: 4px;
                border-right: 1px solid #ddd;
                margin-bottom: 5px;
            }
            
            .btn-search {
                border-radius: 4px;
                width: 100%;
            }
        }
    </style>

<?php include '../includes/footer.php'; ?>