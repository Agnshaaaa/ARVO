<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

// Hanya kasir yang bisa mengakses
if (!isKasir()) {
    redirectWithMessage('login.php', 'error', 'Akses ditolak! Hanya untuk kasir.');
}

$conn = getConnection();

// Handle add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $nama_kategori = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi'] ?? '');
    $status = $_POST['status'] ?? 'aktif';
    $icon = $_POST['icon'] ?? 'tag';
    
    if (empty($nama_kategori)) {
        $error = "Nama kategori wajib diisi!";
    } else {
        // Cek apakah tabel punya field status dan icon
        $check_fields = mysqli_query($conn, "SHOW COLUMNS FROM kategori");
        $has_status = false;
        $has_icon = false;
        while ($field = mysqli_fetch_assoc($check_fields)) {
            if ($field['Field'] == 'status') $has_status = true;
            if ($field['Field'] == 'icon') $has_icon = true;
        }
        
        if ($has_status && $has_icon) {
            $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori, deskripsi, status, icon) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $nama_kategori, $deskripsi, $status, $icon);
        } elseif ($has_status) {
            $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori, deskripsi, status) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $nama_kategori, $deskripsi, $status);
        } else {
            $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
            $stmt->bind_param("ss", $nama_kategori, $deskripsi);
        }
        
        if ($stmt->execute()) {
            redirectWithMessage('kategori.php', 'success', 'Kategori berhasil ditambahkan!');
        } else {
            $error = "Gagal menambahkan kategori: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle delete category
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Cek apakah kategori digunakan oleh menu
    $check_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE id_kategori = $id");
    $check_result = mysqli_fetch_assoc($check_query);
    
    if ($check_result['count'] > 0) {
        redirectWithMessage('kategori.php', 'error', 'Kategori tidak dapat dihapus karena masih digunakan oleh menu!');
    } else {
        $stmt = $conn->prepare("DELETE FROM kategori WHERE id_kategori = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            redirectWithMessage('kategori.php', 'success', 'Kategori berhasil dihapus!');
        } else {
            redirectWithMessage('kategori.php', 'error', 'Gagal menghapus kategori: ' . $conn->error);
        }
        $stmt->close();
    }
}

// Cek apakah tabel kategori punya field status dan icon
$check_fields = mysqli_query($conn, "SHOW COLUMNS FROM kategori");
$has_status = false;
$has_icon = false;
while ($field = mysqli_fetch_assoc($check_fields)) {
    if ($field['Field'] == 'status') $has_status = true;
    if ($field['Field'] == 'icon') $has_icon = true;
}

