<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

$order_number = $_GET['order_number'] ?? '';
$order_id = $_GET['order_id'] ?? '';

// Ambil detail order
$order_details = null;
if ($order_id) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order_details = $stmt->fetch();
}

$username = $_SESSION['username'] ?? 'Member';

// Hitung waktu kadaluarsa (24 jam dari sekarang)
$expiry_time = date('Y-m-d H:i:s', strtotime('+24 hours'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil | Chibi's Store</title>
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
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-deep) 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .success-card {
            background: white;
            border-radius: 32px;
            padding: 40px;
            text-align: center;
            max-width: 550px;
            margin: 0 auto;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: #D1FAE5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .success-icon i {
            font-size: 3rem;
            color: #10B981;
        }

        .order-number {
            background: var(--book-light-bg);
            padding: 12px 20px;
            border-radius: 16px;
            margin: 20px 0;
        }

        .btn-order {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            transition: var(--transition);
        }

        .btn-order:hover {
            background: var(--book-gold);
            color: var(--book-navy);
            transform: translateY(-3px);
        }

        .btn-qris {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            color: white;
            padding: 14px 35px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            display: inline-block;
            transition: var(--transition);
            margin-top: 10px;
        }

        .btn-qris:hover {
            background: var(--book-gold);
            color: var(--book-navy);
            transform: translateY(-3px);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .info-label {
            font-weight: 600;
            color: var(--book-text-muted);
        }

        .info-value {
            font-weight: 700;
            color: var(--book-text);
        }

        .payment-status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 700;
        }

        .status-pending {
            background: #FEF3C7;
            color: #92400E;
        }

        .status-paid {
            background: #D1FAE5;
            color: #065F46;
        }

        hr {
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-card">
            <!-- Success Icon -->
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            
            <h2 class="fw-bold" style="color: var(--book-navy);">Pesanan Berhasil!</h2>
            <p>Terima kasih telah berbelanja di <strong>Chibi's Store</strong>.</p>
            
            <!-- Order Number -->
            <div class="order-number">
                <p class="text-muted mb-1">Nomor Order</p>
                <h4 class="fw-bold" style="color: var(--book-navy);">#<?= htmlspecialchars($order_number) ?></h4>
            </div>
            
            <!-- Order Details -->
            <?php if ($order_details): ?>
            <div class="text-start">
                <div class="info-row">
                    <span class="info-label">Customer</span>
                    <span class="info-value"><?= htmlspecialchars($username) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Total Pembayaran</span>
                    <span class="info-value">Rp <?= number_format($order_details['total_amount'], 0, ',', '.') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Metode Pembayaran</span>
                    <span class="info-value">QRIS</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Status Pembayaran</span>
                    <span class="info-value">
                        <?php 
                        $status = $order_details['payment_status'] ?? 'pending';
                        if ($status == 'paid'): ?>
                            <span class="payment-status status-paid"><i class="fas fa-check-circle me-1"></i> Lunas</span>
                        <?php else: ?>
                            <span class="payment-status status-pending"><i class="fas fa-hourglass-half me-1"></i> Menunggu Pembayaran</span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            <?php endif; ?>
            
            <p class="text-muted mt-3 small">
                <i class="fas fa-envelope me-1"></i> Email konfirmasi telah dikirim ke alamat Anda
            </p>
            
            <!-- Action Buttons -->
            <?php if ($order_details && ($order_details['payment_status'] ?? 'pending') != 'paid'): ?>
                <div class="mt-3">
                    <a href="payment_qris.php?order_id=<?= $order_id ?>&total=<?= $order_details['total_amount'] ?>&order_number=<?= $order_number ?>" class="btn-qris">
                        <i class="fas fa-qrcode me-2"></i> Bayar Sekarang (QRIS)
                    </a>
                </div>
            <?php endif; ?>
            
            <div class="mt-3">
                <a href="orders.php" class="btn-order">
                    <i class="fas fa-box me-2"></i> Lihat Pesanan Saya
                </a>
            </div>
            
            <hr>
            
            <a href="index.php" class="text-decoration-none" style="color: var(--book-text-muted);">
                <i class="fas fa-arrow-left me-2"></i> Lanjutkan Belanja
            </a>
        </div>
    </div>
</body>
</html>