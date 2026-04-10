<?php
require_once 'config.php';

// Create admin user if not exists
$username = 'admin';
$email = 'admin@bookstore.com';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    // Cek apakah admin sudah ada
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    
    if(!$stmt->fetch()) {
        // Buat admin user
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$username, $email, $hashed_password]);
        echo "Admin user berhasil dibuat!<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
    } else {
        echo "⚠️ Admin user sudah ada!<br>";
    }
    
    // Tampilkan semua user
    $stmt = $pdo->query("SELECT id, username, email, role FROM users");
    $users = $stmt->fetchAll();
    
    echo "<br><strong>Daftar User:</strong><br>";
    foreach($users as $user) {
        echo "- {$user['username']} ({$user['email']}) - Role: {$user['role']}<br>";
    }
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>