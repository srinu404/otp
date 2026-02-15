<?php
session_start();
include "../config/db.php"; // Ensure path is correct to reach your database config

/* Security check: redirect if not admin */
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Fetch the actual Admin Name from the database using the session ID
$admin_id = $_SESSION['admin'];
$admin_query = mysqli_query($conn, "SELECT username FROM admins WHERE id = '$admin_id'");

if ($admin_query && mysqli_num_rows($admin_query) > 0) {
    $admin_data = mysqli_fetch_assoc($admin_query);
    $admin_display_name = $admin_data['username'];
} else {
    $admin_display_name = "Administrator";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AWS Admin Dashboard</title>
    <style>
        :root {
            --sidebar-bg: #232f3e;
            --primary-orange: #ff9900;
            --text-gray: #bdc3c7;
            --bg-light: #f4f7f9;
            --white: #ffffff;
            --danger: #e74c3c;
        }

        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-light);
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* ===== SIDEBAR SLIDER ===== */
        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            color: white;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            box-shadow: 4px 0 15px rgba(0,0,0,0.2);
            z-index: 1001; 
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
        }

        .sidebar.collapsed { width: 80px; }
        .sidebar-header { padding: 30px 20px; display: flex; align-items: center; justify-content: space-between; white-space: nowrap; }
        .sidebar-header h2 { margin: 0; font-size: 22px; color: var(--primary-orange); text-transform: uppercase; transition: opacity 0.2s; }
        .sidebar.collapsed h2 { opacity: 0; pointer-events: none; }
        .toggle-btn { background: none; border: none; color: var(--primary-orange); font-size: 24px; cursor: pointer; padding: 5px; }
        .divider { height: 1px; background: rgba(255,255,255,0.1); margin: 0 20px 20px; }
        .nav-links { flex-grow: 1; padding: 0 15px; overflow-y: auto; overflow-x: hidden; }
        
        .nav-link {
            display: flex; align-items: center; padding: 14px 18px; color: var(--text-gray);
            text-decoration: none; margin-bottom: 5px; border-radius: 8px; font-size: 15px; transition: 0.3s;
            white-space: nowrap; cursor: pointer;
        }
        .nav-link i { margin-right: 15px; font-size: 18px; min-width: 25px; text-align: center; }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: var(--primary-orange); transform: translateX(5px); }
        .sidebar.collapsed .nav-text { display: none; }

        .sidebar-footer { padding: 20px 15px 30px; border-top: 1px solid rgba(255,255,255,0.1); }
        .footer-link { color: var(--primary-orange); text-decoration: none; display: flex; padding: 12px 18px; font-weight: bold; white-space: nowrap; }
        .logout { color: var(--danger); }

        /* ===== MAIN CONTENT & ANIMATION ===== */
        .main-content { flex-grow: 1; padding: 50px; overflow: hidden; position: relative; transition: margin 0.3s; }
        #bgCanvas { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; pointer-events: none; }
        #dashboard-view { position: relative; z-index: 1; }

        .page-title { margin-bottom: 10px; font-size: 32px; color: var(--sidebar-bg); }
        .page-subtitle { color: #7f8c8d; margin-bottom: 40px; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; }
        .stat-card {
            background: rgba(255, 255, 255, 0.85);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            backdrop-filter: blur(8px);
            border-top: 5px solid var(--primary-orange);
        }

        /* ===== MOVABLE MODULE WINDOW ===== */
        .module-container-box {
            display: none;
            position: absolute;
            top: 10%;
            left: 25%;
            width: 800px;
            height: 80vh;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 25px 70px rgba(0,0,0,0.4);
            flex-direction: column;
            z-index: 1005;
            animation: boxEntry 0.5s cubic-bezier(0.18, 0.89, 0.32, 1.28);
            resize: both;
            overflow: hidden;
            border: 1px solid #ddd;
        }

        @keyframes boxEntry {
            from { opacity: 0; transform: translateY(50px) scale(0.9); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .drag-handle {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 50px;
            cursor: move;
            z-index: 1003;
        }

        .window-header-controls {
            position: absolute;
            top: 15px;
            right: 15px;
            z-index: 1004;
        }

        .window-header-controls button {
            background: var(--danger);
            border: 2px solid white;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            font-weight: bold;
            line-height: 1;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        #module-iframe { width: 100%; height: 100%; border: none; flex-grow: 1; border-radius: 15px; background: #fff; }

        /* BUBBLE BACKGROUND */
        .bubble-bg { position: absolute; width: 100%; height: 100%; z-index: -1; overflow: hidden; background: #f0f2f5; pointer-events: none; }
        .bubble { position: absolute; bottom: -100px; background: rgba(255, 153, 0, 0.15); border-radius: 50%; animation: rise 10s infinite ease-in; }
        @keyframes rise {
            0% { bottom: -100px; transform: translateX(0); opacity: 1; }
            100% { bottom: 110%; transform: translateX(-100px); opacity: 0; }
        }
    </style>
</head>
<body>

    <aside class="sidebar" id="mySidebar">
        <div class="sidebar-header">
            <h2 id="sidebarTitle">AWS Admin</h2>
            <button onclick="toggleSidebar()" class="toggle-btn" title="Toggle Menu">☰</button>
        </div>
        <div class="divider"></div>
        
        <nav class="nav-links">
            <a onclick="openModule('add_question.php')" class="nav-link"><i>➕</i> <span class="nav-text">Add Question</span></a>
            <a onclick="openModule('bulk_upload.php')" class="nav-link"><i>📦</i> <span class="nav-text">Bulk Upload</span></a>
            <a onclick="openModule('manage_questions.php')" class="nav-link"><i>📝</i> <span class="nav-text">Manage Questions</span></a>
            <a onclick="openModule('manage_students.php')" class="nav-link"><i>👥</i> <span class="nav-text">Manage Students</span></a>
            <a onclick="openModule('manage_materials.php')" class="nav-link"><i>📚</i> <span class="nav-text">Study Materials</span></a>
            <a onclick="openModule('view_results.php')" class="nav-link"><i>📊</i> <span class="nav-text">Exam Results</span></a>
            <a onclick="openModule('view_feedback.php')" class="nav-link"><i>💬</i> <span class="nav-text">Feedbacks</span></a>
            <a onclick="openModule('admin_register.php')" class="nav-link"><i>🔑</i> <span class="nav-text">New Admin</span></a>
            <a onclick="openModule('../chat.php')" class="nav-link"><i>💬</i> <span class="nav-text">Group Chat</span></a>
        </nav>

        <div class="sidebar-footer">
            <a href="admin_dashboard.php" class="footer-link"><i>⬅</i> <span class="nav-text">Dashboard</span></a>
            <a href="logout.php" class="footer-link logout"><i>🚪</i> <span class="nav-text">Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <canvas id="bgCanvas"></canvas>

        <div id="dashboard-view">
            <h1 class="page-title">Management Overview</h1>
            <p class="page-subtitle">Welcome, Admin: <?php echo htmlspecialchars($admin_display_name); ?></p>
            
            <section class="stats-grid">
    <div class="stat-card">
        <h3>Quick Actions</h3>
        <p>Manage exams and student credentials.</p>
    </div>
    <div class="stat-card">
        <h3>Insights</h3>
        <p>Track real-time performance and feedback.</p>
    </div>
    <div class="stat-card">
        <h3>System Health</h3>
        <p>Monitor portal activity and database status.</p>
    </div>
</section>
        </div>

        <div id="universal-module" class="module-container-box">
            <div class="bubble-bg" id="bubbleContainer"></div>
            <div class="drag-handle" id="moduleDragHandle"></div>
            <div class="window-header-controls">
                <button onclick="closeModule()" title="Close">×</button>
            </div>
            <iframe id="module-iframe"></iframe>
        </div>
    </main>

<script>
/* UI Controls */
function toggleSidebar() {
    document.getElementById("mySidebar").classList.toggle("collapsed");
}

function openModule(pageUrl) {
    const moduleWin = document.getElementById('universal-module');
    const iframe = document.getElementById('module-iframe');
    moduleWin.style.display = 'flex';
    iframe.src = pageUrl;
}

function closeModule() { 
    document.getElementById('universal-module').style.display = 'none'; 
    document.getElementById('module-iframe').src = '';
}

/* DRAGGABLE BOX LOGIC */
const dragBox = document.getElementById("universal-module");
const dragHandle = document.getElementById("moduleDragHandle");

let isDragging = false;
let offsetX, offsetY;

dragHandle.addEventListener("mousedown", (e) => {
    isDragging = true;
    offsetX = e.clientX - dragBox.offsetLeft;
    offsetY = e.clientY - dragBox.offsetTop;
    document.body.style.userSelect = "none";
});

document.addEventListener("mousemove", (e) => {
    if (!isDragging) return;
    dragBox.style.left = `${e.clientX - offsetX}px`;
    dragBox.style.top = `${e.clientY - offsetY}px`;
});

document.addEventListener("mouseup", () => {
    isDragging = false;
    document.body.style.userSelect = "auto";
});

/* BACKGROUND ANIMATION ENGINE */
const canvas = document.getElementById("bgCanvas");
const ctx = canvas.getContext("2d");

function resizeCanvas() {
    canvas.width = canvas.parentElement.clientWidth;
    canvas.height = canvas.parentElement.clientHeight;
}
window.addEventListener('resize', resizeCanvas);
resizeCanvas();

let particles = [];
class Particle {
    constructor() {
        this.x = Math.random() * canvas.width;
        this.y = Math.random() * canvas.height;
        this.size = Math.random() * 3 + 1;
        this.speedX = (Math.random() - 0.5) * 0.6;
        this.speedY = (Math.random() - 0.5) * 0.6;
    }
    update() {
        this.x += this.speedX;
        this.y += this.speedY;
        if (this.x < 0 || this.x > canvas.width) this.speedX *= -1;
        if (this.y < 0 || this.y > canvas.height) this.speedY *= -1;
    }
    draw() {
        ctx.fillStyle = "rgba(255, 153, 0, 0.25)";
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
        ctx.fill();
    }
}

function initParticles() {
    particles = [];
    for (let i = 0; i < 75; i++) particles.push(new Particle());
}

function animateParticles() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    particles.forEach(p => { p.update(); p.draw(); });
    requestAnimationFrame(animateParticles);
}

function createBubbles() {
    const container = document.getElementById('bubbleContainer');
    for (let i = 0; i < 6; i++) {
        const bubble = document.createElement('div');
        bubble.className = 'bubble';
        let size = Math.random() * 40 + 20 + 'px';
        bubble.style.width = bubble.style.height = size;
        bubble.style.left = Math.random() * 100 + '%';
        bubble.style.animationDuration = Math.random() * 5 + 6 + 's';
        bubble.style.animationDelay = Math.random() * 4 + 's';
        container.appendChild(bubble);
    }
}

initParticles();
animateParticles();
createBubbles();
</script>
</body>
</html>