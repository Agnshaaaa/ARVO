<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

// Hanya kasir yang bisa mengakses
if (!isKasir()) {
    redirectWithMessage('login.php', 'error', 'Akses ditolak! Hanya untuk kasir.');
}

$conn = getConnection();

$id = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

if ($id <= 0) {
    redirectWithMessage('kategori.php', 'error', 'ID kategori tidak valid!');
}

// Get category data
$kategori_query = mysqli_query($conn, "SELECT * FROM kategori WHERE id_kategori = $id");
if (!$kategori_query) {
    redirectWithMessage('kategori.php', 'error', 'Error mengambil data kategori: ' . mysqli_error($conn));
}

$kategori = mysqli_fetch_assoc($kategori_query);

if (!$kategori) {
    redirectWithMessage('kategori.php', 'error', 'Kategori tidak ditemukan!');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $nama_kategori = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi'] ?? '');
    $status = $_POST['status'] ?? 'aktif';
    $icon = $_POST['icon'] ?? 'tag';
    
    if (empty($nama_kategori)) {
        $error = "Nama kategori wajib diisi!";
    } else {
        $stmt = $conn->prepare("UPDATE kategori SET nama_kategori = ?, deskripsi = ?, status = ?, icon = ? WHERE id_kategori = ?");
        $stmt->bind_param("ssssi", $nama_kategori, $deskripsi, $status, $icon, $id);
        
        if ($stmt->execute()) {
            redirectWithMessage('kategori.php', 'success', 'Kategori berhasil diperbarui!');
        } else {
            $error = "Gagal memperbarui kategori: " . $conn->error;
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
    <title>Edit Kategori | Cafe POS System</title>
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
                    <h1><i class="fas fa-edit"></i> Edit Kategori</h1>
                </div>
                <div class="header-right">
                    <a href="kategori.php" class="action-btn action-btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </header>
            
            <!-- Content Container -->
            <div class="content-container">
                <div class="grid-card" style="max-width: 800px; margin: 0 auto;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-layer-group"></i>
                            <h3>Edit Kategori: <?= htmlspecialchars($kategori['nama_kategori']) ?></h3>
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
                            <label for="nama_kategori" class="form-label">
                                <i class="fas fa-tag"></i> Nama Kategori
                            </label>
                            <input type="text" 
                                   id="nama_kategori" 
                                   name="nama_kategori" 
                                   class="form-control" 
                                   value="<?= htmlspecialchars($kategori['nama_kategori']) ?>" 
                                   required 
                                   autofocus>
                        </div>
                        
                        <div class="form-group">
                            <label for="icon" class="form-label">
                                <i class="fas fa-icons"></i> Ikon
                            </label>
                            <select id="icon" name="icon" class="form-control" required>
                                <option value="coffee" <?= ($kategori['icon'] ?? 'tag') == 'coffee' ? 'selected' : '' ?>>Coffee</option>
                                <option value="glass-whiskey" <?= ($kategori['icon'] ?? 'tag') == 'glass-whiskey' ? 'selected' : '' ?>>Minuman</option>
                                <option value="hamburger" <?= ($kategori['icon'] ?? 'tag') == 'hamburger' ? 'selected' : '' ?>>Makanan</option>
                                <option value="cookie" <?= ($kategori['icon'] ?? 'tag') == 'cookie' ? 'selected' : '' ?>>Snack</option>
                                <option value="ice-cream" <?= ($kategori['icon'] ?? 'tag') == 'ice-cream' ? 'selected' : '' ?>>Dessert</option>
                                <option value="wine-glass" <?= ($kategori['icon'] ?? 'tag') == 'wine-glass' ? 'selected' : '' ?>>Alcohol</option>
                                <option value="mug-hot" <?= ($kategori['icon'] ?? 'tag') == 'mug-hot' ? 'selected' : '' ?>>Hot Drink</option>
                                <option value="tag" <?= ($kategori['icon'] ?? 'tag') == 'tag' ? 'selected' : '' ?>>Tag</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="deskripsi" class="form-label">
                                <i class="fas fa-align-left"></i> Deskripsi (Opsional)
                            </label>
                            <textarea id="deskripsi" 
                                      name="deskripsi" 
                                      class="form-control" 
                                      rows="3"><?= htmlspecialchars($kategori['deskripsi'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="status" class="form-label">
                                <i class="fas fa-toggle-on"></i> Status
                            </label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="aktif" <?= ($kategori['status'] ?? 'aktif') == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= ($kategori['status'] ?? 'aktif') == 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="update" class="action-btn action-btn-primary">
                                <i class="fas fa-save"></i> Update Kategori
                            </button>
                            <a href="kategori.php" class="action-btn action-btn-secondary">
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
</body>
</html>