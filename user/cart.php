<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

function resolveBookImagePath(?string $imageName): string {
    if (empty($imageName) || $imageName === 'default.jpg') {
        return 'https://placehold.co/600x800/F1F4FA/0A1A3A?text=No+Image';
    }

    $newPath = __DIR__ . '/../uploads/' . $imageName;
    if (file_exists($newPath)) {
        return '../uploads/' . $imageName;
    }

    $legacyPath = __DIR__ . '/../assets/uploads/' . $imageName;
    if (file_exists($legacyPath)) {
        return '../assets/uploads/' . $imageName;
    }

    return 'https://placehold.co/600x800/F1F4FA/0A1A3A?text=No+Image';
}

$user_id = $_SESSION['user_id'];

// Buat tabel cart jika belum
$pdo->exec("CREATE TABLE IF NOT EXISTS carts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT DEFAULT 1
)");

// Bersihkan item cart yang referensi bukunya tidak ada/invalid
$cleanup = $pdo->prepare("
    DELETE c
    FROM carts c
    LEFT JOIN books b ON c.book_id = b.id
    WHERE c.user_id = ? AND b.id IS NULL
");
$cleanup->execute([$user_id]);

// Ambil data cart (termasuk image)
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, b.id as book_id, b.title, b.author, b.price, b.image 
    FROM carts c 
    JOIN books b ON c.book_id = b.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Ambil alamat user untuk dropdown (hanya jika cart tidak kosong)
$user_addresses = [];
if (!empty($cart_items)) {
    $stmt_addr = $pdo->prepare("SELECT * FROM shipping_addresses WHERE user_id = ? ORDER BY is_default DESC");
    $stmt_addr->execute([$user_id]);
    $user_addresses = $stmt_addr->fetchAll();
}

$username = $_SESSION['username'] ?? 'Member';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang | Chibi's Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,600;14..32,700;14..32,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --book-deep: #4A1D6D;
            --book-navy: #6B3FA0;
            --book-purple-light: #9B6BC2;
            --book-purple-soft: #C9A8E8;
            --book-gold: #D4AF37;
            --book-gold-dark: #B88B2C;
            --book-light-bg: #F5F0F9;
            --book-gray: #EDE4F5;
            --book-text: #3A1D5C;
            --book-text-muted: #7A5A9E;
            --transition: all 0.25s cubic-bezier(0.2, 0.9, 0.4, 1.1);
        }

        body {
            font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
            background-color: var(--book-light-bg);
            color: var(--book-text);
            overflow-x: hidden;
        }

        h1, h2, h3, h4, .navbar-brand, .footer-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #e2d8f0;
        }
        ::-webkit-scrollbar-thumb {
            background: var(--book-purple-light);
            border-radius: 10px;
        }

        /* NAVBAR */
        .navbar {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.02), 0 1px 0 rgba(0, 0, 0, 0.05);
            padding: 12px 0;
        }
        .navbar-brand {
            font-size: 1.6rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent !important;
        }
        .navbar-brand i {
            background: none;
            color: var(--book-gold);
            font-size: 1.7rem;
            margin-right: 8px;
        }
        .nav-link {
            font-weight: 600;
            color: var(--book-navy) !important;
            margin: 0 6px;
            transition: var(--transition);
        }
        .nav-link:hover, .nav-link.active {
            color: var(--book-gold) !important;
        }
        
        /* User Dropdown */
        .user-dropdown {
            background: var(--book-navy);
            border-radius: 50px;
            padding: 5px 15px;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }
        .user-dropdown:hover {
            background: var(--book-gold);
            color: var(--book-navy);
        }
        .user-avatar-small {
            width: 32px;
            height: 32px;
            background: var(--book-gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--book-navy);
        }

        /* Hero Section */
        .hero-cart {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            padding: 60px 0;
            text-align: center;
            color: white;
            margin-bottom: 50px;
            border-radius: 28px;
            position: relative;
            overflow: hidden;
        }
        .hero-cart::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: url('user/keranjank.png') center/cover no-repeat;
            opacity: 0.12;
            z-index: 0;
        }
        .hero-cart .container {
            position: relative;
            z-index: 2;
        }
        .hero-cart .badge-premium {
            background: rgba(212, 175, 55, 0.2);
            backdrop-filter: blur(4px);
            padding: 8px 20px;
            border-radius: 60px;
            font-weight: 600;
            letter-spacing: 2px;
            font-size: 0.8rem;
            border-left: 2px solid var(--book-gold);
            display: inline-block;
            margin-bottom: 24px;
        }
        .hero-cart h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 20px;
        }
        .hero-cart p {
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            opacity: 0.9;
        }

        /* Cart Card */
        .cart-card {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 30px -12px rgba(0,0,0,0.08);
        }
        .cart-table th {
            background: var(--book-gray);
            font-weight: 700;
            color: var(--book-navy);
            padding: 18px 20px;
        }
        .cart-table td {
            vertical-align: middle;
            padding: 20px;
            border-bottom: 1px solid #eef2f6;
        }
        .book-title {
            font-weight: 700;
            color: var(--book-navy);
        }
        .book-author {
            font-size: 0.8rem;
            color: var(--book-text-muted);
        }
        .book-icon {
            width: 55px;
            height: 70px;
            border-radius: 12px;
            overflow: hidden;
            background: var(--book-gray);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .book-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .quantity-badge {
            background: var(--book-gray);
            padding: 8px 16px;
            border-radius: 30px;
            font-weight: 600;
        }
        .checkbox-custom {
            width: 22px;
            height: 22px;
            cursor: pointer;
            accent-color: var(--book-gold);
        }
        .summary-card {
            background: white;
            border-radius: 24px;
            padding: 28px;
            box-shadow: 0 10px 30px -12px rgba(0,0,0,0.08);
            position: sticky;
            top: 100px;
        }
        .total-price {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--book-gold-dark);
        }
        .btn-checkout {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            color: white;
            border: none;
            padding: 14px 20px;
            border-radius: 50px;
            font-weight: 700;
            width: 100%;
            transition: var(--transition);
        }
        .btn-checkout:hover {
            background: var(--book-gold);
            color: var(--book-navy);
            transform: translateY(-2px);
        }
        .btn-checkout:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 28px;
        }
        .empty-cart i {
            font-size: 4rem;
            color: var(--book-purple-light);
        }
        .btn-shop {
            background: var(--book-gold);
            color: var(--book-navy);
            padding: 12px 30px;
            border-radius: 40px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: var(--transition);
        }
        .btn-shop:hover {
            background: var(--book-gold-dark);
            transform: translateY(-3px);
            color: var(--book-navy);
        }
        
        .alert-warning {
            background: #FEF3C7;
            border-left: 4px solid var(--book-gold);
            color: #92400E;
            border-radius: 12px;
            padding: 12px;
        }
        .alert-link {
            color: var(--book-navy);
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .hero-cart h1 { font-size: 2rem; }
            .hero-cart { border-radius: 20px; }
            .cart-card { overflow-x: auto; }
            .cart-table { min-width: 550px; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-book-open"></i> Chibi's Store
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <li class="nav-item">
                    <a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i> Beranda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="about.php"><i class="fas fa-info-circle me-1"></i> Tentang</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="contact.php"><i class="fas fa-envelope me-1"></i> Kontak</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="cart.php"><i class="fas fa-shopping-cart me-1"></i> Keranjang</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="user-dropdown dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <div class="user-avatar-small">
                            <i class="fas fa-user fa-sm"></i>
                        </div>
                        <span><?= htmlspecialchars($username) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="shipping_address.php"><i class="fas fa-map-marker-alt me-2"></i> Alamat Saya</a></li>
                        <li><a class="dropdown-item" href="orders.php"><i class="fas fa-box me-2"></i> Pesanan Saya</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="hero-cart">
    <div class="container">
        <div class="badge-premium">🛒 KERANJANG ANDA</div>
        <h1>Keranjang Belanja</h1>
        <p>Pilih buku yang ingin dibeli, lalu pilih alamat pengiriman</p>
    </div>
</section>

<div class="container">
    <?php if (empty($cart_items)): ?>
        <div class="empty-cart">
            <i class="fas fa-shopping-basket"></i>
            <h4 class="fw-bold mt-3" style="color: var(--book-navy);">Keranjang Kosong</h4>
            <p class="text-muted">Yuk, belanja buku favorit Anda sekarang!</p>
            <a href="index.php" class="btn-shop"><i class="fas fa-store me-2"></i> Belanja Sekarang</a>
        </div>
    <?php else: ?>
        <form id="checkoutForm" action="checkout_select.php" method="POST">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="cart-card">
                        <table class="table cart-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 50px;"><input type="checkbox" id="selectAll" class="checkbox-custom" onclick="toggleAll(this)"></th>
                                    <th>Buku</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                <?php $bookImagePath = resolveBookImagePath($item['image'] ?? null); ?>
                                <tr>
                                    <td><input type="checkbox" name="selected_items[]" value="<?= $item['cart_id'] ?>" class="item-checkbox checkbox-custom" data-price="<?= $item['price'] ?>" data-qty="<?= $item['quantity'] ?>"></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="book-icon">
                                                <img src="<?= htmlspecialchars($bookImagePath) ?>" 
                                                     alt="<?= htmlspecialchars($item['title']) ?>"
                                                     onerror="this.src='https://placehold.co/55x70/F1F4FA/0A1A3A?text=No+Image'">
                                            </div>
                                            <div>
                                                <div class="book-title"><?= htmlspecialchars($item['title']) ?></div>
                                                <div class="book-author"><?= htmlspecialchars($item['author']) ?></div>
                                            </div>
                                        </div>
                                     </div>
                                    <td class="fw-semibold">Rp <?= number_format($item['price'], 0, ',', '.') ?> </div>
                                    <td><span class="quantity-badge"><?= $item['quantity'] ?></span> </div>
                                    <td class="item-subtotal fw-bold" style="color: var(--book-gold-dark);">Rp <?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?> </div>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="summary-card">
                        <h4 class="mb-3" style="color: var(--book-navy);"><i class="fas fa-receipt me-2" style="color: var(--book-gold);"></i> Ringkasan</h4>
                        
                        <!-- Pilih Alamat Pengiriman -->
                        <div class="mb-3">
                            <label class="fw-bold mb-2" style="color: var(--book-navy);">
                                <i class="fas fa-map-marker-alt me-1" style="color: var(--book-gold);"></i> Alamat Pengiriman
                            </label>
                            
                            <?php if(empty($user_addresses)): ?>
                                <div class="alert-warning">
                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                    Belum punya alamat? 
                                    <a href="shipping_address.php" class="alert-link">Tambahkan alamat dulu</a>
                                </div>
                            <?php else: ?>
                                <select name="shipping_address_id" id="shipping_address_id" class="form-select" required style="border-radius: 12px; border: 1px solid #ddd; padding: 12px;">
                                    <option value="">Pilih alamat...</option>
                                    <?php foreach($user_addresses as $addr): ?>
                                        <option value="<?= $addr['id'] ?>" <?= $addr['is_default'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($addr['recipient_name']) ?> - <?= htmlspecialchars(substr($addr['address'], 0, 40)) ?>...
                                            <?= $addr['is_default'] ? '(Utama)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted d-block mt-1">
                                    <a href="shipping_address.php" class="text-decoration-none">+ Tambah alamat baru</a>
                                </small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                            <span>Total Item Dipilih</span>
                            <span class="fw-bold" id="selectedCount" style="color: var(--book-navy);">0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="fw-bold" style="color: var(--book-navy);">Total Belanja</span>
                            <span class="total-price" id="selectedTotal">Rp 0</span>
                        </div>
                        
                        <!-- Pilih Metode Pembayaran -->
                        <div class="mb-4">
                            <label class="fw-bold mb-2" style="color: var(--book-navy);">Metode Pembayaran:</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="cod" value="cod" checked style="accent-color: var(--book-gold);">
                                    <label class="form-check-label" for="cod">
                                        <i class="fas fa-truck me-1"></i> COD (Bayar di Tempat)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="qris" value="qris" style="accent-color: var(--book-gold);">
                                    <label class="form-check-label" for="qris">
                                        <i class="fas fa-qrcode me-1" style="color: var(--book-gold);"></i> QRIS (Scan)
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <input type="hidden" name="selected_total" id="selectedTotalInput" value="0">
                        <input type="hidden" name="shipping_address_id_hidden" id="selectedAddressInput" value="">
                        
                        <button type="submit" class="btn-checkout" id="checkoutBtn" disabled>
                            <i class="fas fa-credit-card me-2"></i> Lanjutkan Pembayaran
                        </button>
                        
                        <p class="small text-muted text-center mt-3 mb-0">
                            <i class="fas fa-shield-alt me-1"></i> Pembayaran aman & terpercaya
                        </p>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<!-- FOOTER -->
<?php include 'footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function updateSelectedTotal() {
        let checkboxes = document.querySelectorAll('.item-checkbox:checked');
        let selectedCount = checkboxes.length;
        let selectedTotal = 0;
        
        checkboxes.forEach(cb => {
            let price = parseFloat(cb.dataset.price);
            let qty = parseInt(cb.dataset.qty);
            selectedTotal += price * qty;
        });
        
        document.getElementById('selectedCount').innerText = selectedCount;
        document.getElementById('selectedTotal').innerHTML = 'Rp ' + new Intl.NumberFormat('id-ID').format(selectedTotal);
        document.getElementById('selectedTotalInput').value = selectedTotal;
        
        let checkoutBtn = document.getElementById('checkoutBtn');
        let addressSelect = document.getElementById('shipping_address_id');
        
        if (selectedCount > 0 && addressSelect && addressSelect.value) {
            checkoutBtn.disabled = false;
        } else {
            checkoutBtn.disabled = true;
        }
    }
    
    function toggleAll(source) {
        let checkboxes = document.querySelectorAll('.item-checkbox');
        checkboxes.forEach(cb => cb.checked = source.checked);
        updateSelectedTotal();
    }
    
    document.querySelectorAll('.item-checkbox').forEach(cb => {
        cb.addEventListener('change', updateSelectedTotal);
    });
    
    // Cek alamat dipilih
    let addressSelect = document.getElementById('shipping_address_id');
    if (addressSelect) {
        addressSelect.addEventListener('change', updateSelectedTotal);
    }
    
    // Submit form
    document.getElementById('checkoutForm').addEventListener('submit', function(e) {
        let addressId = document.getElementById('shipping_address_id').value;
        if (!addressId) {
            e.preventDefault();
            alert('Silakan pilih alamat pengiriman terlebih dahulu!');
            return false;
        }
        document.getElementById('selectedAddressInput').value = addressId;
    });
    
    updateSelectedTotal();
</script>
</body>
</html>