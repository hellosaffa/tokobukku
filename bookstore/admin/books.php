<?php
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle Delete with stock check
if(isset($_GET['delete'])) {
    $book_id = $_GET['delete'];
    
    // Cek stok buku terlebih dahulu
    $stmt = $pdo->prepare("SELECT stock, image FROM books WHERE id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();
    
    if(!$book) {
        header("Location: books.php?msg=not_found");
        exit();
    }
    
    // Jika stok masih > 0, tidak boleh dihapus
    if($book['stock'] > 0) {
        header("Location: books.php?msg=cannot_delete");
        exit();
    }
    
    // Stok = 0, boleh hapus
    // Hapus gambar jika ada
    if($book['image'] && file_exists("../uploads/books/" . $book['image'])) {
        unlink("../uploads/books/" . $book['image']);
    }
    
    $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
    $stmt->execute([$book_id]);
    header("Location: books.php?msg=deleted");
    exit();
}

$books = $pdo->query("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id ORDER BY b.created_at DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Buku - Booklore Admin</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --wine: #9a3b3b;
            --wine-dark: #7a2e2e;
            --terracotta: #c08261;
            --sand: #e2c799;
            --cream: #f2ecbe;
            --charcoal: #2c2b28;
            --paper: #fefaf5;
            --stone: #78716c;
            --danger: #c44b3c;
            --warning: #f59e0b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--paper);
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            height: 100%;
            background: linear-gradient(135deg, var(--wine) 0%, var(--wine-dark) 100%);
            color: white;
            padding: 1.5rem 1rem;
            overflow-y: auto;
        }

        .sidebar .logo {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .sidebar .logo h3 {
            font-size: 1.3rem;
            font-weight: 600;
        }

        .sidebar .logo p {
            font-size: 0.7rem;
            opacity: 0.7;
            margin: 0;
        }

        .sidebar .nav-link {
            color: white;
            padding: 0.7rem 1rem;
            border-radius: 10px;
            margin-bottom: 0.3rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
        }

        .sidebar .nav-link i {
            width: 24px;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 1.5rem;
        }

        /* Header */
        .header {
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #e7e5e4;
        }

        /* Section Card */
        .section-card {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            border: 1px solid #e7e5e4;
            margin-bottom: 1.5rem;
        }

        .section-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--cream);
        }

        /* Buttons */
        .btn-primary {
            background: var(--wine);
            border: none;
            padding: 0.5rem 1.2rem;
            border-radius: 10px;
            font-size: 0.8rem;
        }

        .btn-primary:hover {
            background: var(--wine-dark);
        }

        .btn-warning {
            background: var(--warning);
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 8px;
            font-size: 0.7rem;
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
        }

        .btn-danger {
            background: var(--danger);
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 8px;
            font-size: 0.7rem;
        }

        .btn-danger:hover {
            background: #b33c2e;
        }

        .btn-secondary-sm {
            background: #78716c;
            border: none;
            padding: 0.25rem 0.7rem;
            border-radius: 8px;
            font-size: 0.7rem;
            color: white;
            cursor: not-allowed;
        }

        .btn-sm-custom {
            padding: 0.25rem 0.7rem;
            font-size: 0.7rem;
            border-radius: 8px;
        }

        /* Table */
        .table-custom {
            margin: 0;
        }

        .table-custom th {
            background: var(--cream);
            font-weight: 600;
            font-size: 0.75rem;
            padding: 0.75rem;
            border-bottom: none;
        }

        .table-custom td {
            font-size: 0.8rem;
            padding: 0.75rem;
            vertical-align: middle;
        }

        .book-thumb {
            width: 45px;
            height: 45px;
            object-fit: cover;
            border-radius: 8px;
        }

        /* Alert */
        .alert-custom {
            padding: 0.75rem 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            font-size: 0.8rem;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Logout Button */
        .btn-logout {
            background: var(--danger);
            color: white;
            border: none;
            padding: 0.4rem 1rem;
            border-radius: 8px;
            font-size: 0.8rem;
            text-decoration: none;
        }

        .btn-logout:hover {
            background: #b33c2e;
            color: white;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="logo">
        <h3><i class="fas fa-book-open me-2"></i>Booklore</h3>
        <p>Admin Panel</p>
    </div>
    <nav>
        <a href="dashboard.php" class="nav-link">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="categories.php" class="nav-link">
            <i class="fas fa-tags"></i> Kategori Buku
        </a>
        <a href="books.php" class="nav-link active">
            <i class="fas fa-book"></i> Data Buku
        </a>
        <a href="users.php" class="nav-link">
            <i class="fas fa-users"></i> Data User
        </a>
        <a href="orders.php" class="nav-link">
            <i class="fas fa-shopping-cart"></i> Pesanan
        </a>
        <a href="messages.php" class="nav-link">
            <i class="fas fa-envelope"></i> Pesan Masuk
        </a>
        <hr style="border-color: rgba(255,255,255,0.2); margin: 1rem 0;">
        <a href="../index.php" class="nav-link">
            <i class="fas fa-store"></i> Lihat Toko
        </a>
    </nav>
</div>

<div class="main-content">
    <!-- Header -->
    <div class="header d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0">Manajemen Data Buku</h4>
            <small class="text-muted">Tambah, edit, atau hapus data buku</small>
        </div>
        <div class="d-flex align-items-center gap-3 mt-2 mt-sm-0">
            <span><i class="fas fa-user-circle text-secondary"></i> <?php echo $_SESSION['username']; ?></span>
            <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
        </div>
    </div>

    <!-- Alert Message -->
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert-custom <?php echo ($_GET['msg'] == 'cannot_delete') ? 'alert-danger' : 'alert-success'; ?>">
            <i class="fas <?php echo ($_GET['msg'] == 'cannot_delete') ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?> me-2"></i>
            <?php 
                if($_GET['msg'] == 'added') echo "Buku berhasil ditambahkan!";
                if($_GET['msg'] == 'updated') echo "Buku berhasil diupdate!";
                if($_GET['msg'] == 'deleted') echo "Buku berhasil dihapus!";
                if($_GET['msg'] == 'cannot_delete') echo "Buku tidak dapat dihapus karena stok masih tersedia! Kurangi stok menjadi 0 terlebih dahulu.";
                if($_GET['msg'] == 'not_found') echo "Buku tidak ditemukan!";
            ?>
        </div>
    <?php endif; ?>

    <!-- Data Buku -->
    <div class="section-card">
        <div class="section-title d-flex justify-content-between align-items-center">
            <span><i class="fas fa-list me-2" style="color: var(--wine);"></i> Daftar Buku</span>
            <a href="book_form.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-1"></i> Tambah Buku
            </a>
        </div>
        
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th style="width: 5%">ID</th>
                        <th style="width: 8%">Gambar</th>
                        <th style="width: 12%">Kategori</th>
                        <th style="width: 20%">Judul</th>
                        <th style="width: 15%">Penulis</th>
                        <th style="width: 12%">Harga</th>
                        <th style="width: 8%">Stok</th>
                        <th style="width: 20%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($books)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-book-open me-2"></i> Belum ada data buku
                              </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($books as $book): ?>
                            <tr>
                                <td><?php echo $book['id']; ?></td>
                                <td>
                                    <?php 
                                    $image_path = "../uploads/books/" . $book['image'];
                                    if($book['image'] && file_exists($image_path)): ?>
                                        <img src="<?php echo $image_path; ?>" class="book-thumb" alt="Thumb">
                                    <?php else: ?>
                                        <div style="width: 45px; height: 45px; background: var(--cream); border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-book" style="color: var(--wine);"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($book['category_name'] ?? '-'); ?></td>
                                <td><strong><?php echo htmlspecialchars($book['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><span class="fw-semibold" style="color: var(--wine);">Rp <?php echo number_format($book['price'], 0, ',', '.'); ?></span></td>
                                <td>
                                    <?php if($book['stock'] <= 0): ?>
                                        <span class="text-danger"><i class="fas fa-times-circle"></i> Habis</span>
                                    <?php elseif($book['stock'] < 5): ?>
                                        <span class="text-warning"><i class="fas fa-exclamation-triangle"></i> <?php echo $book['stock']; ?></span>
                                    <?php else: ?>
                                        <span class="text-success"><?php echo $book['stock']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="book_form.php?id=<?php echo $book['id']; ?>" class="btn btn-warning btn-sm-custom me-1">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <?php if($book['stock'] > 0): ?>
                                        <button class="btn btn-secondary-sm" disabled title="Tidak dapat dihapus karena stok masih tersedia (stok: <?php echo $book['stock']; ?>)">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    <?php else: ?>
                                        <a href="?delete=<?php echo $book['id']; ?>" class="btn btn-danger btn-sm-custom" onclick="return confirm('Yakin ingin menghapus buku ini? Tindakan ini tidak dapat dibatalkan.')">
                                            <i class="fas fa-trash"></i> Hapus
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>