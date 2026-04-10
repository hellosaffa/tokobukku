<?php
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Update status via GET
if(isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $status = $_GET['action'];

    $allowed = ['processing', 'shipped', 'delivered', 'cancelled'];

    if(in_array($status, $allowed)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);

        header("Location: orders.php?msg=updated");
        exit();
    }
}

$orders = $pdo->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.order_date DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan - Booklore Admin</title>
    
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
            padding: 0.3rem 0.8rem;
            border-radius: 6px;
            font-size: 0.7rem;
            color: white;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary:hover {
            background: var(--wine-dark);
        }

        .btn-danger {
            background: var(--danger);
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 6px;
            font-size: 0.7rem;
            color: white;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-danger:hover {
            background: #b33c2e;
        }

        .btn-info {
            background: var(--info);
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 6px;
            font-size: 0.7rem;
            color: white;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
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

        /* Status Badge */
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending { background: #fef3c7; color: #92400e; }
        .status-processing { background: #dbeafe; color: #1e40af; }
        .status-shipped { background: #dbeafe; color: #1e40af; }
        .status-delivered { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        .alert-custom {
            padding: 0.75rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            font-size: 0.8rem;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
        }

        .action-buttons {
            display: flex;
            gap: 0.25rem;
            flex-wrap: wrap;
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
            .table-custom {
                min-width: 800px;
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
        <a href="orders.php" class="nav-link active"><i class="fas fa-shopping-cart"></i> Pesanan</a>
        <a href="messages.php" class="nav-link"><i class="fas fa-envelope"></i> Pesan Masuk</a>
        <hr style="border-color: rgba(255,255,255,0.2); margin: 1rem 0;">
        <a href="../index.php" class="nav-link"><i class="fas fa-store"></i> Lihat Toko</a>
    </nav>
</div>

<div class="main-content">
    <div class="header">
        <div>
            <h4 class="mb-0">Manajemen Pesanan</h4>
            <small class="text-muted">Kelola status pesanan customer</small>
        </div>
        <div class="d-flex align-items-center gap-3 mt-2 mt-sm-0">
            <span><i class="fas fa-user-circle text-secondary"></i> <?php echo $_SESSION['username']; ?></span>
            <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
        </div>
    </div>

    <?php if(isset($_GET['msg'])): ?>
        <div class="alert-custom alert-success">
            <i class="fas fa-check-circle me-2"></i> Status pesanan berhasil diupdate!
        </div>
    <?php endif; ?>

    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-list me-2" style="color: var(--wine);"></i> Daftar Pesanan
        </div>
        
        <div class="table-responsive">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Tgl Order</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status</th>
                        <th>Bukti</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($orders as $order): ?>
                        <tr>
                            <td><strong>#<?php echo $order['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($order['username']); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></td>
                            <td>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                            <td>
                                <?php if($order['payment_method'] == 'cash_on_delivery'): ?>
                                    <span class="status-badge" style="background:#d1fae5; color:#065f46;">
                                        <i class="fas fa-money-bill-wave"></i> COD
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge" style="background:#dbeafe; color:#1e40af;">
                                        <i class="fas fa-qrcode"></i> QRIS
                                    </span>
                                <?php endif; ?>
                             </div>
                            <td style="white-space: nowrap;">
                                <?php
                                $status = $order['status'];
                                $badge = [
                                    'pending' => 'status-pending',
                                    'processing' => 'status-processing',
                                    'shipped' => 'status-shipped',
                                    'delivered' => 'status-delivered',
                                    'cancelled' => 'status-cancelled'
                                ];
                                ?>
                                <span class="status-badge <?php echo $badge[$status]; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                             </div>
                            <td>
                                <?php if(!empty($order['payment_proof'])): ?>
                                    <a href="../uploads/payment/<?php echo $order['payment_proof']; ?>" target="_blank" class="btn-info">
                                        <i class="fas fa-image"></i> Lihat
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.7rem;">Tidak ada</span>
                                <?php endif; ?>
                             </div>
                            <td class="action-buttons">
                                <!-- Action buttons berdasarkan status -->
                                <?php if($status == 'pending'): ?>
                                    <a href="?action=processing&id=<?php echo $order['id']; ?>" class="btn-primary" onclick="return confirm('Proses pesanan ini?')">
                                        <i class="fas fa-play"></i> Proses
                                    </a>
                                <?php elseif($status == 'processing'): ?>
                                    <a href="?action=shipped&id=<?php echo $order['id']; ?>" class="btn-primary" onclick="return confirm('Kirim pesanan ini?')">
                                        <i class="fas fa-truck"></i> Kirim
                                    </a>
                                <?php elseif($status == 'shipped'): ?>
                                    <a href="?action=delivered&id=<?php echo $order['id']; ?>" class="btn-primary" onclick="return confirm('Selesaikan pesanan ini?')">
                                        <i class="fas fa-check-circle"></i> Selesai
                                    </a>
                                <?php endif; ?>

                                <!-- Cancel button (kecuali delivered/cancelled) -->
                                <?php if($status != 'delivered' && $status != 'cancelled'): ?>
                                    <a href="?action=cancelled&id=<?php echo $order['id']; ?>" class="btn-danger" onclick="return confirm('Batalkan pesanan ini?')">
                                        <i class="fas fa-times"></i> Batal
                                    </a>
                                <?php endif; ?>

                                <!-- Detail button -->
                                <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn-info">
                                    <i class="fas fa-eye"></i> Detail
                                </a>
                             </div>
                         </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>