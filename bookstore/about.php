<?php
require_once 'config.php';

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

$user_messages = [];
$unread_count = 0;
if(isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer') {
    $stmt = $pdo->prepare("SELECT COUNT(*) as unread FROM messages WHERE user_id = ? AND user_read = 0 AND admin_reply IS NOT NULL");
    $stmt->execute([$_SESSION['user_id']]);
    $unread_count = $stmt->fetch()['unread'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - Booklore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #fefaf5;
            padding-top: 80px;
        }

        /* ========== NAVBAR UTAMA ========== */
        .navbar {
            background: white;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
            padding: 0.7rem 0;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }

        .nav-links i {
            color: #9a3b3b;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
        }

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
        }

        /* Dropdown Styling */
        .dropdown-menu {
            background: white;
            border: 1px solid #e7e5e4;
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
            color: #2c2b28;
            font-size: 0.85rem;
            transition: all 0.2s;
        }

        .dropdown-item i {
            width: 22px;
            color: #9a3b3b;
            font-size: 0.9rem;
        }

        .dropdown-item:hover {
            background: #f2ecbe;
            color: #9a3b3b;
        }

        .dropdown-divider {
            margin: 0.3rem 0;
            border-color: #e7e5e4;
        }

        .badge-cart {
            background: #9a3b3b;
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

        /* About Page Styles */
        .about-hero {
            background: linear-gradient(135deg, #9a3b3b 0%, #7a2e2e 100%);
            border-radius: 30px;
            padding: 3rem 2rem;
            margin-bottom: 2rem;
            text-align: center;
            color: white;
        }

        .about-hero h1 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .section-title {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            position: relative;
            display: inline-block;
        }

        .section-title:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 3px;
            background: #9a3b3b;
            border-radius: 3px;
        }

        .text-wine {
            color: #9a3b3b;
        }

        .story-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        .vision-card, .mission-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            height: 100%;
            border: 1px solid #eeeae5;
            transition: transform 0.3s;
        }

        .vision-card:hover, .mission-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }

        .card-icon {
            width: 60px;
            height: 60px;
            background: #f2ecbe;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }

        .card-icon i {
            font-size: 1.8rem;
            color: #9a3b3b;
        }

        .vision-card h3, .mission-card h3 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .vision-card p, .mission-card p {
            color: #555;
            line-height: 1.7;
        }

        /* Footer */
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
    </style>
</head>
<body>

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
                <li><a class="nav-link active" href="about.php"><i class="fas fa-info-circle"></i> Tentang Kami</a></li>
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

<!-- About Hero Section -->
<section class="container">
    <div class="about-hero scroll-animate">
        <h1><span style="color: #f2ecbe;">Booklore</span></h1>
    </div>
</section>

<!-- Cerita Kami -->
<div class="container">
    <div class="story-card scroll-animate">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <h2 class="section-title">Cerita <span class="text-wine">Kami</span></h2>
                <p style="font-size: 1rem; line-height: 1.8; margin-bottom: 1rem;">
                    Booklore lahir pada tahun 2020 dari kecintaan yang mendalam terhadap dunia literasi. 
                    Bermula dari sebuah toko buku kecil di pojok kota, kami tumbuh menjadi platform 
                    yang melayani ribuan pembaca setia di seluruh Indonesia.
                </p>
                <p style="font-size: 1rem; line-height: 1.8; margin-bottom: 1rem;">
                    Nama "Booklore" sendiri berasal dari gabungan kata "Book" (buku) dan "Lore" 
                    (pengetahuan/cerita). Kami percaya bahwa setiap buku menyimpan lore-nya 
                    sendiri — sebuah dunia yang menunggu untuk dijelajahi.
                </p>
                <p style="font-size: 1rem; line-height: 1.8;">
                    Hingga saat ini, kami telah bermitra dengan lebih dari 50 penerbit terkemuka 
                    dan mengoleksi lebih dari 10.000 judul buku berkualitas. Kami berkomitmen untuk 
                    terus menyediakan akses mudah terhadap bacaan bermutu bagi masyarakat Indonesia.
                </p>
            </div>
            <div class="col-lg-5 text-center">
                <i class="fas fa-book-open" style="font-size: 10rem; color: #f2ecbe;"></i>
            </div>
        </div>
    </div>

    <!-- Visi & Misi -->
    <div class="row mb-5 scroll-animate">
        <div class="col-md-6 mb-4">
            <div class="vision-card">
                <div class="card-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <h3>Visi</h3>
                <p>Menjadi ekosistem literasi terdepan di Indonesia yang menghubungkan pembaca dengan buku-buku berkualitas, serta menumbuhkan minat baca masyarakat melalui kemudahan akses dan pengalaman berbelanja yang menyenangkan.</p>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="mission-card">
                <div class="card-icon">
                    <i class="fas fa-bullseye"></i>
                </div>
                <h3>Misi</h3>
                <p>Menyediakan koleksi buku terlengkap dengan harga terbaik, memberikan pengalaman berbelanja yang aman dan nyaman, mendukung literasi melalui program-program sosial, serta memberdayakan penulis lokal Indonesia.</p>
            </div>
        </div>
    </div>
</div>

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