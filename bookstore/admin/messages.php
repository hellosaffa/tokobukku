<?php
require_once '../config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Proses balas pesan
if(isset($_POST['reply'])) {
    $message_id = $_POST['message_id'];
    $reply_text = $_POST['reply_text'];
    
    if(empty($reply_text)) {
        $error = "Balasan tidak boleh kosong!";
    } else {
        $sql = "UPDATE messages SET admin_reply = '$reply_text', status = 'replied', replied_at = NOW() WHERE id = $message_id";
        $result = $pdo->exec($sql);
        
        if($result) {
            header("Location: messages.php?success=1");
            exit();
        } else {
            $error = "Gagal mengirim balasan. Silakan coba lagi.";
        }
    }
}

// Tandai sudah dibaca
if(isset($_GET['read'])) {
    $id = $_GET['read'];
    $pdo->exec("UPDATE messages SET status = 'read' WHERE id = $id");
    header("Location: messages.php");
    exit();
}

// Ambil semua pesan
$messages = $pdo->query("SELECT * FROM messages ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Masuk - Booklore Admin</title>
    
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
            --success: #10b981;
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
        .btn-primary {
            background: var(--wine);
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 8px;
            font-size: 0.7rem;
            color: white;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: var(--wine-dark);
        }

        .btn-info {
            background: var(--info);
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 8px;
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

        /* Message Item */
        .message-item {
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.2rem;
            margin-bottom: 1rem;
            transition: all 0.2s;
        }

        .message-item:hover {
            border-color: var(--terracotta);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            margin-bottom: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--border);
        }

        .sender-info h4 {
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 0.2rem;
            color: var(--charcoal);
        }

        .sender-info p {
            font-size: 0.7rem;
            color: var(--stone);
            margin: 0;
        }

        .status-badge {
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
        }

        .status-unread { background: #fef3c7; color: #92400e; }
        .status-read { background: #d1fae5; color: #065f46; }
        .status-replied { background: #dbeafe; color: #1e40af; }

        .message-content {
            background: var(--paper);
            padding: 0.75rem;
            border-radius: 10px;
            margin-bottom: 0.75rem;
        }

        .message-content p {
            font-size: 0.8rem;
            line-height: 1.5;
            color: var(--charcoal);
            margin: 0.3rem 0 0;
        }

        .message-meta {
            font-size: 0.65rem;
            color: var(--stone);
            margin-top: 0.5rem;
        }

        .reply-box {
            background: var(--cream);
            padding: 0.75rem;
            border-radius: 10px;
            margin-top: 0.75rem;
        }

        .reply-box label {
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
            display: block;
            color: var(--charcoal);
        }

        .reply-box textarea {
            width: 100%;
            padding: 0.6rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.75rem;
            resize: vertical;
        }

        .reply-box textarea:focus {
            outline: none;
            border-color: var(--wine);
        }

        .admin-reply {
            background: #e0f2fe;
            padding: 0.75rem;
            border-radius: 10px;
            margin-top: 0.75rem;
        }

        .admin-reply p {
            font-size: 0.8rem;
            margin: 0.3rem 0 0;
        }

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

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--stone);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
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
        <a href="users.php" class="nav-link">
            <i class="fas fa-users"></i> Data User
        </a>
        <a href="orders.php" class="nav-link">
            <i class="fas fa-shopping-cart"></i> Pesanan
        </a>
        <a href="messages.php" class="nav-link active">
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
            <h4 class="mb-0">Pesan Masuk</h4>
            <small class="text-muted">Balas pesan dari customer</small>
        </div>
        <div class="d-flex align-items-center gap-3 mt-2 mt-sm-0">
            <span><i class="fas fa-user-circle text-secondary"></i> <?php echo $_SESSION['username']; ?></span>
            <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
        </div>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert-custom alert-success">
            <i class="fas fa-check-circle me-2"></i> Balasan berhasil dikirim!
        </div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert-custom alert-error">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-envelope me-2" style="color: var(--wine);"></i> Daftar Pesan dari Customer
        </div>
        
        <?php if(empty($messages)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>Belum ada pesan masuk</p>
            </div>
        <?php else: ?>
            <?php foreach($messages as $msg): ?>
                <div class="message-item">
                    <div class="message-header">
                        <div class="sender-info">
                            <h4><i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($msg['name'] ?? 'Anonymous'); ?></h4>
                            <p><i class="fas fa-envelope me-1"></i> <?php echo htmlspecialchars($msg['email'] ?? '-'); ?></p>
                            <p><i class="fas fa-tag me-1"></i> <?php echo htmlspecialchars($msg['subject'] ?? 'Umum'); ?></p>
                        </div>
                        <div>
                            <span class="status-badge status-<?php echo $msg['status'] ?? 'unread'; ?>">
                                <?php 
                                    $status = $msg['status'] ?? 'unread';
                                    if($status == 'unread') echo '<i class="fas fa-circle"></i> Belum Dibaca';
                                    elseif($status == 'read') echo '<i class="fas fa-check-circle"></i> Sudah Dibaca';
                                    else echo '<i class="fas fa-reply-all"></i> Sudah Dibalas';
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="message-content">
                        <strong><i class="fas fa-comment"></i> Pesan:</strong>
                        <p><?php echo nl2br(htmlspecialchars($msg['message'] ?? '')); ?></p>
                        <div class="message-meta">
                            <i class="fas fa-clock"></i> Dikirim: <?php echo date('d/m/Y H:i', strtotime($msg['created_at'] ?? 'now')); ?>
                        </div>
                    </div>
                    
                    <?php if(!empty($msg['admin_reply'])): ?>
                        <div class="admin-reply">
                            <strong><i class="fas fa-reply"></i> Balasan Anda:</strong>
                            <p><?php echo nl2br(htmlspecialchars($msg['admin_reply'] ?? '')); ?></p>
                            <div class="message-meta" style="margin-top: 0.3rem;">
                                <i class="fas fa-clock"></i> Dibalas: <?php echo date('d/m/Y H:i', strtotime($msg['replied_at'] ?? 'now')); ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="reply-box">
                            <form method="POST" action="">
                                <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                <label><i class="fas fa-pencil-alt"></i> Balasan:</label>
                                <textarea name="reply_text" rows="3" placeholder="Tulis balasan untuk customer..." required></textarea>
                                <div style="margin-top: 0.75rem; display: flex; gap: 0.5rem;">
                                    <button type="submit" name="reply" class="btn-primary">
                                        <i class="fas fa-paper-plane"></i> Kirim Balasan
                                    </button>
                                    <a href="?read=<?php echo $msg['id']; ?>" class="btn-info">
                                        <i class="fas fa-check"></i> Tandai Dibaca
                                    </a>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Validasi form
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const textarea = this.querySelector('textarea');
            if(textarea && textarea.value.trim() === '') {
                e.preventDefault();
                alert('Balasan tidak boleh kosong!');
                textarea.focus();
            }
        });
    });
</script>
</body>
</html>