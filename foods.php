<?php 
session_start();
include 'config.php'; 
$foods = $conn->query("SELECT * FROM foods");

// Siapin array keranjang dari session (kalau belum ada, kosongin)
if(!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Makanan</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* CSS tambahan buat tombol +/- */
        .qty-control { display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 10px; }
        .qty-btn { background: var(--bg-input); color: white; border: 1px solid var(--border); width: 30px; height: 30px; border-radius: 50%; cursor: pointer; font-weight: bold; font-size: 16px; transition: 0.2s; }
        .qty-btn:hover { background: var(--accent); color: var(--bg-dark); }
        .qty-val { font-weight: bold; width: 20px; text-align: center; }
        .floating-cart { position: fixed; bottom: 80px; left: 20px; right: 20px; background: var(--accent); color: var(--bg-dark); padding: 15px; border-radius: 10px; display: none; justify-content: space-between; align-items: center; font-weight: bold; box-shadow: 0 10px 25px rgba(56,189,248,0.4); cursor: pointer; z-index: 99; }
    </style>
</head>
<body>
       <div class="header" style="justify-content: flex-start; align-items: center;">
        <a href="index.php" class="btn-back-global" style="margin-right: 15px;">←</a>
        <h2 style="font-size: 18px; margin: 0;">Pesan Makanan</h2>
    </div>

    <div class="movie-grid" style="padding-top: 20px; padding-bottom: 100px;">
        <?php while($f = $foods->fetch_assoc()): ?>
            <div class="card" style="margin: 0; padding: 15px; text-align: center; display: flex; flex-direction: column; justify-content: space-between;">
                <img src="<?= $f['image'] ?>" style="width: 70px; height: 70px; object-fit: contain; margin: 0 auto 10px auto;">
                <div>
                    <h4 style="font-size: 14px; font-weight: 700; margin-bottom: 5px;"><?= $f['name'] ?></h4>
                    <p style="color: var(--accent); font-weight: bold; font-size: 13px; margin-bottom: 15px;">Rp <?= number_format($f['price'], 0, ',', '.') ?></p>
                </div>

                <!-- QTY CONTROL -->
                <div class="qty-control">
                    <button class="qty-btn" onclick="updateQty(<?= $f['id'] ?>, -1)">-</button>
                    <span class="qty-val" id="qty-<?= $f['id'] ?>">0</span>
                    <button class="qty-btn" onclick="updateQty(<?= $f['id'] ?>, 1)">+</button>
                </div>

                <button onclick="addToCart(<?= $f['id'] ?>, '<?= $f['name'] ?>')" class="btn-primary" style="padding: 10px; font-size: 12px; margin: 0;">Tambah</button>
            </div>
        <?php endwhile; ?>
    </div>

    <!-- Floating Cart Button -->
    <div id="floatingCart" class="floating-cart" onclick="goToCheckout()">
        <span>🛒 <span id="cartCount">0</span> Item</span>
        <span>Lanjut Bayar →</span>
    </div>

    <div class="bottom-nav">
        <a href="index.php"><span class="icon">🏠</span> Home</a>
        <a href="my-orders.php"><span class="icon">📄</span> My Orders</a>
        <a href="promo.php"><span class="icon">🎁</span> Promo</a>
        <a href="profile.php"><span class="icon">👤</span> Profile</a>
    </div>

    <script>
        // Simulasi keranjang di JS, nanti dilempar ke PHP via form
        let localCart = {};

        function updateQty(id, change) {
            let el = document.getElementById('qty-' + id);
            let val = parseInt(el.innerText) + change;
            if(val < 0) val = 0;
            el.innerText = val;
        }

        function addToCart(id, name) {
            let qty = parseInt(document.getElementById('qty-' + id).innerText);
            if(qty === 0) {
                Swal.fire({icon: 'warning', title: 'Eits...', text: 'Jumlahnya ditambahin dulu dong!', confirmButtonColor: '#38bdf8'});
                return;
            }
            
            // Tambahin ke object cart lokal
            if(!localCart[id]) localCart[id] = {name: name, qty: 0};
            localCart[id].qty += qty;

            // Reset input
            document.getElementById('qty-' + id).innerText = "0";
            updateFloatingCart();

            Swal.fire({
                icon: 'success',
                title: 'Masuk Keranjang!',
                text: `${name} (${qty}x) berhasil ditambah.`,
                toast: true, position: 'top-end', showConfirmButton: false, timer: 2000
            });
        }

        function updateFloatingCart() {
            let totalItems = 0;
            for(let id in localCart) { totalItems += localCart[id].qty; }
            
            const floatBtn = document.getElementById('floatingCart');
            document.getElementById('cartCount').innerText = totalItems;
            
            if(totalItems > 0) {
                floatBtn.style.display = 'flex';
            } else {
                floatBtn.style.display = 'none';
            }
        }

          function goToCheckout() {
            // Simpan cart ke sessionStorage biar bisa dibaca halaman keranjang
            sessionStorage.setItem('cartData', JSON.stringify(localCart));
            window.location.href = 'cart.php'; // <--- UBAH KE CART.PHP
        }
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