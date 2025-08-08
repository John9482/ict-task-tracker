<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ICT Task Tracker - Ministry of Foreign Affairs and Diaspora, Kenya</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="logo">
                <img src="../assets/images/coat-of-arms.png" alt="Ministry Logo">
                <h1>ICT Task Tracker</h1>
            </div>
            <nav class="user-nav">
                <?php if (isLoggedIn()): ?>
                    <div class="notification">
                        <i class="fas fa-bell"></i>
                        <span class="notification-count"><?php echo getUnreadNotificationsCount($conn, getUserId()); ?></span>
                    </div>
                    <div class="user-profile">
                        <span><?php echo $_SESSION['full_name']; ?></span>
                       
                    </div>
                <?php endif; ?>
            </nav>
        </header>