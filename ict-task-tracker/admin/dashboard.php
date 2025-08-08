<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <div class="dashboard-content">
        <h2>Admin Dashboard</h2>
        
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Users</h3>
                <p>
                    <?php 
                    $stmt = $conn->query("SELECT COUNT(*) as count FROM users");
                    echo $stmt->fetch_assoc()['count'];
                    ?>
                </p>
                <i class="fas fa-users"></i>
            </div>
            
            <div class="stat-card">
                <h3>Total Tasks</h3>
                <p>
                    <?php 
                    $stmt = $conn->query("SELECT COUNT(*) as count FROM tasks");
                    echo $stmt->fetch_assoc()['count'];
                    ?>
                </p>
                <i class="fas fa-tasks"></i>
            </div>
            
            <div class="stat-card">
                <h3>Pending Tasks</h3>
                <p>
                    <?php 
                    $stmt = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'Pending'");
                    echo $stmt->fetch_assoc()['count'];
                    ?>
                </p>
                <i class="fas fa-clock"></i>
            </div>
            
            <div class="stat-card">
                <h3>Completed Tasks</h3>
                <p>
                    <?php 
                    $stmt = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'Completed'");
                    echo $stmt->fetch_assoc()['count'];
                    ?>
                </p>
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        
        <div class="charts-container">
            <div class="chart-card">
                <h3>Tasks by Status</h3>
                <canvas id="tasksByStatusChart"></canvas>
            </div>
            
            <div class="chart-card">
                <h3>Tasks by User</h3>
                <canvas id="tasksByUserChart"></canvas>
            </div>
        </div>
        
        <div class="recent-tasks">
            <h3>Recent Tasks</h3>
            <table>
                <thead>
                    <tr>
                        <th>Task ID</th>
                        <th>Room No</th>
                        <th>Task Detail</th>
                        <th>Assigned To</th>
                        <th>Status</th>
                        <th>Date Reported</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $conn->prepare("
                        SELECT t.task_id, t.room_number, t.task_detail, t.status, t.date_reported, 
                               u.full_name as assigned_to 
                        FROM tasks t
                        JOIN users u ON t.assigned_to = u.user_id
                        ORDER BY t.date_reported DESC
                        LIMIT 5
                    ");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    while ($row = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?php echo $row['task_id']; ?></td>
                        <td><?php echo $row['room_number']; ?></td>
                        <td><?php echo substr($row['task_detail'], 0, 50) . '...'; ?></td>
                        <td><?php echo $row['assigned_to']; ?></td>
                        <td><span class="status-badge <?php echo strtolower(str_replace(' ', '-', $row['status'])); ?>"><?php echo $row['status']; ?></span></td>
                        <td><?php echo date('d M Y', strtotime($row['date_reported'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Tasks by Status Chart
        const statusCtx = document.getElementById('tasksByStatusChart').getContext('2d');
        const statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'In Progress', 'Pending'],
                datasets: [{
                    data: [
                        <?php 
                        $stmt = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'Completed'");
                        echo $stmt->fetch_assoc()['count'] . ',';
                        $stmt = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'In Progress'");
                        echo $stmt->fetch_assoc()['count'] . ',';
                        $stmt = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'Pending'");
                        echo $stmt->fetch_assoc()['count'];
                        ?>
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
        
        // Tasks by User Chart
        const userCtx = document.getElementById('tasksByUserChart').getContext('2d');
        const userChart = new Chart(userCtx, {
            type: 'bar',
            data: {
                labels: [
                    <?php
                    $stmt = $conn->query("
                        SELECT u.full_name, COUNT(t.task_id) as task_count 
                        FROM users u
                        LEFT JOIN tasks t ON u.user_id = t.assigned_to
                        GROUP BY u.user_id
                        ORDER BY task_count DESC
                        LIMIT 5
                    ");
                    
                    while ($row = $stmt->fetch_assoc()) {
                        echo "'" . $row['full_name'] . "',";
                    }
                    ?>
                ],
                datasets: [{
                    label: 'Tasks Assigned',
                    data: [
                        <?php
                        $stmt = $conn->query("
                            SELECT COUNT(t.task_id) as task_count 
                            FROM users u
                            LEFT JOIN tasks t ON u.user_id = t.assigned_to
                            GROUP BY u.user_id
                            ORDER BY task_count DESC
                            LIMIT 5
                        ");
                        
                        while ($row = $stmt->fetch_assoc()) {
                            echo $row['task_count'] . ",";
                        }
                        ?>
                    ],
                    backgroundColor: '#2196F3'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>

<?php include '../includes/footer.php'; ?>