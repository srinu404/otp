<?php
session_start();
include "config/db.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $message = mysqli_real_escape_string($conn, $_POST['message'] ?? '');
    
    // 1. Determine sender from active session
    if (isset($_SESSION['admin'])) {
        $sid = $_SESSION['admin'];
        $stype = 'admin';
    } elseif (isset($_SESSION['student_id'])) {
        $sid = $_SESSION['student_id'];
        $stype = 'student';
    } else {
        exit("Unauthorized");
    }

    $file_path = null;
    $file_type = null;

    // 2. Handle File Upload Logic
    if (isset($_FILES['chat_file']) && $_FILES['chat_file']['error'] == 0) {
        $target_dir = "uploads/";
        
        // Ensure the directory exists
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        // Generate a unique filename to prevent overwriting
        $filename = time() . "_" . basename($_FILES["chat_file"]["name"]);
        $target_file = $target_dir . $filename;
        $ext = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Move file to the uploads folder
        if (move_uploaded_file($_FILES["chat_file"]["tmp_name"], $target_file)) {
            $file_path = mysqli_real_escape_string($conn, $target_file);
            $file_type = mysqli_real_escape_string($conn, $ext);
        }
    }

    // 3. Insert into DB (Only if there is a message or a file)
    if (!empty($message) || !empty($file_path)) {
        $sql = "INSERT INTO chat_messages (sender_id, sender_type, message, file_path, file_type, created_at) 
                VALUES ('$sid', '$stype', '$message', " . 
                ($file_path ? "'$file_path'" : "NULL") . ", " . 
                ($file_type ? "'$file_type'" : "NULL") . ", NOW())";
        
        mysqli_query($conn, $sql);
    }
}
?>