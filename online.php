<?php
include "config/db.php";
$query = mysqli_query($conn, "SELECT COUNT(*) as total FROM chat_online_users WHERE last_active > NOW() - INTERVAL 30 SECOND");
$data = mysqli_fetch_assoc($query);
echo $data['total'] . " Online";
?>