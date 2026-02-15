<?php
session_start();
include "config/db.php";

$id=intval($_POST['id']);

if(isset($_SESSION['admin'])){
mysqli_query($conn,"DELETE FROM chat_messages WHERE id='$id'");
}else{
$user_id=$_SESSION['student_id'];
mysqli_query($conn,
"DELETE FROM chat_messages WHERE id='$id' AND sender_id='$user_id'");
}
?>
