<?php
session_start();
include 'config.php'; // <--- PASTIKAN BARIS INI ADA

// Cek login
if (!isset($_SESSION['user_id'])) {
    echo "<script> window.location.href='login.php';</script>";
    exit;
}

// Tangkap data dari detail.php
$movie_id = $_POST['movie_id'] ?? 0;
$cinema_id = $_POST['cinema_id'] ?? 0;
$seats = $_POST['seats'] ?? '';
$qty = $_POST['qty'] ?? 1;

if (empty($seats) || $movie_id == 0) {
    echo "<script>alert('Pilih kursi dulu!'); window.history.back();</script>";
    exit;
}

$movie = $conn->query("SELECT * FROM movies WHERE id = $movie_id")->fetch_assoc();
$cinema = $conn->query("SELECT * FROM cinemas WHERE id = $cinema_id")->fetch_assoc();
$total = $cinema['price'] * $qty;
// --- LOGIC SIMPAN PESANAN SEBAGAI UNPAID ---
// Cek dulu, jangan sampai dobel simpan kalau user nge-refresh halaman
$cek_order = $conn->query("SELECT id FROM orders WHERE user_id = {$_SESSION['user_id']} AND movie_id = $movie_id AND cinema_id = $cinema_id AND seats = '$seats' AND status = 'Unpaid'");

