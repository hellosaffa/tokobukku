<?php
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil semua user (kecuali admin)
$stmt = $pdo->query("SELECT * FROM users WHERE role = 'customer' ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data User - Booklore Admin</title>
    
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
            --info: #3b82f6;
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
            border: 1px solid var(--border);
        }

        /* Section Card */
        .section-card {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            border: 1px solid var(--border);
        }

        .section-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--cream);
        }

        /* Buttons */
        .btn-info {
            background: var(--info);
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 8px;
            font-size: 0.7rem;
            color: white;
        }

        .btn-info:hover {
            background: #2563eb;
        }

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

        /* Modal */
        .modal-custom .modal-content {
            border-radius: 16px;
            border: 1px solid var(--border);
        }

        .modal-custom .modal-header {
            background: var(--wine);
            color: white;
            border-radius: 16px 16px 0 0;
            border-bottom: none;
        }

        .modal-custom .modal-header .btn-close {
            background: white;
            border-radius: 50%;
            opacity: 1;
        }

        .modal-custom .modal-title {
            font-size: 1rem;
            font-weight: 600;
        }

        .info-row {
            display: flex;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border);
        }

        .info-label {
            width: 130px;
            font-weight: 600;
            color: var(--charcoal);
        }

        .info-value {
            flex: 1;
            color: var(--stone);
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
        <a href="books.php" class="nav-link">
            <i class="fas fa-book"></i> Data Buku
        </a>
        <a href="users.php" class="nav-link active">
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
            <h4 class="mb-0">Manajemen Data Customer</h4>
            <small class="text-muted">Lihat detail informasi customer</small>
        </div>
        <div class="d-flex align-items-center gap-3 mt-2 mt-sm-0">
            <span><i class="fas fa-user-circle text-secondary"></i> <?php echo $_SESSION['username']; ?></span>
            <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
        </div>
    </div>

    <!-- Tabel Customer -->
    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-list me-2" style="color: var(--wine);"></i> Daftar Customer
        </div>
        
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>No Telepon</th>
                        <th>Alamat</th>
                        <th>Tanggal Daftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($users)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-user-slash me-2"></i> Belum ada customer yang terdaftar
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($users as $user): ?>
                            <tr>
                                <td><span class="fw-semibold"><?php echo $user['id']; ?></span></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['fullname'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></td>
                                <td style="max-width: 200px;">
                                    <?php 
                                    $address = htmlspecialchars($user['address'] ?? '-');
                                    echo strlen($address) > 50 ? substr($address, 0, 50) . '...' : $address;
                                    ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-info btn-sm-custom" onclick="detailUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo htmlspecialchars($user['fullname'] ?? ''); ?>', '<?php echo htmlspecialchars($user['email']); ?>', '<?php echo htmlspecialchars($user['phone'] ?? ''); ?>', '<?php echo htmlspecialchars(addslashes($user['address'] ?? '')); ?>', '<?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?>')">
                                        <i class="fas fa-eye"></i> Lihat Detail
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Detail User (Bootstrap 5) -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalLabel">
                    <i class="fas fa-user-circle me-2"></i> Detail Customer
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="info-row">
                    <div class="info-label"><i class="fas fa-id-card me-2"></i> ID User</div>
                    <div class="info-value" id="detail_id">-</div>
                </div>
                <div class="info-row">
                    <div class="info-label"><i class="fas fa-user me-2"></i> Username</div>
                    <div class="info-value" id="detail_username">-</div>
                </div>
                <div class="info-row">
                    <div class="info-label"><i class="fas fa-user-tag me-2"></i> Nama Lengkap</div>
                    <div class="info-value" id="detail_fullname">-</div>
                </div>
                <div class="info-row">
                    <div class="info-label"><i class="fas fa-envelope me-2"></i> Email</div>
                    <div class="info-value" id="detail_email">-</div>
                </div>
                <div class="info-row">
                    <div class="info-label"><i class="fas fa-phone me-2"></i> No Telepon</div>
                    <div class="info-value" id="detail_phone">-</div>
                </div>
                <div class="info-row">
                    <div class="info-label"><i class="fas fa-location-dot me-2"></i> Alamat</div>
                    <div class="info-value" id="detail_address">-</div>
                </div>
                <div class="info-row">
                    <div class="info-label"><i class="fas fa-calendar me-2"></i> Tanggal Daftar</div>
                    <div class="info-value" id="detail_created">-</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    let detailModal = null;
    
    function detailUser(id, username, fullname, email, phone, address, created_at) {
        document.getElementById('detail_id').innerHTML = '<strong>#' + id + '</strong>';
        document.getElementById('detail_username').innerHTML = username;
        document.getElementById('detail_fullname').innerHTML = fullname || '-';
        document.getElementById('detail_email').innerHTML = email;
        document.getElementById('detail_phone').innerHTML = phone || '-';
        document.getElementById('detail_address').innerHTML = address || '-';
        document.getElementById('detail_created').innerHTML = created_at;
        
        if (!detailModal) {
            detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
        }
        detailModal.show();
    }
</script>
</body>
</html>