<?php
require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Handle cancel order
if(isset($_GET['cancel_order'])) {
    $order_id = $_GET['cancel_order'];
    
    $stmt = $pdo->prepare("
        SELECT * FROM orders 
        WHERE id = ? AND user_id = ? AND status = 'pending' 
        AND payment_method = 'qris' AND payment_status = 'pending'
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch();
    
    if($order) {
        $stmt = $pdo->prepare("SELECT book_id, quantity FROM order_items WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $items = $stmt->fetchAll();
        
        foreach($items as $item) {
            $stmt = $pdo->prepare("UPDATE books SET stock = stock + ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['book_id']]);
        }
        
        $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$order_id]);
        
        $cancel_success = "Pesanan berhasil dibatalkan.";
    } else {
        $cancel_error = "Pesanan tidak dapat dibatalkan.";
    }
}

// Ambil data orders (tanpa auto update)
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

// Ambil detail item untuk setiap order
$order_items = [];
foreach($orders as $order) {
    $stmt = $pdo->prepare("
        SELECT oi.*, b.title, b.author, b.image 
        FROM order_items oi 
        JOIN books b ON oi.book_id = b.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order['id']]);
    $order_items[$order['id']] = $stmt->fetchAll();
}

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Booklore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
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
        }

        /* ========== NAVBAR SAMA PERSIS DENGAN INDEX.PHP ========== */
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

        /* Search Box Navbar */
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
        
        /* Menu Links */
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

        /* Dropdown Styling */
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

        /* Tombol Auth */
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

        /* Toggle Button Mobile */
        .navbar-toggler {
            border: none;
            background: transparent;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Responsive */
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

        /* Page Header */
        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--charcoal);
        }

        .page-header p {
            color: var(--stone);
            margin-top: 0.25rem;
            font-size: 0.9rem;
        }

        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
        }

        .order-card {
            background: white;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid var(--border);
            transition: all 0.3s;
        }

        .order-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .order-header {
            background: var(--wine);
            padding: 0.9rem 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .order-number {
            color: white;
            font-weight: 600;
            font-size: 0.85rem;
            font-family: monospace;
        }

        .order-status {
            padding: 0.2rem 0.7rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .status-pending { background: #fef3c7; color: #92400e; }
        .status-processing { background: #dbeafe; color: #1e40af; }
        .status-shipped { background: #e0e7ff; color: #3730a3; }
        .status-delivered { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        .order-body {
            padding: 1.25rem;
        }

        /* Progress Bar - Dihapus otomatis, hanya sebagai tampilan statis */
        .progress-container {
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: var(--paper);
            border-radius: 12px;
        }

        .progress-steps {
            display: flex;
            justify-content: space-between;
            position: relative;
        }

        .progress-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 10%;
            right: 10%;
            height: 2px;
            background: var(--border);
            z-index: 1;
        }

        .step {
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }

        .step-icon {
            width: 40px;
            height: 40px;
            background: var(--border);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.5rem;
            transition: all 0.3s;
        }

        .step.active .step-icon {
            background: var(--wine);
            color: white;
            box-shadow: 0 0 0 3px rgba(154, 59, 59, 0.2);
        }

        .step.completed .step-icon {
            background: var(--success);
            color: white;
        }

        .step-label {
            font-size: 0.7rem;
            color: var(--stone);
        }

        .step.active .step-label {
            color: var(--wine);
            font-weight: 600;
        }

        .step.completed .step-label {
            color: var(--success);
        }

        /* Order Items */
        .order-items {
            margin-bottom: 1rem;
            border-bottom: 1px solid var(--border);
            padding-bottom: 0.75rem;
        }

        .order-item {
            display: flex;
            gap: 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px dashed var(--border);
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 60px;
            height: 70px;
            background: #f5f1ea;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .item-image img {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
        }

        .item-image i {
            font-size: 1.8rem;
            color: var(--wine);
            opacity: 0.5;
        }

        .item-details {
            flex: 1;
        }

        .item-title {
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--charcoal);
            margin-bottom: 0.25rem;
        }

        .item-author {
            font-size: 0.7rem;
            color: var(--stone);
            margin-bottom: 0.25rem;
        }

        .item-price {
            font-size: 0.75rem;
            color: var(--wine);
            font-weight: 600;
        }

        .item-quantity {
            font-size: 0.7rem;
            color: var(--stone);
        }

        .item-subtotal {
            text-align: right;
            min-width: 80px;
        }

        .subtotal-label {
            font-size: 0.65rem;
            color: var(--stone);
        }

        .subtotal-value {
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--wine);
        }

        .info-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--border);
        }

        .info-item {
            flex: 1;
            min-width: 150px;
        }

        .info-label {
            font-size: 0.7rem;
            color: var(--stone);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.2rem;
        }

        .info-value {
            font-weight: 600;
            color: var(--charcoal);
            font-size: 0.85rem;
        }

        .payment-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 500;
        }

        .payment-cod {
            background: #e0e7ff;
            color: #3730a3;
        }

        .payment-qris {
            background: #d1fae5;
            color: #065f46;
        }

        .payment-status {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
        }

        .payment-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .payment-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .address-box {
            background: var(--paper);
            border-radius: 10px;
            padding: 0.75rem;
            margin: 0.75rem 0;
            border: 1px solid var(--border);
        }

        .address-text {
            font-size: 0.85rem;
            color: var(--charcoal);
            line-height: 1.5;
        }

        .order-total {
            text-align: right;
            padding-top: 0.75rem;
            margin-top: 0.75rem;
            border-top: 1px solid var(--border);
        }

        .total-amount {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--wine);
        }

        .action-buttons {
            margin-top: 1rem;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 20px;
            border: 1px solid var(--border);
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--border);
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            color: var(--charcoal);
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }

        .empty-state p {
            color: var(--stone);
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        /* Modal Konfirmasi */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            max-width: 400px;
            width: 90%;
            text-align: center;
        }

        .modal-content i {
            font-size: 3rem;
            color: var(--warning);
            margin-bottom: 1rem;
        }

        .modal-content h3 {
            margin-bottom: 0.5rem;
        }

        .modal-content p {
            color: var(--stone);
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
        }

        .modal-buttons {
            display: flex;
            gap: 0.75rem;
            justify-content: center;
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
            .progress-steps::before {
                display: none;
            }
            .info-row {
                flex-direction: column;
                gap: 0.75rem;
            }
            .order-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .action-buttons {
                justify-content: center;
                flex-direction: column;
            }
            .order-item {
                flex-direction: column;
            }
            .item-subtotal {
                text-align: left;
                margin-top: 0.25rem;
            }
        }
    </style>
