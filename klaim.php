<?php
include 'config.php';
$user_id = 1; // Simulasi
$voucher_id = $_POST['voucher_id'];

$cek = $conn->query("SELECT * FROM user_vouchers WHERE user_id = $user_id AND voucher_id = $voucher_id");
if($cek->num_rows > 0) {
    echo "<script>alert('Voucher sudah diklaim!'); window.location.href='promo.php';</script>";
} else {
    $conn->query("INSERT INTO user_vouchers (user_id, voucher_id) VALUES ($user_id, $voucher_id)");
    echo "<script>alert('Voucher berhasil diklaim!'); window.location.href='promo.php';</script>";
}
?>