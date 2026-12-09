<?php
session_start();
include 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    
    // Cek email ada di database atau nggak
    $cek = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $cek->bind_param("s", $email);
    $cek->execute();
    
    if ($cek->get_result()->num_rows > 0) {
        // Simulasi kirim email
        $message = "Link reset password udah dikirim ke email lu! (Simulasi)";
    } else {
        $message = "Email nggak terdaftar bro.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-banner"></div>
        <div class="auth-form-wrapper">
            <div class="auth-card">
                <div class="auth-logo">🎬 BioskopApp</div>
                <h1 class="auth-title">Lupa Password</h1>
                <p class="auth-subtitle">Masukkan email lu buat reset password.</p>

                <?php if($message): ?>
                    <div class="alert alert-danger" style="background:rgba(56,189,248,0.1); color:#38bdf8; border-color:#38bdf8;">
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                    </div>
                    <button type="submit" class="btn-auth">Kirim Link Reset</button>
                </form>

                <div class="auth-link">
                    Ingat password? <a href="login.php">Kembali ke Login</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>