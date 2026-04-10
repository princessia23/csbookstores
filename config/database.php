<?php
$host = 'localhost';
$dbname = 'bookstore_user';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// CEK SESSION - JANGAN PANGGIL session_start() LANGSUNG
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>