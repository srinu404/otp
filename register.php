<?php
session_start();
include "config/db.php"; 

require 'phpmailer/Exception.php';
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST['register'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);

    // --- NEW: Check if email already exists ---
    $checkEmail = mysqli_query($conn, "SELECT email FROM students WHERE email = '$email'");
    
    if (mysqli_num_rows($checkEmail) > 0) {
        echo "<script>alert('This email is already registered! Please login instead.'); window.location='register.php';</script>";
        exit(); // Stop the script here
    }
    // ------------------------------------------

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $otp = rand(100000, 999999);

    $_SESSION['pending_user'] = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'password' => $password,
        'otp' => $otp
    ];

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'seenu80506@gmail.com'; 
        $mail->Password   = 'vfaxpxilsqqnwlrt'; // Using your generated app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; 
        $mail->Port       = 587;

        $mail->setFrom('seenu80506@gmail.com', 'OTP System');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Your Registration OTP';
        $mail->Body    = "Hello $name, <br><br> Your OTP for registration is: <b>$otp</b>";

        $mail->send();
        header("Location: verify.php");
        exit();
    } catch (Exception $e) {
        echo "<script>alert('Mail could not be sent. Error: {$mail->ErrorInfo}');</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Register</title>
<link rel="stylesheet" href="css/style.css">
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
<script>
document.addEventListener("DOMContentLoaded", function () {

    const plate = document.querySelector(".container");

    /* Faster Floating Animation */
    let direction = 1;
    setInterval(() => {
        plate.style.transition = "transform 1.8s ease-in-out";
        plate.style.transform = `translateY(${direction * 12}px)`;
        direction *= -1;
    }, 1800);

    /* Faster Glow Pulse */
    setInterval(() => {
        plate.style.boxShadow = "0 30px 70px rgba(255,153,0,0.6)";
        setTimeout(() => {
            plate.style.boxShadow = "0 15px 35px rgba(0,0,0,0.3)";
        }, 700);
    }, 2500);

});
</script>

<body>

<div class="container">
    <h2>Student Registration</h2>
    <form method="post">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="text" name="phone" placeholder="Phone Number" required>
        <input type="password" name="password" placeholder="Password" required>
        <button name="register">Get OTP & Verify</button>
    </form>

    <div class="link">
        <a href="login.php">Already registered? Login</a>
    </div>
</div>

</body>
</html>