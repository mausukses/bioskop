<?php
session_start();
include 'config.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Makanan</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .cart-item {
            display: flex;
            gap: 15px;
            align-items: center;
            background: var(--bg-card);
            padding: 15px;
            border-radius: var(--radius);
            margin-bottom: 15px;
            border: 1px solid var(--border);
        }

        .cart-img {
            width: 60px;
            height: 60px;
            object-fit: contain;
            background: var(--bg-input);
            border-radius: 8px;
            padding: 5px;
        }

        .cart-details {
            flex: 1;
        }

        .cart-title {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .cart-price {
            font-size: 13px;
            color: var(--accent);
            font-weight: bold;
        }

        .cart-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .qty-btn-sm {
            background: var(--bg-input);
            color: white;
            border: 1px solid var(--border);
            width: 25px;
            height: 25px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .qty-btn-sm:hover {
            background: var(--accent);
            color: var(--bg-dark);
        }

        .qty-val-sm {
            font-weight: bold;
            width: 20px;
            text-align: center;
        }

        .cart-summary {
            background: var(--bg-card);
            padding: 20px;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            margin-top: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px dashed var(--border);
            font-size: 18px;
            font-weight: bold;
            color: var(--accent);
        }
    </style>
</head>

<body>
    <div class="header" style="justify-content: flex-start; gap: 15px;">
        <a href="foods.php" style="color: var(--text-main); text-decoration: none; font-size: 24px;">←</a>
        <h2 style="font-size: 18px; margin: 0;">Keranjang Makanan</h2>
    </div>

    <div id="cartList" style="padding: 20px;">
        <!-- Diisi JS -->
    </div>

    <div class="bottom-nav">
        <a href="index.php"><span class="icon">🏠</span> Home</a>
        <a href="my-orders.php"><span class="icon">📄</span> My Orders</a>
        <a href="promo.php"><span class="icon">🎁</span> Promo</a>
        <a href="profile.php"><span class="icon">👤</span> Profile</a>
    </div>

    <script>
        // Ambil data dari sessionStorage
        let cart = JSON.parse(sessionStorage.getItem('cartData')) || {};
        let cartList = document.getElementById('cartList');
        let totalBayar = 0;

        // Harga dari database
        const foodImages = {
            <?php
            $f_res = $conn->query("SELECT id, image, price FROM foods");
            while ($f = $f_res->fetch_assoc()) {
                echo "{$f['id']}: {img: '{$f['image']}', price: {$f['price']}},";
            }
            ?>
        };

        function renderCart() {
            if (Object.keys(cart).length === 0) {
                cartList.innerHTML = `<div class="empty-state"><div class="icon">🛒</div><p>Keranjang lu masih kosong.<br>Yuk pesan makanan dulu!</p><br><a href="foods.php" class="btn-primary" style="display:inline-block; width:auto; padding:10px 20px; text-decoration:none;">Lihat Makanan</a></div>`;
                return;
            }

            let html = '';
            totalBayar = 0;

            for (let id in cart) {
                let item = cart[id];
                let price = foodImages[id].price;
                let subtotal = price * item.qty;
                totalBayar += subtotal;

                html += `
                    <div class="cart-item">
                        <img src="${foodImages[id].img}" class="cart-img">
                        <div class="cart-details">
                            <div class="cart-title">${item.name}</div>
                            <div class="cart-price">Rp ${price.toLocaleString('id-ID')}</div>
                        </div>
                        <div class="cart-actions">
                            <button class="qty-btn-sm" onclick="changeQty(${id}, -1)">-</button>
                            <span class="qty-val-sm" id="qty-${id}">${item.qty}</span>
                            <button class="qty-btn-sm" onclick="changeQty(${id}, 1)">+</button>
                        </div>
                    </div>
                `;
            }

            // Ringkasan Total
            html += `
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Total Item</span>
                        <span id="totalItems">${Object.values(cart).reduce((a, b) => a + b.qty, 0)} Porsi</span>
                    </div>
                    <div class="summary-total">
                        <span>Total Harga</span>
                        <span id="totalPrice">Rp ${totalBayar.toLocaleString('id-ID')}</span>
                    </div>
                    <form method="POST">
    <!-- Hidden input ini bakal diisi JS di bawah -->
    <input type="hidden" name="cart_data" id="cart_data_input" value="">
    <button onclick="lanjutBayar()" class="btn-primary" style="margin-top: 20px; width: 100%;">Lanjut ke Pembayaran</button>
</form>
                </div>
            `;

            cartList.innerHTML = html;
        }

        function changeQty(id, change) {
            if (!cart[id]) return;

            cart[id].qty += change;

            if (cart[id].qty <= 0) {
                delete cart[id];
            }

            // Simpan update ke sessionStorage
            sessionStorage.setItem('cartData', JSON.stringify(cart));
            renderCart(); // Render ulang tampilan
        }

        function lanjutBayar() {
    if(Object.keys(cart).length === 0) {
        Swal.fire({icon: 'warning', title: 'Kosong', text: 'Keranjang lu kosong bro.', confirmButtonColor: '#38bdf8'});
        return;
    }
    
    // Ubah object cart jadi string JSON
    const cartJson = JSON.stringify(cart);
    
    // Kirim data ke simpan_order_food.php pake Fetch API (tanpa pindah halaman dulu)
    const formData = new FormData();
    formData.append('cart_data', cartJson);

    fetch('simpan_order_food.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        // Kalau PHP sukses nyimpen, pindah ke halaman pembayaran
        window.location.href = 'payment_food.php';
    })
    .catch(err => {
        Swal.fire({icon: 'error', title: 'Error', text: 'Gagal menyimpan pesanan.'});
    });
}

        // Panggil fungsi render pas halaman dibuka
        renderCart();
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