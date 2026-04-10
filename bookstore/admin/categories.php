<?php
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle Add
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
    $stmt->execute([$_POST['name'], $_POST['description']]);
    header("Location: categories.php?msg=added");
    exit();
}

// Handle Edit
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
    $stmt->execute([$_POST['name'], $_POST['description'], $_POST['id']]);
    header("Location: categories.php?msg=updated");
    exit();
}

// Handle Delete with stock check
if(isset($_GET['delete'])) {
    $category_id = $_GET['delete'];
    
    // Cek apakah masih ada buku dengan stok > 0 dalam kategori ini
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM books WHERE category_id = ? AND stock > 0");
    $stmt->execute([$category_id]);
    $books_with_stock = $stmt->fetchColumn();
    
    if($books_with_stock > 0) {
        // Masih ada stok, tidak boleh hapus
        header("Location: categories.php?msg=cannot_delete");
        exit();
    } else {
        // Tidak ada stok, boleh hapus kategori
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$category_id]);
        header("Location: categories.php?msg=deleted");
        exit();
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Buku - Booklore Admin</title>
    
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

        /* Form */
        .form-label {
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 0.3rem;
            color: var(--charcoal);
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #e7e5e4;
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--wine);
            box-shadow: 0 0 0 2px rgba(154,59,59,0.1);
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

        .btn-sm-custom {
            padding: 0.25rem 0.7rem;
            font-size: 0.7rem;
            border-radius: 8px;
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
        <a href="categories.php" class="nav-link active">
            <i class="fas fa-tags"></i> Kategori Buku
        </a>
        <a href="books.php" class="nav-link">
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
            <h4 class="mb-0">Manajemen Kategori Buku</h4>
            <small class="text-muted">Tambah, edit, atau hapus kategori buku</small>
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
                if($_GET['msg'] == 'added') echo "Kategori berhasil ditambahkan!";
                if($_GET['msg'] == 'updated') echo "Kategori berhasil diupdate!";
                if($_GET['msg'] == 'deleted') echo "Kategori berhasil dihapus!";
                if($_GET['msg'] == 'cannot_delete') echo "Kategori tidak dapat dihapus karena masih terdapat buku dengan stok tersedia di kategori ini!";
            ?>
        </div>
    <?php endif; ?>

    <!-- Form Tambah Kategori -->
    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-plus-circle me-2" style="color: var(--wine);"></i> Tambah Kategori Baru
        </div>
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Kategori</label>
                    <input type="text" name="name" class="form-control" placeholder="Contoh: Novel, Komik, Pendidikan..." required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Deskripsi (Opsional)</label>
                    <input type="text" name="description" class="form-control" placeholder="Deskripsi singkat kategori">
                </div>
                <div class="col-12">
                    <button type="submit" name="add" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Simpan Kategori
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Daftar Kategori -->
    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-list me-2" style="color: var(--wine);"></i> Daftar Kategori
        </div>
        
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th style="width: 10%">ID</th>
                        <th style="width: 25%">Nama Kategori</th>
                        <th style="width: 45%">Deskripsi</th>
                        <th style="width: 20%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($categories)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                <i class="fas fa-folder-open me-2"></i> Belum ada kategori
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($categories as $cat): 
                            // Cek apakah kategori ini memiliki buku dengan stok > 0
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM books WHERE category_id = ? AND stock > 0");
                            $stmt->execute([$cat['id']]);
                            $hasStock = $stmt->fetchColumn() > 0;
                        ?>
                        <tr>
                            <td><?php echo $cat['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($cat['description'] ?: '-'); ?></td>
                            <td>
                                <button class="btn btn-primary btn-sm-custom me-1" onclick="editCategory(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name']); ?>', '<?php echo htmlspecialchars($cat['description']); ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <?php if($hasStock): ?>
                                    <button class="btn btn-secondary-sm" disabled title="Tidak dapat dihapus karena masih ada stok buku dalam kategori ini">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                <?php else: ?>
                                    <a href="?delete=<?php echo $cat['id']; ?>" class="btn btn-danger btn-sm-custom" onclick="return confirm('Yakin ingin menghapus kategori ini? Semua buku dengan stok 0 di kategori ini akan kehilangan referensi kategori.')">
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

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function editCategory(id, name, desc) {
        const newName = prompt('Edit nama kategori:', name);
        if(newName && newName !== name) {
            const newDesc = prompt('Edit deskripsi:', desc);
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            form.innerHTML = `
                <input type="hidden" name="edit" value="1">
                <input type="hidden" name="id" value="${id}">
                <input type="text" name="name" value="${newName}">
                <input type="text" name="description" value="${newDesc || ''}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>
</body>
</html>