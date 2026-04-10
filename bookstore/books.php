<?php
// books.php - Halaman khusus buku dengan filter genre
require_once 'config.php';

// Ambil semua kategori/genre dari database
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil parameter filter
$selected_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Bangun query untuk mengambil buku dengan filter
$sql = "SELECT b.*, c.name as category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE 1=1";
$params = [];

if($selected_category > 0) {
    $sql .= " AND b.category_id = ?";
    $params[] = $selected_category;
}

if(!empty($search_query)) {
    $sql .= " AND (b.title LIKE ? OR b.author LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

// Sorting
switch($sort_by) {
    case 'price_asc':
        $sql .= " ORDER BY b.price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY b.price DESC";
        break;
    case 'title_asc':
        $sql .= " ORDER BY b.title ASC";
        break;
    case 'oldest':
        $sql .= " ORDER BY b.created_at ASC";
        break;
    default:
        $sql .= " ORDER BY b.created_at DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung jumlah buku per kategori untuk ditampilkan di sidebar
$category_counts = [];
$count_stmt = $pdo->query("SELECT category_id, COUNT(*) as count FROM books GROUP BY category_id");
while($row = $count_stmt->fetch()) {
    $category_counts[$row['category_id']] = $row['count'];
}

// Hitung jumlah ITEM UNIK di keranjang
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koleksi Buku | Booklore</title>
    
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
            --wine-light: #b85454;
            --terracotta: #c08261;
            --sand: #e2c799;
            --cream: #f2ecbe;
            --charcoal: #2c2b28;
            --paper: #fefaf5;
            --stone: #78716c;
            --border: #e7e5e4;
            --success: #4c9f70;
            --danger: #c44b3c;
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
            padding: 2rem 0 1rem;
            text-align: center;
        }

        .page-header h1 {
            font-size: 2.2rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--wine) 0%, var(--terracotta) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .page-header p {
            font-size: 0.95rem;
            color: var(--stone);
        }

        /* Sidebar Styles */
        .sidebar-card {
            background: white;
            border-radius: 20px;
            border: 1px solid var(--border);
            position: sticky;
            top: 100px;
        }

        .sidebar-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--charcoal);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--wine);
            display: inline-block;
        }

        .genre-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .genre-item {
            margin-bottom: 0.5rem;
        }

        .genre-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.6rem 0.75rem;
            color: var(--stone);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.2s;
            font-size: 0.9rem;
        }

        .genre-link:hover {
            background: var(--cream);
            color: var(--wine);
        }

        .genre-link.active {
            background: var(--wine);
            color: white;
        }

        .genre-link.active .genre-count {
            background: white;
            color: var(--wine);
        }

        .genre-name {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .genre-name i {
            width: 20px;
            font-size: 0.9rem;
        }

        .genre-count {
            background: var(--border);
            padding: 0.15rem 0.5rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--stone);
        }

        /* Filter Bar */
        .filter-bar {
            background: white;
            border-radius: 20px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid var(--border);
        }

        .search-box {
            display: flex;
            gap: 0.5rem;
        }

        .search-box input {
            flex: 1;
            padding: 0.7rem 1rem;
            border: 1px solid var(--border);
            border-radius: 50px;
            font-size: 0.85rem;
            font-family: inherit;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--wine);
        }

        .search-box button {
            padding: 0.7rem 1.5rem;
            background: var(--wine);
            color: white;
            border: none;
            border-radius: 50px;
            cursor: pointer;
        }

        .search-box button:hover {
            background: var(--wine-dark);
        }

        .sort-select {
            padding: 0.7rem 1rem;
            border: 1px solid var(--border);
            border-radius: 50px;
            font-size: 0.85rem;
            background: white;
            cursor: pointer;
        }

        .result-info {
            color: var(--stone);
            font-size: 0.85rem;
            margin-bottom: 1rem;
        }

        /* Book Cards */
        .book-card {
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

        .book-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(154,59,59,0.1);
            border-color: var(--sand);
        }

        .book-cover {
            background: linear-gradient(145deg, #f5f0e8 0%, #e8e0d5 100%);
            height: 260px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 1rem;
        }

        .book-cover img {
            max-width: 85%;
            max-height: 85%;
            object-fit: contain;
            transition: transform 0.3s;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            border-radius: 4px;
        }

        .book-card:hover .book-cover img {
            transform: scale(1.03);
        }

        .book-cover i {
            font-size: 4rem;
            color: var(--wine);
            opacity: 0.5;
        }

        .badge-stock {
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(4px);
            color: white;
            font-size: 0.65rem;
            font-weight: 600;
            padding: 0.2rem 0.5rem;
            border-radius: 20px;
            z-index: 2;
        }

        .badge-discount {
            position: absolute;
            top: 0.75rem;
            left: 0.75rem;
            background: var(--wine);
            color: white;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            z-index: 2;
        }

        .book-content {
            padding: 1rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .book-author {
            font-size: 0.7rem;
            color: var(--stone);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }

        .book-title {
            font-weight: 700;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.5rem;
        }

        .price-wrapper {
            margin: 0.5rem 0;
        }

        .book-price {
            font-size: 1rem;
            font-weight: 800;
            color: var(--wine);
        }

        .book-price-original {
            font-size: 0.75rem;
            color: var(--stone);
            text-decoration: line-through;
            margin-left: 0.5rem;
        }

        .discount-percent {
            font-size: 0.7rem;
            font-weight: 700;
            color: #10b981;
            background: #d1fae5;
            display: inline-block;
            padding: 0.1rem 0.4rem;
            border-radius: 12px;
            margin-left: 0.5rem;
        }

        .stock-info {
            font-size: 0.7rem;
            margin-bottom: 0.75rem;
        }

        .stock-info i {
            margin-right: 0.25rem;
        }

        .stock-info .in-stock { color: #10b981; }
        .stock-info .low-stock { color: #f59e0b; }
        .stock-info .out-stock { color: var(--danger); }

        .btn-detail {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--charcoal);
            border-radius: 40px;
            padding: 0.5rem;
            font-size: 0.75rem;
            font-weight: 500;
            transition: all 0.2s;
            text-decoration: none;
            text-align: center;
            display: block;
            margin-top: auto;
        }

        .btn-detail:hover {
            background: var(--wine);
            border-color: var(--wine);
            color: white;
        }

        /* Empty State */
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
        }

        /* Animations */
        .scroll-animate {
            opacity: 0;
            transform: translateY(30px);
            transition: 0.5s;
        }

        .scroll-animate.visible {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body>

<!-- ========== NAVBAR ========== -->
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
                
                <!-- DROPDOWN PESANAN (Keranjang + Riwayat Pesanan) -->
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

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <h1>Koleksi Buku</h1>
        <p>Temukan berbagai macam buku terbaik dari berbagai genre</p>
    </div>
</section>

<!-- Sidebar Genre -->
         <div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">
            <div class="sidebar-card p-4 scroll-animate">
                <div class="sidebar-title">Genre</div>
                <ul class="genre-list">
                    <li class="genre-item">
                        <a href="books.php" class="genre-link <?php echo $selected_category == 0 ? 'active' : ''; ?>">
                            <span class="genre-name"><i class="fas fa-book"></i> Semua Buku</span>
                            <span class="genre-count"><?php echo array_sum($category_counts); ?></span>
                        </a>
                    </li>
                    <?php foreach($categories as $category): ?>
                    <li class="genre-item">
                        <a href="books.php?category=<?php echo $category['id']; ?>" class="genre-link <?php echo $selected_category == $category['id'] ? 'active' : ''; ?>">
                            <span class="genre-name">
                                <i class="fas fa-tag"></i> <?php echo htmlspecialchars($category['name']); ?>
                            </span>
                            <span class="genre-count"><?php echo isset($category_counts[$category['id']]) ? $category_counts[$category['id']] : 0; ?></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

    <!-- Filter genre -->
             <div class="col-lg-9">
            <div class="filter-bar scroll-animate">
                <div class="row g-3 align-items-center">
                    <div class="col-md-7">
                        <form class="search-box" method="GET" action="books.php">
                            <?php if($selected_category > 0): ?>
                                <input type="hidden" name="category" value="<?php echo $selected_category; ?>">
                            <?php endif; ?>
                            <input type="text" name="search" placeholder="Cari judul atau penulis..." value="<?php echo htmlspecialchars($search_query); ?>">
                            <button type="submit"><i class="fas fa-search"></i> Cari</button>
                        </form>
                    </div>
                    <div class="col-md-5">
                        <select class="sort-select w-100" onchange="window.location.href=this.value">
                            <option value="books.php?<?php echo http_build_query(array_merge($_GET, ['sort' => 'newest'])); ?>" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Terbaru</option>
                            <option value="books.php?<?php echo http_build_query(array_merge($_GET, ['sort' => 'oldest'])); ?>" <?php echo $sort_by == 'oldest' ? 'selected' : ''; ?>>Terlama</option>
                            <option value="books.php?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_asc'])); ?>" <?php echo $sort_by == 'price_asc' ? 'selected' : ''; ?>>Harga Terendah</option>
                            <option value="books.php?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_desc'])); ?>" <?php echo $sort_by == 'price_desc' ? 'selected' : ''; ?>>Harga Tertinggi</option>
                            <option value="books.php?<?php echo http_build_query(array_merge($_GET, ['sort' => 'title_asc'])); ?>" <?php echo $sort_by == 'title_asc' ? 'selected' : ''; ?>>Judul A-Z</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Result Info -->
            <div class="result-info scroll-animate">
                <i class="fas fa-book me-1"></i> Menampilkan <?php echo count($books); ?> buku
                <?php if($selected_category > 0): ?>
                    <?php 
                        $cat_name = '';
                        foreach($categories as $cat) {
                            if($cat['id'] == $selected_category) {
                                $cat_name = $cat['name'];
                                break;
                            }
                        }
                    ?>
                    dalam genre <strong><?php echo htmlspecialchars($cat_name); ?></strong>
                <?php endif; ?>
                <?php if(!empty($search_query)): ?>
                    untuk pencarian "<strong><?php echo htmlspecialchars($search_query); ?></strong>"
                <?php endif; ?>
            </div>

            <!-- Books Grid -->
            <?php if(empty($books)): ?>
                <div class="empty-state scroll-animate">
                    <i class="fas fa-book-open"></i>
                    <p class="mb-1">Maaf, buku yang Anda cari tidak ditemukan.</p>
                    <p class="small text-secondary">Coba kata kunci lain atau jelajahi genre lainnya.</p>
                </div>
            <?php else: ?>
                <div class="row g-4 scroll-animate">
                    <?php foreach($books as $book): ?>
                        <?php 
                            $has_discount = isset($book['original_price']) && $book['original_price'] > $book['price'];
                            $discount_percent = 0;
                            if($has_discount) {
                                $discount_percent = round((($book['original_price'] - $book['price']) / $book['original_price']) * 100);
                            }
                            
                            $stock_class = 'in-stock';
                            $stock_text = 'Tersedia';
                            if($book['stock'] <= 0) {
                                $stock_class = 'out-stock';
                                $stock_text = 'Habis';
                            } elseif($book['stock'] < 5) {
                                $stock_class = 'low-stock';
                                $stock_text = 'Stok terbatas';
                            }
                        ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="book-card">
                                <div class="book-cover">
                                    <?php if($book['stock'] <= 0): ?>
                                        <div class="badge-stock" style="background: rgba(154,59,59,0.9);">Habis</div>
                                    <?php elseif($book['stock'] < 5): ?>
                                        <div class="badge-stock" style="background: rgba(245,158,11,0.9);">Stok Terbatas</div>
                                    <?php endif; ?>
                                    
                                    <?php if($has_discount): ?>
                                        <div class="badge-discount">-<?php echo $discount_percent; ?>%</div>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $image_path = "uploads/books/" . $book['image'];
                                    if(!empty($book['image']) && file_exists($image_path)): ?>
                                        <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($book['title']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-book-open"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="book-content">
                                    <div class="book-author"><?php echo htmlspecialchars($book['author']); ?></div>
                                    <div class="book-title"><?php echo htmlspecialchars($book['title']); ?></div>
                                    
                                    <div class="price-wrapper">
                                        <span class="book-price">Rp <?php echo number_format($book['price'], 0, ',', '.'); ?></span>
                                        <?php if($has_discount): ?>
                                            <span class="book-price-original">Rp <?php echo number_format($book['original_price'], 0, ',', '.'); ?></span>
                                            <span class="discount-percent"><?php echo $discount_percent; ?>% OFF</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="stock-info">
                                        <i class="fas fa-box"></i>
                                        <span class="<?php echo $stock_class; ?>"><?php echo $stock_text; ?> (<?php echo $book['stock']; ?>)</span>
                                    </div>
                                    
                                    <a href="detail_buku.php?id=<?php echo $book['id']; ?>" class="btn-detail">
                                        <i class="fas fa-info-circle me-1"></i> Lihat Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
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
    
    // Scroll animation
    const animate = document.querySelectorAll('.scroll-animate');
    function checkScroll() {
        animate.forEach(el => {
            if(el.getBoundingClientRect().top < window.innerHeight - 100) el.classList.add('visible');
        });
    }
    window.addEventListener('load', checkScroll);
    window.addEventListener('scroll', checkScroll);
</script>
</body>
</html>