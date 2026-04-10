<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

// Update status pesanan
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $order_status = $_POST['order_status'];
    $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
    $stmt->execute([$order_status, $order_id]);
    header('Location: pesanan.php');
    exit();
}

// Konfirmasi pembayaran QRIS
if (isset($_GET['confirm_payment'])) {
    $order_id = $_GET['confirm_payment'];
    $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'paid', order_status = 'processing' WHERE id = ?");
    $stmt->execute([$order_id]);
    header('Location: pesanan.php');
    exit();
}

// Hapus pesanan
if (isset($_GET['delete'])) {
    $order_id = $_GET['delete'];
    $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$order_id]);
    $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$order_id]);
    header('Location: pesanan.php');
    exit();
}

// Ambil semua pesanan
$orders = $pdo->query("
    SELECT o.*, u.username, u.email as user_email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
")->fetchAll();

function getStatusBadge($status) {
    switch($status) {
        case 'pending': return '<span class="badge bg-warning text-dark">⏳ Pending</span>';
        case 'processing': return '<span class="badge bg-info">📦 Processing</span>';
        case 'shipped': return '<span class="badge bg-primary">🚚 Dikirim</span>';
        case 'delivered': return '<span class="badge bg-success">✅ Selesai</span>';
        case 'cancelled': return '<span class="badge bg-danger">❌ Dibatalkan</span>';
        default: return '<span class="badge bg-secondary">' . $status . '</span>';
    }
}

function getPaymentBadge($status) {
    return $status == 'paid' 
        ? '<span class="badge bg-success">✅ Lunas</span>' 
        : '<span class="badge bg-danger">⏳ Belum Bayar</span>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manajemen Pesanan</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: #f4f6f9;
            overflow-x: hidden;
        }
        
        /* MAIN CONTENT */
        .main-content {
            margin-left: 280px;
            padding: 20px 30px;
            min-height: 100vh;
        }
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e9ecef;
        }
        .page-title h2 {
            font-weight: 700;
            color: #0A1A3A;
            margin: 0;
        }
        .page-title p {
            color: #6c757d;
            margin: 5px 0 0;
            font-size: 0.85rem;
        }
        .menu-toggle {
            display: none;
            background: #D4AF37;
            color: #0A1A3A;
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 20px;
        }
        .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: white;
            padding: 8px 20px;
            border-radius: 50px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .admin-avatar {
            width: 40px;
            height: 40px;
            background: #D4AF37;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0A1A3A;
            font-weight: bold;
        }
        
        /* ORDER CARD */
        .order-card {
            background: white;
            border-radius: 20px;
            margin-bottom: 25px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .order-header {
            background: #f8f9fc;
            padding: 15px 25px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .order-body {
            padding: 20px 25px;
        }
        .order-number {
            font-weight: 800;
            color: #0A1A3A;
            font-size: 1rem;
        }
        .address-box {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 12px 15px;
            font-size: 0.85rem;
            margin-top: 10px;
        }
        .product-item {
            border-bottom: 1px solid #e9ecef;
            padding: 10px 0;
        }
        .product-item:last-child {
            border-bottom: none;
        }
        .status-select {
            width: auto;
            display: inline-block;
            border-radius: 30px;
            padding: 6px 15px;
            font-size: 0.85rem;
        }
        .btn-action {
            border-radius: 30px;
            padding: 6px 18px;
            font-size: 0.8rem;
        }
        .total-amount {
            font-size: 1.3rem;
            font-weight: 800;
            color: #D4AF37;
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
            <h2><i class="fas fa-box me-2" style="color: #D4AF37;"></i> Manajemen Pesanan</h2>
            <p>Kelola semua pesanan customer</p>
        </div>
        <button class="menu-toggle" id="menuToggle">☰</button>
        <div class="admin-info">
            <div class="admin-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div>
                <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></strong>
                <small class="d-block text-muted">Administrator</small>
            </div>
        </div>
    </div>
    
    <?php if(empty($orders)): ?>
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
            <h5>Belum ada pesanan</h5>
            <p class="mb-0">Pesanan akan muncul di sini setelah customer checkout</p>
        </div>
    <?php else: ?>
        <div class="row mb-3">
            <div class="col-md-6">
                <p class="text-muted mb-0">Total: <strong><?= count($orders) ?> pesanan</strong></p>
            </div>
        </div>
        
        <?php foreach($orders as $order): ?>
        <div class="order-card">
            <div class="order-header">
                <div>
                    <span class="order-number">
                        <i class="fas fa-hashtag me-1" style="color: #D4AF37;"></i> 
                        <?= htmlspecialchars($order['order_number']) ?>
                    </span>
                    <span class="ms-3 text-muted small">
                        <i class="far fa-calendar-alt me-1"></i> 
                        <?= date('d/m/Y H:i', strtotime($order['created_at'] ?? 'now')) ?>
                    </span>
                </div>
                <div>
                    <?= getPaymentBadge($order['payment_status'] ?? 'pending') ?>
                    <?= getStatusBadge($order['order_status'] ?? 'pending') ?>
                </div>
            </div>
            
            <div class="order-body">
                <div class="row">
                    <div class="col-md-4">
                        <h6 class="fw-bold mb-2"><i class="fas fa-user me-2" style="color: #D4AF37;"></i> Customer</h6>
                        <p class="mb-1"><strong><?= htmlspecialchars($order['username'] ?? '-') ?></strong></p>
                        <p class="mb-1 small text-muted"><?= htmlspecialchars($order['user_email'] ?? '-') ?></p>
                        <p class="mb-0 small"><i class="fas fa-phone me-1"></i> <?= htmlspecialchars($order['recipient_phone'] ?? '-') ?></p>
                    </div>
                    
                    <div class="col-md-4">
                        <h6 class="fw-bold mb-2"><i class="fas fa-map-marker-alt me-2" style="color: #D4AF37;"></i> Alamat Kirim</h6>
                        <div class="address-box">
                            <p class="mb-1 fw-bold"><?= htmlspecialchars($order['recipient_name'] ?? '-') ?></p>
                            <p class="mb-1 small"><?= nl2br(htmlspecialchars($order['shipping_address'] ?? '-')) ?></p>
                            <p class="mb-0 small">
                                <?= htmlspecialchars($order['shipping_city'] ?? '') ?>
                                <?= $order['shipping_postal_code'] ? ' - ' . $order['shipping_postal_code'] : '' ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <h6 class="fw-bold mb-2"><i class="fas fa-credit-card me-2" style="color: #D4AF37;"></i> Pembayaran</h6>
                        <p class="mb-1"><strong>Metode:</strong> <?= strtoupper($order['payment_method'] ?? '-') ?></p>
                        <p class="mb-0"><strong>Total:</strong> <span class="total-amount">Rp <?= number_format($order['total_amount'] ?? 0, 0, ',', '.') ?></span></p>
                    </div>
                </div>
                
                <!-- Produk -->
                <?php
                $stmt_prod = $pdo->prepare("
                    SELECT oi.*, b.title 
                    FROM order_items oi 
                    JOIN books b ON oi.book_id = b.id 
                    WHERE oi.order_id = ?
                ");
                $stmt_prod->execute([$order['id']]);
                $order_products = $stmt_prod->fetchAll();
                ?>
                <div class="mt-3 pt-3 border-top">
                    <h6 class="fw-bold mb-2"><i class="fas fa-book me-2" style="color: #D4AF37;"></i> Produk Dipesan</h6>
                    <?php foreach($order_products as $prod): ?>
                    <div class="product-item d-flex justify-content-between align-items-center">
                        <div>
                            <span class="fw-bold"><?= htmlspecialchars($prod['title']) ?></span>
                            <span class="text-muted ms-2">x<?= $prod['quantity'] ?></span>
                        </div>
                        <span>Rp <?= number_format($prod['price'] * $prod['quantity'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Form Update Status -->
                <div class="mt-3 pt-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <form method="POST" class="d-flex gap-2 align-items-center">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <label class="fw-bold me-2">Status Pesanan:</label>
                        <select name="order_status" class="form-select status-select">
                            <option value="pending" <?= ($order['order_status'] ?? '') == 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                            <option value="processing" <?= ($order['order_status'] ?? '') == 'processing' ? 'selected' : '' ?>>📦 Processing</option>
                            <option value="shipped" <?= ($order['order_status'] ?? '') == 'shipped' ? 'selected' : '' ?>>🚚 Dikirim</option>
                            <option value="delivered" <?= ($order['order_status'] ?? '') == 'delivered' ? 'selected' : '' ?>>✅ Selesai</option>
                            <option value="cancelled" <?= ($order['order_status'] ?? '') == 'cancelled' ? 'selected' : '' ?>>❌ Dibatalkan</option>
                        </select>
                        <button type="submit" name="update_status" class="btn btn-primary btn-action">
                            <i class="fas fa-save me-1"></i> Update
                        </button>
                    </form>
                    
                    <div class="d-flex gap-2">
                        <?php if(($order['payment_method'] ?? '') == 'qris' && ($order['payment_status'] ?? '') == 'pending'): ?>
                            <a href="?confirm_payment=<?= $order['id'] ?>" class="btn btn-success btn-action" onclick="return confirm('Konfirmasi pembayaran QRIS ini?')">
                                <i class="fas fa-check-circle me-1"></i> Konfirmasi Bayar
                            </a>
                        <?php endif; ?>
                        
                        <a href="?delete=<?= $order['id'] ?>" class="btn btn-danger btn-action" onclick="return confirm('Hapus pesanan ini?')">
                            <i class="fas fa-trash me-1"></i> Hapus
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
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
