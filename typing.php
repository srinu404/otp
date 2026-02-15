<?php
session_start();
include "config/db.php";

$user_id = $_SESSION['admin'] ?? $_SESSION['student_id'];
$user_type = isset($_SESSION['admin']) ? 'admin' : 'student';
$is_typing = isset($_POST['typing']) ? (int)$_POST['typing'] : 0;

if ($user_id) {
    mysqli_query($conn, "UPDATE chat_online_users SET is_typing = $is_typing, last_active = NOW() 
                         WHERE user_id = '$user_id' AND user_type = '$user_type'");
}
?>