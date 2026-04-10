<?php
require_once 'config.php';

$error = '';      // Variabel untuk menyimpan pesan error
$success = '';    // Variabel untuk menyimpan pesan sukses

// ==================== PROSES REGISTRASI ====================
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = md5($_POST['password']);  // CATATAN: MD5 tidak aman untuk production
    
    // --- VALIDASI INPUT ---
    if(!isset($_POST['terms'])) {
        $error = "Anda harus menyetujui syarat dan ketentuan!";
    } elseif($_POST['password'] != $_POST['confirm_password']) {
        $error = "Password tidak cocok!";
    } elseif(strlen($_POST['password']) < 6) {
        $error = "Password minimal 6 karakter!";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } else {
        // --- SIMPAN KE DATABASE ---
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'customer')");
            $stmt->execute([$username, $email, $password]);
            
            // Redirect ke login.php setelah sukses
            header("Location: login.php?success=Registrasi berhasil! Silakan login.");
            exit();
        } catch(PDOException $e) {
            // Cek error duplicate entry (username/email sudah terdaftar)
            $error = strpos($e->getMessage(), 'Duplicate') ? "Username atau email sudah terdaftar!" : "Terjadi kesalahan!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | Booklore</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F2ECBE;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        /* Register Card */
        .register-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 20px;
            box-shadow: 0 15px 30px -10px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
            overflow: hidden;
            position: relative;
        }

        /* Card */
        .card-header {
            background: linear-gradient(135deg, #9a3b3b, #c08261);
            padding: 16px 16px;
            text-align: center;
        }

        .card-header h1 {
            color: white;
            font-size: 18px;
            margin-bottom: 2px;
        }

        .card-header p {
            color: rgba(255, 255, 255, 0.85);
            font-size: 10px;
        }

        .card-body {
            padding: 16px;
        }

        /* Logo */
        .logo-icon {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px;
        }

        .logo-icon i {
            font-size: 20px;
            color: white;
        }

        /* Form Group */
        .form-group {
            margin-bottom: 12px;
        }

        .form-group label {
            display: block;
            margin-bottom: 4px;
            font-weight: 600;
            font-size: 10px;
            color: #2c2b28;
        }

        .input-group {
            position: relative;
        }

        .input-group i.input-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #78716c;
            font-size: 10px;
        }

        .form-group input {
            width: 100%;
            padding: 8px 10px 8px 32px;
            border: 1.5px solid #e7e5e4;
            border-radius: 10px;
            font-size: 11px;
            font-family: inherit;
            background: #fefaf5;
        }

        .form-group input:focus {
            outline: none;
            border-color: #9a3b3b;
            box-shadow: 0 0 0 2px rgba(154, 59, 59, 0.08);
        }

        .form-group input::placeholder {
            color: #78716c;
            font-size: 10px;
        }

        /* Password Toggle */
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #78716c;
            font-size: 10px;
        }

        .password-toggle:hover {
            color: #9a3b3b;
        }

        /* Checkbox */
        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            margin: 12px 0;
        }

        .checkbox-group input[type="checkbox"] {
            width: 12px;
            height: 12px;
            margin-top: 2px;
            cursor: pointer;
            accent-color: #9a3b3b;
        }

        .checkbox-group label {
            font-size: 9px;
            color: #78716c;
            line-height: 1.3;
            cursor: pointer;
        }

        .checkbox-group a {
            color: #9a3b3b;
            text-decoration: none;
            font-weight: 600;
        }

        .checkbox-group a:hover {
            text-decoration: underline;
        }

        /* Button */
        .btn-register {
            width: 100%;
            padding: 8px;
            background: linear-gradient(135deg, #9a3b3b, #c08261);
            color: white;
            border: none;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-register:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(154, 59, 59, 0.3);
        }

        /* eror duplicate */
        .error {
            background: rgba(196, 75, 60, 0.1);
            border-left: 3px solid #c44b3c;
            color: #c44b3c;
            padding: 8px 10px;
            border-radius: 8px;
            margin-bottom: 12px;
            font-size: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Login Link */
        .login-link {
            text-align: center;
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px solid #e7e5e4;
        }

        .login-link p {
            font-size: 10px;
            color: #78716c;
        }

        .login-link a {
            color: #9a3b3b;
            text-decoration: none;
            font-weight: 700;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        /* Back Button */
        .back-btn {
            position: absolute;
            top: 12px;
            left: 12px;
            background: rgba(255, 255, 255, 0.2);
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            z-index: 10;
            font-size: 12px;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.35);
        }
    </style>
</head>
<body>
    <div class="register-card">
        <!-- Tombol Kembali ke Beranda -->
        <a href="index.php" class="back-btn">
            <i class="fas fa-home"></i>
        </a>

        <!-- Header Card -->
        <div class="card-header">
            <div class="logo-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <h1>Daftar Akun</h1>
            <p>Booklore</p>
        </div>

        <!-- Body Card -->
        <div class="card-body">

            <!-- Tampilkan Pesan Error Jika Ada -->
            <?php if($error): ?>
                <div class="error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <!-- FORM REGISTRASI -->
            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" name="username" placeholder="Masukkan username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                </div>

                <!-- Input Email -->
                <div class="form-group">
                    <label>Email</label>
                    <div class="input-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" name="email" placeholder="Masukkan email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>

                <!-- Input Password -->
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="password" id="password" placeholder="Minimal 6 karakter" required>
                        <i class="fas fa-eye-slash password-toggle" id="togglePassword"></i>
                    </div>
                </div>

                <!-- Input Konfirmasi Password -->
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <div class="input-group">
                        <i class="fas fa-check-circle input-icon"></i>
                        <input type="password" name="confirm_password" id="confirm_password" placeholder="Ulangi password" required>
                        <i class="fas fa-eye-slash password-toggle" id="toggleConfirmPassword"></i>
                    </div>
                </div>

                <!-- Checkbox Syarat & Ketentuan -->
                <div class="checkbox-group">
                    <input type="checkbox" name="terms" id="terms" required>
                    <label for="terms">
                        Saya menyetujui <a href="#">Syarat & Ketentuan</a>
                    </label>
                </div>

                <!-- Tombol Submit -->
                <button type="submit" class="btn-register">
                    <i class="fas fa-user-check"></i> Daftar
                </button>
            </form>

            <!-- Link Login -->
            <div class="login-link">
                <p>Sudah punya akun? <a href="login.php">Masuk</a></p>
            </div>
        </div>
    </div>

    
    <script>
        // Toggle untuk field Password
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');

        togglePassword.addEventListener('click', function() {
            const type = password.type === 'password' ? 'text' : 'password';
            password.type = type;
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        // Toggle untuk field Konfirmasi Password
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const confirmPassword = document.getElementById('confirm_password');

        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPassword.type === 'password' ? 'text' : 'password';
            confirmPassword.type = type;
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>