<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

// Get tasks by status for stats
$status_data = [];
$status_stmt = $conn->query("
    SELECT status, COUNT(*) as count 
    FROM tasks 
    GROUP BY status
");
while ($row = $status_stmt->fetch_assoc()) {
    $status_data[$row['status']] = $row['count'];
}

// Get tasks by user for chart
$user_data = [];
$user_stmt = $conn->query("
    SELECT u.full_name, COUNT(t.task_id) as count 
    FROM users u
    LEFT JOIN tasks t ON u.user_id = t.assigned_to
    GROUP BY u.user_id
    ORDER BY count DESC
    LIMIT 5
");
while ($row = $user_stmt->fetch_assoc()) {
    $user_data[$row['full_name']] = $row['count'];
}

// Get weekly task completion stats
$weekly_data = [];
$weekly_stmt = $conn->query("
    SELECT 
        WEEK(date_reported) as week_num,
        YEAR(date_reported) as year,
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_tasks,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_tasks
    FROM tasks
    GROUP BY year, week_num
    ORDER BY year, week_num DESC
    LIMIT 8
");
while ($row = $weekly_stmt->fetch_assoc()) {
    $weekly_data[] = [
        'week' => 'Week ' . $row['week_num'] . ' ' . $row['year'],
        'total' => $row['total_tasks'],
        'completed' => $row['completed_tasks'],
        'in_progress' => $row['in_progress_tasks'],
        'pending' => $row['pending_tasks'],
        'completion_rate' => $row['total_tasks'] > 0 ? round(($row['completed_tasks'] / $row['total_tasks']) * 100) : 0
    ];
}

// Get recent week performance (last 7 days)
$recent_week_data = [];
$recent_week_stmt = $conn->query("
    SELECT 
        DATE(date_reported) as day,
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_tasks,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_tasks
    FROM tasks
    WHERE date_reported >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(date_reported)
    ORDER BY DATE(date_reported)
");
while ($row = $recent_week_stmt->fetch_assoc()) {
    $recent_week_data[] = [
        'day' => date('D, M j', strtotime($row['day'])),
        'total' => $row['total_tasks'],
        'completed' => $row['completed_tasks'],
        'in_progress' => $row['in_progress_tasks'],
        'pending' => $row['pending_tasks'],
        'completion_rate' => $row['total_tasks'] > 0 ? round(($row['completed_tasks'] / $row['total_tasks']) * 100) : 0
    ];
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <div class="content">
        <h2>Reports and Analytics</h2>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Tasks by Status</h3>
                <div class="stat-row">
                    <span>Completed</span>
                    <span class="stat-value"><?php echo $status_data['Completed'] ?? 0; ?></span>
                </div>
                <div class="stat-row">
                    <span>In Progress</span>
                    <span class="stat-value"><?php echo $status_data['In Progress'] ?? 0; ?></span>
                </div>
                <div class="stat-row">
                    <span>Pending</span>
                    <span class="stat-value"><?php echo $status_data['Pending'] ?? 0; ?></span>
                </div>
                <div class="stat-row total">
                    <span>Total Tasks</span>
                    <span class="stat-value"><?php echo array_sum($status_data); ?></span>
                </div>
            </div>
            
            <div class="stat-card">
                <h3>Top 5 Users by Task Count</h3>
                <canvas id="userChart"></canvas>
            </div>
        </div>
        
        <div class="data-section">
            <h3>Weekly Performance (Last 8 Weeks)</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Week</th>
                        <th>Total Tasks</th>
                        <th>Completed</th>
                        <th>In Progress</th>
                        <th>Pending</th>
                        <th>Completion Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($weekly_data as $week): ?>
                    <tr>
                        <td><?php echo $week['week']; ?></td>
                        <td><?php echo $week['total']; ?></td>
                        <td><?php echo $week['completed']; ?></td>
                        <td><?php echo $week['in_progress']; ?></td>
                        <td><?php echo $week['pending']; ?></td>
                        <td>
                            <div class="progress-container">
                                <div class="progress-bar">
                                    <div class="progress" style="width: <?php echo $week['completion_rate']; ?>%"></div>
                                </div>
                                <span><?php echo $week['completion_rate']; ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="data-section">
            <h3>Recent Week Performance (Last 7 Days)</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Total Tasks</th>
                        <th>Completed</th>
                        <th>In Progress</th>
                        <th>Pending</th>
                        <th>Completion Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_week_data)): ?>
                        <?php foreach ($recent_week_data as $day): ?>
                        <tr>
                            <td><?php echo $day['day']; ?></td>
                            <td><?php echo $day['total']; ?></td>
                            <td><?php echo $day['completed']; ?></td>
                            <td><?php echo $day['in_progress']; ?></td>
                            <td><?php echo $day['pending']; ?></td>
                            <td>
                                <div class="progress-container">
                                    <div class="progress-bar">
                                        <div class="progress" style="width: <?php echo $day['completion_rate']; ?>%"></div>
                                    </div>
                                    <span><?php echo $day['completion_rate']; ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">No tasks recorded in the last 7 days</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="data-section">
            <h3>User Performance Metrics</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Total Tasks</th>
                        <th>Completed</th>
                        <th>In Progress</th>
                        <th>Pending</th>
                        <th>Completion Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $performance_stmt = $conn->query("
                        SELECT 
                            u.full_name,
                            COUNT(t.task_id) as total_tasks,
                            SUM(CASE WHEN t.status = 'Completed' THEN 1 ELSE 0 END) as completed,
                            SUM(CASE WHEN t.status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
                            SUM(CASE WHEN t.status = 'Pending' THEN 1 ELSE 0 END) as pending
                        FROM users u
                        LEFT JOIN tasks t ON u.user_id = t.assigned_to
                        GROUP BY u.user_id
                        ORDER BY total_tasks DESC
                    ");
                    
                    while ($row = $performance_stmt->fetch_assoc()):
                        $completion_rate = $row['total_tasks'] > 0 ? round(($row['completed'] / $row['total_tasks']) * 100) : 0;
                    ?>
                    <tr>
                        <td><?php echo $row['full_name']; ?></td>
                        <td><?php echo $row['total_tasks']; ?></td>
                        <td><?php echo $row['completed']; ?></td>
                        <td><?php echo $row['in_progress']; ?></td>
                        <td><?php echo $row['pending']; ?></td>
                        <td>
                            <div class="progress-container">
                                <div class="progress-bar">
                                    <div class="progress" style="width: <?php echo $completion_rate; ?>%"></div>
                                </div>
                                <span><?php echo $completion_rate; ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Tasks by User Chart (only visualization kept)
        const userCtx = document.getElementById('userChart').getContext('2d');
        const userChart = new Chart(userCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo '"' . implode('","', array_keys($user_data)) . '"'; ?>],
                datasets: [{
                    label: 'Tasks Assigned',
                    data: [<?php echo implode(',', array_values($user_data)); ?>],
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
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>

    <style>
        .content {
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        h2 {
            color: #333;
            margin-bottom: 20px;
        }
        
        h3 {
            color: #444;
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 18px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            padding: 20px;
        }
        
        .stat-card canvas {
            width: 100% !important;
            height: 250px !important;
        }
        
        .stat-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .stat-row:last-child {
            border-bottom: none;
        }
        
        .stat-row.total {
            font-weight: bold;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #eee;
        }
        
        .stat-value {
            font-weight: 600;
            color: #333;
        }
        
        .data-section {
            background: white;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        .data-table th {
            background-color: #f7f7f7;
            text-align: left;
            padding: 12px 15px;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #eee;
        }
        
        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
        }
        
        .data-table tr:last-child td {
            border-bottom: none;
        }
        
        .progress-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .progress-bar {
            flex-grow: 1;
            background-color: #f1f1f1;
            border-radius: 4px;
            height: 8px;
            overflow: hidden;
        }
        
        .progress {
            background-color: #4CAF50;
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .no-data {
            text-align: center;
            color: #999;
            padding: 20px;
        }
    </style>

<?php include '../includes/footer.php'; ?>