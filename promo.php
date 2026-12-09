<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    echo "<script> window.location.href='login.php';</script>";
    exit;
} 
 include 'config.php';
$vouchers = $conn->query("SELECT * FROM vouchers");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Promo</title>
</head>

<body>
    <div class="section-title">
        <a href="index.php" class="btn-back-global">←</a>
        Promo Spesial
        <a href="my-voucher.php"
            style="font-size:12px; color:var(--accent); text-decoration:none; border:1px solid var(--accent); padding:4px 10px; border-radius:20px;">My
            Voucher</a>
    </div>

    <div style="padding: 0 20px;">
        <?php while ($v = $vouchers->fetch_assoc()): ?>
            <div class="promo-card">
                <h3><?= $v['title'] ?></h3>
                <p class="card-subtitle mt-2"><?= $v['description'] ?></p>
                <div class="promo-code"><?= $v['code'] ?></div>
                <form action="klaim.php" method="POST" class="mt-4">
                    <input type="hidden" name="voucher_id" value="<?= $v['id'] ?>">
                    <button type="submit" class="btn-primary" style="padding: 10px; font-size:14px;">Klaim Voucher</button>
                </form>
            </div>
        <?php endwhile; ?>
    </div>

    <div class="bottom-nav">
        <a href="index.php"><span class="icon">🏠</span> Home</a>
        <a href="my-orders.php"><span class="icon">📄</span> My Orders</a>
        <a href="promo.php" class="active"><span class="icon">🎁</span> Promo</a>
        <a href="profile.php"><span class="icon">👤</span> Profile</a>
    </div>

    <?php if(isset($_SESSION['user_id'])): 
        $u_theme = $conn->query("SELECT theme FROM users WHERE id = {$_SESSION['user_id']}")->fetch_assoc();
    ?>
    <script>
        // Cek tema dari database pas halaman dibuka
        if("<?= $u_theme['theme'] ?>" === "light") {
            document.body.classList.add('light-mode');
        }
    </script>
    <?php endif; ?>

</body>

</html>