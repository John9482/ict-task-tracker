<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireLogin();

$user_id = getUserId();

// Get user tasks stats
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending
    FROM tasks
    WHERE assigned_to = ?
");
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get recent tasks
$tasks_stmt = $conn->prepare("
    SELECT t.task_id, t.room_number, t.task_detail, t.status, t.date_reported, u.full_name as assigned_by 
    FROM tasks t
    JOIN users u ON t.assigned_by = u.user_id
    WHERE t.assigned_to = ?
    ORDER BY t.date_reported DESC
    LIMIT 5
");
$tasks_stmt->bind_param("i", $user_id);
$tasks_stmt->execute();
$recent_tasks = $tasks_stmt->get_result();

// Get notifications
$notif_stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$notif_stmt->bind_param("i", $user_id);
$notif_stmt->execute();
$notifications = $notif_stmt->get_result();
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <div class="dashboard-content">
        <h2>User Dashboard</h2>
        
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Tasks</h3>
                <p><?php echo $stats['total_tasks']; ?></p>
                <i class="fas fa-tasks"></i>
            </div>
            
            <div class="stat-card">
                <h3>Completed</h3>
                <p><?php echo $stats['completed']; ?></p>
                <i class="fas fa-check-circle"></i>
            </div>
            
            <div class="stat-card">
                <h3>In Progress</h3>
                <p><?php echo $stats['in_progress']; ?></p>
                <i class="fas fa-spinner"></i>
            </div>
            
            <div class="stat-card">
                <h3>Pending</h3>
                <p><?php echo $stats['pending']; ?></p>
                <i class="fas fa-clock"></i>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="recent-tasks">
                <h3>Recent Tasks</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Task ID</th>
                            <th>Room No</th>
                            <th>Task Detail</th>
                            <th>Assigned By</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($task = $recent_tasks->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $task['task_id']; ?></td>
                            <td><?php echo $task['room_number']; ?></td>
                            <td><?php echo substr($task['task_detail'], 0, 30) . '...'; ?></td>
                            <td><?php echo $task['assigned_by']; ?></td>
                            <td>
                                <span class="status-badge <?php echo strtolower(str_replace(' ', '-', $task['status'])); ?>">
                                    <?php echo $task['status']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <a href="tasks.php" class="btn btn-view-all">View All Tasks</a>
            </div>
            
            <div class="notifications">
                <h3>Notifications</h3>
                <div class="notification-list">
                    <?php if ($notifications->num_rows > 0): ?>
                        <?php while ($notif = $notifications->fetch_assoc()): ?>
                        <div class="notification-item <?php echo $notif['is_read'] ? 'read' : 'unread'; ?>">
                            <p><?php echo $notif['message']; ?></p>
                            <small><?php echo date('d M Y H:i', strtotime($notif['created_at'])); ?></small>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="no-notifications">No notifications</p>
                    <?php endif; ?>
                </div>
                <form action="../includes/mark_notifications_read.php" method="POST">
                    <button type="submit" class="btn btn-mark-read">Mark All as Read</button>
                </form>
            </div>
        </div>
        
        <div class="performance-chart">
            <h3>Task Completion</h3>
            <canvas id="performanceChart"></canvas>
        </div>
    </div>

    <script>
        // Performance Chart
        const ctx = document.getElementById('performanceChart').getContext('2d');
        const performanceChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'In Progress', 'Pending'],
                datasets: [{
                    data: [
                        <?php echo $stats['completed']; ?>,
                        <?php echo $stats['in_progress']; ?>,
                        <?php echo $stats['pending']; ?>
                    ],
                    backgroundColor: [
                        '#4CAF50',
                        '#FFC107',
                        '#F44336'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    </script>

<?php include '../includes/footer.php'; ?>