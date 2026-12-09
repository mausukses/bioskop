<?php
session_start();
include 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// LOGIC PHP DIPINDAH KE SINI (SEBAGAI API RESPON)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    header('Content-Type: application/json');

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm'];

    if ($password !== $confirm) {
        echo json_encode(['status' => 'error', 'message' => 'Password dan Konfirmasi tidak sama!']);
        exit;
    }

    if (strlen($password) < 6) {
        echo json_encode(['status' => 'error', 'message' => 'Password minimal 6 karakter!']);
        exit;
    }

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Email sudah terdaftar. Silakan login.']);
        exit;
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $hashed);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Akun berhasil dibuat!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal mendaftar: ' . $conn->error]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Bioskop App</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth.css">
    <!-- Panggil SweetAlert -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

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
    <div class="auth-form-wrapper">
        <div class="auth-card">
            <div class="auth-logo">🎬 BioskopApp</div>
            <h1 class="auth-title">Buat Akun</h1>
            <p class="auth-subtitle">Daftar sekarang dan nikmati kemudahan pesan tiket.</p>

            <!-- TAMBAHIN ID DI FORM -->
            <form id="registerForm" method="POST">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" placeholder="Benn" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter"
                        required>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <input type="password" name="confirm" class="form-control" placeholder="Ulangi password" required>
                </div>
                <button type="submit" id="btnDaftar" class="btn-auth">Daftar</button>
            </form>

            <div class="auth-link">
                Sudah punya akun? <a href="login.php">Masuk di sini</a>
            </div>
        </div>
    </div>
</div>

<!-- SCRIPT AJAX & SWEETALERT -->
<script>
    document.getElementById('registerForm').addEventListener('submit', function (e) {
        e.preventDefault(); // Tahan form biar ga reload

        const btn = document.getElementById('btnDaftar');
        btn.innerText = 'Memproses...';
        btn.disabled = true;

        const formData = new FormData(this);

        fetch('register.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // MUNCULIN SWEETALERT KALAU BERHASIL
                    Swal.fire({
                        icon: 'success',
                        title: 'Yeay!',
                        text: data.message,
                        confirmButtonColor: '#38bdf8',
                        confirmButtonText: 'Login Sekarang',
                        allowOutsideClick: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = 'login.php';
                        }
                    });
                } else {
                    // MUNCULIN SWEETALERT KALAU ERROR
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: data.message,
                        confirmButtonColor: '#38bdf8'
                    });
                    btn.innerText = 'Daftar';
                    btn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error Sistem',
                    text: 'Terjadi kesalahan, coba lagi nanti.',
                });
                btn.innerText = 'Daftar';
                btn.disabled = false;
            });
    });
</script>
</body>

</html>