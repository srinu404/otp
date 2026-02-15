<?php
session_start();
include "config/db.php";

// If no registration is in progress, send them back
if (!isset($_SESSION['pending_user'])) {
    header("Location: register.php");
    exit();
}

if (isset($_POST['verify_btn'])) {
    $entered_otp = $_POST['otp_code'];
    $user = $_SESSION['pending_user'];

    if ($entered_otp == $user['otp']) {
        // OTP is correct - Now save to the students table
        $name = $user['name'];
        $email = $user['email'];
        $phone = $user['phone'];
        $pass = $user['password'];

        $sql = "INSERT INTO students(name, email, phone, password) VALUES ('$name', '$email', '$phone', '$pass')";
        
        if (mysqli_query($conn, $sql)) {
            unset($_SESSION['pending_user']); // Clear the temporary data
            echo "<script>alert('Registration Successful!'); window.location='login.php';</script>";
        } else {
            echo "<script>alert('Database Error: " . mysqli_error($conn) . "');</script>";
        }
    } else {
        echo "<script>alert('Invalid OTP. Please check your email and try again.');</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Verify OTP</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<canvas id="bgCanvas" style="position:fixed;top:0;left:0;z-index:-1;"></canvas>

<div class="container">
    <h2>Verify Email</h2>
    <p style="color: #ff9900; margin-bottom: 20px;">An OTP has been sent to: <br><b><?php echo $_SESSION['pending_user']['email']; ?></b></p>
    <form method="post">
        <input type="text" name="otp_code" placeholder="Enter 6-Digit OTP" required maxlength="6" style="text-align:center; letter-spacing: 5px;">
        <button name="verify_btn">Verify & Register</button>
    </form>
    <div class="link">
        <a href="register.php">Wrong email? Go back</a>
    </div>
</div>

<script>
// --- Particle and Floating Animations (Matched to your register.php) ---
const canvas = document.getElementById("bgCanvas");
const ctx = canvas.getContext("2d");
canvas.width = window.innerWidth;
canvas.height = window.innerHeight;
let particles = [];

class Particle {
    constructor() {
        this.x = Math.random() * canvas.width;
        this.y = Math.random() * canvas.height;
        this.size = Math.random() * 2 + 1;
        this.speedX = (Math.random() - 0.5) * 0.6;
        this.speedY = (Math.random() - 0.5) * 0.6;
    }
    update() {
        this.x += this.speedX; this.y += this.speedY;
        if (this.x < 0 || this.x > canvas.width) this.speedX *= -1;
        if (this.y < 0 || this.y > canvas.height) this.speedY *= -1;
    }
    draw() {
        ctx.fillStyle = "rgba(255,153,0,0.6)";
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
        ctx.fill();
    }
}
function init() { for (let i = 0; i < 100; i++) { particles.push(new Particle()); } }
function animate() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    particles.forEach(p => { p.update(); p.draw(); });
    requestAnimationFrame(animate);
}
init(); animate();

document.addEventListener("DOMContentLoaded", function () {
    const plate = document.querySelector(".container");
    let direction = 1;
    setInterval(() => {
        plate.style.transition = "transform 1.8s ease-in-out";
        plate.style.transform = `translateY(${direction * 12}px)`;
        direction *= -1;
    }, 1800);
});
</script>
</body>
</html>