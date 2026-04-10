<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Proses tambah/edit alamat
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $recipient_name = $_POST['recipient_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $address = $_POST['address'] ?? '';
    $city = $_POST['city'] ?? '';
    $district = $_POST['district'] ?? '';
    $postal_code = $_POST['postal_code'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $is_default = isset($_POST['is_default']) ? 1 : 0;
    $address_id = $_POST['address_id'] ?? 0;
    
    if ($address_id) {
        // Update
        $stmt = $pdo->prepare("
            UPDATE shipping_addresses 
            SET recipient_name=?, phone=?, email=?, address=?, city=?, district=?, postal_code=?, notes=?, is_default=?
            WHERE id=? AND user_id=?
        ");
        $stmt->execute([$recipient_name, $phone, $email, $address, $city, $district, $postal_code, $notes, $is_default, $address_id, $user_id]);
        $message = "Alamat berhasil diupdate!";
    } else {
        // Insert baru
        $stmt = $pdo->prepare("
            INSERT INTO shipping_addresses (user_id, recipient_name, phone, email, address, city, district, postal_code, notes, is_default)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $recipient_name, $phone, $email, $address, $city, $district, $postal_code, $notes, $is_default]);
        $message = "Alamat baru berhasil ditambahkan!";
    }
    
    // Set default ke 0 untuk alamat lain
    if ($is_default) {
        $pdo->prepare("UPDATE shipping_addresses SET is_default = 0 WHERE user_id = ? AND id != ?")->execute([$user_id, $address_id ?: $pdo->lastInsertId()]);
    }
    
    // Redirect ke cart.php setelah save
    header('Location: cart.php');
    exit();
}

// Hapus alamat
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    $pdo->prepare("DELETE FROM shipping_addresses WHERE id = ? AND user_id = ?")->execute([$delete_id, $user_id]);
    header('Location: shipping_address.php');
    exit();
}

// Ambil semua alamat user
$stmt = $pdo->prepare("SELECT * FROM shipping_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$user_id]);
$addresses = $stmt->fetchAll();

// Ambil alamat untuk diedit
$edit_address = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM shipping_addresses WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['edit'], $user_id]);
    $edit_address = $stmt->fetch();
}

