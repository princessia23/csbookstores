<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

$order_id = $_GET['order_id'] ?? 0;

// Ambil status order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cek Pembayaran - BookStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card shadow-sm border-0 rounded-4 p-4 text-center" style="max-width: 500px; margin: 0 auto;">
            <?php if ($order['payment_status'] == 'paid'): ?>
                <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                <h2 class="fw-bold text-success">Pembayaran Berhasil!</h2>
                <p>Pesanan Anda sudah kami terima dan akan segera diproses.</p>
                <a href="orders.php" class="btn btn-dark rounded-pill px-4">Lihat Pesanan Saya</a>
            <?php else: ?>
                <i class="fas fa-hourglass-half fa-4x text-warning mb-3"></i>
                <h2 class="fw-bold">Menunggu Pembayaran</h2>
                <p>Silakan selesaikan pembayaran dengan scan QRIS.</p>
                <a href="payment_qris.php?order_id=<?= $order_id ?>&total=<?= $order['total_amount'] ?>&order_number=<?= $order['order_number'] ?>" class="btn btn-warning rounded-pill px-4">Kembali ke QRIS</a>
            <?php endif; ?>
            <hr>
            <a href="index.php" class="text-decoration-none">← Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>