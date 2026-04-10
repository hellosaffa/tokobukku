<?php
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$order_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT o.*, u.username, u.email, u.phone FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if(!$order) header("Location: orders.php");

$stmt = $pdo->prepare("SELECT oi.*, b.title, b.author FROM order_items oi JOIN books b ON oi.book_id = b.id WHERE oi.order_id = ?");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?php echo $order_id; ?> - Booklore Admin</title>
    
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
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .header h4 {
            margin: 0;
            color: var(--charcoal);
        }

        /* Section Card */
        .section-card {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            border: 1px solid var(--border);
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
            padding: 0.4rem 1rem;
            border-radius: 8px;
            font-size: 0.75rem;
            color: white;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary:hover {
            background: var(--wine-dark);
        }

        .btn-secondary {
            background: var(--cream);
            border: none;
            padding: 0.4rem 1rem;
            border-radius: 8px;
            font-size: 0.75rem;
            color: var(--charcoal);
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-secondary:hover {
            background: var(--sand);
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

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
        }

        .info-item {
            background: var(--paper);
            padding: 0.75rem;
            border-radius: 10px;
            border: 1px solid var(--border);
        }

        .info-label {
            font-weight: 600;
            font-size: 0.7rem;
            color: var(--stone);
            margin-bottom: 0.25rem;
        }

        .info-value {
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--charcoal);
        }

        /* Status Badge */
        .status-badge {
            padding: 0.25rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending { background: #fef3c7; color: #92400e; }
        .status-processing { background: #dbeafe; color: #1e40af; }
        .status-shipped { background: #dbeafe; color: #1e40af; }
        .status-delivered { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        /* Table */
        .table-custom {
            margin: 0;
            width: 100%;
            border-collapse: collapse;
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
            border-bottom: 1px solid var(--border);
        }

        .total-amount {
            text-align: right;
            font-size: 1rem;
            font-weight: 700;
            color: var(--wine);
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
        }

        .address-box {
            background: var(--paper);
            padding: 0.75rem;
            border-radius: 10px;
            border: 1px solid var(--border);
            line-height: 1.5;
            font-size: 0.8rem;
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
            .info-grid {
                grid-template-columns: 1fr;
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
        <a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="categories.php" class="nav-link"><i class="fas fa-tags"></i> Kategori Buku</a>
        <a href="books.php" class="nav-link"><i class="fas fa-book"></i> Data Buku</a>
        <a href="users.php" class="nav-link"><i class="fas fa-users"></i> Data User</a>
        <a href="orders.php" class="nav-link"><i class="fas fa-shopping-cart"></i> Pesanan</a>
        <a href="messages.php" class="nav-link"><i class="fas fa-envelope"></i> Pesan Masuk</a>
        <hr style="border-color: rgba(255,255,255,0.2); margin: 1rem 0;">
        <a href="../index.php" class="nav-link"><i class="fas fa-store"></i> Lihat Toko</a>
    </nav>
</div>

<div class="main-content">
    <!-- Header -->
    <div class="header">
        <div>
            <h4 class="mb-0">Detail Pesanan #<?php echo $order_id; ?></h4>
            <small class="text-muted">Informasi lengkap pesanan customer</small>
        </div>
        <div class="d-flex align-items-center gap-3 mt-2 mt-sm-0">
            <span><i class="fas fa-user-circle text-secondary"></i> <?php echo $_SESSION['username']; ?></span>
            <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
        </div>
    </div>

    <!-- Tombol Kembali -->
    <div style="margin-bottom: 1rem;">
        <a href="orders.php" class="btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Pesanan
        </a>
    </div>

    <!-- Informasi Pemesan -->
    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-user-circle me-2" style="color: var(--wine);"></i> Informasi Pemesan
        </div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label"><i class="fas fa-user"></i> Customer</div>
                <div class="info-value"><?php echo htmlspecialchars($order['username']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-envelope"></i> Email</div>
                <div class="info-value"><?php echo htmlspecialchars($order['email']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-phone"></i> Telepon</div>
                <div class="info-value"><?php echo htmlspecialchars($order['phone'] ?? '-'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-calendar"></i> Tanggal Order</div>
                <div class="info-value"><?php echo date('d F Y H:i', strtotime($order['order_date'])); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-tag"></i> Status</div>
                <div class="info-value">
                    <span class="status-badge status-<?php echo $order['status']; ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-credit-card"></i> Metode Pembayaran</div>
                <div class="info-value">
                    <?php if($order['payment_method'] == 'cash_on_delivery'): ?>
                        <i class="fas fa-money-bill-wave"></i> Bayar di Tempat (COD)
                    <?php else: ?>
                        <i class="fas fa-qrcode"></i> QRIS
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Alamat Pengiriman -->
    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-map-marker-alt me-2" style="color: var(--wine);"></i> Alamat Pengiriman
        </div>
        <div class="address-box">
            <i class="fas fa-location-dot me-1" style="color: var(--wine);"></i>
            <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?>
        </div>
        <?php if($order['notes']): ?>
            <div class="address-box" style="margin-top: 0.75rem; background: var(--cream);">
                <strong><i class="fas fa-sticky-note me-1"></i> Catatan:</strong><br>
                <?php echo htmlspecialchars($order['notes']); ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Item Pesanan -->
    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-box me-2" style="color: var(--wine);"></i> Item Pesanan
        </div>
        
        <div class="table-responsive">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Buku</th>
                        <th>Penulis</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($items as $item): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($item['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($item['author']); ?></td>
                            <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                            <td><?php echo $item['quantity']; ?> x</div>
                            <td class="fw-semibold" style="color: var(--wine);">
                                Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="total-amount">
            Total Pesanan: Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?>
        </div>
    </div>
                    </div>
</div>
</body>
</html>