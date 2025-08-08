<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Redirect to appropriate dashboard if already logged in
if (isLoggedIn()) {
    header("Location: " . (isAdmin() ? "admin/dashboard.php" : "user/dashboard.php"));
    exit();
}

// Redirect to login page by default
header("Location: login.php");
exit();
?>