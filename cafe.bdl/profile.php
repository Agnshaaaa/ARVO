<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Ambil data user saat ini dengan error handling
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $user_id");
if (!$user_query) {
    die("Error mengambil data user: " . mysqli_error($conn));
}

$user = mysqli_fetch_assoc($user_query);

if (!$user) {
    redirectWithMessage('index.php', 'error', 'User tidak ditemukan!');
}

$error = '';
$success = '';

// Handle form submission untuk update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $telepon = mysqli_real_escape_string($conn, $_POST['telepon'] ?? '');
    
    // Validasi
    if (empty($nama_lengkap) || empty($username)) {
        $error = "Nama lengkap dan username wajib diisi!";
    } else {
        // Cek apakah username sudah digunakan oleh user lain
        $check_username = mysqli_query($conn, 
            "SELECT * FROM user WHERE username = '$username' AND id_user != $user_id"
        );
        
        if (!$check_username) {
            $error = "Error memeriksa username: " . mysqli_error($conn);
        } elseif (mysqli_num_rows($check_username) > 0) {
            $error = "Username sudah digunakan!";
        } else {
            // Update profil
            $stmt = $conn->prepare("UPDATE user SET nama_lengkap = ?, username = ?, email = ?, telepon = ? WHERE id_user = ?");
            if (!$stmt) {
                $error = "Error mempersiapkan query: " . $conn->error;
            } else {
                $stmt->bind_param("ssssi", $nama_lengkap, $username, $email, $telepon, $user_id);
                
                if ($stmt->execute()) {
                    // Update session
                    $_SESSION['nama_lengkap'] = $nama_lengkap;
                    $_SESSION['username'] = $username;
                    
                    $success = "Profil berhasil diperbarui!";
                    // Refresh user data
                    $user_query = mysqli_query($conn, "SELECT * FROM user WHERE id_user = $user_id");
                    $user = mysqli_fetch_assoc($user_query);
                } else {
                    $error = "Gagal memperbarui profil: " . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}

// Handle form submission untuk ganti password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi password
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "Semua field password wajib diisi!";
    } elseif ($new_password !== $confirm_password) {
        $error = "Password baru dan konfirmasi password tidak cocok!";
    } elseif (strlen($new_password) < 6) {
        $error = "Password baru minimal 6 karakter!";
    } else {
        // Verifikasi password saat ini
        if (password_verify($current_password, $user['password'])) {
            // Hash password baru
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE user SET password = ? WHERE id_user = ?");
            if (!$stmt) {
                $error = "Error mempersiapkan query: " . $conn->error;
            } else {
                $stmt->bind_param("si", $hashed_password, $user_id);
                
                if ($stmt->execute()) {
                    $success = "Password berhasil diubah!";
                } else {
                    $error = "Gagal mengubah password: " . $conn->error;
                }
                $stmt->close();
            }
        } else {
            $error = "Password saat ini salah!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | Cafe POS System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <h1><i class="fas fa-user-circle"></i> Profil Saya</h1>
                </div>
                <div class="header-right">
                    <a href="<?= isKasir() ? 'index.php' : 'riwayat_transaksi.php' ?>" class="action-btn action-btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </header>
            
            <!-- Content Container -->
            <div class="content-container">
                <div class="grid-card" style="max-width: 800px; margin: 0 auto;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-user"></i>
                            <h3>Informasi Profil</h3>
                        </div>
                    </div>
                    
                    <!-- Flash Messages -->
                    <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Profile Info Card -->
                    <div class="profile-info-card">
                        <div class="profile-header">
                            <div class="profile-avatar">
                                <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
                            </div>
                            <div class="profile-header-info">
                                <h2><?= htmlspecialchars($user['nama_lengkap']) ?></h2>
                                <p class="profile-role"><?= ucfirst($user['role']) ?></p>
                                <p class="profile-join-date">
                                    <?php if (isset($user['created_at'])): ?>
                                    Bergabung sejak <?= date('d M Y', strtotime($user['created_at'])) ?>
                                    <?php else: ?>
                                    Bergabung sejak <?= date('d M Y') ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Edit Profile Form -->
                    <div class="profile-section">
                        <h3 class="profile-section-title">
                            <i class="fas fa-edit"></i> Edit Profil
                        </h3>
                        
                        <form method="POST" action="" class="form-container">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nama_lengkap" class="form-label">
                                        <i class="fas fa-user"></i> Nama Lengkap
                                    </label>
                                    <input type="text" 
                                           id="nama_lengkap" 
                                           name="nama_lengkap" 
                                           class="form-control" 
                                           value="<?= htmlspecialchars($user['nama_lengkap']) ?>" 
                                           required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="username" class="form-label">
                                        <i class="fas fa-at"></i> Username
                                    </label>
                                    <input type="text" 
                                           id="username" 
                                           name="username" 
                                           class="form-control" 
                                           value="<?= htmlspecialchars($user['username']) ?>" 
                                           required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="email" class="form-label">
                                        <i class="fas fa-envelope"></i> Email
                                    </label>
                                    <input type="email" 
                                           id="email" 
                                           name="email" 
                                           class="form-control" 
                                           value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="telepon" class="form-label">
                                        <i class="fas fa-phone"></i> Telepon
                                    </label>
                                    <input type="text" 
                                           id="telepon" 
                                           name="telepon" 
                                           class="form-control" 
                                           value="<?= htmlspecialchars($user['telepon'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-tag"></i> Role
                                </label>
                                <div class="role-display">
                                    <span class="badge <?= $user['role'] == 'kasir' ? 'badge-success' : 'badge-info' ?>">
                                        <?= ucfirst($user['role']) ?>
                                    </span>
                                    <small style="color: var(--neutral-light); margin-left: 10px;">
                                        (Role tidak dapat diubah)
                                    </small>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_profile" class="action-btn action-btn-primary">
                                    <i class="fas fa-save"></i> Update Profil
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Change Password Form -->
                    <div class="profile-section">
                        <h3 class="profile-section-title">
                            <i class="fas fa-key"></i> Ganti Password
                        </h3>
                        
                        <form method="POST" action="" class="form-container">
                            <div class="form-group">
                                <label for="current_password" class="form-label">
                                    <i class="fas fa-lock"></i> Password Saat Ini
                                </label>
                                <input type="password" 
                                       id="current_password" 
                                       name="current_password" 
                                       class="form-control" 
                                       required>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="new_password" class="form-label">
                                        <i class="fas fa-lock"></i> Password Baru
                                    </label>
                                    <input type="password" 
                                           id="new_password" 
                                           name="new_password" 
                                           class="form-control" 
                                           required 
                                           minlength="6">
                                    <small style="color: var(--neutral-light);">Minimal 6 karakter</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password" class="form-label">
                                        <i class="fas fa-lock"></i> Konfirmasi Password Baru
                                    </label>
                                    <input type="password" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           class="form-control" 
                                           required>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="change_password" class="action-btn action-btn-primary">
                                    <i class="fas fa-key"></i> Ganti Password
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Account Statistics -->
                    <div class="profile-section">
                        <h3 class="profile-section-title">
                            <i class="fas fa-chart-bar"></i> Statistik Akun
                        </h3>
                        
                        <div class="stats-grid">
                            <?php
                            // Hitung statistik berdasarkan role
                            if (isKasir()) {
                                // Untuk kasir: hitung transaksi yang dibuat
                                $transaksi_count_query = mysqli_query($conn, 
                                    "SELECT COUNT(*) as count FROM transaksi"
                                );
                                $transaksi_count = $transaksi_count_query ? 
                                    (mysqli_fetch_assoc($transaksi_count_query)['count'] ?? 0) : 0;
                                
                                // Total pendapatan
                                $pendapatan_query = mysqli_query($conn, 
                                    "SELECT COALESCE(SUM(grand_total), 0) as total FROM transaksi"
                                );
                                $pendapatan_total = $pendapatan_query ? 
                                    (mysqli_fetch_assoc($pendapatan_query)['total'] ?? 0) : 0;
                            } else {
                                // Untuk customer: hitung transaksi yang dilakukan
                                $transaksi_count_query = mysqli_query($conn, 
                                    "SELECT COUNT(*) as count FROM transaksi"
                                );
                                $transaksi_count = $transaksi_count_query ? 
                                    (mysqli_fetch_assoc($transaksi_count_query)['count'] ?? 0) : 0;
                                
                                // Total pengeluaran
                                $pengeluaran_query = mysqli_query($conn, 
                                    "SELECT COALESCE(SUM(grand_total), 0) as total FROM transaksi"
                                );
                                $pengeluaran_total = $pengeluaran_query ? 
                                    (mysqli_fetch_assoc($pengeluaran_query)['total'] ?? 0) : 0;
                            }
                            ?>
                            
                            <div class="stat-item">
                                <div class="stat-icon" style="background: rgba(212, 175, 55, 0.1);">
                                    <i class="fas fa-receipt" style="color: var(--gold-main);"></i>
                                </div>
                                <div class="stat-content">
                                    <h4><?= $transaksi_count ?></h4>
                                    <p>Total Transaksi</p>
                                </div>
                            </div>
                            
                            <div class="stat-item">
                                <div class="stat-icon" style="background: rgba(46, 125, 50, 0.1);">
                                    <i class="fas fa-coins" style="color: var(--success);"></i>
                                </div>
                                <div class="stat-content">
                                    <h4>Rp <?= formatAngka(isKasir() ? $pendapatan_total : $pengeluaran_total) ?></h4>
                                    <p><?= isKasir() ? 'Total Pendapatan' : 'Total Pengeluaran' ?></p>
                                </div>
                            </div>
                            
                            <div class="stat-item">
                                <div class="stat-icon" style="background: rgba(2, 136, 209, 0.1);">
                                    <i class="fas fa-calendar-alt" style="color: var(--info);"></i>
                                </div>
                                <div class="stat-content">
                                    <h4><?= date('Y') ?></h4>
                                    <p>Tahun Aktif</p>
                                </div>
                            </div>
                            
                            <div class="stat-item">
                                <div class="stat-icon" style="background: rgba(156, 39, 176, 0.1);">
                                    <i class="fas fa-star" style="color: #9C27B0;"></i>
                                </div>
                                <div class="stat-content">
                                    <h4><?= ucfirst($user['role']) ?></h4>
                                    <p>Status Akun</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        
        <!-- Mobile Menu Toggle -->
        <button class="mobile-menu-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    
    <style>
        .profile-info-card {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(255, 215, 0, 0.1));
            border-radius: var(--radius-lg);
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(212, 175, 55, 0.2);
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            gap: 25px;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: var(--gradient-gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            font-weight: 700;
            color: white;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .profile-header-info h2 {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 8px;
        }
        
        .profile-role {
            font-size: 16px;
            color: var(--gold-main);
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .profile-join-date {
            font-size: 14px;
            color: var(--neutral-light);
        }
        
        .profile-section {
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .profile-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .profile-section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--primary-main);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .role-display {
            padding: 15px;
            background: rgba(212, 175, 55, 0.05);
            border-radius: var(--radius-md);
            border: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: white;
            border-radius: var(--radius-md);
            border: 1px solid rgba(212, 175, 55, 0.1);
            transition: all var(--transition-normal);
        }
        
        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
            border-color: rgba(212, 175, 55, 0.2);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .stat-content h4 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 5px;
        }
        
        .stat-content p {
            font-size: 14px;
            color: var(--neutral-light);
        }
        
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-avatar {
                width: 80px;
                height: 80px;
                font-size: 32px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
    
    <script>
        // Toggle Sidebar
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            if (sidebar) {
                sidebar.classList.toggle('active');
            }
        }
        
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const passwordForm = document.querySelector('form[action*="change_password"]');
            if (passwordForm) {
                passwordForm.addEventListener('submit', function(e) {
                    const newPassword = document.getElementById('new_password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('Password baru dan konfirmasi password tidak cocok!');
                        return false;
                    }
                    
                    if (newPassword.length < 6) {
                        e.preventDefault();
                        alert('Password baru minimal 6 karakter!');
                        return false;
                    }
                });
            }
            
            // Add animation
            const profileSections = document.querySelectorAll('.profile-section');
            profileSections.forEach((section, index) => {
                section.style.animationDelay = `${index * 0.1}s`;
                section.classList.add('fade-in-up');
            });
        });
    </script>
</body>
</html>