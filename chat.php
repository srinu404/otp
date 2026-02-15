<?php
session_start();
include "config/db.php";

// 1. Security Check and Role Identification
if (isset($_SESSION['student_id'])) {
    $user_id = $_SESSION['student_id'];
    $user_type = "student";
    $redirect_path = "student_dashboard.php"; 
} elseif (isset($_SESSION['admin'])) {
    $user_id = $_SESSION['admin'];
    $user_type = "admin";
    $redirect_path = "admin/admin_dashboard.php"; 
} else {
    header("Location: login.php");
    exit();
}

// 2. Auto-Delete Old Messages
mysqli_query($conn, "DELETE FROM chat_messages WHERE created_at < NOW() - INTERVAL 2 DAY");

// 3. Update Online Status
mysqli_query($conn, "REPLACE INTO chat_online_users (user_id, user_type, last_active, is_typing) VALUES ('$user_id', '$user_type', NOW(), 0)");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>StudySync | Collaboration Room</title>
    <style>
        :root {
            --primary: #ff9900;
            --secondary: #232f3e;
            --bg-light: #f4f7f9;
        }

        body {
            margin: 0; padding: 0;
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: var(--bg-light);
            height: 100vh;
            display: flex; justify-content: center; align-items: center;
            overflow: hidden;
        }

        #bgCanvas { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; pointer-events: none; }

        .chat-container {
            width: 95%; max-width: 1100px; height: 90vh;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            display: flex; flex-direction: column;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            z-index: 1;
            backdrop-filter: blur(10px);
            animation: slideUp 0.6s ease-out;
        }

        .chat-header { 
            background: var(--secondary); color: white; 
            padding: 10px 20px;
            display: flex; justify-content: space-between; align-items: center; 
            min-height: 45px;
        }

        .header-left h2 { margin: 0; font-size: 16px; color: var(--primary); }
        
        .back-btn {
            text-decoration: none; color: white; font-weight: bold; font-size: 12px;
            padding: 5px 15px; border: 1px solid var(--primary); border-radius: 20px;
            transition: 0.3s;
        }
        .back-btn:hover { background: var(--primary); color: var(--secondary); }

        .chat-box { 
            flex: 1; overflow-y: auto; padding: 20px; 
            background: rgba(250, 250, 250, 0.3); 
            display: flex; flex-direction: column; gap: 12px; 
        }

        /* Message Styling */
        .message { max-width: 70%; padding: 10px 15px; border-radius: 12px; font-size: 14px; position: relative; }
        .left { background: #ffffff; align-self: flex-start; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .right { background: #dcf8c6; align-self: flex-end; border: 1px solid #c7e9a9; }
        .msg-info { font-size: 11px; color: #7f8c8d; display: block; margin-bottom: 4px; }
        .time { font-size: 10px; color: #95a5a6; margin-top: 5px; text-align: right; }

        /* File Preview Styles */
        .chat-image { max-width: 250px; border-radius: 8px; margin-top: 5px; display: block; cursor: pointer; border: 1px solid #ddd; }

        /* Dropdown Menu Styles */
        .menu-wrap { position: absolute; top: 5px; right: 5px; }
        .menu-trigger { cursor: pointer; color: #ccc; font-size: 18px; padding: 0 5px; }
        .dropdown-content { 
            display: none; position: absolute; right: 0; 
            background: white; box-shadow: 0 5px 15px rgba(0,0,0,0.1); 
            border-radius: 8px; z-index: 100; min-width: 100px; border: 1px solid #eee; 
        }
        .dropdown-content a { display: block; padding: 8px 12px; font-size: 12px; text-decoration: none; color: #333; }
        .dropdown-content a:hover { background: #f8f9fa; }

        /* Input Area */
        .chat-input { padding: 15px; background: #fff; border-top: 1px solid #eee; }
        #chatForm { display: flex; gap: 10px; align-items: center; }
        .file-label { font-size: 20px; cursor: pointer; color: #7f8c8d; transition: 0.2s; }
        .file-label:hover { color: var(--primary); }
        #chat_file { display: none; }
        input[type="text"] { flex: 1; padding: 10px 18px; border-radius: 25px; border: 1px solid #ddd; outline: none; }
        button[type="submit"] { background: var(--primary); color: var(--secondary); border: none; padding: 0 25px; height: 40px; border-radius: 25px; cursor: pointer; font-weight: bold; }

        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

    <canvas id="bgCanvas"></canvas>

    <div class="chat-container">
        <div class="chat-header">
            <div class="header-left">
                <h2>Collaboration Room</h2>
                <div id="typingStatus" style="font-size: 10px; color: #bdc3c7; height: 12px;"></div>
            </div>
            <div class="header-right" style="display: flex; gap: 15px; align-items: center;">
                <div id="onlineStatus" style="font-size: 11px; color: #2ecc71;">Connecting...</div>
                <?php if ($user_type === 'student'): ?>
                    <a href="<?php echo $redirect_path; ?>" class="back-btn">Exit Chat</a>
                <?php endif; ?>
            </div>
        </div>

        <div id="messages" class="chat-box"></div>

        <div class="chat-input">
            <form id="chatForm" enctype="multipart/form-data">
                <label for="chat_file" class="file-label" title="Attach Image or Document">📎</label>
                <input type="file" name="chat_file" id="chat_file" onchange="showFileStatus()">
                
                <input type="text" name="message" id="msg" oninput="handleTyping()" placeholder="Type your message here..." required autocomplete="off">
                <button type="submit">Send</button>
            </form>
            <div id="fileStatus" style="font-size: 10px; color: var(--primary); margin-top: 5px; margin-left: 35px;"></div>
        </div>
    </div>

    <script>
        function showFileStatus() {
            const fileInput = document.getElementById('chat_file');
            const status = document.getElementById('fileStatus');
            status.innerHTML = fileInput.files.length > 0 ? "Selected: " + fileInput.files[0].name : "";
        }

        /* ===== PARTICLE ANIMATION ===== */
        const canvas = document.getElementById("bgCanvas");
        const ctx = canvas.getContext("2d");
        function resize() { canvas.width = window.innerWidth; canvas.height = window.innerHeight; }
        window.onresize = resize; resize();
        let particles = [];
        class Particle {
            constructor() {
                this.x = Math.random() * canvas.width; this.y = Math.random() * canvas.height;
                this.size = Math.random() * 2 + 1;
                this.speedX = (Math.random() - 0.5) * 0.4; this.speedY = (Math.random() - 0.5) * 0.4;
            }
            update() {
                this.x += this.speedX; this.y += this.speedY;
                if (this.x < 0 || this.x > canvas.width) this.speedX *= -1;
                if (this.y < 0 || this.y > canvas.height) this.speedY *= -1;
            }
            draw() {
                ctx.fillStyle = "rgba(255,153,0,0.2)";
                ctx.beginPath(); ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2); ctx.fill();
            }
        }
        for (let i = 0; i < 60; i++) particles.push(new Particle());
        function animateBg() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            particles.forEach(p => { p.update(); p.draw(); });
            requestAnimationFrame(animateBg);
        }
        animateBg();

        /* ===== CHAT LOGIC ===== */
        const messagesDiv = document.getElementById("messages");

        function loadMessages() {
            fetch("fetch_messages.php")
                .then(res => res.text())
                .then(data => {
                    if (messagesDiv.innerHTML !== data) {
                        let isNearBottom = messagesDiv.scrollTop + messagesDiv.clientHeight >= messagesDiv.scrollHeight - 100;
                        messagesDiv.innerHTML = data;
                        if (isNearBottom) { messagesDiv.scrollTop = messagesDiv.scrollHeight; }
                    }
                });
        }

        /* TYPING LOGIC */
        let typingTimer;
        const doneTypingInterval = 2000; // 2 seconds

        function setTyping(val) {
            fetch("typing.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "typing=" + val
            });
        }

        function handleTyping() {
            clearTimeout(typingTimer);
            setTyping(1);
            typingTimer = setTimeout(() => {
                setTyping(0);
            }, doneTypingInterval);
        }

        document.getElementById("chatForm").onsubmit = function(e) {
            e.preventDefault();
            let formData = new FormData(this);
            const sendBtn = this.querySelector('button');
            sendBtn.disabled = true; sendBtn.innerHTML = "...";

            fetch("send_message.php", { method: "POST", body: formData })
                .then(() => { 
                    this.reset(); 
                    document.getElementById('fileStatus').innerHTML = "";
                    sendBtn.disabled = false; sendBtn.innerHTML = "Send";
                    setTyping(0); // Stop typing immediately on send
                    loadMessages(); 
                });
        };

        /* MODERATION SCRIPTS */
        function handleSelection(action, id, extra = null) {
            if (action === 'edit') editMsg(id, extra);
            else if (action === 'reply') replyTo(id, extra);
            else if (action === 'delete') deleteMsg(id);
            document.querySelectorAll('.dropdown-content').forEach(d => d.style.display = 'none');
        }

        function showOptions(id) {
            document.querySelectorAll('.dropdown-content').forEach(d => d.style.display = 'none');
            const drop = document.getElementById('drop-' + id);
            if(drop) drop.style.display = 'block';
            event.stopPropagation();
        }

        document.addEventListener('click', () => document.querySelectorAll('.dropdown-content').forEach(d => d.style.display = 'none'));

        function editMsg(id, oldMsg) {
            let newMsg = prompt("Edit your message:", oldMsg);
            if (newMsg && newMsg.trim() !== "") {
                fetch("edit_message.php", { 
                    method: "POST", 
                    headers: { "Content-Type": "application/x-www-form-urlencoded" }, 
                    body: "id=" + id + "&message=" + encodeURIComponent(newMsg) 
                }).then(loadMessages);
            }
        }

        function deleteMsg(id) {
            if (confirm("Delete this message?")) {
                fetch("delete_message.php", { 
                    method: "POST", 
                    headers: { "Content-Type": "application/x-www-form-urlencoded" }, 
                    body: "id=" + id 
                }).then(loadMessages);
            }
        }

        function replyTo(id, text) {
            const input = document.getElementById("msg");
            input.value = "Replying to [" + text.substring(0, 15) + "...]: ";
            input.focus();
        }

        /* AUTO-SYNC SYNC */
        setInterval(loadMessages, 2000);
        setInterval(() => {
            fetch("online.php").then(res => res.text()).then(data => {
                document.getElementById("onlineStatus").innerHTML = data;
            });
            fetch("typing_status.php").then(res => res.text()).then(data => {
                document.getElementById("typingStatus").innerHTML = data;
            });
        }, 3000);

        loadMessages();
    </script>
</body>
</html>