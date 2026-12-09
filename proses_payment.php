<?php
session_start();
include 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Sesi habis, silakan login ulang.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $movie_id = $_POST['movie_id'];
    $cinema_id = $_POST['cinema_id'];
    $seats = $_POST['seats'];
    $method = $_POST['payment_method'];

    // UPDATE STATUS JADI SUCCESS
    $sql = "UPDATE orders SET status = 'Success', payment_method = '$method' 
            WHERE user_id = $user_id AND movie_id = $movie_id AND cinema_id = $cinema_id AND seats = '$seats' AND status = 'Unpaid'";
    
    if ($conn->query($sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Pembayaran Berhasil!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal: ' . $conn->error]);
    }
}
?>