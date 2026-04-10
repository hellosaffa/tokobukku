<?php
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
$total_customers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM books");
$total_books = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
$total_orders = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM messages WHERE status = 'unread'");
$unread_messages = $stmt->fetch()['total'];

// Get recent orders
$stmt = $pdo->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.order_date DESC LIMIT 5");
$recent_orders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Booklore</title>
    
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
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
        }

        .sidebar .nav-link i {
            width: 24px;
            margin-right: 10px;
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

        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            border: 1px solid #e7e5e4;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(154,59,59,0.1);
            border-color: var(--terracotta);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-icon.customers { background: #fee2e2; color: var(--wine); }
        .stat-icon.books { background: #fef3c7; color: #d97706; }
        .stat-icon.orders { background: #d1fae5; color: #059669; }
        .stat-icon.messages { background: #dbeafe; color: #2563eb; }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--charcoal);
        }

        .stat-label {
            font-size: 0.75rem;
            color: var(--stone);
        }

        /* Menu Cards */
        .menu-card {
            background: var(--cream);
            border-radius: 16px;
            padding: 1.2rem;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s;
            border: 1px solid var(--sand);
            display: block;
        }

        .menu-card:hover {
            transform: translateY(-3px);
            background: var(--sand);
            border-color: var(--wine);
        }

        .menu-card i {
            font-size: 2rem;
            color: var(--wine);
            margin-bottom: 0.5rem;
        }

        .menu-card h5 {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--charcoal);
            margin: 0.5rem 0 0.2rem;
        }

        .menu-card p {
            font-size: 0.7rem;
            color: var(--stone);
            margin: 0;
        }

        /* Section */
        .section-card {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            border: 1px solid #e7e5e4;
        }

        .section-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--cream);
        }

        /* Tables */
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

        .status-badge {
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending { background: #fef3c7; color: #92400e; }
        .status-paid { background: #d1fae5; color: #065f46; }
        .status-shipped { background: #dbeafe; color: #1e40af; }
        .status-delivered { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        .btn-sm-custom {
            padding: 0.2rem 0.6rem;
            font-size: 0.7rem;
            border-radius: 6px;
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
        <a href="dashboard.php" class="nav-link active">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="categories.php" class="nav-link">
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
    <!-- Header -->
     <div class="main-content">
    <div class="header d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0">Pesan Masuk</h4>
            <small class="text-muted">Balas pesan dari customer</small>
        </div>
        <div class="d-flex align-items-center gap-3 mt-2 mt-sm-0">
            <span><i class="fas fa-user-circle text-secondary"></i> <?php echo $_SESSION['username']; ?></span>
            <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-value"><?php echo $total_customers; ?></div>
                    <div class="stat-label">Total Customer</div>
                </div>
                <div class="stat-icon customers">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-value"><?php echo $total_books; ?></div>
                    <div class="stat-label">Total Buku</div>
                </div>
                <div class="stat-icon books">
                    <i class="fas fa-book"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-value"><?php echo $total_orders; ?></div>
                    <div class="stat-label">Total Pesanan</div>
                </div>
                <div class="stat-icon orders">
                    <i class="fas fa-shopping-cart"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-value"><?php echo $unread_messages; ?></div>
                    <div class="stat-label">Pesan Belum Dibaca</div>
                </div>
                <div class="stat-icon messages">
                    <i class="fas fa-envelope"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Menu Manajemen -->
    <div class="section-card mb-4">
        <div class="section-title">
            <i class="fas fa-cog me-2" style="color: var(--wine);"></i> Menu Manajemen
        </div>
        <div class="row g-3">
            <div class="col-md-2 col-4">
                <a href="categories.php" class="menu-card">
                    <i class="fas fa-tags"></i>
                    <h5>Kategori</h5>
                    <p>Kelola kategori</p>
                </a>
            </div>
            <div class="col-md-2 col-4">
                <a href="books.php" class="menu-card">
                    <i class="fas fa-book"></i>
                    <h5>Buku</h5>
                    <p>Tambah/edit buku</p>
                </a>
            </div>
            <div class="col-md-2 col-4">
                <a href="users.php" class="menu-card">
                    <i class="fas fa-users"></i>
                    <h5>User</h5>
                    <p>Data customer</p>
                </a>
            </div>
            <div class="col-md-2 col-4">
                <a href="orders.php" class="menu-card">
                    <i class="fas fa-shopping-cart"></i>
                    <h5>Pesanan</h5>
                    <p>Kelola pesanan</p>
                </a>
            </div>
            <div class="col-md-2 col-4">
                <a href="messages.php" class="menu-card">
                    <i class="fas fa-envelope"></i>
                    <h5>Pesan</h5>
                    <p>Balas pesan</p>
                </a>
            </div>
        </div>
    </div>

    <!-- Pesanan Terbaru -->
    <div class="section-card">
        <div class="section-title d-flex justify-content-between align-items-center">
            <span><i class="fas fa-clock me-2" style="color: var(--wine);"></i> Pesanan Terbaru</span>
            <a href="orders.php" class="btn btn-sm" style="background: var(--cream); color: var(--wine);">Lihat Semua <i class="fas fa-arrow-right ms-1"></i></a>
        </div>
        
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($recent_orders)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada pesanan</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($recent_orders as $order): ?>
                        <tr>
                            <td><span class="fw-semibold">#<?php echo $order['id']; ?></span></td>
                            <td><?php echo htmlspecialchars($order['username']); ?></td>
                            <td><small><?php echo date('d/m/Y', strtotime($order['order_date'])); ?></small></td>
                            <td>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm-custom">
                                    <i class="fas fa-eye"></i> Detail
                                </a>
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
</body>
</html>