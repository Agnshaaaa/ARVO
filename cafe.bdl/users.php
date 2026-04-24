<?php
require_once "config.php";
require_once "functions.php";

// Hanya kasir yang bisa mengakses
if (!isKasir()) {
    header('Location: login.php');
    exit();
}
$conn = getConnection();

// Handle add user (hanya bisa menambah customer)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    
    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, password_hash, nama_lengkap, role) VALUES (?, ?, ?, 'customer')");
    $stmt->bind_param("sss", $username, $password_hash, $nama_lengkap);
    
    if ($stmt->execute()) {
        redirectWithMessage('users.php', 'success', 'Customer berhasil ditambahkan!');
    } else {
        redirectWithMessage('users.php', 'error', 'Gagal menambahkan customer: ' . $conn->error);
    }
    $stmt->close();
}

// Handle delete user (tidak bisa hapus diri sendiri)
if (isset($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    
    // Prevent deleting yourself
    if ($user_id == $_SESSION['user_id']) {
        redirectWithMessage('users.php', 'error', 'Tidak dapat menghapus akun sendiri!');
    }
    
    // Cek apakah user adalah kasir (tidak bisa dihapus)
    $check_query = mysqli_query($conn, "SELECT role FROM users WHERE id_user = $user_id");
    if ($check_query && $user = mysqli_fetch_assoc($check_query)) {
        if ($user['role'] === 'kasir') {
            redirectWithMessage('users.php', 'error', 'Tidak dapat menghapus akun kasir!');
        }
    }
    
    $stmt = $conn->prepare("DELETE FROM users WHERE id_user = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        redirectWithMessage('users.php', 'success', 'Customer berhasil dihapus!');
    } else {
        redirectWithMessage('users.php', 'error', 'Gagal menghapus customer: ' . $conn->error);
    }
    $stmt->close();
}

// Get all users
$users_query = mysqli_query($conn, "SELECT * FROM users ORDER BY role, username");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Customer | Cafe POS System</title>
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
                    <h1><i class="fas fa-users"></i> Manajemen Customer</h1>
                </div>
            </header>
            
            <!-- Content Container -->
            <div class="content-container">
                <!-- Add Customer Form -->
                <div class="grid-card" style="margin-bottom: 30px;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-user-plus"></i>
                            <h3>Tambah Customer Baru</h3>
                        </div>
                    </div>
                    
                    <form method="POST" action="" class="form-container">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="username" class="form-label">
                                    <i class="fas fa-user"></i> Username
                                </label>
                                <input type="text" 
                                       id="username" 
                                       name="username" 
                                       class="form-control" 
                                       required 
                                       placeholder="Username untuk login">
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
                                       placeholder="Password minimal 6 karakter">
                            </div>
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
                                   placeholder="Nama lengkap customer">
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="add_user" class="action-btn action-btn-primary">
                                <i class="fas fa-save"></i> Tambah Customer
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Customers List -->
                <div class="grid-card">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-users"></i>
                            <h3>Daftar Customer</h3>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Nama Lengkap</th>
                                    <th>Role</th>
                                    <th>Tanggal Dibuat</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if (mysqli_num_rows($users_query) > 0) {
                                    mysqli_data_seek($users_query, 0);
                                    while ($user = mysqli_fetch_assoc($users_query)) { 
                                ?>
                                <tr>
                                    <td><span class="badge badge-primary">#<?= str_pad($user['id_user'], 3, '0', STR_PAD_LEFT) ?></span></td>
                                    <td><?= htmlspecialchars($user['username']) ?></td>
                                    <td><?= htmlspecialchars($user['nama_lengkap']) ?></td>
                                    <td>
                                        <span class="badge <?= $user['role'] == 'kasir' ? 'badge-warning' : 'badge-success' ?>">
                                            <?= ucfirst($user['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <div class="action-cell">
                                            <?php if ($user['id_user'] != $_SESSION['user_id'] && $user['role'] === 'customer') { ?>
                                            <a href="users.php?delete=<?= $user['id_user'] ?>" 
                                               onclick="return confirm('Yakin ingin menghapus customer <?= htmlspecialchars(addslashes($user['username'])) ?>?')"
                                               class="action-icon action-icon-delete" title="Hapus">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                            <?php } else if ($user['id_user'] == $_SESSION['user_id']) { ?>
                                            <span class="badge badge-primary">Akun Anda</span>
                                            <?php } else { ?>
                                            <span class="badge badge-warning">Kasir</span>
                                            <?php } ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php } 
                                } else { ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <div class="empty-state-icon">
                                                <i class="fas fa-users"></i>
                                            </div>
                                            <h3>Belum ada customer</h3>
                                            <p>Tambahkan customer pertama Anda menggunakan form di atas</p>
                                        </div>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
        
        <!-- Mobile Menu Toggle -->
        <button class="mobile-menu-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</body>
</html>