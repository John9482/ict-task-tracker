<?php
require_once 'config.php';
require_once 'auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = getUserId();
    
    $stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Notifications marked as read";
    } else {
        $_SESSION['error'] = "Error marking notifications as read";
    }
}

header("Location: " . (isAdmin() ? "../admin/dashboard.php" : "../user/dashboard.php"));
exit();
?> 