<?php
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$id = isset($_GET['id']) ? $_GET['id'] : null;
$book = null;
$is_edit = false;

if($id) {
    $is_edit = true;
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$id]);
    $book = $stmt->fetch();
    if(!$book) header("Location: books.php");
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_id = $_POST['category_id'];
    $title = $_POST['title'];
    $author = $_POST['author'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $description = $_POST['description'];
    
    // Handle image upload
    $image_name = $book['image'] ?? null;
    
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../uploads/books/";
        
        // Buat folder jika belum ada
        if(!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if(in_array($file_extension, $allowed_extensions)) {
            $image_name = time() . '_' . uniqid() . '.' . $file_extension;
            $target_file = $target_dir . $image_name;
            
            if(move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                // Hapus gambar lama jika ada dan bukan default
                if($is_edit && $book['image'] && file_exists($target_dir . $book['image'])) {
                    unlink($target_dir . $book['image']);
                }
            } else {
                $image_name = $book['image'] ?? null;
                $error = "Gagal upload gambar.";
            }
        } else {
            $error = "Format gambar tidak didukung. Gunakan JPG, PNG, GIF, atau WEBP.";
            $image_name = $book['image'] ?? null;
        }
    }
    
    if($is_edit) {
        $stmt = $pdo->prepare("UPDATE books SET category_id = ?, title = ?, author = ?, price = ?, stock = ?, description = ?, image = ? WHERE id = ?");
        $stmt->execute([$category_id, $title, $author, $price, $stock, $description, $image_name, $id]);
        header("Location: books.php?msg=updated");
    } else {
        $stmt = $pdo->prepare("INSERT INTO books (category_id, title, author, price, stock, description, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$category_id, $title, $author, $price, $stock, $description, $image_name]);
        header("Location: books.php?msg=added");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Tambah'; ?> Buku - Booklore Admin</title>
    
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
            --border: #e7e5e4;
            --danger: #c44b3c;
            --success: #4c9f70;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--paper);
            padding: 2rem;
        }

        .form-container {
            max-width: 700px;
            margin: 0 auto;
        }

        .form-card {
            background: white;
            border-radius: 20px;
            border: 1px solid var(--border);
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .form-header {
            background: linear-gradient(135deg, var(--wine) 0%, var(--wine-dark) 100%);
            padding: 1.2rem 1.5rem;
            color: white;
        }

        .form-header h2 {
            font-size: 1.3rem;
            font-weight: 600;
            margin: 0;
        }

        .form-header p {
            font-size: 0.75rem;
            opacity: 0.8;
            margin: 0.25rem 0 0;
        }

        .form-body {
            padding: 1.5rem;
        }

        .form-label {
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
            color: var(--charcoal);
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid var(--border);
            padding: 0.6rem 0.75rem;
            font-size: 0.85rem;
            font-family: 'Inter', sans-serif;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--wine);
            box-shadow: 0 0 0 2px rgba(154,59,59,0.1);
        }

        textarea.form-control {
            resize: vertical;
        }

        .current-image {
            background: var(--cream);
            border-radius: 12px;
            padding: 0.75rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .current-image img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid white;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }

        .current-image p {
            margin: 0;
            font-size: 0.7rem;
            color: var(--stone);
        }

        .file-hint {
            font-size: 0.7rem;
            color: var(--stone);
            margin-top: 0.25rem;
        }

        .btn-primary {
            background: var(--wine);
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 10px;
            font-weight: 500;
            font-size: 0.85rem;
        }

        .btn-primary:hover {
            background: var(--wine-dark);
        }

        .btn-secondary {
            background: var(--cream);
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 10px;
            font-weight: 500;
            font-size: 0.85rem;
            color: var(--charcoal);
            text-decoration: none;
            margin-left: 0.5rem;
        }

        .btn-secondary:hover {
            background: var(--sand);
            color: var(--charcoal);
        }

        .error-alert {
            background: #fee2e2;
            color: #991b1b;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            font-size: 0.8rem;
            border-left: 4px solid var(--danger);
        }

        hr {
            margin: 1rem 0;
            border-color: var(--border);
        }
    </style>
</head>
<body>

<div class="container form-container">
    <div class="form-card">
        <div class="form-header">
            <h2>
                <i class="fas fa-<?php echo $is_edit ? 'edit' : 'plus-circle'; ?> me-2"></i>
                <?php echo $is_edit ? 'Edit Buku' : 'Tambah Buku Baru'; ?>
            </h2>
            <p><?php echo $is_edit ? 'Ubah informasi buku yang sudah ada' : 'Isi form berikut untuk menambahkan buku baru'; ?></p>
        </div>
        
        <div class="form-body">
            <?php if(isset($error)): ?>
                <div class="error-alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <!-- Kategori -->
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-tag me-1" style="color: var(--wine);"></i> Kategori</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($book && $book['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Judul Buku -->
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-book me-1" style="color: var(--wine);"></i> Judul Buku</label>
                    <input type="text" name="title" class="form-control" required value="<?php echo $book ? htmlspecialchars($book['title']) : ''; ?>" placeholder="Masukkan judul buku">
                </div>
                
                <!-- Penulis -->
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-user-pen me-1" style="color: var(--wine);"></i> Penulis</label>
                    <input type="text" name="author" class="form-control" required value="<?php echo $book ? htmlspecialchars($book['author']) : ''; ?>" placeholder="Nama penulis">
                </div>
                
                <div class="row">
                    <!-- Harga -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><i class="fas fa-rupiah-sign me-1" style="color: var(--wine);"></i> Harga (Rp)</label>
                        <input type="number" name="price" class="form-control" required value="<?php echo $book ? $book['price'] : ''; ?>" placeholder="0">
                    </div>
                    
                    <!-- Stok -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><i class="fas fa-boxes me-1" style="color: var(--wine);"></i> Stok</label>
                        <input type="number" name="stock" class="form-control" required value="<?php echo $book ? $book['stock'] : ''; ?>" placeholder="Jumlah stok">
                    </div>
                </div>
                
                <!-- Gambar -->
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-image me-1" style="color: var(--wine);"></i> Gambar Buku</label>
                    
                    <?php if($is_edit && $book['image'] && file_exists("../uploads/books/" . $book['image'])): ?>
                        <div class="current-image">
                            <img src="../uploads/books/<?php echo $book['image']; ?>" alt="Current image">
                            <div>
                                <i class="fas fa-info-circle" style="color: var(--wine);"></i>
                                <p>Gambar saat ini</p>
                                <small>Upload gambar baru jika ingin mengganti</small>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                    <div class="file-hint">
                        <i class="fas fa-info-circle me-1"></i> Format: JPG, PNG, GIF, WEBP. Maksimal 2MB.
                        <?php if(!$is_edit): ?>Wajib diisi untuk buku baru.<?php endif; ?>
                    </div>
                </div>
                
                <!-- Deskripsi -->
                <div class="mb-4">
                    <label class="form-label"><i class="fas fa-align-left me-1" style="color: var(--wine);"></i> Deskripsi</label>
                    <textarea name="description" class="form-control" rows="4" placeholder="Sinopsis atau deskripsi buku"><?php echo $book ? htmlspecialchars($book['description']) : ''; ?></textarea>
                </div>
                
                <hr>
                
                <!-- Tombol -->
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> <?php echo $is_edit ? 'Update Buku' : 'Simpan Buku'; ?>
                    </button>
                    <a href="books.php" class="btn btn-secondary">
                        <i class="fas fa-times me-1"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>