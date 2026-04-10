<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

// Ambil cart
$stmt = $pdo->prepare("
    SELECT c.*, b.price, b.title 
    FROM carts c 
    JOIN books b ON c.book_id = b.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    header('Location: cart.php');
    exit();
}

// Hitung total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Buat tabel orders & order_items (auto create)
$pdo->exec("CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(50) DEFAULT 'paid',
    payment_method VARCHAR(50) DEFAULT 'cash_on_delivery',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL
)");

// Simpan order
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status, payment_method) VALUES (?, ?, 'paid', 'cash_on_delivery')");
    $stmt->execute([$user_id, $total]);
    $order_id = $pdo->lastInsertId();
    
    foreach ($cart_items as $item) {
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, book_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt->execute([$order_id, $item['book_id'], $item['quantity'], $item['price']]);
        
        // Update stok
        $stmt = $pdo->prepare("UPDATE books SET stock = stock - ? WHERE id = ?");
        $stmt->execute([$item['quantity'], $item['book_id']]);
    }
    
    // Hapus cart
    $stmt = $pdo->prepare("DELETE FROM carts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    $pdo->commit();
    $success = true;
} catch(Exception $e) {
    $pdo->rollBack();
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Checkout - BookStore</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .container { background: white; padding: 40px; border-radius: 10px; text-align: center; }
        .success { color: green; font-size: 24px; }
        .error { color: red; }
        .btn { background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($success)): ?>
            <div class="success">✅ Pembayaran Berhasil!</div>
            <p>Total pembayaran: Rp <?= number_format($total, 0, ',', '.') ?></p>
            <p>Metode: Cash on Delivery (Bayar saat buku dikirim)</p>
            <a href="index.php" class="btn">← Kembali ke Toko</a>
        <?php else: ?>
            <div class="error">❌ Gagal: <?= $error ?></div>
            <a href="cart.php" class="btn">← Kembali ke Keranjang</a>
        <?php endif; ?>
    </div>
</body>
</html>