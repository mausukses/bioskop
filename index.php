<?php
session_start();
include 'config.php';

$search = isset($_GET['search']) ? $_GET['search'] : '';

// LOGIC FILTER LOKASI
// LOGIC SIMPAN LOKASI KE SESSION
if(isset($_GET['kota'])) {
    // Kalau user ganti lokasi dari dropdown, simpan ke session
    $_SESSION['provinsi'] = $_GET['provinsi'];
    $_SESSION['kota'] = $_GET['kota'];
} else {
    // Kalau nggak ada di URL, ambil dari session (lokasi terakhir)
    // Kalau session juga kosong, baru pakai default Jakarta
    $_GET['provinsi'] = $_SESSION['provinsi'] ?? 'DKI Jakarta';
    $_GET['kota'] = $_SESSION['kota'] ?? 'Jakarta Selatan';
}

$provinsi = $_GET['provinsi'];
$kota = $_GET['kota'];

// Ambil data wilayah
$dataWilayah = include 'wilayah.php';

if ($search != '') {
    $stmt = $conn->prepare("SELECT * FROM movies WHERE title LIKE ?");
    $keyword = "%" . $search . "%";
    $stmt->bind_param("s", $keyword);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Query film. Kalau mau beneran ngefilter film per bioskop yang ada di kota, querynya harus di-join.
    // Buat simplifikasi, kita pake query biasa dulu (tampil semua film), 
    // TAPI nanti di halaman detail lu beneran nge-filter bioskop berdasarkan $kota.
    $result = $conn->query("SELECT * FROM movies");
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bioskop App</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <div class="header">
        <div class="wilayah">
            <span style="font-size: 18px;">📍</span>
            <div style="display:flex; flex-direction:column; gap: 2px;">
                <form action="index.php" method="GET" id="locationForm" style="display: flex; gap: 5px;">
                    <select name="provinsi" id="provinsiSelect" onchange="updateKota()"
                        style="background:transparent; color:var(--text-main); border:none; font-size:12px; font-weight:bold; cursor:pointer;">
                        <?php foreach ($dataWilayah as $prov => $kotas): ?>
                            <option value="<?= $prov ?>" <?= $prov == $provinsi ? 'selected' : '' ?>><?= $prov ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="kota" id="kotaSelect" onchange="document.getElementById('locationForm').submit()"
                        style="background:transparent; color:var(--accent); border:none; font-size:12px; font-weight:bold; cursor:pointer;">
                        <?php foreach ($dataWilayah[$provinsi] as $k): ?>
                            <option value="<?= $k ?>" <?= $k == $kota ? 'selected' : '' ?>><?= $k ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>
        <div class="search">
            <!-- SEARCH BAR -->
            <form action="index.php" method="GET" class="search" style="margin: 0;">
                <input type="text" name="search" placeholder="🔍 Cari film..." value="<?= htmlspecialchars($search) ?>">
            </form>
        </div>
        <?php if (isset($_SESSION['user_id'])): ?>
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:12px; color:var(--text-muted);">Hai, <?= $_SESSION['user_name'] ?> 👋</span>
                <a href="logout.php" style="color:var(--danger); font-size:12px; text-decoration:none;">Logout</a>
            </div>
        <?php else: ?>
            <a href="login.php" class="btn-primary"
                style="padding: 8px 15px; font-size: 12px; width: auto; margin: 0;">Login</a>
        <?php endif; ?>
    </div>

    <!-- SECTION MAKANAN (BARU) -->
    <!-- QUICK ACTION MENU -->
    <div style="display: flex; gap: 15px; padding: 10px 20px 20px;">
        <!-- Tombol ke Halaman Makanan -->
        <a href="foods.php"
            style="flex: 1; background: linear-gradient(135deg, #1e293b, #0f172a); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; text-decoration: none; color: white; display: flex; align-items: center; gap: 15px; transition: 0.3s;"
            onmouseover="this.style.borderColor='var(--accent)'" onmouseout="this.style.borderColor='var(--border)'">
            <div style="font-size: 32px;">🍿</div>
            <div>
                <h4 style="font-size: 15px; font-weight: 700; margin-bottom: 4px;">Pesan Makanan</h4>
                <p style="font-size: 12px; color: var(--text-muted);">Popcorn, Ricebowl, Katsu</p>
            </div>
            <div style="margin-left: auto; font-size: 20px; color: var(--accent);">→</div>
        </a>
    </div>

    <!-- 1. JUDUL DINAMIS -->
    <div class="section-title">
        <?= $search != '' ? 'Hasil Pencarian: "' . $search . '"' : 'Sedang Tayang' ?>
    </div>

    <!-- 2. GRID FILM -->
    <div class="movie-grid">
        <?php if ($result->num_rows == 0): ?>

            <!-- Tampilan kalau film nggak ketemu -->
            <div style="grid-column: 1 / -1; text-align: center; padding: 40px 0; color: var(--text-muted);">
                <div style="font-size: 50px; margin-bottom: 10px;">🎬</div>
                <p>Film "<?= htmlspecialchars($search) ?>" nggak ketemu bro. Coba kata kunci lain.</p>
            </div>

        <?php else: ?>

            <!-- Looping Film -->
            <?php while ($row = $result->fetch_assoc()): ?>
                <a href="detail.php?id=<?= $row['id'] ?>&kota=<?= urlencode($kota) ?>" class="movie-card">
                    <img src="<?= $row['poster'] ?>" alt="<?= $row['title'] ?>">
                    <div class="movie-info">
                        <h3><?= $row['title'] ?></h3>
                        <p><?= $row['genre'] ?></p>
                    </div>
                </a>
            <?php endwhile; ?>

        <?php endif; ?>
    </div>
    <!-- AKHIR GRID FILM -->

    <div class="bottom-nav">
        <a href="index.php" class="active"><span class="icon">🏠</span> Home</a>
        <a href="my-orders.php"><span class="icon">📄</span> My Orders</a>
        <a href="promo.php"><span class="icon">🎁</span> Promo</a>
        <a href="profile.php"><span class="icon">👤</span> Profile</a>
    </div>

    <script>
        // Data wilayah buat dropdown dinamis
        const dataWilayah = <?= json_encode($dataWilayah) ?>;
        const provSelect = document.getElementById('provinsiSelect');
        const kotaSelect = document.getElementById('kotaSelect');

        function updateKota() {
            const prov = provSelect.value;
            kotaSelect.innerHTML = '';
            dataWilayah[prov].forEach(kota => {
                const opt = document.createElement('option');
                opt.value = kota;
                opt.textContent = kota;
                kotaSelect.appendChild(opt);
            });
            // Otomatis submit form biar halaman reload dengan lokasi baru
            document.getElementById('locationForm').submit();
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