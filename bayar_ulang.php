<?php
session_start();
if(!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
include 'config.php';

$order_id = $_POST['order_id'];
$type = $_POST['type']; // 'food' atau 'ticket'

// Ambil data order dari database
$order = $conn->query("SELECT * FROM orders WHERE id = $order_id AND user_id = {$_SESSION['user_id']}")->fetch_assoc();

if(!$order) { die("Pesanan tidak ditemukan."); }

// Hitung total harga
if($type == 'food') {
    $food = $conn->query("SELECT price FROM foods WHERE name = '{$order['food']}'")->fetch_assoc();
    $total = $food['price'] * $order['qty'];
    $title = $order['food'];
} else {
    $cinema = $conn->query("SELECT price, name FROM cinemas WHERE id = {$order['cinema_id']}")->fetch_assoc();
    $total = $cinema['price'] * $order['qty'];
    $movie = $conn->query("SELECT title FROM movies WHERE id = {$order['movie_id']}")->fetch_assoc();
    $title = $movie['title'] . " (" . $order['seats'] . ")";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bayar Pesanan</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* CSS Fake QRIS */
        .fake-qr { display: grid; grid-template-columns: repeat(10, 1fr); grid-template-rows: repeat(10, 1fr); gap: 3px; width: 180px; height: 180px; margin: 0 auto 15px; background: white; padding: 12px; border-radius: 5px; }
        .qr-pixel { background: #000; width: 100%; height: 100%; aspect-ratio: 1/1; }
        .qr-pixel.white { background: #fff; }
        .timer-text { font-size: 20px; font-weight: bold; color: #ef4444; margin-bottom: 10px; text-align: center;}
        .big-code { font-size: 28px; font-weight: 800; letter-spacing: 2px; color: var(--accent); margin: 10px 0; text-align: center;}
        .payment-detail-box { display: none; margin-top: 20px; padding: 20px; background: var(--bg-card); border: 1px dashed var(--accent); border-radius: 10px; }
    </style>
</head>
<body>
    <div class="header" style="justify-content: flex-start; align-items: center;">
        <a href="my-orders.php" class="btn-back-global">←</a>
        <h2 style="font-size: 18px; margin: 0;">Selesaikan Pembayaran</h2>
    </div>

    <div class="card" style="margin-top: 20px;">
        <h3><?= $title ?></h3>
        <p class="card-subtitle">Order ID: #<?= $order['id'] ?></p>
        <hr style="border-color: var(--border); margin: 15px 0;">
        <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: bold; color: var(--accent);">
            <span>Total Tagihan</span>
            <span>Rp <?= number_format($total, 0, ',', '.') ?></span>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-bottom: 15px;">Pilih Metode Pembayaran</h3>
        <form id="payAgainForm">
            <input type="hidden" name="order_id" value="<?= $order_id ?>">
            
            <label style="display: block; padding: 15px; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 10px; cursor: pointer;">
                <input type="radio" name="payment_method" value="QRIS" onchange="showPaymentDetail('QRIS')" checked> QRIS
            </label>
            <label style="display: block; padding: 15px; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 10px; cursor: pointer;">
                <input type="radio" name="payment_method" value="Virtual Account" onchange="showPaymentDetail('VA')"> Virtual Account
            </label>
            <label style="display: block; padding: 15px; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 20px; cursor: pointer;">
                <input type="radio" name="payment_method" value="Cash" onchange="showPaymentDetail('Cash')"> Bayar di Kasir
            </label>

            <!-- DETAIL PEMBAYARAN -->
            <div id="paymentDetailBox" class="payment-detail-box">
                <div id="view-QRIS" style="display: none;">
                    <p style="margin-bottom: 15px; text-align: center;">Scan QRIS:</p>
                    <div class="fake-qr" id="qrContainer"></div>
                    <div class="timer-text" id="qrTimer">60s</div>
                </div>
                <div id="view-VA" style="display: none;">
                    <p class="code-label" style="text-align: center;">Nomor Virtual Account</p>
                    <div class="big-code" id="vaCode">-</div>
                </div>
                <div id="view-Cash" style="display: none;">
                    <p class="code-label" style="text-align: center;">Kode Kasir</p>
                    <div class="big-code" id="cashCode">-</div>
                </div>
            </div>

            <button type="submit" id="btnBayarUlang" class="btn-primary" style="margin-top: 20px;">Konfirmasi Pembayaran</button>
        </form>
    </div>

    <script>
        // --- LOGIC QRIS, VA, CASH (Sama kayak sebelumnya) ---
        let qrInterval;
        function showPaymentDetail(method) {
            document.getElementById('paymentDetailBox').style.display = 'block';
            document.getElementById('view-QRIS').style.display = 'none';
            document.getElementById('view-VA').style.display = 'none';
            document.getElementById('view-Cash').style.display = 'none';
            clearInterval(qrInterval);

            if (method === 'QRIS') {
                document.getElementById('view-QRIS').style.display = 'block';
                startQRTime();
            } else if (method === 'VA') {
                document.getElementById('view-VA').style.display = 'block';
                let randomNum = Math.floor(10000000 + Math.random() * 90000000);
                document.getElementById('vaCode').innerText = "0082" + randomNum;
            } else if (method === 'Cash') {
                document.getElementById('view-Cash').style.display = 'block';
                let randomNum = Math.floor(100 + Math.random() * 900);
                document.getElementById('cashCode').innerText = "#" + randomNum;
            }
        }

        function startQRTime() {
            const container = document.getElementById('qrContainer');
            container.innerHTML = '';
            container.style.display = 'grid';
            container.style.gridTemplateColumns = 'repeat(10, 1fr)';
            container.style.gridTemplateRows = 'repeat(10, 1fr)';
            container.style.gap = '2px';
            container.style.width = '180px';
            container.style.height = '180px';
            container.style.margin = '0 auto 15px';
            container.style.background = 'white';
            container.style.padding = '10px';
            container.style.borderRadius = '5px';

            for (let i = 0; i < 100; i++) {
                const pixel = document.createElement('div');
                pixel.style.width = '100%'; pixel.style.height = '100%'; pixel.style.aspectRatio = '1/1';
                pixel.style.backgroundColor = (Math.random() > 0.5) ? 'white' : 'black';
                container.appendChild(pixel);
            }

            let timeLeft = 60;
            document.getElementById('qrTimer').innerText = timeLeft + 's';
            qrInterval = setInterval(() => {
                timeLeft--;
                document.getElementById('qrTimer').innerText = timeLeft + 's';
                if (timeLeft <= 0) {
                    clearInterval(qrInterval);
                    startQRTime(); // Loop
                }
            }, 1000);
        }
        showPaymentDetail('QRIS'); // Panggil pertama

        // --- LOGIC BAYAR ULANG ---
        document.getElementById('payAgainForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('btnBayarUlang');
            btn.innerText = 'Memproses...'; btn.disabled = true;

            const formData = new FormData(this);

            fetch('proses_bayar_ulang.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    Swal.fire({
                        icon: 'success', title: 'Pembayaran Berhasil!', text: 'Status pesanan lu udah lunas.',
                        confirmButtonColor: '#38bdf8', allowOutsideClick: false
                    }).then(() => window.location.href = 'my-orders.php');
                } else {
                    Swal.fire({icon: 'error', title: 'Gagal', text: data.message, confirmButtonColor: '#38bdf8'});
                    btn.innerText = 'Konfirmasi Pembayaran'; btn.disabled = false;
                }
            });
        });
    </script>
</body>
</html>