<?php
// detail_buku.php - Halaman detail buku
require_once 'config.php';

// Ambil ID buku dari parameter URL
$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($book_id <= 0) {
    header("Location: index.php");
    exit();
}

// Ambil data buku berdasarkan ID
$stmt = $pdo->prepare("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE b.id = ?");
$stmt->execute([$book_id]);
$book = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$book) {
    header("Location: index.php");
    exit();
}

$final_price = $book['price'];

// Hitung TOTAL item di keranjang
$cart_total_items = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;

// Handle add to cart via AJAX
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') {
    header('Content-Type: application/json');
    
    if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
        echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
        exit();
    }
    
    $book_id_cart = (int)$_POST['book_id'];
    
    if(!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if(isset($_SESSION['cart'][$book_id_cart])) {
        $_SESSION['cart'][$book_id_cart]++;
    } else {
        $_SESSION['cart'][$book_id_cart] = 1;
    }
    
    $total_items = array_sum($_SESSION['cart']);
    echo json_encode(['success' => true, 'message' => 'Buku berhasil ditambahkan ke keranjang', 'total_items' => $total_items]);
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($book['title']); ?> | Booklore</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --wine: #9a3b3b;
            --wine-dark: #7a2e2e;
            --paper: #fefaf5;
            --border: #e7e5e4;
            --stone: #78716c;
            --cream: #f2ecbe;
            --charcoal: #2c2b28;
            --sand: #e2c799;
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
            position: relative;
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

        /* Breadcrumb */
        .breadcrumb-custom {
            padding: 1rem 0;
            font-size: 0.85rem;
            color: var(--stone);
        }

        .breadcrumb-custom a {
            color: var(--wine);
            text-decoration: none;
        }

        .breadcrumb-custom a:hover {
            text-decoration: underline;
        }

        /* Detail Card */
        .detail-card {
            background: white;
            border-radius: 24px;
            border: 1px solid var(--border);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        /* Cover Section */
        .cover-section {
            background: linear-gradient(145deg, #f5f0e8 0%, #e8e0d5 100%);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            position: relative;
            min-height: 450px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin: 1rem;
        }

        .stock-badge-detail {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(4px);
            color: white;
            font-weight: 600;
            padding: 0.3rem 1rem;
            border-radius: 40px;
            font-size: 0.7rem;
            z-index: 2;
        }

        .stock-badge-detail.low {
            background: rgba(245,158,11,0.9);
        }

        .stock-badge-detail.out {
            background: rgba(196,75,60,0.9);
        }

        .book-cover-img {
            max-width: 85%;
            max-height: 320px;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            transition: transform 0.3s;
        }

        .book-cover-img:hover {
            transform: scale(1.02);
        }

        .book-cover-placeholder {
            width: 100%;
            max-width: 280px;
            height: 320px;
            background: rgba(154,59,59,0.1);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .book-cover-placeholder i {
            font-size: 5rem;
            color: var(--wine);
            opacity: 0.5;
        }

        .format-badge {
            background: rgba(154,59,59,0.15);
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 40px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--wine);
            margin-top: 1rem;
        }

        .author {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--stone);
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .price-box {
            background: var(--paper);
            padding: 1rem;
            border-radius: 20px;
            margin: 1rem 0;
        }

        .current-price {
            font-size: 2rem;
            font-weight: 800;
            color: var(--wine);
        }

        .sinopsis-section {
            margin: 1rem 0;
        }

        .sinopsis-section h3 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--charcoal);
        }

        .sinopsis-section p {
            color: var(--stone);
            line-height: 1.6;
            font-size: 0.85rem;
        }

        .add-to-cart-btn {
            background: var(--wine);
            color: white;
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 40px;
            font-weight: 700;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin-top: 1rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .add-to-cart-btn:hover {
            background: var(--wine-dark);
            transform: translateY(-2px);
        }

        .add-to-cart-btn:disabled {
            background: var(--stone);
            cursor: not-allowed;
            transform: none;
        }

        .book-meta {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            padding: 2rem;
            border-top: 1px solid var(--border);
        }

        .book-meta span {
            background: var(--cream);
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            color: var(--charcoal);
            font-weight: 500;
        }

        /* Rekomendasi Buku */
        .recommendation-section {
            margin-top: 3rem;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--charcoal);
        }

        .section-title span {
            color: var(--wine);
        }

        .rec-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            border: 1px solid var(--border);
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .rec-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(154,59,59,0.1);
            border-color: var(--sand);
        }

        .rec-cover {
            background: linear-gradient(145deg, #f5f0e8 0%, #e8e0d5 100%);
            height: 220px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 1rem;
        }

        .rec-cover img {
            max-width: 85%;
            max-height: 85%;
            width: auto;
            height: auto;
            object-fit: contain;
            transition: transform 0.3s;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            border-radius: 4px;
        }

        .rec-card:hover .rec-cover img {
            transform: scale(1.03);
        }

        .rec-cover i {
            font-size: 3rem;
            color: var(--wine);
            opacity: 0.5;
        }

        .badge-rec-stock {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: rgba(0,0,0,0.65);
            backdrop-filter: blur(4px);
            color: white;
            font-size: 0.6rem;
            font-weight: 600;
            padding: 0.15rem 0.4rem;
            border-radius: 20px;
            z-index: 2;
        }

        .rec-content {
            padding: 0.75rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .rec-author {
            font-size: 0.65rem;
            color: var(--stone);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }

        .rec-title {
            font-weight: 700;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.4rem;
            color: var(--charcoal);
            text-decoration: none;
        }

        .rec-price {
            font-size: 0.85rem;
            font-weight: 800;
            color: var(--wine);
            margin-top: auto;
        }

        a.text-decoration-none:hover .rec-title {
            color: var(--wine);
        }

        /* Footer */
        .footer {
            background: var(--charcoal);
            color: var(--sand);
            padding: 3rem 0 1.5rem;
            margin-top: 3rem;
        }

        .footer a {
            color: var(--sand);
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer a:hover {
            color: white;
        }

        /* Toast */
        .toast-notification {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: var(--charcoal);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transform: translateX(400px);
            transition: transform 0.3s;
            z-index: 2000;
            font-size: 0.85rem;
        }

        .toast-notification.show {
            transform: translateX(0);
        }

        @media (max-width: 768px) {
            .current-price {
                font-size: 1.5rem;
            }
            .cover-section {
                min-height: 350px;
            }
            .book-cover-img {
                max-height: 240px;
            }
        }
    </style>
</head>
<body>

<!-- ==== NAVBAR  === -->
<nav class="navbar">
    <div class="container">
             <a class="navbar-brand" href="index.php">
            <img src="logo.png" alt="Booklore Logo" class="logo-img">
            <span class="brand-text">Booklore</span>
        </a>
        <!-- Search Box Desktop -->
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
                            <a class="dropdown-item" href="cart.php" id="cartLink">
                                <i class="fas fa-shopping-bag"></i> Keranjang
                                <?php if($cart_total_items > 0): ?>
                                    <span class="badge-cart" id="cartBadge"><?php echo $cart_total_items; ?></span>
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

<!-- Breadcrumb -->
<div class="container">
    <div class="breadcrumb-custom">
        <a href="index.php">Beranda</a> / 
        <a href="books.php">Koleksi Buku</a> / 
        <strong><?php echo htmlspecialchars($book['title']); ?></strong>
    </div>
</div>

<!-- Detail Container -->
<div class="container py-4">
    <div class="detail-card">
        <div class="row g-0">
            <!-- Cover Section -->
            <div class="col-lg-5">
                <div class="cover-section">                    
                    <!-- BADGE STOK DI COVER -->
                    <?php if($book['stock'] <= 0): ?>
                        <div class="stock-badge-detail out">
                            <i class="fas fa-times-circle"></i> Stok Habis
                        </div>
                    <?php elseif($book['stock'] < 5): ?>
                        <div class="stock-badge-detail low">
                            <i class="fas fa-exclamation-triangle"></i> Stok Terbatas (<?php echo $book['stock']; ?>)
                        </div>
                    <?php endif; ?>
                    
                    <?php 
                    $image_path = "uploads/books/" . $book['image'];
                    if(!empty($book['image']) && file_exists($image_path)): ?>
                        <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($book['title']); ?>" class="book-cover-img">
                    <?php else: ?>
                        <div class="book-cover-placeholder">
                            <i class="fas fa-book-open"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="format-badge">
                        <i class="fas fa-book"></i> Soft Cover
                    </div>
                </div>
            </div>

            <!-- Info Section -->
            <div class="col-lg-7">
                <div class="p-4 p-lg-5">
                    <h1><?php echo htmlspecialchars($book['title']); ?></h1>
                    <div class="author">
                        <i class="fas fa-user-pen"></i>
                        <span><?php echo htmlspecialchars($book['author']); ?></span>
                    </div>

                    <!-- Price Box -->
                    <div class="price-box">
                        <span class="current-price">Rp <?php echo number_format($final_price, 0, ',', '.'); ?></span>
                    </div>

                    <!-- SINOPSIS DI BAWAH HARGA -->
                    <div class="sinopsis-section">
                        <h3><i class="fas fa-align-left me-2"></i> Sinopsis</h3>
                        <p><?php echo nl2br(htmlspecialchars($book['description'] ?? 'Tidak ada deskripsi untuk buku ini.')); ?></p>
                    </div>

                    <!-- Add to Cart Button -->
                    <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
                        <?php if($book['stock'] > 0): ?>
                            <button class="add-to-cart-btn" id="addToCartBtn" data-book-id="<?php echo $book['id']; ?>">
                                <i class="fas fa-shopping-cart"></i> Tambah ke Keranjang · Rp <?php echo number_format($final_price, 0, ',', '.'); ?> 
                            </button>
                        <?php else: ?>
                            <button class="add-to-cart-btn" disabled>
                                <i class="fas fa-shopping-cart"></i> Stok Habis
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login.php" class="add-to-cart-btn" style="display: flex; text-decoration: none;">
                            <i class="fas fa-sign-in-alt"></i> Login untuk Membeli
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- BOOK META DENGAN STATUS STOK -->
        <div class="book-meta">
            <span><i class="fas fa-tag me-1"></i> <?php echo htmlspecialchars($book['category_name'] ?? 'Umum'); ?></span>
            <span><i class="fas fa-box me-1"></i> Berat: 0.35 kg</span>
            <span><i class="fas fa-language me-1"></i> Bahasa: Indonesia</span>
            <span><i class="fas fa-calendar me-1"></i> Tahun: 2024</span>
            <span>
                <?php if($book['stock'] <= 0): ?>
                    <i class="fas fa-times-circle" style="color: #c44b3c;"></i> Stok Habis
                <?php elseif($book['stock'] < 5): ?>
                    <i class="fas fa-exclamation-triangle" style="color: #f59e0b;"></i> Stok Terbatas (<?php echo $book['stock']; ?>)
                <?php else: ?>
                    <i class="fas fa-check-circle" style="color: #4c9f70;"></i> Tersedia (<?php echo $book['stock']; ?>)
                <?php endif; ?>
            </span>
        </div>
    </div>

    <!-- Rekomendasi Buku Lainnya -->
    <?php
    $stmt = $pdo->prepare("SELECT id, title, author, price, image, stock FROM books WHERE category_id = ? AND id != ? LIMIT 4");
    $stmt->execute([$book['category_id'], $book['id']]);
    $recommendations = $stmt->fetchAll();
    
    if(count($recommendations) > 0):
    ?>
    <div class="recommendation-section">
        <h3 class="section-title">Buku Lainnya di <span><?php echo htmlspecialchars($book['category_name'] ?? 'Genre Ini'); ?></span></h3>
        <div class="row g-4">
            <?php foreach($recommendations as $rec): ?>
                <div class="col-md-6 col-lg-3">
                    <a href="detail_buku.php?id=<?php echo $rec['id']; ?>" class="text-decoration-none">
                        <div class="rec-card">
                            <div class="rec-cover">
                                <?php 
                                $rec_image_path = "uploads/books/" . $rec['image'];
                                if(!empty($rec['image']) && file_exists($rec_image_path)): ?>
                                    <img src="<?php echo $rec_image_path; ?>" alt="<?php echo htmlspecialchars($rec['title']); ?>">
                                <?php else: ?>
                                    <i class="fas fa-book-open"></i>
                                <?php endif; ?>
                                <?php if($rec['stock'] < 5 && $rec['stock'] > 0): ?>
                                    <div class="badge-rec-stock">🔥 Terbatas</div>
                                <?php elseif($rec['stock'] <= 0): ?>
                                    <div class="badge-rec-stock" style="background: rgba(154,59,59,0.9);">Habis</div>
                                <?php endif; ?>
                            </div>
                            <div class="rec-content">
                                <div class="rec-author"><?php echo htmlspecialchars($rec['author']); ?></div>
                                <div class="rec-title"><?php echo htmlspecialchars($rec['title']); ?></div>
                                <div class="rec-price">Rp <?php echo number_format($rec['price'], 0, ',', '.'); ?></div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="container text-center">
        <div class="row">
            <div class="col-md-4"><h5>Booklore</h5><small>Toko buku online terpercaya</small></div>
            <div class="col-md-4"><i class="fas fa-phone"></i> +62 812 3456 7890</div>
            <div class="col-md-4"><i class="fas fa-envelope"></i> hello@booklore.com</div>
        </div>
        <hr class="opacity-25 mt-4">
        <p class="small opacity-50">&copy; 2024 Booklore. All rights reserved.</p>
    </div>
</footer>

<!-- Toast Notification -->
<div id="toast" class="toast-notification">
    <i class="fas fa-check-circle"></i>
    <span></span>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        const icon = toast.querySelector('i');
        toast.querySelector('span').textContent = message;
        if (type === 'success') {
            icon.className = 'fas fa-check-circle';
        } else {
            icon.className = 'fas fa-exclamation-circle';
        }
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 3000);
    }

    function updateCartBadge(count) {
        const badge = document.getElementById('cartBadge');
        const cartLink = document.getElementById('cartLink');
        
        if (count > 0) {
            if (badge) {
                badge.textContent = count;
            } else if (cartLink) {
                const newBadge = document.createElement('span');
                newBadge.className = 'badge-cart';
                newBadge.id = 'cartBadge';
                newBadge.textContent = count;
                cartLink.appendChild(newBadge);
            }
        } else if (badge) {
            badge.remove();
        }
    }

    const addToCartBtn = document.getElementById('addToCartBtn');
    if (addToCartBtn) {
        addToCartBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const bookId = this.getAttribute('data-book-id');
            const originalText = this.innerHTML;
            
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menambahkan...';
            
            const formData = new FormData();
            formData.append('book_id', bookId);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message);
                    updateCartBadge(data.total_items);
                } else {
                    showToast(data.message, 'error');
                }
                this.disabled = false;
                this.innerHTML = originalText;
            })
            .catch(error => {
                showToast('Gagal menambahkan ke keranjang', 'error');
                this.disabled = false;
                this.innerHTML = originalText;
            });
        });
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