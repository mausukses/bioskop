<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    
    // Tangkap data JSON dari Fetch API di cart.php
    $cart = json_decode($_POST['cart_data'], true);

    if (!empty($cart)) {
        foreach ($cart as $id => $item) {
            $qty = $item['qty'];
            $name = $conn->real_escape_string($item['name']);
            
            $sql = "INSERT INTO orders (user_id, movie_id, seats, qty, food, status, payment_method) 
                    VALUES ($user_id, 0, '-', $qty, '$name', 'Unpaid', 'Belum Dipilih')";
            $conn->query($sql);
        }
    }
    
    // Kasih respon 200 OK ke JavaScript
    http_response_code(200);
}
?>