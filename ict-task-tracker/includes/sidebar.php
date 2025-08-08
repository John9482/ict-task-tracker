<aside class="sidebar">
    <nav class="sidebar-nav">
        <ul>
            <li class="logo-item">
                <a href="<?php echo isAdmin() ? '../admin/dashboard.php' : '../user/dashboard.php'; ?>">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <?php if (isAdmin()): ?>
                <li><a href="../admin/users.php"><i class="fas fa-users"></i> <span>Users</span></a></li>
                <li><a href="../admin/tasks.php"><i class="fas fa-tasks"></i> <span>Tasks</span></a></li>
                <li><a href="../admin/reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
            <?php else: ?>
                <li><a href="../user/tasks.php"><i class="fas fa-tasks"></i> <span>My Tasks</span></a></li>
                <li><a href="../user/profile.php"><i class="fas fa-user"></i> <span>Profile</span></a></li>
            <?php endif; ?>
            
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </nav>
</aside>

<main class="main-content">