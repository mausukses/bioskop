<?php
session_start();
include 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Cari user berdasarkan email
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        // Cek password (pakai password_verify)
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Password salah bro!";
        }
    } else {
        $error = "Email belum terdaftar. Silakan register dulu.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Bioskop App</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth.css">
</head>

<body>
    <!-- TOMBOL BACK -->
    <a href="index.php" class="back-btn">←</a>
    <div class="auth-container">
        <!-- Banner Kiri -->
        <!-- BANNER KIRI (SLIDER IKLAN) -->
        <div class="auth-banner">
            <div class="slider-container" id="sliderContainer">
                <!-- Slide 1 -->
                <div class="slide active"
                    style="background-image: url('https://image.tmdb.org/t/p/original/8cdWjvZQUExUUTzyp4t6EDMubfO.jpg');">
                    <div class="slide-text">
                        <h2>Pulang Kampung</h2>
                        <p>Drama, Musical • Segera Tayang</p>
                    </div>
                </div>
                <!-- Slide 2 -->
                <div class="slide"
                    style="background-image: url('https://image.tmdb.org/t/p/original/vpnVM9B6NMmQpWeZvzLvDESb2QY.jpg');">
                    <div class="slide-text">
                        <h2>Inside Out 2</h2>
                        <p>Animation, Family • Sedang Tayang</p>
                    </div>
                </div>
                <!-- Slide 3 -->
                <div class="slide"
                    style="background-image: url('https://image.tmdb.org/t/p/original/9l1eZiJHmhr5jIlthMdJN5WYoff.jpg');">
                    <div class="slide-text">
                        <h2>Deadpool & Wolverine</h2>
                        <p>Action, Comedy • Tayang 2024</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Kanan -->
        <div class="auth-form-wrapper">
            <div class="auth-card">
                <div class="auth-logo">🎬 BioskopApp</div>
                <h1 class="auth-title">Masuk Akun</h1>
                <p class="auth-subtitle">Silakan masuk untuk memesan tiket bioskop favoritmu.</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn-auth">Masuk</button>
                </form>

                <div class="auth-link">
                    Belum punya akun? <a href="register.php">Daftar Sekarang</a>
                </div>
                <div style="text-align: right; margin-bottom: 15px;">
                    <a href="forgot_password.php"
                        style="font-size: 13px; color: var(--accent); text-decoration: none;">Lupa Password?</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentSlide = 0;
        const slides = document.querySelectorAll('.slide');

        if (slides.length > 0) {
            setInterval(() => {
                slides[currentSlide].classList.remove('active');
                currentSlide = (currentSlide + 1) % slides.length;
                slides[currentSlide].classList.add('active');
            }, 4000); // Ganti gambar tiap 4 detik
        }
    </script>

</body>

</html>