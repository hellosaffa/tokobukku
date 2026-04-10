<?php
require_once 'config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle update quantity
if(isset($_POST['update_qty'])) {
    $book_id = $_POST['book_id'];
    $quantity = max(1, (int)$_POST['quantity']);
    $_SESSION['cart'][$book_id] = $quantity;
    header("Location: cart.php");
    exit();
}

// Handle remove item
if(isset($_GET['remove'])) {
    $book_id = $_GET['remove'];
    unset($_SESSION['cart'][$book_id]);
    header("Location: cart.php");
    exit();
}

// Handle clear cart
if(isset($_GET['clear'])) {
    unset($_SESSION['cart']);
    header("Location: cart.php");
    exit();
}

$cart_items = [];
$total = 0;

if(isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $ids = implode(',', array_keys($_SESSION['cart']));
    $stmt = $pdo->query("SELECT * FROM books WHERE id IN ($ids)");
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($books as $book) {
        $quantity = $_SESSION['cart'][$book['id']];
        $subtotal = $book['price'] * $quantity;
        $total += $subtotal;
        $cart_items[] = [
            'book' => $book,
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
    }
}

$error = '';
$success = '';
$show_qris_modal = false;
$temp_order_id = null;
$temp_order_number = null;

// Handle checkout
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['checkout'])) {
    $fullname = $_POST['fullname'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $payment_method = $_POST['payment_method'];
    $notes = $_POST['notes'] ?? '';
    
    if(empty($fullname) || empty($phone) || empty($address)) {
        $error = "Harap isi semua data (Nama, Telepon, Alamat)!";
    } elseif(empty($cart_items)) {
        $error = "Keranjang belanja kosong!";
    } else {
        try {
            $pdo->beginTransaction();
            
            // UPDATE data user
            $stmt = $pdo->prepare("UPDATE users SET fullname = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->execute([$fullname, $phone, $address, $user_id]);
            
            // Generate order number
            $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());
            
            // Tentukan status pembayaran berdasarkan metode
            if($payment_method == 'cash_on_delivery') {
                $payment_status = 'paid';
            } else {
                $payment_status = 'pending';
            }
            
            // Create order
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, order_number, total_amount, payment_method, payment_status, delivery_address, notes, status, order_date) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
            $stmt->execute([$user_id, $order_number, $total, $payment_method, $payment_status, $address, $notes]);
            $order_id = $pdo->lastInsertId();
            
            // Insert order items
            foreach($cart_items as $item) {
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, book_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$order_id, $item['book']['id'], $item['quantity'], $item['book']['price']]);
                
                // Update stock
                $stmt = $pdo->prepare("UPDATE books SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['book']['id']]);
            }
            
            $pdo->commit();
            unset($_SESSION['cart']);
            
            if($payment_method == 'qris') {
                $show_qris_modal = true;
                $temp_order_id = $order_id;
                $temp_order_number = $order_number;
            } else {
                header("Location: orders.php?success=1&order=" . $order_number);
                exit();
            }
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Checkout gagal: " . $e->getMessage();
        }
    }
}

// Handle upload bukti pembayaran QRIS
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_payment'])) {
    $order_id = $_POST['order_id'];
    $order_number = $_POST['order_number'];
    
    if(isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] == 0) {
        $target_dir = "uploads/payment/";
        if(!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
        $file_name = time() . '_' . $order_number . '.' . $file_extension;
        $target_file = $target_dir . $file_name;
        
        if(move_uploaded_file($_FILES['payment_proof']['tmp_name'], $target_file)) {
            $stmt = $pdo->prepare("UPDATE orders SET payment_proof = ?, payment_status = 'paid', payment_verified_at = NOW() WHERE id = ?");
            $stmt->execute([$file_name, $order_id]);
            $success = "Pembayaran berhasil! Status pesanan Anda sudah LUNAS.";
            header("Location: orders.php?success=1&order=" . $order_number);
            exit();
        } else {
            $error = "Gagal upload bukti pembayaran.";
        }
    } else {
        $error = "Silakan pilih file bukti pembayaran.";
    }
}

