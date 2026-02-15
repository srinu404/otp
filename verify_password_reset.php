<?php
session_start();
include "config/db.php";

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

if (isset($_POST['reset_password'])) {
    $user_otp = $_POST['otp'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if ($user_otp == $_SESSION['reset_otp']) {
        if ($new_pass === $confirm_pass) {
            $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
            $email = $_SESSION['reset_email'];

            $update = mysqli_query($conn, "UPDATE students SET password='$hashed_pass' WHERE email='$email'");

            if ($update) {
                session_destroy();
                echo "<script>alert('Password updated successfully!'); window.location='login.php';</script>";
            }
        } else {
            $error = "Passwords do not match!";
        }
    } else {
        $error = "Invalid OTP!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Verify & Reset</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<canvas id="bgCanvas" style="position:fixed;top:0;left:0;z-index:-1;"></canvas>
<div class="container">
    <h2>Set New Password</h2>
    <?php if (isset($error)) { echo "<p style='color:red;'>$error</p>"; } ?>
    <form method="post">
        <input type="text" name="otp" placeholder="Enter 6-Digit OTP" required>
        <input type="password" name="new_password" placeholder="New Password" required>
        <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
        <button type="submit" name="reset_password">Update Password</button>
    </form>
</div>
</body>
<script>
const canvas = document.getElementById("bgCanvas");
const ctx = canvas.getContext("2d");

canvas.width = window.innerWidth;
canvas.height = window.innerHeight;

let particles = [];

class Particle {
    constructor() {
        this.x = Math.random() * canvas.width;
        this.y = Math.random() * canvas.height;
        this.size = Math.random() * 3 + 1;
        this.speedX = (Math.random() - 0.5) * 0.5;
        this.speedY = (Math.random() - 0.5) * 0.5;
    }

    update() {
        this.x += this.speedX;
        this.y += this.speedY;

        if (this.x < 0 || this.x > canvas.width) this.speedX *= -1;
        if (this.y < 0 || this.y > canvas.height) this.speedY *= -1;
    }

    draw() {
        ctx.fillStyle = "rgba(255,153,0,0.4)";
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
        ctx.fill();
    }
}

function init() {
    for (let i = 0; i < 70; i++) {
        particles.push(new Particle());
    }
}

function animate() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    particles.forEach(p => {
        p.update();
        p.draw();
    });
    requestAnimationFrame(animate);
}

init();
animate();

window.addEventListener("resize", function() {
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
});

/* Soft Pulse Glow on Cards */
const cards = document.querySelectorAll(".card");
cards.forEach(card => {
    setInterval(() => {
        card.style.boxShadow = "0 10px 25px rgba(255,153,0,0.5)";
        setTimeout(() => {
            card.style.boxShadow = "0 10px 25px rgba(0,0,0,0.15)";
        }, 1000);
    }, 4000);
});
</script>
</html>