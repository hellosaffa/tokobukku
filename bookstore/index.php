<?php
require_once 'config.php';

$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

$stmt = $pdo->query("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id ORDER BY b.created_at DESC LIMIT 8");
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

$user_messages = [];
$unread_count = 0;
if(isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer') {
    $stmt = $pdo->prepare("SELECT * FROM messages WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $user_messages = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as unread FROM messages WHERE user_id = ? AND user_read = 0 AND admin_reply IS NOT NULL");
    $stmt->execute([$_SESSION['user_id']]);
    $unread_count = $stmt->fetch()['unread'];
}

$message_success = '';
$message_error = '';
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    if(!isset($_SESSION['user_id'])) {
        $message_error = "Silakan login terlebih dahulu untuk mengirim pesan.";
    } else {
        $subject = $_POST['subject'];
        $message = $_POST['message'];
        
        if(empty($subject) || empty($message)) {
            $message_error = "Harap isi subjek dan pesan!";
        } else {
            $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            
            $stmt = $pdo->prepare("INSERT INTO messages (user_id, name, email, subject, message, status) VALUES (?, ?, ?, ?, ?, 'unread')");
            $stmt->execute([$_SESSION['user_id'], $_SESSION['username'], $user['email'], $subject, $message]);
            $message_success = "Pesan berhasil dikirim!";
            
            $stmt = $pdo->prepare("SELECT * FROM messages WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$_SESSION['user_id']]);
            $user_messages = $stmt->fetchAll();
        }
    }
}