// Get all categories with count - PERBAIKAN QUERY
$select_fields = "k.*";
if ($has_icon) {
    $select_fields .= ", k.icon";
}
$kategori_query = mysqli_query($conn, "
    SELECT $select_fields, 
           COALESCE(COUNT(m.id_menu), 0) as jumlah_menu 
    FROM kategori k 
    LEFT JOIN menu m ON k.id_kategori = m.id_kategori 
    GROUP BY k.id_kategori 
    ORDER BY k.nama_kategori
");

// Periksa jika query gagal
if (!$kategori_query) {
    die("Error query kategori: " . mysqli_error($conn));
}

// Get stats
$total_kategori = mysqli_num_rows($kategori_query);

// Hitung kategori aktif
if ($has_status) {
    $active_kategori_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM kategori WHERE status = 'aktif'");
    if ($active_kategori_query) {
        $active_kategori = mysqli_fetch_assoc($active_kategori_query)['count'];
    } else {
        $active_kategori = 0;
    }
} else {
    $active_kategori = $total_kategori; // Jika tidak ada field status, anggap semua aktif
}

// Hitung rata-rata menu per kategori
$menu_per_kategori_query = mysqli_query($conn, "
    SELECT AVG(count) as avg 
    FROM (
        SELECT COUNT(*) as count 
        FROM menu 
        WHERE status_menu = 'aktif' 
        GROUP BY id_kategori
    ) as counts
");

if ($menu_per_kategori_query && mysqli_num_rows($menu_per_kategori_query) > 0) {
    $menu_per_kategori = mysqli_fetch_assoc($menu_per_kategori_query)['avg'];
    $menu_per_kategori = $menu_per_kategori ? round($menu_per_kategori, 1) : 0;
} else {
    $menu_per_kategori = 0;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori | Cafe POS System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content">
            
            <!-- Content Container -->
            <div class="content-container">
                <!-- Welcome Card -->
                <section class="welcome-card">
                    <div class="welcome-content">
                        <h1 class="welcome-title">
                            Kelola <span class="highlight">Kategori</span>
                        </h1>
                        <p class="welcome-description">
                            Kelola kategori menu untuk mengorganisir produk Anda dengan lebih baik. 
                            Setiap kategori membantu dalam pengelompokan dan pencarian menu yang lebih efisien.
                        </p>
                        <div class="welcome-stats">
                            <div class="welcome-stat">
                                <i class="fas fa-folder"></i>
                                <div>
                                    <h3><?= $total_kategori ?></h3>
                                    <p>Total Kategori</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-check-circle"></i>
                                <div>
                                    <h3><?= $active_kategori ?></h3>
                                    <p>Aktif</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-utensils"></i>
                                <div>
                                    <h3><?= $menu_per_kategori ?></h3>
                                    <p>Rata-rata Menu</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-cogs"></i>
                                <div>
                                    <h3><?= $total_kategori - $active_kategori ?></h3>
                                    <p>Nonaktif</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                
                <!-- Add Category Form -->
                <div class="grid-card" style="margin-bottom: 30px;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-plus-circle"></i>
                            <h3>Tambah Kategori Baru</h3>
                        </div>
                    </div>
                    
                    <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="form-container">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nama_kategori" class="form-label">
                                    <i class="fas fa-tag"></i> Nama Kategori
                                </label>
                                <input type="text" 
                                       id="nama_kategori" 
                                       name="nama_kategori" 
                                       class="form-control" 
                                       required 
                                       placeholder="Contoh: Coffee, Snack, Dessert"
                                       autofocus>
                            </div>
                            
                            <?php if ($has_icon): ?>
                            <div class="form-group">
                                <label for="icon" class="form-label">
                                    <i class="fas fa-icons"></i> Ikon
                                </label>
                                <select id="icon" name="icon" class="form-control" required>
                                    <option value="coffee">Coffee</option>
                                    <option value="glass-whiskey">Minuman</option>
                                    <option value="hamburger">Makanan</option>
                                    <option value="cookie">Snack</option>
                                    <option value="ice-cream">Dessert</option>
                                    <option value="wine-glass">Alcohol</option>
                                    <option value="mug-hot">Hot Drink</option>
                                    <option value="tag" selected>Tag</option>
                                </select>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="deskripsi" class="form-label">
                                <i class="fas fa-align-left"></i> Deskripsi (Opsional)
                            </label>
                            <textarea id="deskripsi" 
                                      name="deskripsi" 
                                      class="form-control" 
                                      rows="3" 
                                      placeholder="Deskripsi kategori..."></textarea>
                        </div>
                        
                        <?php if ($has_status): ?>
                        <div class="form-row">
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
                        <?php endif; ?>
                        
                        <div class="form-actions">
                            <button type="submit" name="add_category" class="action-btn action-btn-primary">
                                <i class="fas fa-save"></i> Simpan Kategori
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Categories List -->
                <div class="grid-card">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-list"></i>
                            <h3>Daftar Kategori (<?= $total_kategori ?>)</h3>
                        </div>
                        <div class="grid-card-actions">
                            <button onclick="printCategories()" class="action-btn action-btn-secondary">
                                <i class="fas fa-print"></i> Cetak
                            </button>
                        </div>
                    </div>
                    
                    <?php if ($total_kategori == 0): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <h3>Belum ada kategori</h3>
                        <p>Tambahkan kategori pertama Anda untuk mengorganisir menu</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table" id="categories-table">
                            <thead>
                                <tr>
                                    <th width="50">ID</th>
                                    <th>Kategori</th>
                                    <?php if ($has_icon): ?>
                                    <th width="150">Ikon</th>
                                    <?php endif; ?>
                                    <th width="100">Jumlah Menu</th>
                                    <?php if ($has_status): ?>
                                    <th width="100">Status</th>
                                    <?php endif; ?>
                                    <th width="200">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                mysqli_data_seek($kategori_query, 0);
                                while ($kategori = mysqli_fetch_assoc($kategori_query)) { 
                                    $kategori_status = $has_status ? ($kategori['status'] ?? 'aktif') : 'aktif';
                                    $kategori_icon = $has_icon ? ($kategori['icon'] ?? 'tag') : 'tag';
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-primary">
                                            #<?= str_pad($kategori['id_kategori'], 3, '0', STR_PAD_LEFT) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <div class="category-icon">
                                                <i class="fas fa-<?= $kategori_icon ?>"></i>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($kategori['nama_kategori']) ?></strong>
                                                <?php if (!empty($kategori['deskripsi'])): ?>
                                                <div style="font-size: 13px; color: var(--neutral-light); margin-top: 3px;">
                                                    <?= htmlspecialchars($kategori['deskripsi']) ?>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <?php if ($has_icon): ?>
                                    <td>
                                        <span class="badge badge-info">
                                            <i class="fas fa-<?= $kategori_icon ?>"></i> <?= $kategori_icon ?>
                                        </span>
                                    </td>
                                    <?php endif; ?>
                                    
                                    <td>
                                        <span class="badge <?= $kategori['jumlah_menu'] > 0 ? 'badge-success' : 'badge-warning' ?>">
                                            <?= $kategori['jumlah_menu'] ?> menu
                                        </span>
                                    </td>
                                    
                                    <?php if ($has_status): ?>
                                    <td>
                                        <?= $kategori_status == 'aktif' ? 
                                            '<span class="badge badge-success">Aktif</span>' : 
                                            '<span class="badge badge-danger">Nonaktif</span>' ?>
                                    </td>
                                    <?php endif; ?>
                                    
                                    <td>
                                        <div class="action-cell">
                                            <?php if (file_exists('edit_kategori.php')): ?>
                                            <a href="edit_kategori.php?id=<?= $kategori['id_kategori'] ?>" 
                                               class="action-icon action-icon-edit" title="Edit Kategori">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($has_status): ?>
                                            <a href="javascript:void(0)" 
                                               onclick="toggleCategoryStatus(<?= $kategori['id_kategori'] ?>, '<?= $kategori_status ?>', '<?= htmlspecialchars(addslashes($kategori['nama_kategori'])) ?>')"
                                               class="action-icon <?= $kategori_status == 'aktif' ? 'action-icon-warning' : 'action-icon-success' ?>" 
                                               title="<?= $kategori_status == 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                <i class="fas fa-<?= $kategori_status == 'aktif' ? 'toggle-off' : 'toggle-on' ?>"></i>
                                            </a>
                                            <?php endif; ?>
                                            
                                            <a href="kategori.php?delete=<?= $kategori['id_kategori'] ?>" 
                                               onclick="return confirmDeleteCategory('<?= htmlspecialchars(addslashes($kategori['nama_kategori'])) ?>', <?= $kategori['jumlah_menu'] ?>)"
                                               class="action-icon action-icon-delete" title="Hapus Kategori">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Categories Stats -->
                    <div class="categories-stats" style="margin-top: 40px; padding-top: 30px; border-top: 1px solid rgba(212, 175, 55, 0.1);">
                        <h4 style="color: var(--primary-main); margin-bottom: 20px;">
                            <i class="fas fa-chart-pie"></i> Statistik Kategori
                        </h4>
                        <div class="stats-grid">
                            <?php
                            mysqli_data_seek($kategori_query, 0);
                            $top_categories = [];
                            while ($cat = mysqli_fetch_assoc($kategori_query)) {
                                $top_categories[] = $cat;
                            }
                            
                            // Sort by jumlah_menu descending
                            usort($top_categories, function($a, $b) {
                                return $b['jumlah_menu'] - $a['jumlah_menu'];
                            });
                            
                            // Display top 4 categories
                            for ($i = 0; $i < min(4, count($top_categories)); $i++) {
                                $cat = $top_categories[$i];
                                $cat_icon = $has_icon ? ($cat['icon'] ?? 'tag') : 'tag';
                                $total_menu_count = array_sum(array_column($top_categories, 'jumlah_menu'));
                                $percentage = $total_menu_count > 0 ? round(($cat['jumlah_menu'] / $total_menu_count) * 100) : 0;
                            ?>
                            <div class="category-stat-item">
                                <div class="category-stat-header">
                                    <div class="category-stat-icon">
                                        <i class="fas fa-<?= $cat_icon ?>"></i>
                                    </div>
                                    <div class="category-stat-info">
                                        <h5><?= htmlspecialchars($cat['nama_kategori']) ?></h5>
                                        <span class="category-stat-count"><?= $cat['jumlah_menu'] ?> menu</span>
                                    </div>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= $percentage ?>%; background: var(--gradient-gold);"></div>
                                </div>
                                <div class="category-stat-percentage"><?= $percentage ?>% dari total</div>
                            </div>
                            <?php } ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
        
        <!-- Mobile Menu Toggle -->
        <button class="mobile-menu-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    
    <!-- Flash Message -->
    <?php 
    $flash = getFlashMessage();
    if ($flash) { 
    ?>
    <div class="flash-message flash-<?= $flash['type'] ?>">
        <div class="flash-content">
            <i class="fas fa-<?= $flash['type'] == 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <span><?= htmlspecialchars($flash['message']) ?></span>
            <button class="flash-close" onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    <?php } ?>
    
    <script>
        // Confirm delete category
        function confirmDeleteCategory(categoryName, menuCount) {
            if (menuCount > 0) {
                alert(`Kategori "${categoryName}" tidak dapat dihapus karena masih digunakan oleh ${menuCount} menu!\n\nSilakan pindahkan atau hapus menu terlebih dahulu.`);
                return false;
            }
            return confirm(`Yakin ingin menghapus kategori "${categoryName}"?\nKategori yang dihapus tidak dapat dikembalikan.`);
        }
        
        // Toggle category status
        async function toggleCategoryStatus(categoryId, currentStatus, categoryName) {
            const newStatus = currentStatus === 'aktif' ? 'nonaktif' : 'aktif';
            const action = newStatus === 'aktif' ? 'mengaktifkan' : 'menonaktifkan';
            
            if (confirm(`Yakin ingin ${action} kategori "${categoryName}"?`)) {
                try {
                    const response = await fetch(`api/toggle_category_status.php?id=${categoryId}&status=${newStatus}`);
                    const result = await response.json();
                    
                    if (result.success) {
                        location.reload();
                    } else {
                        alert('Gagal mengubah status: ' + result.message);
                    }
                } catch (error) {
                    alert('Terjadi kesalahan: ' + error.message);
                }
            }
        }
        
        // Print categories
        function printCategories() {
            const printContent = document.getElementById('categories-table').outerHTML;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Daftar Kategori - Cafe POS</title>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        table { width: 100%; border-collapse: collapse; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f2f2f2; }
                        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; }
                    </style>
                </head>
                <body>
                    <h2>Daftar Kategori Cafe POS</h2>
                    <p>Tanggal cetak: ${new Date().toLocaleDateString('id-ID')}</p>
                    ${printContent}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }
        
        // Toggle Sidebar
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            if (sidebar) {
                sidebar.classList.toggle('active');
            }
        }
    </script>
    
    <style>
        .category-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(255, 215, 0, 0.1));
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: var(--gold-main);
        }
        
        .categories-stats {
            background: rgba(255, 255, 255, 0.5);
            border-radius: var(--radius-lg);
            padding: 25px;
            border: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .category-stat-item {
            padding: 20px;
            background: white;
            border-radius: var(--radius-lg);
            border: 1px solid rgba(212, 175, 55, 0.1);
            transition: all var(--transition-normal);
        }
        
        .category-stat-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
            border-color: rgba(212, 175, 55, 0.2);
        }
        
        .category-stat-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .category-stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(255, 215, 0, 0.1));
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: var(--gold-main);
        }
        
        .category-stat-info h5 {
            font-size: 16px;
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 5px;
        }
        
        .category-stat-count {
            font-size: 14px;
            color: var(--neutral-light);
            font-weight: 500;
        }
        
        .progress-bar {
            height: 8px;
            background: rgba(212, 175, 55, 0.1);
            border-radius: var(--radius-full);
            overflow: hidden;
            margin: 15px 0;
        }
        
        .progress-fill {
            height: 100%;
            border-radius: var(--radius-full);
            transition: width 1s ease;
        }
        
        .category-stat-percentage {
            font-size: 14px;
            color: var(--neutral-light);
            text-align: right;
            font-weight: 600;
        }
        
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .table th, .table td {
                padding: 15px 10px;
                font-size: 13px;
            }
            
            .action-cell {
                flex-direction: column;
                gap: 5px;
            }
            
            .action-icon {
                width: 40px;
                height: 40px;
            }
            
            .category-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }
        }
    </style>
</body>
</html>