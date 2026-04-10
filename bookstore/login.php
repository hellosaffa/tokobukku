<?php
require_once 'config.php';

if(isset($_SESSION['user_id'])) {
    if($_SESSION['role'] == 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = md5($_POST['password']);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch();
    
    if($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        if($user['role'] == 'admin') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: index.php");
        }
        exit();
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Gramedia</title>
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

        /* Login Card */
        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 20px;
            box-shadow: 0 15px 30px -10px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 300px;
            overflow: hidden;
            position: relative;
        }

        /* Card Header */
        .card-header {
            background: linear-gradient(135deg, #9a3b3b, #c08261);
            padding: 16px 16px;
            text-align: center;
        }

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

        .card-header h1 {
            color: white;
            font-size: 18px;
            margin-bottom: 2px;
        }

        .card-header p {
            color: rgba(255, 255, 255, 0.85);
            font-size: 10px;
        }

        /* Card Body */
        .card-body {
            padding: 16px;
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

        /* Button */
        .btn-login {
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

        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(154, 59, 59, 0.3);
        }

        /* Error Message */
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

        /* Register Link */
        .register-link {
            text-align: center;
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px solid #e7e5e4;
        }

        .register-link p {
            font-size: 10px;
            color: #78716c;
        }

        .register-link a {
            color: #9a3b3b;
            text-decoration: none;
            font-weight: 700;
        }

        .register-link a:hover {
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
    <div class="login-card">
        <a href="index.php" class="back-btn">
            <i class="fas fa-home"></i>
        </a>

        <div class="card-header">
            <div class="logo-icon">
                <i class="fas fa-book-open"></i>
            </div>
            <h1>Masuk</h1>
            <p>Booklore</p>
        </div>
        <div class="card-body">
            <?php if($error): ?>
                <div class="error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" name="username" placeholder="Masukkan username" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="password" id="password" placeholder="Masukkan password" required>
                        <i class="fas fa-eye-slash password-toggle" id="togglePassword"></i>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-arrow-right-to-bracket"></i> Masuk
                </button>
            </form>

            <div class="register-link">
                <p>Belum punya akun? <a href="register.php">Daftar</a></p>
            </div>
        </div>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');

        togglePassword.addEventListener('click', function() {
            const type = password.type === 'password' ? 'text' : 'password';
            password.type = type;
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>