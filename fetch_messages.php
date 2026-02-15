<?php
session_start();
include "config/db.php";

// 1. Secure User Identification
$current_id = $_SESSION['admin'] ?? $_SESSION['student_id'] ?? null;
$current_role = isset($_SESSION['admin']) ? 'admin' : (isset($_SESSION['student_id']) ? 'student' : null);

if (!$current_id) {
    exit("Unauthorized");
}

// 2. Fetch Messages with Names and File Metadata
$query = "SELECT m.*, 
          CASE 
            WHEN m.sender_type = 'admin' THEN a.username 
            WHEN m.sender_type = 'student' THEN s.name 
            ELSE 'Unknown' 
          END AS sender_name
          FROM chat_messages m
          LEFT JOIN admins a ON m.sender_id = a.id AND m.sender_type = 'admin'
          LEFT JOIN students s ON m.sender_id = s.id AND m.sender_type = 'student'
          ORDER BY m.created_at ASC";

$result = mysqli_query($conn, $query);

while ($row = mysqli_fetch_assoc($result)) {
    $msg_id = $row['id'];
    $s_id = $row['sender_id'];
    $s_type = $row['sender_type'];
    $s_name = htmlspecialchars($row['sender_name'] ?? 'User '.$s_id);
    $msg = htmlspecialchars($row['message']);
    $file_path = $row['file_path']; // New Column
    $file_type = $row['file_type']; // New Column
    $is_seen = $row['is_seen']; 
    
    // UI Logic: Alignment and Status Icons
    $align = ($s_id == $current_id && $s_type == $current_role) ? 'right' : 'left';
    $status_icon = ($is_seen) ? ' <span style="color:#34b7f1;">✓✓</span>' : ' <span style="color:gray;">✓</span>';

    echo '<div class="message ' . $align . '" id="msg-'.$msg_id.'">';
    echo '<span class="msg-info"><strong>' . $s_name . '</strong> (' . ucfirst($s_type) . ')</span>';
    
    // Display text message if not empty
    if (!empty($msg)) {
        echo '<div class="msg-text">' . $msg . '</div>';
    }

    // 3. FILE RENDERING LOGIC
    if (!empty($file_path)) {
        $img_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array(strtolower($file_type), $img_exts)) {
            // Render Image with a link to view full size
            echo '<div class="msg-file">
                    <a href="' . $file_path . '" target="_blank">
                        <img src="' . $file_path . '" alt="Shared Image" class="chat-image" style="max-width: 250px; border-radius: 8px; margin-top: 5px; cursor: pointer; border: 1px solid #ddd;">
                    </a>
                  </div>';
        } else {
            // Render Document/File Link
            echo '<div class="msg-file" style="margin-top: 5px;">
                    <a href="' . $file_path . '" target="_blank" class="chat-file-link" style="display: flex; align-items: center; gap: 8px; background: rgba(0,0,0,0.05); padding: 8px 12px; border-radius: 8px; text-decoration: none; color: #232f3e; font-size: 13px; border: 1px solid #ddd;">
                        <span>📄</span> 
                        <span>View Document (.' . strtoupper($file_type) . ')</span>
                    </a>
                  </div>';
        }
    }

    echo '<div class="time">' . date("H:i", strtotime($row['created_at'])) . ($align == 'right' ? $status_icon : '') . '</div>';

    // 4. Dropdown Menu
    if ($current_role === 'admin' || ($s_id == $current_id && $s_type == $current_role)) {
        echo '<div class="menu-wrap">
                <span class="menu-trigger" onclick="showOptions('.$msg_id.')">⋮</span>
                <div class="dropdown-content" id="drop-'.$msg_id.'">
                    <a href="javascript:void(0)" onclick="handleSelection(\'reply\', '.$msg_id.', \''.addslashes($msg).'\')">Reply</a>
                    <a href="javascript:void(0)" onclick="handleSelection(\'edit\', '.$msg_id.', \''.addslashes($msg).'\')">Edit</a>
                    <a href="javascript:void(0)" onclick="handleSelection(\'delete\', '.$msg_id.')" style="color:red;">Delete</a>
                </div>
              </div>';
    }
    echo '</div>';
}

// Mark messages as seen
mysqli_query($conn, "UPDATE chat_messages SET is_seen = 1 WHERE sender_id != '$current_id' OR sender_type != '$current_role'");
?>