<?php 
session_start();
include 'config.php'; 

$movie_id = $_GET['id'] ?? 1;
$movie = $conn->query("SELECT * FROM movies WHERE id = $movie_id")->fetch_assoc();

// Ambil kota dari URL (kalau nggak ada, default Jakarta Selatan)
$kota_user = $_GET['kota'] ?? 'Jakarta Selatan';

// Filter bioskop cuma yang ada di kotanya!
$cinemas = $conn->query("SELECT * FROM cinemas WHERE city = '$kota_user' ORDER BY name ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $movie['title'] ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* CSS BUAT ACCORDION BIOSKOP */
        .accordion-item {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            margin: 0 20px 15px 20px;
            overflow: hidden;
        }
        .accordion-header {
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            background: var(--bg-card);
            transition: 0.3s;
            user-select: none;
        }
        .accordion-header:hover {
            background: #273549;
        }
        .accordion-header h3 {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .accordion-header p {
            font-size: 12px;
            color: var(--text-muted);
        }
        .accordion-header .price {
            color: var(--accent);
            font-weight: bold;
            font-size: 14px;
        }
        .accordion-icon {
            color: var(--accent);
            font-size: 18px;
            transition: transform 0.3s;
        }
        .accordion-item.active .accordion-icon {
            transform: rotate(180deg);
        }
        .accordion-body {
            display: none; /* Default ketutup */
            padding: 0 20px 20px 20px;
            border-top: 1px solid var(--border);
        }
        .accordion-item.active .accordion-body {
            display: block; /* Kebuka kalau ada class active */
        }
        
        /* Grid Kursi */
        .seat-grid { display: grid; grid-template-columns: repeat(8, 1fr); gap: 6px; margin: 20px 0; justify-items: center; }
        .seat { width: 100%; aspect-ratio: 1; max-width: 36px; background-color: var(--bg-input); color: var(--text-muted); border: 1px solid var(--border); border-radius: 6px; font-size: 10px; font-weight: 600; cursor: pointer; transition: 0.2s; display: flex; align-items: center; justify-content: center; }
        .seat:hover:not(.booked) { background-color: #475569; transform: scale(1.1); }
        .seat.selected { background-color: var(--accent); color: var(--bg-dark); border-color: var(--accent); box-shadow: 0 0 10px rgba(56, 189, 248, 0.5); }
        .seat.booked { background-color: transparent; border: 1px dashed #475569; color: #475569; cursor: not-allowed; opacity: 0.5; }
    </style>
</head>
<body>

    <!-- Banner Film -->
    <div class="banner" style="background-image: url('<?= $movie['poster'] ?>');">
        <div class="banner-content">
            <h1><?= $movie['title'] ?></h1>
            <p><?= $movie['genre'] ?> • <?= $movie['duration'] ?></p>
        </div>
    </div>

        <div class="header" style="justify-content: flex-start; align-items: center;">
        <a href="index.php" class="btn-back-global">←</a>
        <h2 style="font-size: 18px; margin: 0;">Pilih Bioskop</h2> <!-- atau Konfirmasi Pesanan di checkout -->
    </div>

    <div style="padding: 10px 20px; color: var(--text-muted); font-size: 13px; display: flex; align-items: center; gap: 5px;">
        📍 Menampilkan bioskop di: <b style="color: var(--accent);"><?= $kota_user ?></b>
    </div>

    <?php 
    $index = 0;
    while($cinema = $cinemas->fetch_assoc()): 
        $index++;
        // Ambil kursi terisi untuk bioskop ini
        $bookedRes = $conn->query("SELECT seat_code FROM booked_seats WHERE cinema_id = {$cinema['id']} AND movie_id = $movie_id");
        $bookedSeats = [];
        while($b = $bookedRes->fetch_assoc()) { $bookedSeats[] = $b['seat_code']; }
    ?>
    
    <!-- ACCORDION ITEM -->
    <div class="accordion-item" id="accordion-<?= $cinema['id'] ?>">
        <!-- HEADER (Yang diklik buat buka/tutup) -->
        <div class="accordion-header" onclick="toggleAccordion(<?= $cinema['id'] ?>)">
            <div>
                <h3><?= $cinema['name'] ?></h3>
                <p>Studio <?= $cinema['studio'] ?> • 2D</p>
            </div>
            <div style="text-align: right; display: flex; align-items: center; gap: 15px;">
                <div class="price">Rp <?= number_format($cinema['price'], 0, ',', '.') ?></div>
                <div class="accordion-icon">▼</div>
            </div>
        </div>

        <!-- BODY (Isi kursi & form) -->
        <div class="accordion-body">
            <div class="screen-wrapper" style="margin-top: 20px; margin-bottom: 10px; perspective: 500px; display: flex; flex-direction: column; align-items: center;">
                <div class="screen" style="width: 80%; height: 8px; background: linear-gradient(to bottom, rgba(56, 189, 248, 0.4), transparent); border-radius: 50%; box-shadow: 0 4px 20px rgba(56, 189, 248, 0.3); margin-bottom: 5px;"></div>
                <div class="screen-text" style="font-size: 10px; color: var(--text-muted); letter-spacing: 4px; font-weight: bold; text-transform: uppercase;">Layar</div>
            </div>

            <form action="checkout.php" method="POST">
                <input type="hidden" name="movie_id" value="<?= $movie_id ?>">
                <input type="hidden" name="cinema_id" value="<?= $cinema['id'] ?>">
                <input type="hidden" name="seats" id="seats-input-<?= $cinema['id'] ?>" value="">
                <input type="hidden" name="qty" id="qty-input-<?= $cinema['id'] ?>" value="1">
                
                <div class="seat-grid">
                    <?php
                    $rows = ['A', 'B', 'C', 'D', 'E'];
                    foreach($rows as $row) {
                        for($i=1; $i<=8; $i++) {
                            $seat = $row . $i;
                            $isBooked = in_array($seat, $bookedSeats);
                            $class = $isBooked ? 'seat booked' : 'seat';
                            $disabled = $isBooked ? 'disabled' : '';
                            echo "<button type='button' class='$class' data-seat='$seat' data-cinema='{$cinema['id']}' $disabled>$seat</button>";
                        }
                    }
                    ?>
                </div>

                <div class="selected-info" style="background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.3); padding: 10px 15px; border-radius: 8px; font-size: 14px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center;">
                    <span>Kursi Dipilih:</span>
                    <strong id="selected-label-<?= $cinema['id'] ?>" style="color: var(--accent);">-</strong>
                </div>

                <div class="b   ooking-form">
                    <div class="row" style="display: flex; gap: 15px;">
                        <div class="col" style="flex: 1;">
                            <label style="font-size: 12px; color: var(--text-muted); margin-bottom: 5px; display: block;">Jumlah Tiket</label>
                            <input type="number" id="qty-<?= $cinema['id'] ?>" value="1" min="1" max="6" style="width: 100%; padding: 10px; background-color: var(--bg-input); border: 1px solid var(--border); border-radius: 8px; color: var(--text-main); outline: none; font-size: 14px;">
                        </div>
                    </div>
                    
                    <!-- CUMA ADA 1 TOMBOL -->
                    <button type="submit" class="btn-primary" style="margin-top: 15px;">Lanjut ke Pembayaran</button>
                </div>
            </form>
        </div>
    </div>
    <?php endwhile; ?>

    <!-- Bottom Navbar -->
    <div class="bottom-nav">
        <a href="index.php"><span class="icon">🏠</span> Home</a>
        <a href="my-orders.php"><span class="icon">📄</span> My Orders</a>
        <a href="promo.php"><span class="icon">🎁</span> Promo</a>
        <a href="profile.php"><span class="icon">👤</span> Profile</a>
    </div>

    <!-- SCRIPT BUAT ACCORDION & PILIH KURSI -->
    <script>
        // 1. Logic Buka Tutup Accordion
        function toggleAccordion(id) {
            const item = document.getElementById('accordion-' + id);
            // Kalau mau cuma 1 yang kebuka, hapus baris di bawah ini:
            // document.querySelectorAll('.accordion-item').forEach(el => el.classList.remove('active'));
            
            item.classList.toggle('active');
        }

        // 2. Logic Pilih Kursi (Dibuat dinamis per bioskop)
        document.querySelectorAll('.seat:not(.booked)').forEach(btn => {
            btn.addEventListener('click', function() {
                const cinemaId = this.dataset.cinema;
                const maxQty = parseInt(document.getElementById('qty-' + cinemaId).value);
                // Cari kursi yang kepilih KHUSUS di bioskop ini
                const grid = this.closest('.accordion-body');
                const selected = grid.querySelectorAll('.seat.selected');
                
                if (this.classList.contains('selected')) {
                    this.classList.remove('selected');
                } else {
                    if (selected.length >= maxQty) {
                        alert('Maksimal ' + maxQty + ' kursi untuk bioskop ini!');
                        return;
                    }
                    this.classList.add('selected');
                }
                
                // Update hidden input & label
                const seats = Array.from(grid.querySelectorAll('.seat.selected')).map(s => s.dataset.seat);
                document.getElementById('seats-input-' + cinemaId).value = seats.join(', ');
                document.getElementById('selected-label-' + cinemaId).innerText = seats.length ? seats.join(', ') : '-';
            });
        });

        // 3. Update Qty nge-reset kursi kalau diubah
        document.querySelectorAll('input[type="number"]').forEach(input => {
            input.addEventListener('change', function() {
                const cinemaId = this.id.split('-')[1];
                const form = this.closest('form');
                form.querySelectorAll('.seat.selected').forEach(s => s.classList.remove('selected'));
                document.getElementById('seats-input-' + cinemaId).value = '';
                document.getElementById('selected-label-' + cinemaId).innerText = '-';
            });
        });
    </script>

        <?php if(isset($_SESSION['user_id'])): 
        $u_theme = $conn->query("SELECT theme FROM users WHERE id = {$_SESSION['user_id']}")->fetch_assoc();
    ?>
    <script>
        // Cek tema dari database pas halaman dibuka
        if("<?= $u_theme['theme'] ?>" === "light") {
            document.body.classList.add('light-mode');
        }
    </script>
    <?php endif; ?>
</body>
</html>