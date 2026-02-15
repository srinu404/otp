<?php
session_start();
include "config/db.php";

if (isset($_POST['id']) && isset($_POST['message'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    $msg = mysqli_real_escape_string($conn, $_POST['message']);
    
    // Add logic to ensure only admins or the owner can edit
    $update = "UPDATE chat_messages SET message = '$msg', updated_at = NOW() WHERE id = '$id'";
    mysqli_query($conn, $update);
}
?>