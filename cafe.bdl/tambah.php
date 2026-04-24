<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

$conn = getConnection();
$error = '';
$success = '';

// Get categories dengan error handling
$kategori_query = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");
if (!$kategori_query) {
    die("Error mengambil data kategori: " . mysqli_error($conn));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $harga = (int)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    $kategori_id = (int)$_POST['kategori'];
    $status = $_POST['status'] ?? 'aktif';

    // Validation
    if (empty($nama) || $harga <= 0 || $stok < 0 || $kategori_id <= 0) {
        $error = "Harap isi semua field dengan benar!";
    } else {
        $stmt = $conn->prepare("INSERT INTO menu (nama_menu, harga, stok, id_kategori, status_menu) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("siiis", $nama, $harga, $stok, $kategori_id, $status);
        
        if ($stmt->execute()) {
            redirectWithMessage('index.php', 'success', 'Menu berhasil ditambahkan!');
        } else {
            $error = "Gagal menambahkan menu: " . $conn->error;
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
    <title>Tambah Menu | Cafe POS System</title>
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
                    <h1><i class="fas fa-plus-circle"></i> Tambah Menu Baru</h1>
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
                            <h3>Form Tambah Menu</h3>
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
                                   required 
                                   placeholder="Contoh: Espresso, Matcha Latte, Cheese Cake"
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
                                           required 
                                           min="1" 
                                           placeholder="0">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="stok" class="form-label">
                                    <i class="fas fa-box"></i> Stok Awal
                                </label>
                                <input type="number" 
                                       id="stok" 
                                       name="stok" 
                                       class="form-control" 
                                       required 
                                       min="0" 
                                       placeholder="0">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="kategori" class="form-label">
                                    <i class="fas fa-list-alt"></i> Kategori
                                </label>
                                <select id="kategori" name="kategori" class="form-control" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php while ($k = mysqli_fetch_assoc($kategori_query)) { ?>
                                    <option value="<?= $k['id_kategori'] ?>">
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
                                    <option value="aktif" selected>Aktif</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="simpan" class="action-btn action-btn-primary">
                                <i class="fas fa-save"></i> Simpan Menu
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