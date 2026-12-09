<?php
session_start();
include 'config.php';
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Belum login']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$cart = $data['cart'];
$method = $data['method'];
$user_id = $_SESSION['user_id'];

if(empty($cart)) {
    echo json_encode(['status' => 'error', 'message' => 'Keranjang kosong']);
    exit;
}

$success = true;
foreach($cart as $id => $item) {
    $qty = $item['qty'];
    $name = $conn->real_escape_string($item['name']);
    
    // UPDATE status dari Unpaid jadi Success
    $sql = "UPDATE orders SET status = 'Success', payment_method = '$method' 
            WHERE user_id = $user_id AND movie_id = 0 AND food = '$name' AND qty = $qty AND status = 'Unpaid' LIMIT 1";
    
    if(!$conn->query($sql)) {
        $success = false;
        break;
    }
}

if($success) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal update status: ' . $conn->error]);
}
?>