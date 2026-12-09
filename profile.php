<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include 'config.php';

$uid = $_SESSION['user_id'];

// --- LOGIC HANDLE GANTI TEMA (TANPA ALERT) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'change_theme') {
    $new_theme = $_POST['theme'];

    // Update database
    $conn->query("UPDATE users SET theme = '$new_theme' WHERE id = $uid");

    // Kasih respon JSON biar JS tau prosesnya berhasil
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success']);
    exit;
}

// Ambil data user buat nampilin tema saat ini
$user = $conn->query("SELECT * FROM users WHERE id = $uid")->fetch_assoc();
$is_dark = $user['theme'] == 'dark';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Profile</title>
    <style>
        /* Override body background buat tema terang */
        body {
            background-color:
                <?= $is_dark ? 'var(--bg-dark)' : '#f1f5f9' ?>
            ;
            color:
                <?= $is_dark ? 'var(--text-main)' : '#0f172a' ?>
            ;
        }

        .card {
            background:
                <?= $is_dark ? 'var(--bg-card)' : '#ffffff' ?>
            ;
            color:
                <?= $is_dark ? 'var(--text-main)' : '#0f172a' ?>
            ;
            border-color:
                <?= $is_dark ? 'var(--border)' : '#e2e8f0' ?>
            ;
        }

        .bottom-nav {
            background:
                <?= $is_dark ? 'var(--bg-card)' : '#ffffff' ?>
            ;
            border-color:
                <?= $is_dark ? 'var(--border)' : '#e2e8f0' ?>
            ;
        }
    </style>
</head>

<body>
        <!-- Contoh di my-orders.php -->
    <div class="section-title" style="display: flex; align-items: center;">
        <a href="index.php" class="btn-back-global">←</a> Profile saya
    </div>

    <div class="profile-header">
        <img src="https://ui-avatars.com/api/?name=<?= $user['name'] ?>&background=38bdf8&color=0f172a&size=128"
            class="profile-avatar">
        <div class="profile-name"><?= $user['name'] ?></div>
        <div class="profile-email"><?= $user['email'] ?></div>
    </div>

    <div class="card">
        <!-- Tambahin ID di form -->
        <form id="themeForm">
            <label style="font-size:14px; font-weight:600; margin-bottom:10px; display:block;">Pengaturan
                Aplikasi</label>

            <div style="margin-bottom: 15px;">
                <span style="font-size:13px; color:var(--text-muted);">Tema Tampilan</span>
                <select name="theme" id="themeSelect" onchange="gantiTemaOtomatis(this.value)"
                    style="width:100%; padding:10px; background:var(--bg-input); color:var(--text-main); border:1px solid var(--border); border-radius:8px; margin-top:5px;">
                    <option value="dark" <?= $user['theme'] == 'dark' ? 'selected' : '' ?>>🌙 Gelap (Dark Mode)</option>
                    <option value="light" <?= $user['theme'] == 'light' ? 'selected' : '' ?>>☀️ Terang (Light Mode)
                    </option>
                </select>
            </div>
        </form>
    </div>

    <div class="text-center mt-4 mb-2">
        <a href="#" style="color:var(--accent); text-decoration:none; font-size:14px;">Pusat Bantuan (Help Center)</a>
    </div>

    <div class="bottom-nav">
        <a href="index.php"><span class="icon">🏠</span> Home</a>
        <a href="my-orders.php"><span class="icon">📄</span> My Orders</a>
        <a href="promo.php"><span class="icon">🎁</span> Promo</a>
        <a href="profile.php" class="active"><span class="icon">👤</span> Profile</a>
    </div>

        <script>
        // Fungsi yang dipanggil pas dropdown diganti
        function gantiTemaOtomatis(theme) {
            // 1. Ubah tampilan saat ini secara instan (tanpa reload)
            if (theme === 'light') {
                document.body.classList.add('light-mode');
            } else {
                document.body.classList.remove('light-mode');
            }

            // 2. Simpan ke database di background (pakai AJAX)
            const formData = new FormData();
            formData.append('action', 'change_theme');
            formData.append('theme', theme);

            fetch('profile.php', {
                method: 'POST',
                body: formData
            });
            // Nggak perlu ada .then() karena kita nggak butuh notifikasi apa-apa
        }
    </script>
</body>

</html>