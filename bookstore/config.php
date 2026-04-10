<?php
session_start();

$host = 'localhost';
$dbname = 'bookstore_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Fungsi untuk load cart dari database ke session
function loadCartFromDatabase($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT book_id, quantity FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $cart = $stmt->fetchAll();
    
    $_SESSION['cart'] = [];
    foreach($cart as $item) {
        $_SESSION['cart'][$item['book_id']] = $item['quantity'];
    }
}

// Fungsi untuk save cart ke database
function saveCartToDatabase($pdo, $user_id) {
    // Hapus semua cart user dulu
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Insert ulang cart dari session
    if(isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, book_id, quantity) VALUES (?, ?, ?)");
        foreach($_SESSION['cart'] as $book_id => $quantity) {
            $stmt->execute([$user_id, $book_id, $quantity]);
        }
    }
}

// Fungsi untuk sync cart saat login
function syncCartAfterLogin($pdo, $user_id) {
    loadCartFromDatabase($pdo, $user_id);
}

function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());
}

function getCartCount() {
    if(isset($_SESSION['cart'])) {
        return count($_SESSION['cart']); // jumlah item unik
    }
    return 0;
}
?>