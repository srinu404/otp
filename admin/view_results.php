<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

/* SEARCH */
$search = isset($_GET['search']) ? trim($_GET['search']) : "";

/* FETCH STUDENTS FOR DROPDOWN */
$students = mysqli_query($conn,
    "SELECT DISTINCT s.id, s.name, s.email
     FROM students s
     JOIN results r ON s.id = r.student_id");

/* FILTER QUERY */
$where = "";
if (!empty($search)) {
    $searchSafe = mysqli_real_escape_string($conn, $search);
    $where = "WHERE s.name LIKE '%$searchSafe%' 
              OR s.email LIKE '%$searchSafe%'";
}

/* FETCH RESULTS */
$results = mysqli_query($conn,
    "SELECT r.*, s.name, s.email
     FROM results r
     JOIN students s ON r.student_id = s.id
     $where
     ORDER BY r.id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Student Results</title>
<link rel="stylesheet" href="../css/style.css">

<style>
.table-box { width: 1200px; }

.search-box {
    margin-bottom: 20px;
}

.search-box input {
    padding: 8px;
    width: 250px;
}

.search-box button {
    padding: 8px 15px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    border: 1px solid #ccc;
    padding: 10px;
    text-align: center;
}

th {
    background: #232f3e;
    color: #fff;
}

.pass { color: green; font-weight: bold; }
.fail { color: red; font-weight: bold; }

.view-btn {
    background: #ff9900;
    color: #000;
    padding: 6px 12px;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
}

.view-btn:hover {
    background: #e68900;
}
</style>
</head>
<canvas id="bgCanvas" style="position:fixed;top:0;left:0;z-index:-1;"></canvas>

<script>
const canvas = document.getElementById("bgCanvas");
const ctx = canvas.getContext("2d");

canvas.width = window.innerWidth;
canvas.height = window.innerHeight;

let particles = [];
let mouse = { x: null, y: null };

class Particle {
    constructor() {
        this.x = Math.random() * canvas.width;
        this.y = Math.random() * canvas.height;
        this.size = Math.random() * 2 + 1;
        this.speedX = (Math.random() - 0.5) * 0.6;
        this.speedY = (Math.random() - 0.5) * 0.6;
    }

    update() {
        this.x += this.speedX;
        this.y += this.speedY;

        if (this.x < 0 || this.x > canvas.width) this.speedX *= -1;
        if (this.y < 0 || this.y > canvas.height) this.speedY *= -1;

        // Mouse interaction glow
        let dx = this.x - mouse.x;
        let dy = this.y - mouse.y;
        let distance = Math.sqrt(dx * dx + dy * dy);

        if (distance < 120) {
            this.size = 4;
        } else {
            this.size = 2;
        }
    }

    draw() {
        ctx.fillStyle = "rgba(255,153,0,0.6)";
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
        ctx.fill();
    }
}

function init() {
    particles = [];
    for (let i = 0; i < 100; i++) {
        particles.push(new Particle());
    }
}

function connectParticles() {
    for (let a = 0; a < particles.length; a++) {
        for (let b = a; b < particles.length; b++) {
            let dx = particles[a].x - particles[b].x;
            let dy = particles[a].y - particles[b].y;
            let distance = dx * dx + dy * dy;

            if (distance < 10000) {
                ctx.strokeStyle = "rgba(255,153,0,0.1)";
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(particles[a].x, particles[a].y);
                ctx.lineTo(particles[b].x, particles[b].y);
                ctx.stroke();
            }
        }
    }
}

function animate() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    particles.forEach(p => {
        p.update();
        p.draw();
    });
    connectParticles();
    requestAnimationFrame(animate);
}

window.addEventListener("mousemove", function(e) {
    mouse.x = e.x;
    mouse.y = e.y;
});

window.addEventListener("resize", function() {
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
    init();
});

init();
animate();

/* Smooth Card Entrance */
const cards = document.querySelectorAll(".card");
cards.forEach((card, index) => {
    card.style.opacity = "0";
    card.style.transform = "translateY(40px)";
    setTimeout(() => {
        card.style.transition = "all 0.8s ease";
        card.style.opacity = "1";
        card.style.transform = "translateY(0)";
    }, index * 300);
});
</script>
<body>

<div class="container table-box">
<h2>Student Exam Results</h2>

<!-- SEARCH BAR -->
<div class="search-box">
<form method="GET">
    <input type="text" name="search"
           placeholder="Search by name or email"
           value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit">Search</button>
</form>
</div>

<table>
<tr>
    <th>Student Name</th>
    <th>Email</th>
    <th>Attempt No</th>
    <th>Score</th>
    <th>Result</th>
    <th>Date</th>
    <th>Action</th>
</tr>

<?php
if (mysqli_num_rows($results) == 0) {
    echo "<tr><td colspan='7'>No results found</td></tr>";
}

while ($row = mysqli_fetch_assoc($results)) {
?>
<tr>
    <td><?php echo htmlspecialchars($row['name']); ?></td>
    <td><?php echo htmlspecialchars($row['email']); ?></td>
    <td><?php echo $row['attempt_no']; ?></td>
    <td><?php echo $row['score']; ?> / 1000</td>
    <td class="<?php echo strtolower($row['result']); ?>">
        <?php echo $row['result']; ?>
    </td>
    <td>
        <?php echo date("d-m-Y h:i:s A",
            strtotime($row['created_at'])); ?>
    </td>
    <td>
        <a class="view-btn"
           href="view_student_result.php?student_id=<?php echo $row['student_id']; ?>&attempt=<?php echo $row['attempt_no']; ?>">
           View Details
        </a>
    </td>
</tr>
<?php } ?>
</table>

</div>

</body>
</html>
