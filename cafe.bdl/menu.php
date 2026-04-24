<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

// Hanya kasir yang bisa mengakses
if (!isKasir()) {
    redirectWithMessage('login.php', 'error', 'Akses ditolak! Hanya untuk kasir.');
}

$conn = getConnection();

// Handle search
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Build query
$query = "SELECT m.*, k.nama_kategori FROM menu m 
          LEFT JOIN kategori k ON m.id_kategori = k.id_kategori 
          WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (m.nama_menu LIKE '%$search%' OR k.nama_kategori LIKE '%$search%')";
}

if ($category > 0) {
    $query .= " AND m.id_kategori = $category";
}

$query .= " ORDER BY m.id_menu DESC";

$menu_query = mysqli_query($conn, $query);
if (!$menu_query) {
    die("Error mengambil data menu: " . mysqli_error($conn));
}

// Get categories for filter
$categories_query = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");

// Get stats
$total_menu = mysqli_num_rows($menu_query);
$active_menu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE status_menu = 'aktif'"))['count'];
$low_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE stok <= 5 AND status_menu = 'aktif'"))['count'];
$total_value = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(harga * stok) as value FROM menu WHERE status_menu = 'aktif'"))['value'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu | Cafe POS System</title>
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
                            Kelola <span class="highlight">Menu</span>
                        </h1>
                        <p class="welcome-description">
                            Kelola seluruh menu cafe Anda dengan sistem yang mudah dan efisien. 
                            Tambah, edit, atau nonaktifkan menu sesuai kebutuhan bisnis Anda.
                        </p>
                        <div class="welcome-stats">
                            <div class="welcome-stat">
                                <i class="fas fa-utensils"></i>
                                <div>
                                    <h3><?= $total_menu ?></h3>
                                    <p>Total Menu</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-check-circle"></i>
                                <div>
                                    <h3><?= $active_menu ?></h3>
                                    <p>Menu Aktif</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-exclamation-triangle"></i>
                                <div>
                                    <h3><?= $low_stock ?></h3>
                                    <p>Stok Rendah</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-coins"></i>
                                <div>
                                    <h3>Rp <?= formatAngka($total_value) ?></h3>
                                    <p>Nilai Stok</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                
                <!-- Action Bar -->
                <div class="grid-card" style="margin-bottom: 30px;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-filter"></i>
                            <h3>Filter & Pencarian</h3>
                        </div>
                        <div class="grid-card-actions">
                            <a href="add.php" class="action-btn action-btn-primary">
                                <i class="fas fa-plus"></i> Tambah Menu Baru
                            </a>
                        </div>
                    </div>
                    
                    <form method="GET" action="" class="filter-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="search" class="form-label">
                                    <i class="fas fa-search"></i> Cari Menu
                                </label>
                                <input type="text" 
                                       id="search" 
                                       name="search" 
                                       class="form-control" 
                                       placeholder="Cari berdasarkan nama menu atau kategori..."
                                       value="<?= htmlspecialchars($search) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="category" class="form-label">
                                    <i class="fas fa-list-alt"></i> Filter Kategori
                                </label>
                                <select id="category" name="category" class="form-control">
                                    <option value="">Semua Kategori</option>
                                    <?php while ($cat = mysqli_fetch_assoc($categories_query)) { ?>
                                    <option value="<?= $cat['id_kategori'] ?>" <?= $category == $cat['id_kategori'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['nama_kategori']) ?>
                                    </option>
                                    <?php } ?>
                                </select>
                            </div>
                            
                            <div class="form-actions" style="margin-top: 25px;">
                                <button type="submit" class="action-btn action-btn-primary">
                                    <i class="fas fa-search"></i> Terapkan Filter
                                </button>
                                <a href="menu.php" class="action-btn action-btn-secondary">
                                    <i class="fas fa-redo"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Menu Table -->
                <div class="grid-card">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-list"></i>
                            <h3>Daftar Menu (<?= $total_menu ?>)</h3>
                        </div>
                        <div class="grid-card-actions">
                            <button onclick="printTable()" class="action-btn action-btn-secondary">
                                <i class="fas fa-print"></i> Cetak
                            </button>
                            <button onclick="exportToExcel()" class="action-btn action-btn-primary">
                                <i class="fas fa-file-excel"></i> Export
                            </button>
                        </div>
                    </div>
                    
                    <?php if ($total_menu == 0): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <h3>Belum ada menu</h3>
                        <p>Tambahkan menu pertama Anda untuk memulai penjualan</p>
                        <a href="add.php" class="action-btn action-btn-primary">
                            <i class="fas fa-plus"></i> Tambah Menu Pertama
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table" id="menu-table">
                            <thead>
                                <tr>
                                    <th width="50">ID</th>
                                    <th>Nama Menu</th>
                                    <th width="150">Harga</th>
                                    <th width="100">Stok</th>
                                    <th width="120">Kategori</th>
                                    <th width="100">Status</th>
                                    <th width="150">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($menu = mysqli_fetch_assoc($menu_query)) { ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-primary">
                                            #<?= str_pad($menu['id_menu'], 3, '0', STR_PAD_LEFT) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 12px;">
                                            <div class="menu-icon-small">
                                                <i class="fas fa-<?= getCategoryIcon($menu['nama_kategori'], true) ?>"></i>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($menu['nama_menu']) ?></strong>
                                                <?php if ($menu['stok'] <= 5 && $menu['status_menu'] == 'aktif'): ?>
                                                <div style="font-size: 12px; color: var(--warning); margin-top: 3px;">
                                                    <i class="fas fa-exclamation-circle"></i> Stok hampir habis
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong style="color: var(--success);">Rp <?= formatAngka($menu['harga']) ?></strong>
                                    </td>
                                    <td>
                                        <?= getStockIndicator($menu['stok']) ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-warning">
                                            <?= htmlspecialchars($menu['nama_kategori']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= $menu['status_menu'] == 'aktif' ? 
                                            '<span class="badge badge-success">Aktif</span>' : 
                                            '<span class="badge badge-danger">Nonaktif</span>' ?>
                                    </td>
                                    <td>
                                        <div class="action-cell">
                                            <a href="edit.php?id=<?= $menu['id_menu'] ?>" 
                                               class="action-icon action-icon-edit" title="Edit Menu">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="javascript:void(0)" 
                                               onclick="toggleStatus(<?= $menu['id_menu'] ?>, '<?= $menu['status_menu'] ?>', '<?= htmlspecialchars(addslashes($menu['nama_menu'])) ?>')"
                                               class="action-icon <?= $menu['status_menu'] == 'aktif' ? 'action-icon-warning' : 'action-icon-success' ?>" 
                                               title="<?= $menu['status_menu'] == 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                <i class="fas fa-<?= $menu['status_menu'] == 'aktif' ? 'toggle-off' : 'toggle-on' ?>"></i>
                                            </a>
                                            <a href="delete.php?id=<?= $menu['id_menu'] ?>" 
                                               onclick="return confirmDelete('<?= htmlspecialchars(addslashes($menu['nama_menu'])) ?>')"
                                               class="action-icon action-icon-delete" title="Hapus Menu">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <div class="pagination" style="margin-top: 30px; display: flex; justify-content: center; align-items: center; gap: 15px;">
                        <button class="action-btn action-btn-secondary">
                            <i class="fas fa-chevron-left"></i> Sebelumnya
                        </button>
                        <div style="display: flex; gap: 5px;">
                            <span class="page-number active">1</span>
                            <span class="page-number">2</span>
                            <span class="page-number">3</span>
                        </div>
                        <button class="action-btn action-btn-secondary">
                            Berikutnya <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Stats Summary -->
                <div class="grid-card">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-chart-bar"></i>
                            <h3>Ringkasan Stok</h3>
                        </div>
                    </div>
                    
                    <div class="stats-summary">
                        <?php
                        // Get stock distribution
                        $stock_stats = [
                            'Habis' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE stok = 0 AND status_menu = 'aktif'"))['count'],
                            'Rendah' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE stok BETWEEN 1 AND 5 AND status_menu = 'aktif'"))['count'],
                            'Cukup' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE stok BETWEEN 6 AND 20 AND status_menu = 'aktif'"))['count'],
                            'Banyak' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE stok > 20 AND status_menu = 'aktif'"))['count']
                        ];
                        ?>
                        
                        <div class="stats-grid">
                            <?php foreach ($stock_stats as $label => $count): 
                                $color = $label == 'Habis' ? 'var(--error)' : 
                                        ($label == 'Rendah' ? 'var(--warning)' : 
                                        ($label == 'Cukup' ? 'var(--info)' : 'var(--success)'));
                                $icon = $label == 'Habis' ? 'fa-times-circle' : 
                                       ($label == 'Rendah' ? 'fa-exclamation-triangle' : 
                                       ($label == 'Cukup' ? 'fa-check-circle' : 'fa-thumbs-up'));
                            ?>
                            <div class="stat-item-summary">
                                <div class="stat-icon-summary" style="background: <?= $color ?>20; border-color: <?= $color ?>40;">
                                    <i class="fas <?= $icon ?>" style="color: <?= $color ?>;"></i>
                                </div>
                                <div class="stat-content-summary">
                                    <h4><?= $count ?></h4>
                                    <p>Stok <?= $label ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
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
        // Confirm delete
        function confirmDelete(menuName) {
            return confirm(`Yakin ingin menghapus menu "${menuName}"?\nMenu yang dihapus tidak dapat dikembalikan.\n\nNote: Menu yang sudah pernah digunakan dalam transaksi tidak dapat dihapus.`);
        }
        
        // Toggle menu status
        async function toggleStatus(menuId, currentStatus, menuName) {
            const newStatus = currentStatus === 'aktif' ? 'nonaktif' : 'aktif';
            const action = newStatus === 'aktif' ? 'mengaktifkan' : 'menonaktifkan';
            
            if (confirm(`Yakin ingin ${action} menu "${menuName}"?`)) {
                try {
                    const response = await fetch(`api/toggle_menu_status.php?id=${menuId}&status=${newStatus}`);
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
        
        // Print table
        function printTable() {
            const printContent = document.getElementById('menu-table').outerHTML;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Daftar Menu - Cafe POS</title>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        table { width: 100%; border-collapse: collapse; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f2f2f2; }
                        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; }
                    </style>
                </head>
                <body>
                    <h2>Daftar Menu Cafe POS</h2>
                    <p>Tanggal cetak: ${new Date().toLocaleDateString('id-ID')}</p>
                    ${printContent}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }
        
        // Export to Excel
        function exportToExcel() {
            alert('Fitur export Excel akan segera tersedia!');
            // Implementasi menggunakan library seperti SheetJS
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
        .menu-icon-small {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(255, 215, 0, 0.1));
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: var(--gold-main);
        }
        
        .action-icon-warning {
            background: linear-gradient(135deg, rgba(243, 156, 18, 0.1), rgba(241, 196, 15, 0.1));
            color: var(--warning);
            border-color: rgba(243, 156, 18, 0.2);
        }
        
        .action-icon-warning:hover {
            background: linear-gradient(135deg, rgba(243, 156, 18, 0.2), rgba(241, 196, 15, 0.2));
            border-color: rgba(243, 156, 18, 0.3);
        }
        
        .action-icon-success {
            background: linear-gradient(135deg, rgba(39, 174, 96, 0.1), rgba(46, 204, 113, 0.1));
            color: var(--success);
            border-color: rgba(39, 174, 96, 0.2);
        }
        
        .action-icon-success:hover {
            background: linear-gradient(135deg, rgba(39, 174, 96, 0.2), rgba(46, 204, 113, 0.2));
            border-color: rgba(39, 174, 96, 0.3);
        }
        
        .filter-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            align-items: end;
        }
        
        .stats-summary {
            margin-top: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }
        
        .stat-item-summary {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.5);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(212, 175, 55, 0.1);
            transition: all var(--transition-normal);
        }
        
        .stat-item-summary:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
            border-color: rgba(212, 175, 55, 0.2);
        }
        
        .stat-icon-summary {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            border: 2px solid;
        }
        
        .stat-content-summary h4 {
            font-size: 28px;
            font-weight: 800;
            color: var(--primary-dark);
            margin-bottom: 5px;
            line-height: 1;
        }
        
        .stat-content-summary p {
            font-size: 14px;
            color: var(--neutral-light);
            font-weight: 500;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
        }
        
        .page-number {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-md);
            background: rgba(212, 175, 55, 0.1);
            color: var(--primary-main);
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-normal);
        }
        
        .page-number:hover {
            background: rgba(212, 175, 55, 0.2);
            transform: scale(1.1);
        }
        
        .page-number.active {
            background: var(--gradient-gold);
            color: var(--primary-dark);
            font-weight: 700;
        }
        
        @media (max-width: 1200px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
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
        }
    </style>
</body>
</html>