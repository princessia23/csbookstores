<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

// Ambil pesanan user ini
$stmt = $pdo->prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as total_items
    FROM orders o 
    WHERE o.user_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

$username = $_SESSION['username'] ?? 'Member';

function getStatusBadge($status) {
    switch($status) {
        case 'pending': return '<span class="badge bg-warning text-dark">⏳ Menunggu Konfirmasi</span>';
        case 'processing': return '<span class="badge" style="background: #9B6BC2; color: white;">📦 Sedang Diproses</span>';
        case 'shipped': return '<span class="badge" style="background: #6B3FA0; color: white;">🚚 Sedang Dikirim</span>';
        case 'delivered': return '<span class="badge bg-success">✅ Selesai</span>';
        case 'cancelled': return '<span class="badge bg-danger">❌ Dibatalkan</span>';
        default: return '<span class="badge bg-secondary">' . $status . '</span>';
    }
}

function getPaymentBadge($status) {
    return $status == 'paid' 
        ? '<span class="badge bg-success">✅ Lunas</span>' 
        : '<span class="badge" style="background: #e74c3c; color: white;">⏳ Belum Bayar</span>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya | Chibi's Store</title>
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
        .hero-orders {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            padding: 60px 0;
            text-align: center;
            color: white;
            margin-bottom: 50px;
            border-radius: 28px;
        }
        .hero-orders .badge-premium {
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
        .hero-orders h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 20px;
        }
        .hero-orders p {
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            opacity: 0.9;
        }

        /* Order Card */
        .order-card {
            background: white;
            border-radius: 24px;
            margin-bottom: 25px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }
        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        .order-header {
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 15px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .order-number {
            font-weight: 800;
            color: var(--book-navy);
            font-size: 1rem;
        }
        
        /* Tracking Line */
        .track-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 25px 0;
            position: relative;
        }
        .track-step {
            text-align: center;
            flex: 1;
            position: relative;
            z-index: 1;
        }
        .track-step .circle {
            width: 45px;
            height: 45px;
            background: #e9ecef;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 1.2rem;
            transition: all 0.3s;
        }
        .track-step.active .circle {
            background: var(--book-gold);
            color: var(--book-navy);
            box-shadow: 0 0 0 4px rgba(212, 175, 55, 0.2);
        }
        .track-step.completed .circle {
            background: #27ae60;
            color: white;
        }
        .track-step .label {
            font-size: 0.7rem;
            font-weight: 600;
            color: #6c757d;
        }
        .track-step.active .label,
        .track-step.completed .label {
            color: var(--book-navy);
            font-weight: 700;
        }
        .track-line::before {
            content: '';
            position: absolute;
            top: 22px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e9ecef;
            z-index: 0;
        }
        
        /* Alert */
        .alert-custom {
            padding: 12px 18px;
            border-radius: 12px;
            margin-top: 15px;
        }
        .alert-info-custom {
            background: rgba(155, 107, 194, 0.1);
            border-left: 4px solid var(--book-purple-light);
            color: var(--book-text);
        }
        .alert-success-custom {
            background: #D1FAE5;
            border-left: 4px solid #10B981;
            color: #065F46;
        }
        .alert-danger-custom {
            background: #FEE2E2;
            border-left: 4px solid #EF4444;
            color: #991B1B;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 28px;
        }
        .empty-state i {
            font-size: 4rem;
            color: var(--book-purple-light);
            margin-bottom: 20px;
        }
        .btn-shop {
            background: var(--book-gold);
            color: var(--book-navy);
            padding: 12px 30px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            transition: var(--transition);
        }
        .btn-shop:hover {
            background: var(--book-gold-dark);
            transform: translateY(-3px);
            color: var(--book-navy);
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
            .hero-orders h1 { font-size: 2rem; }
            .hero-orders { border-radius: 20px; }
            .order-card { padding: 18px; }
            .track-step .circle { width: 35px; height: 35px; font-size: 0.9rem; }
            .track-step .label { font-size: 0.6rem; }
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
                        <li><a class="dropdown-item active" href="orders.php"><i class="fas fa-box me-2"></i> Pesanan Saya</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- HERO SECTION -->
<section class="hero-orders">
    <div class="container">
        <div class="badge-premium">📦 PESANAN SAYA</div>
        <h1>Pesanan Saya</h1>
        <p>Lihat status dan riwayat pesanan Anda di Chibi's Store</p>
    </div>
</section>

<div class="container">
    <?php if(empty($orders)): ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <h4 class="fw-bold mt-3" style="color: var(--book-navy);">Belum Ada Pesanan</h4>
            <p class="text-muted">Yuk, belanja buku favorit Anda sekarang!</p>
            <a href="index.php" class="btn-shop">
                <i class="fas fa-store me-2"></i> Belanja Sekarang
            </a>
        </div>
    <?php else: ?>
        <?php foreach($orders as $order): ?>
        <div class="order-card">
            <div class="order-header">
                <div>
                    <span class="order-number">
                        <i class="fas fa-receipt me-2" style="color: var(--book-gold);"></i>
                        <?= htmlspecialchars($order['order_number']) ?>
                    </span>
                    <span class="text-muted ms-3 small">
                        <i class="far fa-calendar-alt me-1"></i>
                        <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                    </span>
                </div>
                <div>
                    <?= getPaymentBadge($order['payment_status']) ?>
                    <?= getStatusBadge($order['order_status']) ?>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <p class="mb-2">
                        <strong style="color: var(--book-navy);">Alamat Pengiriman:</strong><br>
                        <?= htmlspecialchars($order['recipient_name']) ?><br>
                        <?= nl2br(htmlspecialchars($order['shipping_address'])) ?><br>
                        <?= htmlspecialchars($order['shipping_city']) ?> <?= $order['shipping_postal_code'] ?>
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <p class="mb-0"><strong>Total Pesanan:</strong></p>
                    <h4 class="fw-bold" style="color: var(--book-gold);">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></h4>
                    <p class="small text-muted"><?= $order['total_items'] ?? 0 ?> item</p>
                </div>
            </div>
            
            <!-- Tracking Status -->
            <div class="track-line">
                <div class="track-step <?= in_array($order['order_status'], ['pending', 'processing', 'shipped', 'delivered']) ? 'completed' : ($order['order_status'] == 'pending' ? 'active' : '') ?>">
                    <div class="circle"><i class="fas fa-clock"></i></div>
                    <div class="label">Pesanan Dibuat</div>
                </div>
                <div class="track-step <?= in_array($order['order_status'], ['processing', 'shipped', 'delivered']) ? 'completed' : ($order['order_status'] == 'processing' ? 'active' : '') ?>">
                    <div class="circle"><i class="fas fa-cogs"></i></div>
                    <div class="label">Diproses</div>
                </div>
                <div class="track-step <?= in_array($order['order_status'], ['shipped', 'delivered']) ? 'completed' : ($order['order_status'] == 'shipped' ? 'active' : '') ?>">
                    <div class="circle"><i class="fas fa-truck"></i></div>
                    <div class="label">Dikirim</div>
                </div>
                <div class="track-step <?= $order['order_status'] == 'delivered' ? 'completed' : ($order['order_status'] == 'delivered' ? 'active' : '') ?>">
                    <div class="circle"><i class="fas fa-check"></i></div>
                    <div class="label">Selesai</div>
                </div>
            </div>
            
            <?php if($order['order_status'] == 'shipped'): ?>
            <div class="alert-custom alert-info-custom">
                <i class="fas fa-truck-fast me-2"></i>
                Pesanan sedang dalam perjalanan menuju alamat Anda.
            </div>
            <?php elseif($order['order_status'] == 'delivered'): ?>
            <div class="alert-custom alert-success-custom">
                <i class="fas fa-check-circle me-2"></i>
                Pesanan telah selesai. Terima kasih telah berbelanja di Chibi's Store!
            </div>
            <?php elseif($order['order_status'] == 'cancelled'): ?>
            <div class="alert-custom alert-danger-custom">
                <i class="fas fa-times-circle me-2"></i>
                Pesanan ini dibatalkan.
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- FOOTER -->
<?php include 'footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>