if(isset($_GET['mark_read'])) {
    $stmt = $pdo->prepare("UPDATE messages SET user_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['mark_read'], $_SESSION['user_id']]);
    header("Location: index.php#messages-section");
    exit();
}

if(isset($_GET['delete_message'])) {
    $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['delete_message'], $_SESSION['user_id']]);
    header("Location: index.php#messages-section");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booklore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        /*navbar*/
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

        /*Logo*/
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

        /*navbar search box*/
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

        /*Hero*/
        .hero {
            padding: 4rem 0 3rem;
            text-align: center;
            border-radius: 0 0 40px 40px;
            margin-bottom: 2rem;
        }
        .hero-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: #1e1e1e;
        }
        .text-wine { color: #9a3b3b; }
        .btn-hero {
            background: #9a3b3b;
            color: white;
            padding: 12px 32px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: 0.2s;
        }
        .btn-hero:hover { background: #7a2e2e; color: white; }

        /*Genre/kategori*/
        .genre-chip {
            padding: 6px 18px;
            border-radius: 40px;
            background: white;
            border: 1px solid #e0ddd8;
            color: #5a5a5a;
            font-size: 0.8rem;
            text-decoration: none;
            transition: 0.2s;
        }
        .genre-chip:hover {
            background: #f2ecbe;
            color: #9a3b3b;
            border-color: #9a3b3b;
        }

        /*books card*/
        .book-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #eeeae5;
            overflow: hidden;
            transition: 0.25s;
            height: 100%;
        }
        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.08);
        }
        .book-cover {
            background: #f5f1ea;
            height: 240px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .book-cover img {
            max-width: 85%;
            max-height: 85%;
            object-fit: contain;
        }
        .book-cover i {
            font-size: 4rem;
            color: #9a3b3b;
            opacity: 0.4;
        }
        .badge-discount {
            position: absolute;
            top: 12px;
            left: 12px;
            background: #9a3b3b;
            color: white;
            font-size: 0.7rem;
            padding: 4px 10px;
            border-radius: 30px;
            font-weight: 600;
        }
        .badge-stock {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(0,0,0,0.7);
            color: white;
            font-size: 0.65rem;
            padding: 4px 10px;
            border-radius: 30px;
            font-weight: 600;
        }
        .badge-stock.out { background: #c44b3c; }
        .badge-stock.low { background: #f59e0b; }
        .badge-stock.available { background: #10b981; }
        .book-content { padding: 1rem; }
        .book-author {
            font-size: 0.7rem;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .book-title {
            font-weight: 700;
            font-size: 0.95rem;
            margin: 6px 0;
            line-height: 1.4;
        }
        .book-price {
            font-size: 1rem;
            font-weight: 800;
            color: #9a3b3b;
        }
        .stock-info {
            font-size: 0.7rem;
            margin: 8px 0;
        }
        .stock-info .in-stock { color: #10b981; }
        .stock-info .low-stock { color: #f59e0b; }
        .stock-info .out-stock { color: #c44b3c; }
        .btn-detail {
            display: block;
            text-align: center;
            padding: 8px;
            border: 1px solid #e5e0d9;
            border-radius: 50px;
            text-decoration: none;
            color: #333;
            font-size: 0.75rem;
            margin-top: 12px;
            transition: 0.2s;
        }
        .btn-detail:hover {
            background: #9a3b3b;
            color: white;
            border-color: #9a3b3b;
        }
        .section-title {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        /*pesan ke admin*/
        .messages-card {
            background: white;
            border-radius: 24px;
            border: 1px solid #eeeae5;
            padding: 1.5rem;
            margin-top: 3rem;
        }
        .message-item {
            border: 1px solid #eeeae5;
            border-radius: 16px;
            margin-bottom: 1rem;
            overflow: hidden;
        }
        .message-header {
            background: #f9f5ee;
            padding: 0.75rem 1rem;
            display: flex;
            justify-content: space-between;
        }
        .reply-box {
            background: #eef2ff;
            padding: 0.75rem;
            border-radius: 12px;
            margin-top: 0.75rem;
        }
        /*Login*/
        .login-prompt {
            text-align: center;
            padding: 1.5rem 1rem;
            background: #f9f5ee;
            border-radius: 16px;
        }

        .login-prompt i {
            font-size: 1.8rem;
            color: #9a3b3b;
            margin-bottom: 0.5rem;
        }

        .login-prompt h5 {
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }

        .login-prompt p {
            font-size: 0.75rem;
            margin-bottom: 0;
        }

        .login-prompt .small {
            font-size: 0.7rem;
        }

        .login-prompt .btn-wine {
            padding: 5px 16px;
            font-size: 0.75rem;
            margin-top: 8px;
        }

        .login-prompt .mt-3 {
            margin-top: 0.75rem !important;
        }

        /*footer*/
        .footer {
            background: #1e1e1e;
            color: #d4c9b8;
            padding: 3rem 0 1.5rem;
            margin-top: 3rem;
        }
        .footer a {
            color: #d4c9b8;
            text-decoration: none; 
        }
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

        <!-- Short Links + login logout -->
        <div class="nav-links-wrapper" id="mobileMenu">
            <ul class="nav-links">
                <li><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Beranda</a></li>
                <li><a class="nav-link" href="books.php"><i class="fas fa-book"></i> Katalog</a></li>
                <li><a class="nav-link" href="about.php"><i class="fas fa-info-circle"></i> Tentang Kami</a></li>
                <li>
                    <a class="nav-link" href="#messages-section">
                        <i class="fas fa-headset"></i> Bantuan
                        <?php if(isset($_SESSION['user_id']) && $unread_count > 0): ?>
                            <span class="badge-cart" style="background: #c44b3c; margin-left: 4px;"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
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

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <h1 class="hero-title">Buku adalah <br>jendela <span class="text-wine">imajinasi</span></h1>
        <p style="margin: 1rem 0 1.5rem;">Temukan ribuan koleksi buku terbaik dari penulis ternama.</p>
        <a href="books.php" class="btn-hero"><i class="fas fa-shopping-bag"></i> Belanja Sekarang</a>
    </div>
</section>

<!-- Genre -->
     <div class="container py-4">
    <div class="scroll-animate mb-4">
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="books.php" class="genre-chip">Semua</a>
            <?php foreach($categories as $cat): ?>
                <a href="books.php?category=<?php echo $cat['id']; ?>" class="genre-chip"><?php echo htmlspecialchars($cat['name']); ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Books Grid -->
    <div class="d-flex justify-content-between align-items-center mb-4 scroll-animate">
        <h2 class="section-title">Terbaru & <span class="text-wine">Terpopuler</span></h2>
        <a href="books.php" class="text-wine" style="text-decoration: none;">Lihat semua <i class="fas fa-arrow-right"></i></a>
    </div>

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
                $stock_badge_class = 'available';
                if($book['stock'] <= 0) {
                    $stock_class = 'out-stock';
                    $stock_text = 'Habis';
                    $stock_badge_class = 'out';
                } elseif($book['stock'] < 5) {
                    $stock_class = 'low-stock';
                    $stock_text = 'Stok terbatas (' . $book['stock'] . ')';
                    $stock_badge_class = 'low';
                }
            ?>
            <div class="col-md-6 col-lg-3">
                <div class="book-card">
                    <div class="book-cover">
                        <?php if($has_discount): ?>
                            <div class="badge-discount">-<?php echo $discount_percent; ?>%</div>
                        <?php endif; ?>
                        
                        <div class="badge-stock <?php echo $stock_badge_class; ?>">
                            <?php echo $stock_text; ?>
                        </div>
                        
                        <?php if(!empty($book['image']) && file_exists("uploads/books/".$book['image'])): ?>
                            <img src="uploads/books/<?php echo $book['image']; ?>" alt="<?php echo htmlspecialchars($book['title']); ?>">
                        <?php else: ?>
                            <i class="fas fa-book-open"></i>
                        <?php endif; ?>
                    </div>
                    <div class="book-content">
                        <div class="book-author"><?php echo htmlspecialchars($book['author']); ?></div>
                        <div class="book-title"><?php echo htmlspecialchars($book['title']); ?></div>
                        
                        <div class="book-price">
                            Rp <?php echo number_format($book['price'], 0, ',', '.'); ?>
                            <?php if($has_discount): ?>
                                <span style="font-size: 0.7rem; text-decoration: line-through; color: #999; margin-left: 6px;">
                                    Rp <?php echo number_format($book['original_price'], 0, ',', '.'); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="stock-info">
                            <i class="fas fa-box"></i> 
                            <span class="<?php echo $stock_class; ?>"><?php echo $stock_text; ?></span>
                        </div>
                        
                        <a href="detail_buku.php?id=<?php echo $book['id']; ?>" class="btn-detail">Lihat Detail</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
<!-- pesan ke admin -->
     <div id="messages-section" class="messages-card scroll-animate">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4><i class="fas fa-inbox me-2"></i> Kotak Masuk</h4>
            <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
                <button class="btn-wine" style="padding: 6px 16px;" onclick="toggleForm()">+ Pesan Baru</button>
            <?php endif; ?>
        </div>
        
        <?php if($message_success): ?>
            <div class="alert alert-success"><?php echo $message_success; ?></div>
        <?php endif; ?>
        
        <?php if($message_error): ?>
            <div class="alert alert-danger"><?php echo $message_error; ?></div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
            <div id="msgForm" style="display:none;" class="bg-light p-3 rounded-3 mb-4">
                <form method="POST">
                    <select name="subject" class="form-select mb-2" required>
                        <option value="">Pilih Subjek</option>
                        <option>Pertanyaan Umum</option>
                        <option>Masalah Pesanan</option>
                        <option>Kerjasama</option>
                    </select>
                    <textarea name="message" rows="3" class="form-control mb-2" placeholder="Pesan Anda..." required></textarea>
                    <button type="submit" name="send_message" class="btn-wine">Kirim</button>
                    <button type="button" class="btn-outline-wine" onclick="toggleForm()">Batal</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
            <?php if(empty($user_messages)): ?>
                <p class="text-center text-muted py-4">Belum ada pesan</p>
            <?php else: ?>
                <?php foreach($user_messages as $msg): ?>
                    <div class="message-item">
                        <div class="message-header">
                            <strong><?php echo htmlspecialchars($msg['subject']); ?></strong>
                            <span class="small"><?php echo date('d/m/Y', strtotime($msg['created_at'])); ?></span>
                        </div>
                        <div class="p-3">
                            <p><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                            <?php if($msg['admin_reply']): ?>
                                <div class="reply-box"><strong>Balasan Admin:</strong><br><?php echo nl2br(htmlspecialchars($msg['admin_reply'])); ?></div>
                            <?php endif; ?>
                            <div class="mt-2 text-end">
                                <a href="?delete_message=<?php echo $msg['id']; ?>" class="btn-outline-wine" style="padding: 4px 12px;" onclick="return confirm('Hapus?')">Hapus</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php else: ?>
            <div class="login-prompt">
                <i class="fas fa-lock"></i>
                <h5>Silakan Login Terlebih Dahulu</h5>
                <p class="text-muted small">Anda harus login untuk dapat mengirim pesan ke admin</p>
                <a href="login.php" class="btn-wine" style="padding: 8px 24px; margin-top: 10px; display: inline-block;">
                    Login Sekarang
                </a>
                <p class="text-muted small mt-3">Belum punya akun? <a href="register.php" class="text-wine">Daftar disini</a></p>
            </div>
        <?php endif; ?>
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
    function toggleForm() {
        let f = document.getElementById('msgForm');
        if(f) {
            f.style.display = f.style.display === 'none' ? 'block' : 'none';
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
    
    // Scroll animation
    const animate = document.querySelectorAll('.scroll-animate');
    function checkScroll() {
        animate.forEach(el => {
            if(el.getBoundingClientRect().top < window.innerHeight - 100) {
                el.classList.add('visible');
            }
        });
    }
    window.addEventListener('load', checkScroll);
    window.addEventListener('scroll', checkScroll);
</script>
</body>
</html>