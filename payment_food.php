<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include 'config.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Makanan</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .payment-option {
            display: block;
            padding: 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: 0.3s;
        }

        .payment-option:hover {
            border-color: var(--accent);
        }

        .payment-option input[type="radio"] {
            margin-right: 10px;
        }

        .payment-detail-box {
            display: none;
            margin-top: 20px;
            padding: 20px;
            background: var(--bg-card);
            border: 1px dashed var(--accent);
            border-radius: 10px;
            text-align: center;
        }

        /* CSS Fake QRIS */
        /* CSS Fake QRIS */
        .fake-qr {
            display: grid;
            grid-template-columns: repeat(10, 1fr);
            grid-template-rows: repeat(10, 1fr);
            gap: 3px;
            /* Gua tebelin gap-nya */
            width: 200px;
            /* Gua gedein dikit */
            height: 200px;
            margin: 0 auto 15px;
            background: white;
            padding: 12px;
            border-radius: 5px;
        }

        .qr-pixel {
            background: #000;
            /* Warna hitam pekat */
            width: 100%;
            height: 100%;
            aspect-ratio: 1/1;
        }

        .qr-pixel.white {
            background: #fff;
            /* Warna putih bersih */
        }

        .timer-text {
            font-size: 20px;
            font-weight: bold;
            color: #ef4444;
            margin-bottom: 10px;
        }

        /* CSS Kode VA & Kasir */
        .big-code {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: 2px;
            color: var(--accent);
            margin: 10px 0;
        }

        .code-label {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
        }
    </style>
</head>

