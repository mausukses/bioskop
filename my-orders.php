<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include 'config.php';

$uid = $_SESSION['user_id'];
$orders = $conn->query("SELECT o.*, m.title FROM orders o LEFT JOIN movies m ON o.movie_id = m.id WHERE o.user_id = $uid ORDER BY o.created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>My Orders</title>
</head>

<body>
    <div class="section-title"><a href="index.php" class="btn-back-global">←</a>Pesanan Saya</div>

    <?php if ($orders->num_rows == 0): ?>
        <a href="index.php" class="btn-back-global">←</a> Pesanan Saya
    <?php else: ?>
        <?php while ($row = $orders->fetch_assoc()): ?>
            <div class="card">
                <div class="card-header">
                    <!-- Judul (Tiket atau Makanan) -->
                    <div class="card-title"><?= $row['movie_id'] == 0 ? '🍿 ' . $row['food'] : $row['title'] ?></div>

                    <!-- Badge Status -->
                    <?php if ($row['status'] == 'Unpaid'): ?>
                        <span class="badge"
                            style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3);">Unpaid</span>
                    <?php else: ?>
                        <span class="badge badge-success">Success</span>
                    <?php endif; ?>
                </div>

                <!-- Detail Pesanan -->
                <?php if ($row['movie_id'] != 0): ?>
                    <div class="card-subtitle mt-2">Kursi: <b style="color:var(--accent)"><?= $row['seats'] ?></b>
                        (<?= $row['qty'] ?> tiket)</div>
                    <div class="card-subtitle mt-2">Metode Bayar: <?= $row['payment_method'] ?></div>
                <?php else: ?>
                    <div class="card-subtitle mt-2">Pesanan Makanan (<?= $row['qty'] ?> Porsi)</div>
                    <div class="card-subtitle mt-2">Metode Bayar: <?= $row['payment_method'] ?></div>
                <?php endif; ?>

                <!-- TOMBOL BAYAR (Muncul cuma kalau Unpaid) -->
                <?php if ($row['status'] == 'Unpaid'): ?>
                    <form action="bayar_ulang.php" method="POST" style="margin-top: 15px;">
                        <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                        <input type="hidden" name="type" value="<?= $row['movie_id'] == 0 ? 'food' : 'ticket' ?>">
                        <button type="submit" class="btn-primary" style="padding: 10px; font-size: 14px;">Bayar Sekarang</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>

    <div class="bottom-nav">
        <a href="index.php"><span class="icon">🏠</span> Home</a>
        <a href="my-orders.php" class="active"><span class="icon">📄</span> My Orders</a>
        <a href="promo.php"><span class="icon">🎁</span> Promo</a>
        <a href="profile.php"><span class="icon">👤</span> Profile</a>
    </div>

    <?php if (isset($_SESSION['user_id'])):
        $u_theme = $conn->query("SELECT theme FROM users WHERE id = {$_SESSION['user_id']}")->fetch_assoc();
        ?>
        <script>
            // Cek tema dari database pas halaman dibuka
            if ("<?= $u_theme['theme'] ?>" === "light") {
                document.body.classList.add('light-mode');
            }
        </script>
    <?php endif; ?>
</body>

</html>