if ($cek_order->num_rows == 0) {
    // Kalau belum ada, simpan sekarang dengan status Unpaid
    $conn->query("INSERT INTO orders (user_id, movie_id, cinema_id, seats, qty, food, status, payment_method) 
                  VALUES ({$_SESSION['user_id']}, $movie_id, $cinema_id, '$seats', $qty, '-', 'Unpaid', 'Belum Dipilih')");

    // Kunci kursinya (biar orang lain ga bisa milih kursi yang sama)
    $seatArr = explode(',', $seats);
    foreach ($seatArr as $s) {
        $s = trim($s);
        // Cek lagi biar ga dobel insert ke booked_seats
        $cek_seat = $conn->query("SELECT id FROM booked_seats WHERE cinema_id = $cinema_id AND movie_id = $movie_id AND seat_code = '$s'");
        if ($cek_seat->num_rows == 0) {
            $conn->query("INSERT INTO booked_seats (cinema_id, movie_id, seat_code) VALUES ($cinema_id, $movie_id, '$s')");
        }
    }
}
// --- AKHIR LOGIC SIMPAN UNPAID ---
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Pembayaran</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <div class="header" style="justify-content: flex-start; align-items: center;">
        <a href="index.php" class="btn-back-global">←</a>
        <h2 style="font-size: 18px; margin: 0;">Konfirmasi Pesanan</h2> <!-- atau Konfirmasi Pesanan di checkout -->
    </div>

    <div class="card">
        <h3><?= $movie['title'] ?></h3>
        <p class="card-subtitle"><?= $cinema['name'] ?> - Studio <?= $cinema['studio'] ?></p>
        <hr style="border-color: var(--border); margin: 15px 0;">

        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
            <span>Kursi (<?= $qty ?>x)</span>
            <strong><?= $seats ?></strong>
        </div>
        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
            <span>Harga Tiket</span>
            <span>Rp <?= number_format($cinema['price']) ?></span>
        </div>

        <hr style="border-color: var(--border); margin: 15px 0;">
        <div
            style="display: flex; justify-content: space-between; font-size: 18px; font-weight: bold; color: var(--accent);">
            <span>Total Bayar</span>
            <span>Rp <?= number_format($total) ?></span>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-bottom: 15px;">Metode Pembayaran</h3>
        <form id="ticketPaymentForm">
            <input type="hidden" name="movie_id" value="<?= $movie_id ?>">
            <input type="hidden" name="cinema_id" value="<?= $cinema_id ?>">
            <input type="hidden" name="seats" value="<?= $seats ?>">
            <input type="hidden" name="qty" value="<?= $qty ?>">
            <input type="hidden" name="total" value="<?= $total ?>">

            <label
                style="display: block; padding: 15px; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 10px; cursor: pointer;">
                <input type="radio" name="payment_method" value="QRIS" onchange="showPaymentDetail('QRIS')" checked>
                QRIS (GoPay, OVO, Dana)
            </label>
            <label
                style="display: block; padding: 15px; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 10px; cursor: pointer;">
                <input type="radio" name="payment_method" value="Virtual Account" onchange="showPaymentDetail('VA')">
                Virtual Account Bank
            </label>
            <label
                style="display: block; padding: 15px; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 20px; cursor: pointer;">
                <input type="radio" name="payment_method" value="Cash" onchange="showPaymentDetail('Cash')"> Bayar
                di Kasir
            </label>

            <!-- KOTAK DETAIL PEMBAYARAN -->
            <div id="paymentDetailBox" class="payment-detail-box">
                <div id="view-QRIS" style="display: none;">
                    <p style="margin-bottom: 15px; text-align: center;">Scan QRIS di bawah ini:</p>
                    <div class="fake-qr" id="qrContainer"></div>
                    <div class="timer-text" id="qrTimer">60s</div>
                    <p style="font-size: 12px; color: var(--text-muted); text-align: center;">Kode akan diperbarui
                        otomatis.</p>
                </div>
                <div id="view-VA" style="display: none;">
                    <p class="code-label">Nomor Virtual Account</p>
                    <div class="big-code" id="vaCode">-</div>
                    <p style="font-size: 12px; color: var(--text-muted); text-align: center;">Silakan transfer
                        sesuai nominal.</p>
                </div>
                <div id="view-Cash" style="display: none;">
                    <p class="code-label">Tunjukkan Kode Ini ke Kasir</p>
                    <div class="big-code" id="cashCode">-</div>
                    <p style="font-size: 12px; color: var(--text-muted); text-align: center;">Bayar di meja kasir
                        bioskop.</p>
                </div>
            </div>

            <button type="submit" id="btnBayarTiket" class="btn-primary" style="margin-top: 20px;">Bayar
                Sekarang</button>
        </form>
    </div>

    <div class="bottom-nav">
        <a href="index.php"><span class="icon">🏠</span> Home</a>
        <a href="my-orders.php"><span class="icon">📄</span> My Orders</a>
        <a href="promo.php"><span class="icon">🎁</span> Promo</a>
        <a href="profile.php"><span class="icon">👤</span> Profile</a>
    </div>


    <script>
        // --- LOGIC DETAIL PEMBAYARAN (QRIS, VA, CASH) ---
        let qrInterval;

        function showPaymentDetail(method) {
            const box = document.getElementById('paymentDetailBox');
            box.style.display = 'block';

            document.getElementById('view-QRIS').style.display = 'none';
            document.getElementById('view-VA').style.display = 'none';
            document.getElementById('view-Cash').style.display = 'none';

            clearInterval(qrInterval);

            if (method === 'QRIS') {
                document.getElementById('view-QRIS').style.display = 'block';
                startQRTime();
            } else if (method === 'VA') {
                document.getElementById('view-VA').style.display = 'block';
                generateVA();
            } else if (method === 'Cash') {
                document.getElementById('view-Cash').style.display = 'block';
                generateCashCode();
            }
        }

        function generateQR() {
            const container = document.getElementById('qrContainer');
            container.innerHTML = '';

            // Gua paksa styling-nya di sini biar ga bisa diakalin sama CSS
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
                // Paksa styling kotaknya juga
                pixel.style.width = '100%';
                pixel.style.height = '100%';
                pixel.style.aspectRatio = '1/1';
                pixel.style.backgroundColor = (Math.random() > 0.5) ? 'white' : 'black';

                container.appendChild(pixel);
            }
        }

        function startQRTime() {
            generateQR();
            let timeLeft = 60;
            document.getElementById('qrTimer').innerText = timeLeft + 's';
            qrInterval = setInterval(() => {
                timeLeft--;
                document.getElementById('qrTimer').innerText = timeLeft + 's';
                if (timeLeft <= 0) {
                    clearInterval(qrInterval);
                    generateQR();
                    startQRTime();
                }
            }, 1000);
        }

        function generateVA() {
            let randomNum = Math.floor(10000000 + Math.random() * 90000000);
            document.getElementById('vaCode').innerText = "0082" + randomNum;
        }

        function generateCashCode() {
            let randomNum = Math.floor(100 + Math.random() * 900);
            document.getElementById('cashCode').innerText = "#" + randomNum;
        }

        // Panggil QRIS pas pertama kali load
        showPaymentDetail('QRIS');

        // --- LOGIC SUBMIT & SWEETALERT ---
        document.getElementById('ticketPaymentForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const btn = document.getElementById('btnBayarTiket');
            btn.innerText = 'Memproses...';
            btn.disabled = true;

            const formData = new FormData(this);

            fetch('proses_payment.php', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Pembayaran Berhasil!',
                            text: data.message,
                            confirmButtonColor: '#38bdf8',
                            allowOutsideClick: false
                        }).then(() => {
                            window.location.href = 'my-orders.php';
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Oops...', text: data.message, confirmButtonColor: '#38bdf8' });
                        btn.innerText = 'Bayar Sekarang';
                        btn.disabled = false;
                    }
                })
                .catch(err => {
                    Swal.fire({ icon: 'error', title: 'Error Sistem', text: 'Coba lagi nanti.' });
                    btn.innerText = 'Bayar Sekarang';
                    btn.disabled = false;
                });
        });
    </script>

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