$username = $_SESSION['username'] ?? 'Member';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alamat Pengiriman | Chibi's Store</title>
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
        .hero-address {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            padding: 60px 0;
            text-align: center;
            color: white;
            margin-bottom: 50px;
            border-radius: 28px;
            position: relative;
            overflow: hidden;
        }
        .hero-address::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: url('https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?q=80&w=2070&auto=format&fit=crop') center/cover no-repeat;
            opacity: 0.12;
            z-index: 0;
        }
        .hero-address .container {
            position: relative;
            z-index: 2;
        }
        .hero-address .badge-premium {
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
        .hero-address h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 20px;
        }
        .hero-address p {
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            opacity: 0.9;
        }

        /* Form Card */
        .form-card {
            background: white;
            border-radius: 24px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }
        .address-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #e9ecef;
            transition: var(--transition);
        }
        .address-card:hover {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transform: translateY(-3px);
        }
        .address-card.default {
            border-left: 4px solid var(--book-gold);
            background: #FFFDF5;
        }
        .btn-default {
            background: var(--book-gold);
            color: var(--book-navy);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
        }
        .btn-primary-custom:hover {
            background: var(--book-gold);
            color: var(--book-navy);
            transform: translateY(-2px);
        }
        .btn-outline-custom {
            background: transparent;
            border: 2px solid var(--book-navy);
            color: var(--book-navy);
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
        }
        .btn-outline-custom:hover {
            background: var(--book-navy);
            color: white;
        }
        
        /* Alert */
        .alert-success {
            background: #D1FAE5;
            color: #065F46;
            border-left: 4px solid #10B981;
            border-radius: 12px;
        }
        
        /* Footer */
        footer {
            background: #3D1A6B;
            border-top: 1px solid rgba(212, 175, 55, 0.15);
            margin-top: 60px;
        }
        .footer-link {
            color: #D4C4E8;
            transition: 0.2s;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 12px;
            font-size: 0.9rem;
        }
        .footer-link:hover {
            color: var(--book-gold);
            transform: translateX(5px);
        }
        .social-icon {
            background: rgba(255,255,255,0.05);
            transition: 0.2s;
        }
        .social-icon:hover {
            background: var(--book-gold);
            color: #3D1A6B !important;
            transform: translateY(-4px);
        }
        
        @media (max-width: 768px) {
            .hero-address h1 { font-size: 2rem; }
            .hero-address { border-radius: 20px; }
            .form-card { padding: 20px; }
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
                    <a class="nav-link" href="cart.php"><i class="fas fa-shopping-cart me-1"></i> Keranjang</a>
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
<section class="hero-address">
    <div class="container">
        <div class="badge-premium">📍 ALAMAT PENGIRIMAN</div>
        <h1>Alamat Pengiriman</h1>
        <p>Kelola alamat untuk pengiriman pesanan Anda</p>
    </div>
</section>

<div class="container">
    <!-- Alert -->
    <?php if($message): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row g-4">
        <!-- Form Tambah/Edit Alamat -->
        <div class="col-lg-5">
            <div class="form-card">
                <h4 class="fw-bold mb-3" style="color: var(--book-navy);">
                    <i class="fas fa-plus-circle me-2" style="color: var(--book-gold);"></i>
                    <?= $edit_address ? 'Edit Alamat' : 'Tambah Alamat Baru' ?>
                </h4>
                <form method="POST">
                    <input type="hidden" name="address_id" value="<?= $edit_address['id'] ?? '' ?>">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold" style="color: var(--book-navy);">Nama Penerima <span class="text-danger">*</span></label>
                        <input type="text" name="recipient_name" class="form-control" required value="<?= htmlspecialchars($edit_address['recipient_name'] ?? '') ?>" style="border-radius: 12px; border: 1px solid #ddd; padding: 12px;">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold" style="color: var(--book-navy);">No. Telepon <span class="text-danger">*</span></label>
                            <input type="tel" name="phone" class="form-control" required value="<?= htmlspecialchars($edit_address['phone'] ?? '') ?>" style="border-radius: 12px; border: 1px solid #ddd; padding: 12px;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold" style="color: var(--book-navy);">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($edit_address['email'] ?? $_SESSION['email'] ?? '') ?>" style="border-radius: 12px; border: 1px solid #ddd; padding: 12px;">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold" style="color: var(--book-navy);">Alamat Lengkap <span class="text-danger">*</span></label>
                        <textarea name="address" class="form-control" rows="2" required style="border-radius: 12px; border: 1px solid #ddd; padding: 12px;"><?= htmlspecialchars($edit_address['address'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold" style="color: var(--book-navy);">Kota <span class="text-danger">*</span></label>
                            <input type="text" name="city" class="form-control" required value="<?= htmlspecialchars($edit_address['city'] ?? '') ?>" style="border-radius: 12px; border: 1px solid #ddd; padding: 12px;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold" style="color: var(--book-navy);">Kecamatan</label>
                            <input type="text" name="district" class="form-control" value="<?= htmlspecialchars($edit_address['district'] ?? '') ?>" style="border-radius: 12px; border: 1px solid #ddd; padding: 12px;">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold" style="color: var(--book-navy);">Kode Pos</label>
                            <input type="text" name="postal_code" class="form-control" value="<?= htmlspecialchars($edit_address['postal_code'] ?? '') ?>" style="border-radius: 12px; border: 1px solid #ddd; padding: 12px;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold" style="color: var(--book-navy);">Catatan (opsional)</label>
                            <input type="text" name="notes" class="form-control" placeholder="Contoh: pintu belakang" value="<?= htmlspecialchars($edit_address['notes'] ?? '') ?>" style="border-radius: 12px; border: 1px solid #ddd; padding: 12px;">
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="is_default" class="form-check-input" id="is_default" style="accent-color: var(--book-gold);" <?= ($edit_address && $edit_address['is_default']) || (!$edit_address && empty($addresses)) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_default">
                            <i class="fas fa-star me-1" style="color: var(--book-gold);"></i> Jadikan alamat utama
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary-custom w-100">
                        <i class="fas fa-save me-2"></i> <?= $edit_address ? 'Update Alamat' : 'Simpan Alamat' ?>
                    </button>
                    
                    <?php if($edit_address): ?>
                        <a href="shipping_address.php" class="btn btn-outline-custom w-100 mt-2">Batal</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <!-- Daftar Alamat -->
        <div class="col-lg-7">
            <h4 class="fw-bold mb-3" style="color: var(--book-navy);"><i class="fas fa-list me-2" style="color: var(--book-gold);"></i> Daftar Alamat Saya</h4>
            
            <?php if(empty($addresses)): ?>
                <div class="text-center py-5 bg-white rounded-4">
                    <i class="fas fa-map-marker-alt fa-4x mb-3" style="color: #ccc;"></i>
                    <p class="text-muted">Belum ada alamat tersimpan</p>
                    <p class="small">Tambahkan alamat pengiriman Anda terlebih dahulu</p>
                </div>
            <?php else: ?>
                <?php foreach($addresses as $addr): ?>
                <div class="address-card <?= $addr['is_default'] ? 'default' : '' ?>">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="fw-bold mb-1" style="color: var(--book-navy);"><?= htmlspecialchars($addr['recipient_name']) ?></h5>
                            <p class="mb-1"><i class="fas fa-phone me-2 text-muted"></i> <?= htmlspecialchars($addr['phone']) ?></p>
                            <p class="mb-1"><i class="fas fa-envelope me-2 text-muted"></i> <?= htmlspecialchars($addr['email']) ?></p>
                            <p class="mb-1"><i class="fas fa-map-marker-alt me-2 text-muted"></i> <?= nl2br(htmlspecialchars($addr['address'])) ?></p>
                            <p class="mb-0 text-muted small">
                                <?= htmlspecialchars($addr['city']) ?> <?= $addr['district'] ? ', ' . htmlspecialchars($addr['district']) : '' ?> <?= $addr['postal_code'] ? ' - ' . htmlspecialchars($addr['postal_code']) : '' ?>
                            </p>
                            <?php if($addr['notes']): ?>
                                <p class="mb-0 text-muted small mt-1"><i class="fas fa-info-circle me-1"></i> Catatan: <?= htmlspecialchars($addr['notes']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="text-end">
                            <?php if($addr['is_default']): ?>
                                <span class="btn-default"><i class="fas fa-check-circle me-1"></i> Utama</span>
                            <?php endif; ?>
                            <div class="mt-2">
                                <a href="?edit=<?= $addr['id'] ?>" class="btn btn-sm" style="background: var(--book-gold); color: var(--book-navy);">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?delete=<?= $addr['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus alamat ini?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- FOOTER -->
<?php include 'footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>