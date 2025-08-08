<?php
require_once 'config.php';
require_once 'auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['task_id']) && isset($_POST['status'])) {
    $task_id = $_POST['task_id'];
    $status = $_POST['status'];
    $user_id = getUserId();
    
    // Verify the task belongs to the user
    $stmt = $conn->prepare("SELECT assigned_to FROM tasks WHERE task_id = ?");
    $stmt->bind_param("i", $task_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $task = $result->fetch_assoc();
        
        if ($task['assigned_to'] == $user_id) {
            // Update the task status
            $update_stmt = $conn->prepare("UPDATE tasks SET status = ? WHERE task_id = ?");
            $update_stmt->bind_param("si", $status, $task_id);
            
            if ($update_stmt->execute()) {
                $_SESSION['success'] = "Task status updated successfully";
                
                // If task is marked as completed, update additional fields
                if ($status == 'Completed') {
                    $complete_stmt = $conn->prepare("UPDATE tasks SET issue_solved = 'Yes', date_solved = CURDATE() WHERE task_id = ?");
                    $complete_stmt->bind_param("i", $task_id);
                    $complete_stmt->execute();
                    
                    // Get task details for notification
                    $task_stmt = $conn->prepare("SELECT assigned_by, task_detail FROM tasks WHERE task_id = ?");
                    $task_stmt->bind_param("i", $task_id);
                    $task_stmt->execute();
                    $task_result = $task_stmt->get_result();
                    
                    if ($task_result->num_rows == 1) {
                        $task = $task_result->fetch_assoc();
                        $message = "Task marked as completed: " . substr($task['task_detail'], 0, 50) . "...";
                        
                        // Create notification for admin
                        $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                        $notif_stmt->bind_param("is", $task['assigned_by'], $message);
                        $notif_stmt->execute();
                    }
                }
            } else {
                $_SESSION['error'] = "Error updating task status";
            }
        } else {
            $_SESSION['error'] = "You are not authorized to update this task";
        }
    } else {
        $_SESSION['error'] = "Task not found";
    }
}

header("Location: " . (isAdmin() ? "../admin/tasks.php" : "../user/tasks.php"));
exit();
?>