</head>
<body>

<!-- === NAVBAR ==== -->
<nav class="navbar">
    <div class="container">
             <a class="navbar-brand" href="index.php">
            <img src="logo.png" alt="Booklore Logo" class="logo-img">
            <span class="brand-text">Booklore</span>
        </a>

        <!-- Search Box -->
        <div class="nav-search">
            <input type="text" id="navSearchInput" placeholder="Cari judul buku, penulis, atau genre...">
            <button onclick="searchBooksNav()"><i class="fas fa-search"></i> Cari</button>
        </div>

        <!-- Menu Links + Auth -->
        <div class="nav-links-wrapper" id="mobileMenu">
            <ul class="nav-links">
                <li><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Beranda</a></li>
                <li><a class="nav-link" href="books.php"><i class="fas fa-book"></i> Katalog</a></li>
                <li><a class="nav-link" href="about.php"><i class="fas fa-info-circle"></i> Tentang Kami</a></li>
                <li><a class="nav-link" href="index.php#messages-section"><i class="fas fa-headset"></i> Bantuan</a></li>
                
                <!-- DROPDOWN PESANAN -->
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
<div class="container py-4">
    <div class="page-header">
        <h1>Pesanan Saya</h1>
        <p>Lihat riwayat pesanan Anda di sini</p>
    </div>
    
    <?php if(isset($_GET['success'])): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i>
            <div>
                <strong>Pesanan Berhasil!</strong> Terima kasih telah berbelanja di Booklore.
                <?php if(isset($_GET['order'])): ?>
                    <br>Nomor Pesanan: <strong><?php echo $_GET['order']; ?></strong>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if(isset($cancel_success)): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i>
            <div><?php echo $cancel_success; ?></div>
        </div>
    <?php endif; ?>

    <?php if(isset($cancel_error)): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-triangle"></i>
            <div><?php echo $cancel_error; ?></div>
        </div>
    <?php endif; ?>
    
    <?php if(empty($orders)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-bag"></i>
            <h3>Belum Ada Pesanan</h3>
            <p>Yuk, mulai belanja buku favorit Anda!</p>
            <a href="books.php" class="btn-wine" style="padding: 10px 24px;">Belanja Sekarang</a>
        </div>
    <?php else: ?>
        <?php foreach($orders as $order): ?>
            <?php
            // Hanya tampilkan status berdasarkan database, tanpa update otomatis
            $step1_status = '';
            $step2_status = '';
            $step3_status = '';
            $step4_status = '';

            if($order['status'] == 'pending') {
                $step1_status = 'completed';
            } elseif($order['status'] == 'processing') {
                $step1_status = 'completed';
                $step2_status = 'active';
            } elseif($order['status'] == 'shipped') {
                $step1_status = 'completed';
                $step2_status = 'completed';
                $step3_status = 'active';
            } elseif($order['status'] == 'delivered') {
                $step1_status = 'completed';
                $step2_status = 'completed';
                $step3_status = 'completed';
                $step4_status = 'active';
            }

            if($order['status'] == 'cancelled') {
                $step1_status = '';
                $step2_status = '';
                $step3_status = '';
                $step4_status = '';
            }

            if($order['payment_status'] != 'paid' && $order['status'] != 'cancelled') {
                $step1_status = '';
                $step2_status = '';
                $step3_status = '';
                $step4_status = '';
            }

            $can_cancel = ($order['payment_method'] == 'qris' && 
                           $order['payment_status'] == 'pending' && 
                           $order['status'] == 'pending');

            $items = isset($order_items[$order['id']]) ? $order_items[$order['id']] : [];
            ?>
            <div class="order-card">
                <div class="order-header">
                    <div class="order-number">
                        #<?php echo $order['order_number']; ?>
                    </div>
                    <div>
                        <span class="order-status status-<?php echo $order['status']; ?>">
                            <i class="fas <?php 
                                echo $order['status'] == 'pending' ? 'fa-clock' : 
                                     ($order['status'] == 'processing' ? 'fa-spinner' :
                                     ($order['status'] == 'shipped' ? 'fa-truck' :
                                     ($order['status'] == 'delivered' ? 'fa-check-circle' : 
                                     ($order['status'] == 'cancelled' ? 'fa-times-circle' : 'fa-clock')))); 
                            ?>"></i>
                            <?php 
                                $status_labels = [
                                    'pending' => 'Menunggu Pembayaran',
                                    'processing' => 'Sedang Diproses',
                                    'shipped' => 'Sedang Dikirim',
                                    'delivered' => 'Telah Diterima',
                                    'cancelled' => 'Dibatalkan'
                                ];
                                echo $status_labels[$order['status']] ?? ucfirst($order['status']);
                            ?>
                        </span>
                    </div>
                </div>
                
                <div class="order-body">
                    <!-- Progress Bar (STATIS, hanya tampilan) -->
                    <div class="progress-container">
                        <div class="progress-steps">
                            <div class="step <?php echo $step1_status; ?>">
                                <div class="step-icon"><i class="fas fa-receipt"></i></div>
                                <div class="step-label">Pesanan Dibuat</div>
                            </div>
                            <div class="step <?php echo $step2_status; ?>">
                                <div class="step-icon"><i class="fas fa-cogs"></i></div>
                                <div class="step-label">Diproses</div>
                            </div>
                            <div class="step <?php echo $step3_status; ?>">
                                <div class="step-icon"><i class="fas fa-truck"></i></div>
                                <div class="step-label">Dikirim</div>
                            </div>
                            <div class="step <?php echo $step4_status; ?>">
                                <div class="step-icon"><i class="fas fa-home"></i></div>
                                <div class="step-label">Diterima</div>
                            </div>
                        </div>
                    </div>

                    <!-- data buku yang dipesan -->
                    <div class="order-items">
                        <div class="info-label" style="margin-bottom: 0.5rem;">
                            <i class="fas fa-book"></i> Buku yang Dipesan
                        </div>
                        <?php foreach($items as $item): ?>
                            <div class="order-item">
                                <div class="item-image">
                                    <?php if(!empty($item['image']) && file_exists("uploads/books/".$item['image'])): ?>
                                        <img src="uploads/books/<?php echo $item['image']; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-book-open"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="item-details">
                                    <div class="item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                    <div class="item-author"><?php echo htmlspecialchars($item['author']); ?></div>
                                    <div class="item-price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></div>
                                    <div class="item-quantity">Jumlah: <?php echo $item['quantity']; ?> x</div>
                                </div>
                                <div class="item-subtotal">
                                    <div class="subtotal-label">Subtotal</div>
                                    <div class="subtotal-value">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="info-row">
                        <div class="info-item">
                            <div class="info-label">Tanggal Pesanan</div>
                            <div class="info-value"><?php echo date('d F Y', strtotime($order['order_date'])); ?> • <?php echo date('H:i', strtotime($order['order_date'])); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Metode Pembayaran</div>
                            <div class="info-value">
                                <span class="payment-badge payment-<?php echo $order['payment_method'] == 'cash_on_delivery' ? 'cod' : 'qris'; ?>">
                                    <i class="fas <?php echo $order['payment_method'] == 'cash_on_delivery' ? 'fa-money-bill-wave' : 'fa-qrcode'; ?>"></i>
                                    <?php echo $order['payment_method'] == 'cash_on_delivery' ? 'Bayar di Tempat (COD)' : 'QRIS'; ?>
                                </span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Status Pembayaran</div>
                            <div class="info-value">
                                <span class="payment-status payment-<?php echo $order['payment_status']; ?>">
                                    <i class="fas fa-<?php echo $order['payment_status'] == 'paid' ? 'check-circle' : 'clock'; ?>"></i>
                                    <?php echo $order['payment_status'] == 'paid' ? 'Lunas' : 'Belum Dibayar'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="address-box">
                        <div class="info-label">
                            <i class="fas fa-map-marker-alt"></i> Alamat Pengiriman
                        </div>
                        <div class="address-text">
                            <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?>
                        </div>
                        <?php if($order['notes']): ?>
                            <div style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px dashed var(--border);">
                                <div class="info-label">
                                    <i class="fas fa-sticky-note"></i> Catatan
                                </div>
                                <div class="address-text" style="font-size: 0.8rem;"><?php echo htmlspecialchars($order['notes']); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="order-total">
                        <div class="total-amount">Total: Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></div>
                    </div>
                    
                    <div class="action-buttons">
                        <?php if($order['payment_status'] != 'paid' && $order['payment_method'] == 'qris' && $order['status'] != 'cancelled'): ?>
                            <a href="payment.php?order_id=<?php echo $order['id']; ?>&amount=<?php echo $order['total_amount']; ?>&order_number=<?php echo $order['order_number']; ?>" class="btn-warning" style="padding: 8px 20px; text-decoration: none; border-radius: 40px; background: #f59e0b; color: white;">
                                <i class="fas fa-qrcode"></i> Bayar Sekarang
                            </a>
                        <?php endif; ?>
                        
                        <?php if($can_cancel): ?>
                            <button class="btn-danger" style="padding: 8px 20px; cursor: pointer; border-radius: 40px; background: #ef4444; color: white; border: none;" onclick="showCancelModal(<?php echo $order['id']; ?>, '<?php echo $order['order_number']; ?>')">
                                <i class="fas fa-times-circle"></i> Batalkan Pesanan
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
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


<!-- Konfirmasi Cancel -->
<div id="cancelModal" class="modal">
    <div class="modal-content">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Batalkan Pesanan?</h3>
        <p id="cancelOrderText">Apakah Anda yakin ingin membatalkan pesanan ini?</p>
        <div class="modal-buttons">
            <button class="btn-outline-wine" onclick="closeModal()">Tidak, Kembali</button>
            <a href="#" id="confirmCancelBtn" class="btn-wine" style="padding: 8px 20px; text-decoration: none;">Ya, Batalkan</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function showCancelModal(orderId, orderNumber) {
        const modal = document.getElementById('cancelModal');
        const confirmBtn = document.getElementById('confirmCancelBtn');
        const orderText = document.getElementById('cancelOrderText');
        
        orderText.innerHTML = `Apakah Anda yakin ingin membatalkan pesanan #${orderNumber}?<br><small>Pesanan yang dibatalkan tidak dapat dikembalikan.</small>`;
        confirmBtn.href = `?cancel_order=${orderId}`;
        modal.classList.add('show');
    }

    function closeModal() {
        const modal = document.getElementById('cancelModal');
        modal.classList.remove('show');
    }

    window.onclick = function(event) {
        const modal = document.getElementById('cancelModal');
        if (event.target === modal) {
            closeModal();
        }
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

</script>
</body>
</html>