<body>
    <div class="header" style="justify-content: flex-start; gap: 15px;">
        <a href="my-orders.php" class="btn-back-global">←</a>
        <h2 style="font-size: 18px; margin: 0;">Pembayaran</h2>
    </div>

    <!-- Ringkasan Total -->
    <div id="paymentSummary" style="padding: 20px;">
        <!-- Diisi JS dari Session Storage -->
    </div>

    <div class="card">
        <h3 style="margin-bottom: 15px;">Pilih Metode Pembayaran</h3>

        <label class="payment-option">
            <input type="radio" name="payment_method" value="QRIS" onchange="showPaymentDetail('QRIS')" checked>
            <b>QRIS</b> (GoPay, OVO, Dana)
        </label>
        <label class="payment-option">
            <input type="radio" name="payment_method" value="VA" onchange="showPaymentDetail('VA')">
            <b>Virtual Account Bank</b>
        </label>
        <label class="payment-option">
            <input type="radio" name="payment_method" value="Cash" onchange="showPaymentDetail('Cash')">
            <b>Bayar di Kasir</b>
        </label>

        <!-- BOX DETAIL PEMBAYARAN (MUNCUL SESUAI PILIHAN) -->
        <div id="paymentDetailBox" class="payment-detail-box">

            <!-- Tampilan QRIS -->
            <div id="view-QRIS" style="display: none;">
                <p style="margin-bottom: 15px;">Scan QRIS di bawah ini:</p>
                <div class="fake-qr" id="qrContainer"></div>
                <div class="timer-text" id="qrTimer">60s</div>
                <p style="font-size: 12px; color: var(--text-muted);">Kode akan diperbarui otomatis.</p>
            </div>

            <!-- Tampilan VA -->
            <div id="view-VA" style="display: none;">
                <p class="code-label">Nomor Virtual Account</p>
                <div class="big-code" id="vaCode">-</div>
                <p style="font-size: 12px; color: var(--text-muted);">Silakan transfer sesuai nominal.</p>
            </div>

            <!-- Tampilan Kasir -->
            <div id="view-Cash" style="display: none;">
                <p class="code-label">Tunjukkan Kode Ini ke Kasir</p>
                <div class="big-code" id="cashCode">-</div>
                <p style="font-size: 12px; color: var(--text-muted);">Bayar di meja kasir bioskop.</p>
            </div>

        </div>

        <button type="button" onclick="prosesBayar()" class="btn-primary" style="margin-top: 20px;">Konfirmasi
            Pembayaran</button>
    </div>

    <script>
        // --- LOGIC TAMPILAN RINGKASAN (Sama kayak sebelumnya) ---
        let cart = JSON.parse(sessionStorage.getItem('cartData')) || {};
        let totalBayar = 0;
        let summaryHTML = '<div class="card"><h3>Total Tagihan</h3>';
        const foodPrices = {
            <?php
            $f_res = $conn->query("SELECT id, price FROM foods");
            while ($f = $f_res->fetch_assoc()) {
                echo "{$f['id']}: {$f['price']},";
            }
            ?>
        };
        for (let id in cart) { totalBayar += foodPrices[id] * cart[id].qty; }

        if (totalBayar === 0) {
            summaryHTML = '<div class="card"><p>Keranjang kosong.</p></div>';
        } else {
            summaryHTML += `
                <div style="display:flex; justify-content:space-between; font-size:16px; margin-bottom:10px;">
                    <span>Total Item</span>
                    <span>${Object.values(cart).reduce((a, b) => a + b.qty, 0)} Porsi</span>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:24px; font-weight:bold; color:var(--accent); border-top:1px dashed var(--border); padding-top:15px;">
                    <span>Total</span>
                    <span>Rp ${totalBayar.toLocaleString('id-ID')}</span>
                </div>
            </div>`;
        }
        document.getElementById('paymentSummary').innerHTML = summaryHTML;

        // --- LOGIC DETAIL PEMBAYARAN ---
        let qrInterval;

        function showPaymentDetail(method) {
            const box = document.getElementById('paymentDetailBox');
            box.style.display = 'block';

            // Sembunyiin semua view dulu
            document.getElementById('view-QRIS').style.display = 'none';
            document.getElementById('view-VA').style.display = 'none';
            document.getElementById('view-Cash').style.display = 'none';

            clearInterval(qrInterval); // Matiin timer QR kalau pindah metode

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

        // 1. FAKE QRIS LOGIC
        function generateQR() {
            const container = document.getElementById('qrContainer');
            container.innerHTML = '';
            // Bikin grid 10x10 pixel random
            for (let i = 0; i < 100; i++) {
                const pixel = document.createElement('div');
                pixel.className = 'qr-pixel ' + (Math.random() > 0.5 ? 'white' : '');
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
                    generateQR(); // Refresh kode baru
                    startQRTime(); // Mulai timer lagi
                }
            }, 1000);
        }

        // 2. VA LOGIC (0082 + 8 angka acak)
        function generateVA() {
            let randomNum = Math.floor(10000000 + Math.random() * 90000000); // 8 digit
            document.getElementById('vaCode').innerText = "0082" + randomNum;
        }

        // 3. CASH LOGIC (3 angka acak)
        function generateCashCode() {
            let randomNum = Math.floor(100 + Math.random() * 900); // 3 digit
            document.getElementById('cashCode').innerText = "#" + randomNum;
        }

        // Panggil QRIS pas pertama kali load
        showPaymentDetail('QRIS');

        // --- LOGIC BAYAR ---
        function prosesBayar() {
            if (totalBayar === 0) {
                Swal.fire({ icon: 'error', title: 'Kosong', text: 'Nggak ada yang bisa dibayar.', confirmButtonColor: '#38bdf8' });
                return;
            }

            const method = document.querySelector('input[name="payment_method"]:checked').value;

            fetch('proses_order_food.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cart: cart, method: method })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Pembayaran Berhasil!',
                            text: 'Pesanan lu sedang disiapkan.',
                            confirmButtonColor: '#38bdf8',
                            allowOutsideClick: false
                        }).then(() => {
                            sessionStorage.removeItem('cartData'); // Bersihin keranjang
                            window.location.href = 'my-orders.php';
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: data.message, confirmButtonColor: '#38bdf8' });
                    }
                });
        }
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