// Ambil data user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch();

$user_fullname = !empty($user_data['fullname']) ? $user_data['fullname'] : ($user_data['username'] ?? '');
$user_phone = $user_data['phone'] ?? '';
$user_address = $user_data['address'] ?? '';

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Booklore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <style>
        :root {
            --wine: #9a3b3b;
            --wine-dark: #7a2e2e;
            --wine-light: #b85454;
            --terracotta: #c08261;
            --sand: #e2c799;
            --cream: #f2ecbe;
            --charcoal: #2c2b28;
            --paper: #fefaf5;
            --stone: #78716c;
            --border: #e7e5e4;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--paper);
            color: var(--charcoal);
            line-height: 1.5;
            padding-top: 80px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ========== NAVBAR ========== */
        .navbar {
            background: white;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
            padding: 0.7rem 0;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
        }

       /* Logo */
        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .logo-img {
            width:40px;
            height: 40px ;
            object-fit: cover;
            border-radius:10px;
        }

        .logo-img-circle {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
        }

        .brand-text {
            font-size: 1.35rem;
            font-weight: 700;
            color: #1e1e1e;
            letter-spacing: -0.3px;
        }
        .nav-search {
            display: flex;
            align-items: center;
            background: #f3f3f3;
            border-radius: 50px;
            border: 1px solid #e2e2e2;
            padding: 2px 4px 2px 12px;
            width: 240px;
            transition: all 0.2s;
        }

        .nav-search:focus-within {
            background: white;
            border-color: #9a3b3b;
            box-shadow: 0 0 0 2px rgba(154, 59, 59, 0.1);
        }

        .nav-search input {
            flex: 1;
            border: none;
            outline: none;
            background: transparent;
            font-size: 0.75rem;
            padding: 6px 0;
        }

        .nav-search input::placeholder {
            color: #aaa;
            font-size: 0.7rem;
        }

        .nav-search button {
            background: #9a3b3b;
            border: none;
            padding: 4px 12px;
            border-radius: 50px;
            color: white;
            font-size: 0.7rem;
            font-weight: 500;
            transition: background 0.2s;
            cursor: pointer;
        }

        .nav-search button:hover {
            background: #7a2e2e;
        }
        
        .nav-links {
            display: flex;
            align-items: center;
            gap: 20px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .nav-link {
            color: #2c2c2c;
            font-weight: 500;
            font-size: 0.9rem;
            text-decoration: none;
            transition: color 0.2s;
            padding: 6px 0;
        }

        .nav-link:hover {
            color: #9a3b3b;
        }

        .nav-link i {
            margin-right: 6px;
            font-size: 0.85rem;
            color: #9a3b3b;
        }

        .dropdown-menu {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 0.5rem 0;
            margin-top: 0.5rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            min-width: 220px;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0.6rem 1rem;
            color: var(--charcoal);
            font-size: 0.85rem;
            transition: all 0.2s;
        }

        .dropdown-item i {
            width: 22px;
            color: var(--wine);
            font-size: 0.9rem;
        }

        .dropdown-item:hover {
            background: var(--cream);
            color: var(--wine);
        }

        .dropdown-divider {
            margin: 0.3rem 0;
            border-color: var(--border);
        }

        .badge-cart {
            background: var(--wine);
            color: white;
            font-size: 0.6rem;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 30px;
            margin-left: auto;
        }

        .dropdown-toggle::after {
            margin-left: 6px;
            font-size: 0.7rem;
        }

        .btn-outline-wine {
            border: 1.5px solid #9a3b3b;
            color: #9a3b3b;
            background: transparent;
            border-radius: 40px;
            padding: 6px 18px;
            font-weight: 600;
            font-size: 0.8rem;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s ease;
        }

        .btn-outline-wine:hover {
            background: #9a3b3b;
            color: white;
        }

        .btn-wine {
            background: #9a3b3b;
            color: white;
            border-radius: 40px;
            padding: 6px 18px;
            font-weight: 600;
            font-size: 0.8rem;
            border: none;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s ease;
        }

        .btn-wine:hover {
            background: #7a2e2e;
            color: white;
        }
        
        .user-greeting {
            color: #9a3b3b;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .navbar-toggler {
            border: none;
            background: transparent;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Cart Page Styles */
        .checkout-wrapper {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 2rem;
        }

        .cart-summary {
            background: white;
            border-radius: 20px;
            border: 1px solid var(--border);
            padding: 1.5rem;
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .cart-summary h3 {
            margin-bottom: 1rem;
            color: var(--charcoal);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1rem;
        }

        .clear-cart {
            font-size: 0.75rem;
            color: var(--danger);
            text-decoration: none;
        }

        .cart-item {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid var(--border);
            position: relative;
        }

        .cart-item-info {
            flex: 1;
        }

        .cart-item-title {
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--charcoal);
            font-size: 0.9rem;
        }

        .cart-item-price {
            color: var(--wine);
            font-weight: 600;
            font-size: 0.85rem;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .quantity-control button {
            width: 26px;
            height: 26px;
            border: 1px solid var(--border);
            background: var(--paper);
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 0.8rem;
        }

        .quantity-control button:hover {
            background: var(--wine);
            color: white;
            border-color: var(--wine);
        }

        .quantity-control span {
            min-width: 30px;
            text-align: center;
            font-weight: 500;
            font-size: 0.85rem;
        }

        .remove-item {
            color: var(--danger);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
            padding: 0 0.5rem;
        }

        .item-subtotal {
            font-weight: 600;
            color: var(--charcoal);
            min-width: 90px;
            text-align: right;
            font-size: 0.9rem;
        }

        .cart-total {
            padding: 1rem 0;
            border-top: 2px solid var(--border);
            margin-top: 1rem;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--wine);
        }

        .checkout-form {
            background: white;
            border-radius: 20px;
            border: 1px solid var(--border);
            padding: 1.5rem;
        }

        .checkout-form h2 {
            color: var(--wine);
            margin-bottom: 1.5rem;
            font-size: 1.2rem;
        }

        .form-section {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border);
        }

        .form-section h3 {
            color: var(--wine);
            margin-bottom: 0.75rem;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group {
            margin-bottom: 0.75rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.3rem;
            font-weight: 500;
            color: var(--charcoal);
            font-size: 0.8rem;
        }

        .form-group label i {
            color: var(--wine);
            margin-right: 0.3rem;
        }

        .form-group input, 
        .form-group textarea {
            width: 100%;
            padding: 0.6rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.85rem;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--wine);
        }

        .saved-info-badge {
            background: #d1fae5;
            color: #065f46;
            padding: 0.2rem 0.5rem;
            border-radius: 20px;
            font-size: 0.65rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            margin-bottom: 0.5rem;
        }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
        }

        .payment-method {
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .payment-method:hover {
            border-color: var(--wine);
            background: rgba(154, 59, 59, 0.05);
        }

        .payment-method.selected {
            border-color: var(--wine);
            background: rgba(154, 59, 59, 0.1);
        }

        .payment-method input {
            display: none;
        }

        .payment-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .payment-title {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .payment-desc {
            font-size: 0.7rem;
            color: var(--stone);
            margin-top: 0.25rem;
        }

        .btn-checkout {
            width: 100%;
            padding: 0.7rem;
            background: var(--wine);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 1rem;
        }

        .btn-checkout:hover {
            background: var(--wine-dark);
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 0.6rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.85rem;
        }

        /* EMPTY CART - SIMPLE VERSION */
        .empty-cart-simple {
            text-align: center;
            padding: 4rem 2rem;
        }

        .empty-cart-simple .icon {
            font-size: 5rem;
            color: #d4d4d4;
            margin-bottom: 1rem;
        }

        .empty-cart-simple h2 {
            font-size: 1.5rem;
            font-weight: 500;
            color: var(--charcoal);
            margin-bottom: 0.5rem;
        }

        .empty-cart-simple p {
            color: #a3a3a3;
            margin-bottom: 1.5rem;
        }

        .btn-shop {
            display: inline-block;
            background: var(--wine);
            color: white;
            padding: 0.6rem 1.8rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.2s;
        }

        .btn-shop:hover {
            background: var(--wine-dark);
            color: white;
        }

        /* QRIS Modal - Compact */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            max-width: 280px;
            width: 90%;
            padding: 1rem;
            text-align: center;
        }

        .modal-content h3 {
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .qris-barcode {
            background: white;
            padding: 0.5rem;
            border-radius: 8px;
            margin: 0.5rem 0;
            border: 1px solid var(--border);
            display: flex;
            justify-content: center;
        }

        .qris-barcode canvas,
        .qris-barcode img {
            width: 120px !important;
            height: 120px !important;
        }

        .amount-info {
            margin: 0.25rem 0;
        }

        .amount-info strong {
            font-size: 0.7rem;
        }

        .amount-info span {
            font-size: 0.9rem !important;
        }

        .upload-section p {
            font-size: 0.7rem;
            margin-bottom: 0.25rem;
        }

        .upload-section .form-group {
            margin-bottom: 0.25rem;
        }

        .upload-section .form-group label {
            font-size: 0.65rem;
        }

        .upload-section input[type="file"] {
            font-size: 0.65rem;
            padding: 0.25rem;
        }

        .modal-content .btn-wine,
        .modal-content .btn-outline-wine {
            padding: 0.3rem 0.8rem;
            font-size: 0.7rem;
            margin-top: 0.25rem;
            width: 100%;
        }
        .footer {
            background: #1e1e1e;
            color: #d4c9b8;
            padding: 3rem 0 1.5rem;
            margin-top: 3rem;
        }
        .footer a { color: #d4c9b8; text-decoration: none; }
        .scroll-animate {
            opacity: 0;
            transform: translateY(30px);
            transition: 0.5s;
        }
        .scroll-animate.visible {
            opacity: 1;
            transform: translateY(0);
        }
        @media (max-width: 768px) {
            .checkout-wrapper {
                grid-template-columns: 1fr;
            }
            .cart-summary {
                position: static;
            }
            .payment-methods {
                grid-template-columns: 1fr;
            }
            .footer-content {
                flex-direction: column;
                text-align: center;
            }
            .empty-cart-simple {
                padding: 3rem 1rem;
            }
            .empty-cart-simple h2 {
                font-size: 1.2rem;
            }
        }

        @media (max-width: 992px) {
            body {
                padding-top: 70px;
            }
            .navbar .container {
                flex-wrap: wrap;
            }
            .nav-links {
                flex-direction: column;
                width: 100%;
                padding: 16px 0;
                gap: 12px;
            }
            .nav-search {
                width: 100%;
                margin: 12px 0;
            }
        }
    </style>
</head>
<body>

<!-- === NAVBAR === -->
<nav class="navbar">
    <div class="container">
             <a class="navbar-brand" href="index.php">
            <img src="logo.png" alt="Booklore Logo" class="logo-img">
            <span class="brand-text">Booklore</span>
        </a>

        <div class="nav-search">
            <input type="text" id="navSearchInput" placeholder="Cari judul buku, penulis, atau genre...">
            <button onclick="searchBooksNav()"><i class="fas fa-search"></i> Cari</button>
        </div>


        <div class="nav-links-wrapper" id="mobileMenu">
            <ul class="nav-links">
                <li><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Beranda</a></li>
                <li><a class="nav-link" href="books.php"><i class="fas fa-book"></i> Katalog</a></li>
                <li><a class="nav-link" href="about.php"><i class="fas fa-info-circle"></i> Tentang Kami</a></li>
                <li><a class="nav-link" href="index.php#messages-section"><i class="fas fa-headset"></i> Bantuan</a></li>
                
                <li class="dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="pesananDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-receipt"></i> Pesanan
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="pesananDropdown">
                        <li>
                            <a class="dropdown-item" href="cart.php">
                                <i class="fas fa-shopping-bag"></i> Keranjang
                                <?php if($cart_count > 0): ?>
                                    <span class="badge-cart"><?php echo $cart_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="orders.php">
                                <i class="fas fa-history"></i> Riwayat Pesanan
                            </a>
                        </li>
                    </ul>
                </li>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <li><span class="user-greeting">Hi, <?php echo $_SESSION['username']; ?></span></li>
                    <li><a class="btn-outline-wine" href="logout.php">Keluar</a></li>
                <?php else: ?>
                    <li><a class="btn-outline-wine" href="login.php">Masuk</a></li>
                    <li><a class="btn-wine" href="register.php">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Main Content -->
<div class="container py-4" style="flex: 1;">
    <?php if(empty($cart_items)): ?>
        <!-- SIMPLE EMPTY CART - No box, just simple text and icon -->
        <div class="empty-cart-simple">
            <div class="icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <h2>Keranjang masih kosong</h2>
            <p>Belum ada buku di keranjang belanja kamu</p>
            <a href="books.php" class="btn-shop">
                <i class="fas fa-book-open"></i> Belanja Sekarang
            </a>
        </div>
    <?php else: ?>
        <div class="checkout-wrapper">
            <div class="cart-summary">
                <h3>
                    <span><i class="fas fa-shopping-cart"></i> Ringkasan Pesanan</span>
                    <a href="?clear=1" class="clear-cart" onclick="return confirm('Yakin ingin mengosongkan keranjang?')">
                        <i class="fas fa-trash-alt"></i> Kosongkan
                    </a>
                </h3>
                <?php foreach($cart_items as $item): ?>
                    <div class="cart-item">
                        <div class="cart-item-info">
                            <div class="cart-item-title"><?php echo htmlspecialchars($item['book']['title']); ?></div>
                            <div class="cart-item-price">Rp <?php echo number_format($item['book']['price'], 0, ',', '.'); ?></div>
                            <div class="quantity-control">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="book_id" value="<?php echo $item['book']['id']; ?>">
                                    <input type="hidden" name="quantity" value="<?php echo max(1, $item['quantity'] - 1); ?>">
                                    <button type="submit" name="update_qty" <?php echo $item['quantity'] <= 1 ? 'disabled style="opacity:0.5;"' : ''; ?>>-</button>
                                </form>
                                <span><?php echo $item['quantity']; ?> x</span>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="book_id" value="<?php echo $item['book']['id']; ?>">
                                    <input type="hidden" name="quantity" value="<?php echo $item['quantity'] + 1; ?>">
                                    <button type="submit" name="update_qty">+</button>
                                </form>
                            </div>
                        </div>
                        <div class="item-subtotal">
                            Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                        </div>
                        <a href="?remove=<?php echo $item['book']['id']; ?>" class="remove-item" onclick="return confirm('Hapus buku ini?')">
                            <i class="fas fa-times-circle"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
                
                <div class="cart-total">
                    <div class="total-row">
                        <span>Total Pesanan:</span>
                        <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>

            <div class="checkout-form">
                <h2><i class="fas fa-clipboard-list"></i> Data Pemesan</h2>
                
                <?php if($error): ?>
                    <div class="error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" id="checkoutForm">
                    <div class="form-section">
                        <h3><i class="fas fa-user"></i> Informasi Personal</h3>
                        
                        <?php if(!empty($user_fullname) || !empty($user_phone)): ?>
                            <div class="saved-info-badge">
                                <i class="fas fa-save"></i> Data tersimpan
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Nama Lengkap <span style="color: red;">*</span></label>
                            <input type="text" name="fullname" required 
                                value="<?php echo htmlspecialchars($user_fullname); ?>"
                                placeholder="Masukkan nama lengkap Anda">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Nomor Telepon <span style="color: red;">*</span></label>
                            <input type="tel" name="phone" required 
                                value="<?php echo htmlspecialchars($user_phone); ?>"
                                placeholder="Contoh: 081234567890">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email</label>
                            <input type="email" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" readonly disabled style="background: var(--paper);">
                        </div>
                    </div>

                    <div class="form-section">
                        <h3><i class="fas fa-map-marker-alt"></i> Alamat Pengiriman</h3>
                        
                        <?php if(!empty($user_address)): ?>
                            <div class="saved-info-badge">
                                <i class="fas fa-save"></i> Alamat tersimpan
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label><i class="fas fa-location-dot"></i> Alamat Lengkap <span style="color: red;">*</span></label>
                            <textarea name="address" required rows="3" 
                                placeholder="Masukkan alamat lengkap Anda"><?php echo htmlspecialchars($user_address); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-sticky-note"></i> Catatan (Opsional)</label>
                            <textarea name="notes" rows="2" 
                                placeholder="Contoh: Titik temu, jam pengiriman"></textarea>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3><i class="fas fa-credit-card"></i> Metode Pembayaran</h3>
                        <div class="payment-methods">
                            <div class="payment-method" onclick="selectPayment(this, 'cash_on_delivery')">
                                <input type="radio" name="payment_method" value="cash_on_delivery" id="cod">
                                <div class="payment-icon"><i class="fas fa-money-bill-wave"></i></div>
                                <div class="payment-title">Bayar di Tempat (COD)</div>
                                <div class="payment-desc">Bayar saat buku sampai</div>
                            </div>
                            <div class="payment-method" onclick="selectPayment(this, 'qris')">
                                <input type="radio" name="payment_method" value="qris" id="qris">
                                <div class="payment-icon"><i class="fas fa-qrcode"></i></div>
                                <div class="payment-title">QRIS</div>
                                <div class="payment-desc">Scan QRIS untuk membayar</div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="checkout" class="btn-checkout">
                        <i class="fas fa-check-circle"></i> Konfirmasi Pesanan
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <!-- Brand & Description -->
            <div class="col-md-5 mb-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img src="logo.png" alt="Booklore" style="width: 40px; height: 40px; object-fit: cover; border-radius: 10px;">
                    <h4 class="mb-0" style="font-weight: 700;">Booklore</h4>
                </div>
                <p style="font-size: 0.8rem; line-height: 1.6; color: #c4b9a8; max-width: 300px;">
                    Temukan ribuan koleksi buku terbaik dari penulis ternama. 
                    Booklore - jendela imajinasimu.
                </p>
                <div class="mt-3">
                    <a href="#" class="me-3" style="color: #d4c9b8;"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="me-3" style="color: #d4c9b8;"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="me-3" style="color: #d4c9b8;"><i class="fab fa-twitter"></i></a>
                    <a href="#" style="color: #d4c9b8;"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div class="col-md-3 mb-4">
                <h6 style="font-weight: 600; margin-bottom: 1rem;">TAUTAN</h6>
                <ul style="list-style: none; padding: 0;">
                    <li class="mb-2"><a href="index.php" style="color: #c4b9a8; text-decoration: none; font-size: 0.8rem;">Beranda</a></li>
                    <li class="mb-2"><a href="books.php" style="color: #c4b9a8; text-decoration: none; font-size: 0.8rem;">Katalog Buku</a></li>
                    <li class="mb-2"><a href="about.php" style="color: #c4b9a8; text-decoration: none; font-size: 0.8rem;">Tentang Kami</a></li>
                    <li class="mb-2"><a href="#messages-section" style="color: #c4b9a8; text-decoration: none; font-size: 0.8rem;">Bantuan</a></li>
                </ul>
            </div>
            
            <!-- Contact -->
            <div class="col-md-4 mb-4">
                <h6 style="font-weight: 600; margin-bottom: 1rem;">KONTAK</h6>
                <ul style="list-style: none; padding: 0;">
                    <li class="mb-2" style="font-size: 0.8rem; color: #c4b9a8;">
                        <i class="fas fa-map-marker-alt me-2"></i> Jl. Sudirman No. 123, Jakarta
                    </li>
                    <li class="mb-2" style="font-size: 0.8rem; color: #c4b9a8;">
                        <i class="fas fa-phone me-2"></i> +62 812 3456 7890
                    </li>
                    <li class="mb-2" style="font-size: 0.8rem; color: #c4b9a8;">
                        <i class="fas fa-envelope me-2"></i> hello@booklore.com
                    </li>
                    <li class="mb-2" style="font-size: 0.8rem; color: #c4b9a8;">
                        <i class="fas fa-clock me-2"></i> Senin - Sabtu, 09:00 - 17:00
                    </li>
                </ul>
            </div>
        </div>
        
        <hr class="opacity-25 my-3">
        
        <div class="text-center">
            <p class="small opacity-50 mb-0">&copy; 2024 Booklore. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- Modal QRIS -->
<div id="qrisModal" class="modal <?php echo $show_qris_modal ? 'show' : ''; ?>">
    <div class="modal-content">
        <h3 style="color: var(--wine); margin-bottom: 1rem;">
            <i class="fas fa-qrcode"></i> Scan QRIS untuk Membayar
        </h3>
        <div class="qris-barcode" id="qrcode-container"></div>
        <div class="amount-info">
            <strong>Total Pembayaran:</strong><br>
            <span style="font-size: 1.5rem; font-weight: 700; color: var(--wine);">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
        </div>
        <div class="upload-section">
            <p><strong>Setelah melakukan pembayaran:</strong></p>
            <form method="POST" enctype="multipart/form-data" action="">
                <input type="hidden" name="order_id" id="order_id" value="<?php echo $temp_order_id; ?>">
                <input type="hidden" name="order_number" id="order_number" value="<?php echo $temp_order_number; ?>">
                <div class="form-group">
                    <label>Upload Bukti Transfer</label>
                    <input type="file" name="payment_proof" class="file-input" accept="image/*" required>
                </div>
                <button type="submit" name="upload_payment" class="btn-wine" style="width: 100%;">
                    <i class="fas fa-upload"></i> Saya Sudah Bayar
                </button>
            </form>
        </div>
        <button onclick="closeModal()" class="btn-outline-wine" style="margin-top: 1rem; width: 100%;">Tutup</button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let selectedPayment = 'cash_on_delivery';
    
    function selectPayment(element, value) {
        document.querySelectorAll('.payment-method').forEach(method => {
            method.classList.remove('selected');
        });
        element.classList.add('selected');
        const radio = element.querySelector('input[type="radio"]');
        if(radio) radio.checked = true;
        selectedPayment = value;
    }

    function closeModal() {
        document.getElementById('qrisModal').classList.remove('show');
        window.location.href = 'orders.php';
    }

    function searchBooksNav() {
        let keyword = document.getElementById('navSearchInput').value.trim();
        if(keyword === "") {
            alert("Masukkan kata kunci!");
            return;
        }
        window.location.href = "books.php?search=" + encodeURIComponent(keyword);
    }
    
    document.getElementById('navSearchInput').addEventListener('keypress', function(e) {
        if(e.key === 'Enter') searchBooksNav();
    });
    

    <?php if($show_qris_modal && $total > 0): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var qrisData = 'QRIS://papers.bookstore?amount=<?php echo $total; ?>&order=<?php echo $temp_order_number; ?>';
        var qrcode = new QRCode(document.getElementById("qrcode-container"), {
            text: qrisData,
            width: 200,
            height: 200,
            colorDark: "#9a3b3b",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });
    });
    <?php endif; ?>

    document.querySelector('.payment-method').classList.add('selected');
    document.getElementById('cod').checked = true;
</script>
</body>
</html>