<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

$conn = getConnection();

// PERBAIKAN: ORDER BY menggunakan id_menu DESC saja
$trs_query = mysqli_query($conn, "SELECT * FROM transaksi ORDER BY id_transaksi DESC");
if (!$trs_query) {
    die("Error mengambil data transaksi: " . mysqli_error($conn));
}

// PERBAIKAN: ORDER BY menggunakan nama_kategori, nama_menu
$menu_query = mysqli_query($conn, "SELECT * FROM view_menu_aktif ORDER BY nama_kategori, nama_menu");
if (!$menu_query) {
    die("Error mengambil data menu: " . mysqli_error($conn));
}

// ... kode selanjutnya tetap sama ...

// Ambil statistik dengan error handling
$stats_query1 = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi");
$stats_query2 = mysqli_query($conn, "SELECT COUNT(*) as total FROM menu WHERE status_menu='aktif'");
$stats_query3 = mysqli_query($conn, "SELECT COALESCE(SUM(grand_total), 0) as total FROM transaksi");
$stats_query4 = mysqli_query($conn, "SELECT COUNT(*) as total FROM menu WHERE stok <= 5 AND status_menu='aktif'");

$total_transaksi = $stats_query1 ? (mysqli_fetch_assoc($stats_query1)['total'] ?? 0) : 0;
$total_menu = $stats_query2 ? (mysqli_fetch_assoc($stats_query2)['total'] ?? 0) : 0;
$total_pendapatan = $stats_query3 ? (mysqli_fetch_assoc($stats_query3)['total'] ?? 0) : 0;
$menu_stok_rendah = $stats_query4 ? (mysqli_fetch_assoc($stats_query4)['total'] ?? 0) : 0;

