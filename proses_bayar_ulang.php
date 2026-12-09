<?php
session_start();
include 'config.php';
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Sesi habis, silakan login ulang.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = $_POST['order_id'];
    $method = $_POST['payment_method'];
    $user_id = $_SESSION['user_id'];

    // Update status jadi Success
    $sql = "UPDATE orders SET status = 'Success', payment_method = '$method' WHERE id = $order_id AND user_id = $user_id";
    
    if ($conn->query($sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Pembayaran Berhasil!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal: ' . $conn->error]);
    }
}
?>