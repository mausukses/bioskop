<?php
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = 1; // Simulasi login (karena belum ada sistem auth beneran)
    $movie_id = $_POST['movie_id'];
    $cinema_id = $_POST['cinema_id'];
    $seats = $_POST['seats'];
    $qty = $_POST['qty'];
    $food = $_POST['food'];

    if (empty($seats)) {
        echo "<script>alert('Pilih kursi dulu!'); window.history.back();</script>";
        exit;
    }

    // Simpan ke tabel orders
    $sql = "INSERT INTO orders (user_id, movie_id, cinema_id, seats, qty, food) 
            VALUES ($user_id, $movie_id, $cinema_id, '$seats', $qty, '$food')";
    
    if ($conn->query($sql)) {
        // Simpan ke tabel booked_seats biar ga bisa dipilih lagi
        $seatArr = explode(',', $seats);
        foreach($seatArr as $s) {
            $s = trim($s);
            $conn->query("INSERT INTO booked_seats (cinema_id, movie_id, seat_code) VALUES ($cinema_id, $movie_id, '$s')");
        }
        echo "<script>alert('Tiket berhasil dipesan!'); window.location.href='my-orders.php';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>