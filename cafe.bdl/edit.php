<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

$conn = getConnection();

$id = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

if ($id <= 0) {
    redirectWithMessage('index.php', 'error', 'ID menu tidak valid!');
}

// Get menu data dengan error handling
$menu_query = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = $id");
if (!$menu_query) {
    redirectWithMessage('index.php', 'error', 'Error mengambil data menu: ' . mysqli_error($conn));
}

$menu = mysqli_fetch_assoc($menu_query);

if (!$menu) {
    redirectWithMessage('index.php', 'error', 'Menu tidak ditemukan!');
}

// Get categories dengan error handling
$kategori_query = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");
if (!$kategori_query) {
    redirectWithMessage('index.php', 'error', 'Error mengambil data kategori: ' . mysqli_error($conn));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $harga = (int)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    $kategori_id = (int)$_POST['kategori'];
    $status = $_POST['status'] ?? 'aktif';

    // Validation
    if (empty($nama) || $harga <= 0 || $stok < 0 || $kategori_id <= 0) {
        $error = "Harap isi semua field dengan benar!";
    } else {
        $stmt = $conn->prepare("UPDATE menu SET nama_menu = ?, harga = ?, stok = ?, id_kategori = ?, status_menu = ? WHERE id_menu = ?");
        $stmt->bind_param("siiisi", $nama, $harga, $stok, $kategori_id, $status, $id);
        
        if ($stmt->execute()) {
            redirectWithMessage('index.php', 'success', 'Menu berhasil diperbarui!');
        } else {
            $error = "Gagal memperbarui menu: " . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu | Cafe POS System</title>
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
                    <h1><i class="fas fa-edit"></i> Edit Menu</h1>
                </div>
                <div class="header-right">
                    <a href="index.php" class="action-btn action-btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </header>
            
            <!-- Content Container -->
            <div class="content-container">
                <div class="grid-card" style="max-width: 800px; margin: 0 auto;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-utensils"></i>
                            <h3>Edit Menu: <?= htmlspecialchars($menu['nama_menu']) ?></h3>
                        </div>
                    </div>
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="form-container">
                        <div class="form-group">
                            <label for="nama" class="form-label">
                                <i class="fas fa-tag"></i> Nama Menu
                            </label>
                            <input type="text" 
                                   id="nama" 
                                   name="nama" 
                                   class="form-control" 
                                   value="<?= htmlspecialchars($menu['nama_menu']) ?>" 
                                   required 
                                   autofocus>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="harga" class="form-label">
                                    <i class="fas fa-money-bill-wave"></i> Harga
                                </label>
                                <div style="position: relative;">
                                    <span style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--gold-main);">Rp</span>
                                    <input type="number" 
                                           id="harga" 
                                           name="harga" 
                                           class="form-control" 
                                           style="padding-left: 50px;"
                                           value="<?= $menu['harga'] ?>" 
                                           required 
                                           min="1">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="stok" class="form-label">
                                    <i class="fas fa-box"></i> Stok
                                </label>
                                <input type="number" 
                                       id="stok" 
                                       name="stok" 
                                       class="form-control" 
                                       value="<?= $menu['stok'] ?>" 
                                       required 
                                       min="0">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="kategori" class="form-label">
                                    <i class="fas fa-list-alt"></i> Kategori
                                </label>
                                <select id="kategori" name="kategori" class="form-control" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php 
                                    mysqli_data_seek($kategori_query, 0);
                                    while ($k = mysqli_fetch_assoc($kategori_query)) { 
                                    ?>
                                    <option value="<?= $k['id_kategori'] ?>" <?= ($menu['id_kategori'] == $k['id_kategori']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['nama_kategori']) ?>
                                    </option>
                                    <?php } ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="status" class="form-label">
                                    <i class="fas fa-toggle-on"></i> Status
                                </label>
                                <select id="status" name="status" class="form-control" required>
                                    <option value="aktif" <?= ($menu['status_menu'] == 'aktif') ? 'selected' : '' ?>>Aktif</option>
                                    <option value="nonaktif" <?= ($menu['status_menu'] == 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="update" class="action-btn action-btn-primary">
                                <i class="fas fa-save"></i> Update Menu
                            </button>
                            <a href="index.php" class="action-btn action-btn-secondary">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
        
        <!-- Mobile Menu Toggle -->
        <button class="mobile-menu-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    
    <style>
        .form-container {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--primary-dark);
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-control {
            padding: 15px 20px;
            border: 2px solid rgba(212, 175, 55, 0.2);
            border-radius: var(--radius-md);
            font-size: 16px;
            transition: all var(--transition-fast);
            background: white;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--gold-main);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2);
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>