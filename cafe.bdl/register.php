<?php
require_once "config.php";

// Jika sudah login, redirect berdasarkan role
if (isLoggedIn()) {
    redirectByRole();
}

$conn = getConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $nama_lengkap = trim($_POST['nama_lengkap']);
    
    // Validasi
    if (empty($username) || empty($password) || empty($nama_lengkap)) {
        $error = "Username, password, dan nama lengkap wajib diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "Password dan konfirmasi password tidak sama!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        // Cek apakah username sudah ada
        $check_query = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");
        if (mysqli_num_rows($check_query) > 0) {
            $error = "Username sudah digunakan!";
        } else {
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user sebagai customer
            $stmt = $conn->prepare("INSERT INTO users (username, password_hash, nama_lengkap, role) VALUES (?, ?, ?, 'customer')");
            $stmt->bind_param("sss", $username, $password_hash, $nama_lengkap);
            
            if ($stmt->execute()) {
                $success = "Pendaftaran berhasil! Silakan login.";
                // Redirect ke login setelah 3 detik
                header("refresh:3;url=login.php");
            } else {
                $error = "Gagal mendaftar: " . $conn->error;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun | Cafe POS System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #FDFCFB 0%, #F5F1EB 100%);
            padding: 20px;
        }
        
        .auth-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 50px;
            width: 100%;
            max-width: 500px;
            box-shadow: var(--shadow-xl);
            border: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .auth-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .auth-logo-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: var(--primary-dark);
        }
        
        .auth-logo-text {
            font-size: 28px;
            font-weight: 800;
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .auth-subtitle {
            color: var(--neutral-light);
            font-size: 14px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        
        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--primary-dark);
            font-size: 14px;
        }
        
        .form-control {
            padding: 15px 20px;
            border: 2px solid rgba(212, 175, 55, 0.2);
            border-radius: var(--radius-md);
            font-size: 16px;
            transition: all var(--transition-fast);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--gold-main);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2);
        }
        
        .auth-actions {
            margin-top: 30px;
        }
        
        .btn-auth {
            width: 100%;
            padding: 18px;
            font-size: 16px;
            font-weight: 700;
            border-radius: var(--radius-md);
            border: none;
            cursor: pointer;
            transition: all var(--transition-normal);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-auth-primary {
            background: var(--gradient-gold);
            color: var(--primary-dark);
        }
        
        .btn-auth-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .btn-auth-secondary {
            background: rgba(212, 175, 55, 0.1);
            color: var(--primary-main);
            border: 2px solid rgba(212, 175, 55, 0.3);
            margin-top: 15px;
        }
        
        .btn-auth-secondary:hover {
            background: rgba(212, 175, 55, 0.2);
        }
        
        .auth-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
            color: var(--neutral-light);
            font-size: 14px;
        }
        
        .auth-footer a {
            color: var(--gold-main);
            text-decoration: none;
            font-weight: 600;
        }
        
        .auth-footer a:hover {
            text-decoration: underline;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: rgba(46, 125, 50, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        .alert-error {
            background: rgba(211, 47, 47, 0.1);
            color: var(--error);
            border-left: 4px solid var(--error);
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <div class="auth-logo-icon">
                        <i class="fas fa-coffee"></i>
                    </div>
                    <div class="auth-logo-text">CafePOS</div>
                </div>
                <div class="auth-subtitle">Premium Customer Registration</div>
                <h1 style="color: var(--primary-dark); margin-top: 20px; font-size: 24px;">Buat Akun Customer</h1>
                <p style="color: var(--neutral-light); margin-top: 10px;">Daftar untuk melihat riwayat transaksi Anda</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="auth-form">
                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user"></i> Username
                    </label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-control" 
                           required 
                           placeholder="Masukkan username">
                </div>
                
                <div class="form-group">
                    <label for="nama_lengkap" class="form-label">
                        <i class="fas fa-id-card"></i> Nama Lengkap
                    </label>
                    <input type="text" 
                           id="nama_lengkap" 
                           name="nama_lengkap" 
                           class="form-control" 
                           required 
                           placeholder="Masukkan nama lengkap">
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope"></i> Email (Opsional)
                    </label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           class="form-control" 
                           placeholder="Masukkan email">
                </div>
                
                <div class="form-group">
                    <label for="telepon" class="form-label">
                        <i class="fas fa-phone"></i> No. Telepon (Opsional)
                    </label>
                    <input type="tel" 
                           id="telepon" 
                           name="telepon" 
                           class="form-control" 
                           placeholder="Masukkan nomor telepon">
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-control" 
                           required 
                           placeholder="Minimal 6 karakter">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="form-label">
                        <i class="fas fa-lock"></i> Konfirmasi Password
                    </label>
                    <input type="password" 
                           id="confirm_password" 
                           name="confirm_password" 
                           class="form-control" 
                           required 
                           placeholder="Ulangi password">
                </div>
                
                <div class="auth-actions">
                    <button type="submit" name="register" class="btn-auth btn-auth-primary">
                        <i class="fas fa-user-plus"></i> Daftar Sekarang
                    </button>
                    
                    <a href="login.php" class="btn-auth btn-auth-secondary">
                        <i class="fas fa-sign-in-alt"></i> Sudah Punya Akun? Login
                    </a>
                </div>
            </form>
            
            <div class="auth-footer">
                <p>© <?= date('Y') ?> Cafe POS System - All rights reserved</p>
                <p style="margin-top: 10px;">
                    Dengan mendaftar, Anda menyetujui <a href="#">Syarat & Ketentuan</a> kami
                </p>
            </div>
        </div>
    </div>
</body>
</html>