<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];
$selected_cart_ids = $_POST['selected_items'] ?? [];
$payment_method = $_POST['payment_method'] ?? 'cod';
$shipping_address_id = $_POST['shipping_address_id'] ?? 0;

if (empty($selected_cart_ids) || !$shipping_address_id) {
    header('Location: cart.php');
    exit();
}

// Ambil alamat yang dipilih
$stmt = $pdo->prepare("SELECT * FROM shipping_addresses WHERE id = ? AND user_id = ?");
$stmt->execute([$shipping_address_id, $user_id]);
$shipping = $stmt->fetch();

if (!$shipping) {
    header('Location: cart.php');
    exit();
}

// Ambil item yang dipilih
$placeholders = implode(',', array_fill(0, count($selected_cart_ids), '?'));
$params = array_merge($selected_cart_ids, [$user_id]);

$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, b.id as book_id, b.title, b.author, b.price 
    FROM carts c 
    JOIN books b ON c.book_id = b.id 
    WHERE c.id IN ($placeholders) AND c.user_id = ?
");
$stmt->execute($params);
$selected_items = $stmt->fetchAll();

if (empty($selected_items)) {
    header('Location: cart.php');
    exit();
}

// Hitung total
$total = 0;
foreach ($selected_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Buat nomor order unik
$order_number = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

try {
    $pdo->beginTransaction();
    
    // Insert ke orders dengan data alamat
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            user_id, order_number, total_amount, payment_method, payment_status, order_status,
            shipping_address_id, recipient_name, recipient_phone, recipient_email,
            shipping_address, shipping_city, shipping_district, shipping_postal_code, shipping_notes
        ) VALUES (?, ?, ?, ?, 'pending', 'pending', ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $user_id, $order_number, $total, $payment_method,
        $shipping['id'],
        $shipping['recipient_name'],
        $shipping['phone'],
        $shipping['email'],
        $shipping['address'],
        $shipping['city'],
        $shipping['district'],
        $shipping['postal_code'],
        $shipping['notes']
    ]);
    $order_id = $pdo->lastInsertId();
    
    // Insert ke order_items
    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, book_id, quantity, price) VALUES (?, ?, ?, ?)");
    foreach ($selected_items as $item) {
        $stmt->execute([$order_id, $item['book_id'], $item['quantity'], $item['price']]);
    }
    
    // Hapus item yang dipilih dari cart
    $stmt = $pdo->prepare("DELETE FROM carts WHERE id IN ($placeholders) AND user_id = ?");
    $stmt->execute($params);
    
    $pdo->commit();
    
    // Redirect sesuai metode pembayaran
    if ($payment_method == 'qris') {
        header("Location: payment_qris.php?order_id=$order_id&total=$total&order_number=$order_number");
    } else {
        header("Location: order_success.php?order_number=$order_number");
    }
    
} catch (Exception $e) {
    $pdo->rollBack();
    die("Error: " . $e->getMessage());
}
?>