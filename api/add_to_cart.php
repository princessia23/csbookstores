<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

function respondJson(bool $success, string $message, array $extra = []): void {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit();
}

if (!isset($_SESSION['user_id'])) {
    respondJson(false, 'Harus login');
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$book_id = 0;

if (is_array($data) && isset($data['book_id'])) {
    $book_id = (int) $data['book_id'];
} elseif (isset($_POST['book_id'])) {
    $book_id = (int) $_POST['book_id'];
}

$user_id = (int) $_SESSION['user_id'];
if ($book_id <= 0) {
    respondJson(false, 'ID buku tidak valid.');
}

// Buat tabel cart jika belum ada
$pdo->exec("CREATE TABLE IF NOT EXISTS carts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT DEFAULT 1
)");

// Pastikan buku ada
$stmtBook = $pdo->prepare("SELECT id, stock FROM books WHERE id = ?");
$stmtBook->execute([$book_id]);
$book = $stmtBook->fetch(PDO::FETCH_ASSOC);
if (!$book) {
    respondJson(false, 'Buku tidak ditemukan.');
}

if (isset($book['stock']) && (int) $book['stock'] <= 0) {
    respondJson(false, 'Stok buku habis.');
}

try {
    // Cek apakah sudah ada di cart
    $stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = ? AND book_id = ?");
    $stmt->execute([$user_id, $book_id]);

    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("UPDATE carts SET quantity = quantity + 1 WHERE user_id = ? AND book_id = ?");
        $stmt->execute([$user_id, $book_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO carts (user_id, book_id, quantity) VALUES (?, ?, 1)");
        $stmt->execute([$user_id, $book_id]);
    }

    $stmtCount = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM carts WHERE user_id = ?");
    $stmtCount->execute([$user_id]);
    $cartCount = (int) $stmtCount->fetchColumn();

    respondJson(true, 'Buku berhasil ditambahkan.', ['cart_count' => $cartCount]);
} catch (PDOException $e) {
    respondJson(false, 'Gagal menambah ke keranjang: ' . $e->getMessage());
}
?>
