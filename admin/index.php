<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

// Hitung statistik
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$total_books = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$total_revenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();

// Pesanan terbaru
$recent_orders = $pdo->query("
    SELECT o.*, u.username 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
")->fetchAll();

// Buku terlaris
$top_books = $pdo->query("
    SELECT b.title, SUM(oi.quantity) as total_sold 
    FROM order_items oi 
    JOIN books b ON oi.book_id = b.id 
    GROUP BY oi.book_id 
    ORDER BY total_sold DESC 
    LIMIT 5
")->fetchAll();

$admin_name = $_SESSION['username'] ?? 'Administrator';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Chibi's Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
            background-color: var(--book-light-bg);
            overflow-x: hidden;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 280px;
            padding: 24px 32px;
            min-height: 100vh;
        }

        /* TOP BAR */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }

        .page-title h2 {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--book-navy);
            margin: 0;
            letter-spacing: -0.5px;
        }

        .page-title p {
            color: var(--book-text-muted);
            margin: 6px 0 0;
            font-size: 0.85rem;
        }

        .menu-toggle {
            display: none;
            background: var(--book-gold);
            color: var(--book-navy);
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 20px;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 16px;
            background: white;
            padding: 8px 24px 8px 16px;
            border-radius: 60px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .admin-avatar {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--book-gold) 0%, var(--book-gold-dark) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--book-navy);
            font-weight: 800;
            font-size: 1.1rem;
        }

        /* STAT CARDS */
        .stat-card {
            background: white;
            border-radius: 24px;
            padding: 24px;
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.04);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, var(--book-gold) 0%, var(--book-gold-dark) 100%);
        }

        .stat-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.12);
        }

        .stat-icon {
            width: 54px;
            height: 54px;
            background: rgba(212, 175, 55, 0.1);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .stat-icon i {
            font-size: 1.8rem;
            color: var(--book-gold);
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--book-navy);
            letter-spacing: -1px;
        }

        .stat-label {
            color: var(--book-text-muted);
            font-size: 0.85rem;
            font-weight: 500;
            margin-top: 6px;
        }

        /* SECTION CARDS */
        .section-card {
            background: white;
            border-radius: 24px;
            padding: 24px;
            margin-top: 32px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--book-gray);
        }

        .section-header h5 {
            font-weight: 700;
            color: var(--book-navy);
            margin: 0;
        }

        .section-header i {
            color: var(--book-gold);
        }

        /* TABLES */
        .custom-table {
            width: 100%;
        }

        .custom-table th {
            background: var(--book-gray);
            padding: 14px 16px;
            font-weight: 700;
            color: var(--book-navy);
            font-size: 0.85rem;
        }

        .custom-table td {
            padding: 14px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
        }

        .status-processing {
            background: #cce5ff;
            color: #004085;
        }

        .rank-number {
            font-weight: 800;
            color: var(--book-gold-dark);
        }

        /* WELCOME BANNER */
        .welcome-banner {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            border-radius: 24px;
            padding: 28px 32px;
            margin-bottom: 32px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 300px;
            height: 300px;
            background: rgba(212, 175, 55, 0.08);
            border-radius: 50%;
        }

        .welcome-banner h4 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .welcome-banner p {
            opacity: 0.8;
            margin: 0;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
            }
            .menu-toggle {
                display: block;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="top-bar">
        <div class="page-title">
            <h2><i class="fas fa-chart-line me-2" style="color: var(--book-gold);"></i> Dashboard</h2>
            <p>Selamat datang, kelola toko bukumu dengan mudah</p>
        </div>
        <div>
            <button class="menu-toggle" id="menuToggle">☰</button>
        </div>
    </div>

    <!-- WELCOME BANNER -->
    <div class="welcome-banner">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h4><i class="fas fa-crown me-2" style="color: var(--book-gold);"></i> Hai, <?= htmlspecialchars($admin_name) ?>!</h4>
                <p>Semangat mengelola BookStore! 📚 Total pendapatan sudah mencapai <strong style="color: var(--book-gold);">Rp <?= number_format($total_revenue, 0, ',', '.') ?></strong></p>
            </div>
            <div class="text-end mt-2 mt-sm-0">
                <span class="badge" style="background: rgba(212,175,55,0.2); color: var(--book-gold); padding: 8px 16px;">
                    <i class="fas fa-calendar-alt me-1"></i> <?= date('d F Y') ?>
                </span>
            </div>
        </div>
    </div>

    <!-- STATISTIK CARDS -->
    <div class="row g-4">
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-box"></i></div>
                <div class="stat-number"><?= number_format($total_orders) ?></div>
                <div class="stat-label">Total Pesanan</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-number"><?= number_format($total_users) ?></div>
                <div class="stat-label">Customer Aktif</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-book"></i></div>
                <div class="stat-number"><?= number_format($total_books) ?></div>
                <div class="stat-label">Koleksi Buku</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-number">Rp <?= number_format($total_revenue, 0, ',', '.') ?></div>
                <div class="stat-label">Total Pendapatan</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- PESANAN TERBARU -->
        <div class="col-lg-7">
            <div class="section-card">
                <div class="section-header">
                    <h5><i class="fas fa-clock me-2"></i> Pesanan Terbaru</h5>
                    <a href="pesanan.php" class="text-decoration-none" style="color: var(--book-gold); font-size: 0.8rem;">Lihat semua →</a>
                </div>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>No. Order</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($recent_orders)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada pesanan</td></tr>
                            <?php else: ?>
                                <?php foreach($recent_orders as $order): ?>
                                <tr>
                                    <td><span class="fw-bold"><?= htmlspecialchars($order['order_number']) ?></span></td>
                                    <td><?= htmlspecialchars($order['username']) ?></td>
                                    <td>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></td>
                                    <td>
                                        <span class="status-badge <?= $order['order_status'] == 'pending' ? 'status-pending' : ($order['order_status'] == 'processing' ? 'status-processing' : 'status-paid') ?>">
                                            <?= ucfirst($order['order_status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- BUKU TERLARIS -->
        <div class="col-lg-5">
            <div class="section-card">
                <div class="section-header">
                    <h5><i class="fas fa-fire me-2" style="color: var(--book-gold);"></i> Buku Terlaris</h5>
                </div>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr><th>#</th><th>Judul Buku</th><th>Terjual</th></tr>
                        </thead>
                        <tbody>
                            <?php if(empty($top_books)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-4">Belum ada data penjualan</td></tr>
                            <?php else: ?>
                                <?php $rank = 1; foreach($top_books as $book): ?>
                                <tr>
                                    <td class="rank-number">#<?= $rank++ ?></td>
                                    <td><?= htmlspecialchars($book['title']) ?></td>
                                    <td><?= number_format($book['total_sold']) ?> pcs</td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- QUICK ACTION -->
    <div class="section-card">
        <div class="section-header">
            <h5><i class="fas fa-bolt me-2" style="color: var(--book-gold);"></i> Aksi Cepat</h5>
        </div>
        <div class="row g-3">
            <div class="col-md-3 col-6">
                <a href="pesanan.php" class="text-decoration-none">
                    <div class="text-center p-3 rounded-3" style="background: var(--book-gray); transition: all 0.3s;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                        <i class="fas fa-box fa-2x mb-2" style="color: var(--book-gold);"></i>
                        <p class="mb-0 fw-bold small" style="color: var(--book-text);">Kelola Pesanan</p>
                    </div>
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="buku.php" class="text-decoration-none">
                    <div class="text-center p-3 rounded-3" style="background: var(--book-gray); transition: all 0.3s;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                        <i class="fas fa-book fa-2x mb-2" style="color: var(--book-gold);"></i>
                        <p class="mb-0 fw-bold small" style="color: var(--book-text);">Tambah Buku</p>
                    </div>
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="users.php" class="text-decoration-none">
                    <div class="text-center p-3 rounded-3" style="background: var(--book-gray); transition: all 0.3s;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                        <i class="fas fa-users fa-2x mb-2" style="color: var(--book-gold);"></i>
                        <p class="mb-0 fw-bold small" style="color: var(--book-text);">Lihat Customer</p>
                    </div>
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="contacts.php" class="text-decoration-none">
                    <div class="text-center p-3 rounded-3" style="background: var(--book-gray); transition: all 0.3s;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                        <i class="fas fa-envelope fa-2x mb-2" style="color: var(--book-gold);"></i>
                        <p class="mb-0 fw-bold small" style="color: var(--book-text);">Pesan Masuk</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });
    }
</script>
</body>
</html>