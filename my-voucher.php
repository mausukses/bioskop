<?php 
session_start();
if(!isset($_SESSION['user_id'])) {
    echo "<script>alert('Silakan login terlebih dahulu!'); window.location.href='login.php';</script>";
    exit;
}

include 'config.php'; 
$vouchers = $conn->query("SELECT v.* FROM vouchers v JOIN user_vouchers uv ON v.id = uv.voucher_id WHERE uv.user_id = 1");
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><link rel="stylesheet" href="style.css"><title>My Voucher</title></head>
<body>
        <!-- Contoh di my-orders.php -->
    <div class="section-title" style="display: flex; align-items: center;">
        <a href="index.php" class="btn-back-global">←</a> My voucher
    </div>
    
    <div style="padding: 0 20px;">
        <?php if($vouchers->num_rows == 0): ?>
            <div class="empty-state">
                <div class="icon">🎫</div>
                <p>Belum ada voucher tersimpan.</p>
            </div>
        <?php else: ?>
            <?php while($v = $vouchers->fetch_assoc()): ?>
                <div class="voucher-ticket">
                    <div style="font-size:12px; font-weight:bold; opacity:0.8;">VOUCHER BIOSKOP</div>
                    <h3 style="font-size:20px; margin:5px 0;"><?= $v['title'] ?></h3>
                    <p style="font-size:13px;"><?= $v['description'] ?></p>
                    <div style="margin-top:20px; border-top:1px dashed rgba(15,23,42,0.3); padding-top:10px; display:flex; justify-content:space-between;">
                        <span style="font-size:12px;">Kode:</span>
                        <b style="font-size:14px; letter-spacing:2px;"><?= $v['code'] ?></b>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <div class="bottom-nav">
        <a href="index.php"><span class="icon">🏠</span> Home</a>
        <a href="my-orders.php"><span class="icon">📄</span> My Orders</a>
        <a href="promo.php"><span class="icon">🎁</span> Promo</a>
        <a href="profile.php" class="active"><span class="icon">👤</span> Profile</a>
    </div>
</body>
</html>