// Pendapatan hari ini
$hari_ini = date('Y-m-d');
$pendapatan_hari_ini_query = mysqli_query($conn, 
    "SELECT COALESCE(SUM(grand_total), 0) as total FROM transaksi WHERE DATE(tanggal) = '$hari_ini'"
);
$pendapatan_hari_ini = $pendapatan_hari_ini_query ? 
    (mysqli_fetch_assoc($pendapatan_hari_ini_query)['total'] ?? 0) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir Cafe</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
                            Selamat Datang, <span class="highlight"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'User') ?></span>
                        </h1>
                        <p class="welcome-description">
                            Sistem Manajemen Cafe Premium - Kelola menu, transaksi, dan laporan penjualan dengan mudah.
                            Dashboard Anda telah diperbarui dengan statistik real-time.
                        </p>
                        <div class="welcome-stats">
                            <div class="welcome-stat">
                                <i class="fas fa-exchange-alt"></i>
                                <div>
                                    <h3><?= $total_transaksi ?></h3>
                                    <p>Total Transaksi</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-chart-line"></i>
                                <div>
                                    <h3>Rp <?= formatAngka($pendapatan_hari_ini) ?></h3>
                                    <p>Pendapatan Hari Ini</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-utensils"></i>
                                <div>
                                    <h3><?= $total_menu ?></h3>
                                    <p>Menu Aktif</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                
                <!-- Dashboard Grid -->
                <div class="dashboard-grid">
                    <!-- Stats Cards -->
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-shopping-cart"></i>
                                <h3>Transaksi</h3>
                            </div>
                        </div>
                        <div class="stat-large"><?= $total_transaksi ?></div>
                        <div class="stat-label-lg">Total Transaksi</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+12% dari bulan lalu</span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-coins"></i>
                                <h3>Pendapatan</h3>
                            </div>
                        </div>
                        <div class="stat-large">Rp <?= formatAngka($total_pendapatan) ?></div>
                        <div class="stat-label-lg">Total Pendapatan</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+18% dari bulan lalu</span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-utensils"></i>
                                <h3>Menu Aktif</h3>
                            </div>
                        </div>
                        <div class="stat-large"><?= $total_menu ?></div>
                        <div class="stat-label-lg">Menu Tersedia</div>
                        <div class="stat-change <?= $menu_stok_rendah > 0 ? 'negative' : 'positive' ?>">
                            <i class="fas fa-<?= $menu_stok_rendah > 0 ? 'exclamation-circle' : 'check-circle' ?>"></i>
                            <span><?= $menu_stok_rendah ?> menu perlu restock</span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-chart-bar"></i>
                                <h3>Hari Ini</h3>
                            </div>
                        </div>
                        <div class="stat-large">Rp <?= formatAngka($pendapatan_hari_ini) ?></div>
                        <div class="stat-label-lg">Pendapatan Hari Ini</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>Aktif hari ini</span>
                        </div>
                    </div>
                    
                    <!-- Menu Management Card -->
                    <div class="grid-card menu-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-list-alt"></i>
                                <h3>Daftar Menu</h3>
                            </div>
                            <div class="grid-card-actions">
                                <a href="tambah.php" class="action-btn action-btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Menu
                                </a>
                                <button onclick="window.print()" class="action-btn action-btn-secondary">
                                    <i class="fas fa-print"></i>
                                </button>
                            </div>
                        </div>
                        
                        <?php if ($menu_stok_rendah > 0) { ?>
                            <div class="alert alert-warning" style="margin-bottom: 20px;">
                                <i class="fas fa-exclamation-circle"></i>
                                Ada <strong><?= $menu_stok_rendah ?></strong> menu dengan stok rendah yang perlu restock
                            </div>
                        <?php } ?>
                        
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama Menu</th>
                                        <th>Harga</th>
                                        <th>Stok</th>
                                        <th>Kategori</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Reset pointer hanya jika query berhasil
                                    if ($menu_query && mysqli_num_rows($menu_query) > 0) {
                                        mysqli_data_seek($menu_query, 0);
                                        while ($row = mysqli_fetch_assoc($menu_query)) { 
                                    ?>
                                    <tr>
                                        <td><span class="badge badge-primary">#<?= str_pad($row['id_menu'], 3, '0', STR_PAD_LEFT) ?></span></td>
                                        <td><?= htmlspecialchars($row['nama_menu']) ?></td>
                                        <td><strong>Rp <?= formatAngka($row['harga']) ?></strong></td>
                                        <td>
                                            <?= getStockIndicator($row['stok']) ?>
                                        </td>
                                        <td><span class="badge badge-warning"><?= htmlspecialchars($row['nama_kategori']) ?></span></td>
                                        <td>
                                            <div class="action-cell">
                                                <a href="edit.php?id=<?= $row['id_menu'] ?>" class="action-icon action-icon-edit" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="hapus.php?id=<?= $row['id_menu'] ?>" 
                                                   onclick="return confirmDelete('<?= htmlspecialchars(addslashes($row['nama_menu'])) ?>')"
                                                   class="action-icon action-icon-delete" title="Hapus">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php } 
                                    } else { ?>
                                    <tr>
                                        <td colspan="6">
                                            <div class="empty-state">
                                                <div class="empty-state-icon">
                                                    <i class="fas fa-utensils"></i>
                                                </div>
                                                <h3>Belum ada menu</h3>
                                                <p>Tambahkan menu pertama Anda untuk memulai penjualan</p>
                                                <a href="tambah.php" class="action-btn action-btn-primary">
                                                    <i class="fas fa-plus"></i> Tambah Menu Pertama
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Recent Transactions Card -->
                    <div class="grid-card transactions-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-history"></i>
                                <h3>Transaksi Terbaru</h3>
                            </div>
                            <div class="grid-card-actions">
                                <a href="transaksi.php" class="action-btn action-btn-primary">
                                    <i class="fas fa-plus"></i> Baru
                                </a>
                            </div>
                        </div>
                        
                        <?php 
                        $recent_transactions = [];
                        if ($trs_query && mysqli_num_rows($trs_query) > 0) {
                            mysqli_data_seek($trs_query, 0);
                            $count = 0;
                            while ($t = mysqli_fetch_assoc($trs_query)) {
                                $recent_transactions[] = $t;
                                $count++;
                                if ($count >= 5) break;
                            }
                        }
                        
                        if (!empty($recent_transactions)) {
                        ?>
                        <ul class="transaction-list">
                            <?php foreach ($recent_transactions as $t) { ?>
                            <li class="transaction-item">
                                <div class="transaction-info">
                                    <h4>Transaksi #<?= str_pad($t['id_transaksi'], 4, '0', STR_PAD_LEFT) ?></h4>
                                    <p><?= date('d/m/Y H:i', strtotime($t['tanggal'])) ?></p>
                                </div>
                                <div class="transaction-amount">
                                    Rp <?= formatAngka($t['grand_total']) ?>
                                </div>
                            </li>
                            <?php } ?>
                        </ul>
                        <?php } else { ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <h3>Belum ada transaksi</h3>
                            <p>Buat transaksi pertama Anda untuk melihat riwayat</p>
                            <a href="transaksi.php" class="action-btn action-btn-primary">
                                <i class="fas fa-cart-plus"></i> Buat Transaksi
                            </a>
                        </div>
                        <?php } ?>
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
        // Timer untuk auto refresh
        let refreshTime = 30;
        const refreshTimer = document.getElementById('refresh-timer');
        
        if (refreshTimer) {
            const timerInterval = setInterval(() => {
                refreshTime--;
                refreshTimer.textContent = `${refreshTime} detik`;
                
                if (refreshTime <= 0) {
                    clearInterval(timerInterval);
                    window.location.reload();
                }
            }, 1000);
        }
        
        // Confirm untuk hapus
        function confirmDelete(name) {
            return confirm(`Yakin ingin menghapus menu "${name}"?\nMenu yang dihapus tidak dapat dikembalikan.`);
        }
        
        // Print functionality
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
        
        // Toggle Sidebar
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            if (sidebar) {
                sidebar.classList.toggle('active');
            }
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const toggleBtn = document.querySelector('.mobile-menu-toggle');
            
            if (window.innerWidth <= 768 && 
                sidebar && toggleBtn &&
                !sidebar.contains(event.target) && 
                !toggleBtn.contains(event.target)) {
                sidebar.classList.remove('active');
            }
        });
        
        // Add animation on load
        document.addEventListener('DOMContentLoaded', function() {
            const gridCards = document.querySelectorAll('.grid-card');
            gridCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('fade-in-up');
            });
        });
    </script>
</body>
</html>