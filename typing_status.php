<?php
session_start();
include "config/db.php";

$current_id = $_SESSION['admin'] ?? $_SESSION['student_id'];
$current_type = isset($_SESSION['admin']) ? 'admin' : 'student';

// Check for other users typing in the last 5 seconds
$query = "SELECT u.user_id, 
          CASE WHEN u.user_type = 'admin' THEN a.username ELSE s.name END as name
          FROM chat_online_users u
          LEFT JOIN admins a ON u.user_id = a.id AND u.user_type = 'admin'
          LEFT JOIN students s ON u.user_id = s.id AND u.user_type = 'student'
          WHERE u.is_typing = 1 
          AND u.last_active > NOW() - INTERVAL 5 SECOND
          AND (u.user_id != '$current_id' OR u.user_type != '$current_type')";

$res = mysqli_query($conn, $query);
if ($row = mysqli_fetch_assoc($res)) {
    echo htmlspecialchars($row['name']) . " is typing...";
}
?>