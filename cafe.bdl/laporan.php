<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

// Hanya kasir yang bisa mengakses
if (!isKasir()) {
    redirectWithMessage('login.php', 'error', 'Akses ditolak! Hanya untuk kasir.');
}

$conn = getConnection();

// Get report type
$type = isset($_GET['type']) ? $_GET['type'] : 'penjualan';
$period = isset($_GET['period']) ? $_GET['period'] : 'today';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Calculate date range based on period
switch ($period) {
    case 'today':
        $start_date = $end_date = date('Y-m-d');
        break;
    case 'yesterday':
        $start_date = $end_date = date('Y-m-d', strtotime('-1 day'));
        break;
    case 'week':
        $start_date = date('Y-m-d', strtotime('-7 days'));
        $end_date = date('Y-m-d');
        break;
    case 'month':
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        break;
    case 'year':
        $start_date = date('Y-01-01');
        $end_date = date('Y-12-31');
        break;
    case 'custom':
        // Use provided dates
        break;
}

// Get sales report data
if ($type == 'penjualan') {
    $report_query = mysqli_query($conn, "
        SELECT 
            DATE(tanggal) as tanggal,
            COUNT(*) as jumlah_transaksi,
            SUM(total) as total_penjualan,
            SUM(pajak) as total_pajak,
            SUM(grand_total) as total_pendapatan
        FROM transaksi
        WHERE DATE(tanggal) BETWEEN '$start_date' AND '$end_date'
        GROUP BY DATE(tanggal)
        ORDER BY tanggal DESC
    ");
    
    $summary_query = mysqli_query($conn, "
        SELECT 
            COUNT(*) as total_transaksi,
            SUM(total) as total_penjualan,
            SUM(pajak) as total_pajak,
            SUM(grand_total) as total_pendapatan,
            AVG(grand_total) as rata_transaksi
        FROM transaksi
        WHERE DATE(tanggal) BETWEEN '$start_date' AND '$end_date'
    ");
    $summary = mysqli_fetch_assoc($summary_query);
    
    // Top selling items
    $top_items_query = mysqli_query($conn, "
        SELECT 
            m.nama_menu,
            SUM(dt.qty) as jumlah_terjual,
            SUM(dt.subtotal) as total_penjualan
        FROM detail_transaksi dt
        JOIN menu m ON dt.id_menu = m.id_menu
        JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
        WHERE DATE(t.tanggal) BETWEEN '$start_date' AND '$end_date'
        GROUP BY dt.id_menu
        ORDER BY jumlah_terjual DESC
        LIMIT 10
    ");
} 
// Get menu report data
elseif ($type == 'menu') {
    $report_query = mysqli_query($conn, "
        SELECT 
            m.nama_menu,
            k.nama_kategori,
            m.harga,
            m.stok,
            COALESCE(SUM(dt.qty), 0) as jumlah_terjual,
            COALESCE(SUM(dt.subtotal), 0) as total_penjualan
        FROM menu m
        LEFT JOIN kategori k ON m.id_kategori = k.id_kategori
        LEFT JOIN detail_transaksi dt ON m.id_menu = dt.id_menu
        LEFT JOIN transaksi t ON dt.id_transaksi = t.id_transaksi AND DATE(t.tanggal) BETWEEN '$start_date' AND '$end_date'
        GROUP BY m.id_menu
        ORDER BY jumlah_terjual DESC
    ");
    
    $summary = [
        'total_menu' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu"))['count'],
        'menu_aktif' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE status_menu = 'aktif'"))['count'],
        'stok_habis' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE stok = 0 AND status_menu = 'aktif'"))['count'],
        'stok_rendah' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE stok <= 5 AND stok > 0 AND status_menu = 'aktif'"))['count']
    ];
}
// Get stock report data
elseif ($type == 'stok') {
    $report_query = mysqli_query($conn, "
        SELECT 
            m.nama_menu,
            k.nama_kategori,
            m.harga,
            m.stok,
            (m.harga * m.stok) as nilai_stok,
            CASE 
                WHEN m.stok = 0 THEN 'Habis'
                WHEN m.stok <= 5 THEN 'Rendah'
                WHEN m.stok <= 20 THEN 'Cukup'
                ELSE 'Banyak'
            END as status_stok
        FROM menu m
        LEFT JOIN kategori k ON m.id_kategori = k.id_kategori
        WHERE m.status_menu = 'aktif'
        ORDER BY m.stok ASC
    ");
    
    $summary = [
        'total_stok' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(stok) as total FROM menu WHERE status_menu = 'aktif'"))['total'],
        'nilai_stok' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(harga * stok) as total FROM menu WHERE status_menu = 'aktif'"))['total'],
        'habis' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE stok = 0 AND status_menu = 'aktif'"))['count'],
        'rendah' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu WHERE stok BETWEEN 1 AND 5 AND status_menu = 'aktif'"))['count']
    ];
}

// Get total revenue
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(grand_total), 0) as total FROM transaksi"))['total'];
$today_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(grand_total), 0) as total FROM transaksi WHERE DATE(tanggal) = CURDATE()"))['total'];
$month_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(grand_total), 0) as total FROM transaksi WHERE MONTH(tanggal) = MONTH(CURDATE()) AND YEAR(tanggal) = YEAR(CURDATE())"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan <?= ucfirst($type) ?> | Cafe POS System</title>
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
                            Laporan <span class="highlight"><?= $type == 'penjualan' ? 'Penjualan' : ($type == 'menu' ? 'Menu' : 'Stok') ?></span> 📊
                        </h1>
                        <p class="welcome-description">
                            Analisis dan laporan komprehensif untuk membantu pengambilan keputusan bisnis Anda. 
                            Pantau performa penjualan, kelola menu, dan monitor stok dengan mudah.
                        </p>
                        <div class="welcome-stats">
                            <div class="welcome-stat">
                                <i class="fas fa-coins"></i>
                                <div>
                                    <h3>Rp <?= formatAngka($total_revenue) ?></h3>
                                    <p>Total Pendapatan</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-calendar-day"></i>
                                <div>
                                    <h3>Rp <?= formatAngka($today_revenue) ?></h3>
                                    <p>Hari Ini</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-calendar-alt"></i>
                                <div>
                                    <h3>Rp <?= formatAngka($month_revenue) ?></h3>
                                    <p>Bulan Ini</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-chart-line"></i>
                                <div>
                                    <h3><?= $summary['total_transaksi'] ?? '0' ?></h3>
                                    <p>Total Transaksi</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                
                <!-- Report Filter -->
                <div class="grid-card" style="margin-bottom: 30px;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-filter"></i>
                            <h3>Filter Laporan</h3>
                        </div>
                    </div>
                    
                    <form method="GET" action="" class="filter-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="type" class="form-label">
                                    <i class="fas fa-chart-bar"></i> Jenis Laporan
                                </label>
                                <select id="type" name="type" class="form-control" onchange="this.form.submit()">
                                    <option value="penjualan" <?= $type == 'penjualan' ? 'selected' : '' ?>>Laporan Penjualan</option>
                                    <option value="menu" <?= $type == 'menu' ? 'selected' : '' ?>>Laporan Menu</option>
                                    <option value="stok" <?= $type == 'stok' ? 'selected' : '' ?>>Laporan Stok</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="period" class="form-label">
                                    <i class="fas fa-calendar"></i> Periode
                                </label>
                                <select id="period" name="period" class="form-control" onchange="toggleCustomDates()">
                                    <option value="today" <?= $period == 'today' ? 'selected' : '' ?>>Hari Ini</option>
                                    <option value="yesterday" <?= $period == 'yesterday' ? 'selected' : '' ?>>Kemarin</option>
                                    <option value="week" <?= $period == 'week' ? 'selected' : '' ?>>7 Hari Terakhir</option>
                                    <option value="month" <?= $period == 'month' ? 'selected' : '' ?>>Bulan Ini</option>
                                    <option value="year" <?= $period == 'year' ? 'selected' : '' ?>>Tahun Ini</option>
                                    <option value="custom" <?= $period == 'custom' ? 'selected' : '' ?>>Kustom</option>
                                </select>
                            </div>
                            
                            <div class="form-group" id="start-date-group" style="display: <?= $period == 'custom' ? 'flex' : 'none' ?>;">
                                <label for="start_date" class="form-label">
                                    <i class="fas fa-calendar-start"></i> Dari Tanggal
                                </label>
                                <input type="date" 
                                       id="start_date" 
                                       name="start_date" 
                                       class="form-control" 
                                       value="<?= $start_date ?>">
                            </div>
                            
                            <div class="form-group" id="end-date-group" style="display: <?= $period == 'custom' ? 'flex' : 'none' ?>;">
                                <label for="end_date" class="form-label">
                                    <i class="fas fa-calendar-end"></i> Sampai Tanggal
                                </label>
                                <input type="date" 
                                       id="end_date" 
                                       name="end_date" 
                                       class="form-control" 
                                       value="<?= $end_date ?>">
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="action-btn action-btn-primary">
                                <i class="fas fa-search"></i> Tampilkan Laporan
                            </button>
                            <button type="button" onclick="exportReport()" class="action-btn action-btn-secondary">
                                <i class="fas fa-file-export"></i> Export PDF
                            </button>
                            <button type="button" onclick="printReport()" class="action-btn action-btn-secondary">
                                <i class="fas fa-print"></i> Cetak
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Summary Cards -->
                <?php if ($type == 'penjualan'): ?>
                <div class="dashboard-grid" style="margin-bottom: 30px;">
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-receipt"></i>
                                <h3>Transaksi</h3>
                            </div>
                        </div>
                        <div class="stat-large"><?= $summary['total_transaksi'] ?? 0 ?></div>
                        <div class="stat-label-lg">Jumlah Transaksi</div>
                        <div class="stat-change <?= ($summary['total_transaksi'] ?? 0) > 0 ? 'positive' : 'negative' ?>">
                            <i class="fas fa-<?= ($summary['total_transaksi'] ?? 0) > 0 ? 'arrow-up' : 'minus' ?>"></i>
                            <span><?= ($summary['total_transaksi'] ?? 0) > 0 ? 'Aktif' : 'Tidak ada' ?></span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-money-bill-wave"></i>
                                <h3>Penjualan</h3>
                            </div>
                        </div>
                        <div class="stat-large">Rp <?= formatAngka($summary['total_penjualan'] ?? 0) ?></div>
                        <div class="stat-label-lg">Total Penjualan</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+15% dari periode lalu</span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-percentage"></i>
                                <h3>Pajak</h3>
                            </div>
                        </div>
                        <div class="stat-large">Rp <?= formatAngka($summary['total_pajak'] ?? 0) ?></div>
                        <div class="stat-label-lg">Total Pajak (3%)</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>Proporsional</span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-wallet"></i>
                                <h3>Pendapatan</h3>
                            </div>
                        </div>
                        <div class="stat-large">Rp <?= formatAngka($summary['total_pendapatan'] ?? 0) ?></div>
                        <div class="stat-label-lg">Total Pendapatan</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>Rp <?= formatAngka($summary['rata_transaksi'] ?? 0) ?>/transaksi</span>
                        </div>
                    </div>
                </div>
                <?php elseif ($type == 'menu'): ?>
                <div class="dashboard-grid" style="margin-bottom: 30px;">
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-utensils"></i>
                                <h3>Total Menu</h3>
                            </div>
                        </div>
                        <div class="stat-large"><?= $summary['total_menu'] ?? 0 ?></div>
                        <div class="stat-label-lg">Semua Menu</div>
                        <div class="stat-change positive">
                            <i class="fas fa-check-circle"></i>
                            <span><?= $summary['menu_aktif'] ?? 0 ?> aktif</span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-times-circle"></i>
                                <h3>Stok Habis</h3>
                            </div>
                        </div>
                        <div class="stat-large"><?= $summary['stok_habis'] ?? 0 ?></div>
                        <div class="stat-label-lg">Menu Habis</div>
                        <div class="stat-change <?= ($summary['stok_habis'] ?? 0) > 0 ? 'negative' : 'positive' ?>">
                            <i class="fas fa-<?= ($summary['stok_habis'] ?? 0) > 0 ? 'exclamation-circle' : 'check-circle' ?>"></i>
                            <span><?= ($summary['stok_habis'] ?? 0) > 0 ? 'Perlu restock' : 'Semua tersedia' ?></span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-exclamation-triangle"></i>
                                <h3>Stok Rendah</h3>
                            </div>
                        </div>
                        <div class="stat-large"><?= $summary['stok_rendah'] ?? 0 ?></div>
                        <div class="stat-label-lg">Menu Stok Rendah</div>
                        <div class="stat-change <?= ($summary['stok_rendah'] ?? 0) > 0 ? 'negative' : 'positive' ?>">
                            <i class="fas fa-<?= ($summary['stok_rendah'] ?? 0) > 0 ? 'exclamation-circle' : 'check-circle' ?>"></i>
                            <span><?= ($summary['stok_rendah'] ?? 0) > 0 ? 'Perlu perhatian' : 'Aman' ?></span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-chart-line"></i>
                                <h3>Penjualan</h3>
                            </div>
                        </div>
                        <div class="stat-large"><?= mysqli_num_rows($report_query) ?></div>
                        <div class="stat-label-lg">Menu Terjual</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>Total penjualan periode</span>
                        </div>
                    </div>
                </div>
                <?php elseif ($type == 'stok'): ?>
                <div class="dashboard-grid" style="margin-bottom: 30px;">
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-boxes"></i>
                                <h3>Total Stok</h3>
                            </div>
                        </div>
                        <div class="stat-large"><?= $summary['total_stok'] ?? 0 ?></div>
                        <div class="stat-label-lg">Item Tersedia</div>
                        <div class="stat-change positive">
                            <i class="fas fa-check-circle"></i>
                            <span>Semua menu aktif</span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-coins"></i>
                                <h3>Nilai Stok</h3>
                            </div>
                        </div>
                        <div class="stat-large">Rp <?= formatAngka($summary['nilai_stok'] ?? 0) ?></div>
                        <div class="stat-label-lg">Total Nilai</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>Inventory value</span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-times-circle"></i>
                                <h3>Habis</h3>
                            </div>
                        </div>
                        <div class="stat-large"><?= $summary['habis'] ?? 0 ?></div>
                        <div class="stat-label-lg">Menu Habis</div>
                        <div class="stat-change <?= ($summary['habis'] ?? 0) > 0 ? 'negative' : 'positive' ?>">
                            <i class="fas fa-<?= ($summary['habis'] ?? 0) > 0 ? 'exclamation-circle' : 'check-circle' ?>"></i>
                            <span><?= ($summary['habis'] ?? 0) > 0 ? 'Perlu restock' : 'Tidak ada' ?></span>
                        </div>
                    </div>
                    
                    <div class="grid-card stats-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-exclamation-triangle"></i>
                                <h3>Rendah</h3>
                            </div>
                        </div>
                        <div class="stat-large"><?= $summary['rendah'] ?? 0 ?></div>
                        <div class="stat-label-lg">Stok Rendah</div>
                        <div class="stat-change <?= ($summary['rendah'] ?? 0) > 0 ? 'negative' : 'positive' ?>">
                            <i class="fas fa-<?= ($summary['rendah'] ?? 0) > 0 ? 'exclamation-circle' : 'check-circle' ?>"></i>
                            <span><?= ($summary['rendah'] ?? 0) > 0 ? 'Perlu perhatian' : 'Aman' ?></span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Report Table -->
                <div class="grid-card">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-table"></i>
                            <h3>Data Laporan</h3>
                        </div>
                        <div class="grid-card-actions">
                            <span class="badge badge-primary">
                                <?= date('d/m/Y', strtotime($start_date)) ?> - <?= date('d/m/Y', strtotime($end_date)) ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table" id="report-table">
                            <thead>
                                <?php if ($type == 'penjualan'): ?>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jumlah Transaksi</th>
                                    <th>Total Penjualan</th>
                                    <th>Pajak (3%)</th>
                                    <th>Total Pendapatan</th>
                                </tr>
                                <?php elseif ($type == 'menu'): ?>
                                <tr>
                                    <th>Nama Menu</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Jumlah Terjual</th>
                                    <th>Total Penjualan</th>
                                </tr>
                                <?php elseif ($type == 'stok'): ?>
                                <tr>
                                    <th>Nama Menu</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Nilai Stok</th>
                                    <th>Status Stok</th>
                                </tr>
                                <?php endif; ?>
                            </thead>
                            <tbody>
                                <?php 
                                if ($type == 'penjualan') {
                                    mysqli_data_seek($report_query, 0);
                                    while ($row = mysqli_fetch_assoc($report_query)) {
                                ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                    <td><?= $row['jumlah_transaksi'] ?></td>
                                    <td>Rp <?= formatAngka($row['total_penjualan']) ?></td>
                                    <td>Rp <?= formatAngka($row['total_pajak']) ?></td>
                                    <td><strong>Rp <?= formatAngka($row['total_pendapatan']) ?></strong></td>
                                </tr>
                                <?php 
                                    }
                                } elseif ($type == 'menu') {
                                    mysqli_data_seek($report_query, 0);
                                    while ($row = mysqli_fetch_assoc($report_query)) {
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nama_menu']) ?></td>
                                    <td><span class="badge badge-warning"><?= htmlspecialchars($row['nama_kategori']) ?></span></td>
                                    <td>Rp <?= formatAngka($row['harga']) ?></td>
                                    <td><?= getStockIndicator($row['stok']) ?></td>
                                    <td><?= $row['jumlah_terjual'] ?></td>
                                    <td><strong>Rp <?= formatAngka($row['total_penjualan']) ?></strong></td>
                                </tr>
                                <?php 
                                    }
                                } elseif ($type == 'stok') {
                                    mysqli_data_seek($report_query, 0);
                                    while ($row = mysqli_fetch_assoc($report_query)) {
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nama_menu']) ?></td>
                                    <td><span class="badge badge-warning"><?= htmlspecialchars($row['nama_kategori']) ?></span></td>
                                    <td>Rp <?= formatAngka($row['harga']) ?></td>
                                    <td><?= getStockIndicator($row['stok']) ?></td>
                                    <td><strong>Rp <?= formatAngka($row['nilai_stok']) ?></strong></td>
                                    <td>
                                        <?php 
                                        $status_class = $row['status_stok'] == 'Habis' ? 'badge-danger' : 
                                                      ($row['status_stok'] == 'Rendah' ? 'badge-warning' : 
                                                      ($row['status_stok'] == 'Cukup' ? 'badge-info' : 'badge-success'));
                                        ?>
                                        <span class="badge <?= $status_class ?>"><?= $row['status_stok'] ?></span>
                                    </td>
                                </tr>
                                <?php 
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Top Items (for sales report) -->
                    <?php if ($type == 'penjualan' && isset($top_items_query) && mysqli_num_rows($top_items_query) > 0): ?>
                    <div class="top-items" style="margin-top: 40px; padding-top: 30px; border-top: 1px solid rgba(212, 175, 55, 0.1);">
                        <h4 style="color: var(--primary-main); margin-bottom: 20px;">
                            <i class="fas fa-trophy"></i> 10 Menu Terlaris
                        </h4>
                        <div class="top-items-grid">
                            <?php 
                            $rank = 1;
                            mysqli_data_seek($top_items_query, 0);
                            while ($item = mysqli_fetch_assoc($top_items_query)) {
                                $rank_class = $rank <= 3 ? 'top-rank' : ($rank <= 5 ? 'mid-rank' : 'low-rank');
                            ?>
                            <div class="top-item <?= $rank_class ?>">
                                <div class="top-item-rank">
                                    <span class="rank-number"><?= $rank ?></span>
                                    <div class="rank-trophy">
                                        <?php if ($rank == 1): ?><i class="fas fa-crown"></i>
                                        <?php elseif ($rank == 2): ?><i class="fas fa-medal"></i>
                                        <?php elseif ($rank == 3): ?><i class="fas fa-award"></i>
                                        <?php else: ?><i class="fas fa-star"></i><?php endif; ?>
                                    </div>
                                </div>
                                <div class="top-item-info">
                                    <h5><?= htmlspecialchars($item['nama_menu']) ?></h5>
                                    <div class="top-item-stats">
                                        <span class="stat-qty"><?= $item['jumlah_terjual'] ?> terjual</span>
                                        <span class="stat-total">Rp <?= formatAngka($item['total_penjualan']) ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php 
                                $rank++;
                            } 
                            ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Report Summary -->
                    <div class="report-summary" style="margin-top: 40px; padding: 25px; background: rgba(212, 175, 55, 0.05); border-radius: var(--radius-lg); border-left: 4px solid var(--gold-main);">
                        <h4 style="color: var(--primary-dark); margin-bottom: 15px;">
                            <i class="fas fa-file-alt"></i> Ringkasan Laporan
                        </h4>
                        <div class="summary-content">
                            <?php if ($type == 'penjualan'): ?>
                            <p>Periode laporan: <strong><?= date('d F Y', strtotime($start_date)) ?> - <?= date('d F Y', strtotime($end_date)) ?></strong></p>
                            <p>Total transaksi: <strong><?= $summary['total_transaksi'] ?? 0 ?> transaksi</strong></p>
                            <p>Rata-rata nilai transaksi: <strong>Rp <?= formatAngka($summary['rata_transaksi'] ?? 0) ?></strong></p>
                            <p>Total pendapatan: <strong>Rp <?= formatAngka($summary['total_pendapatan'] ?? 0) ?></strong></p>
                            <p>Total pajak: <strong>Rp <?= formatAngka($summary['total_pajak'] ?? 0) ?> (3%)</strong></p>
                            
                            <?php elseif ($type == 'menu'): ?>
                            <p>Total menu: <strong><?= $summary['total_menu'] ?> menu</strong> (<?= $summary['menu_aktif'] ?> aktif)</p>
                            <p>Menu habis stok: <strong><?= $summary['stok_habis'] ?> menu</strong></p>
                            <p>Menu stok rendah: <strong><?= $summary['stok_rendah'] ?> menu</strong></p>
                            <p>Menu terjual dalam periode: <strong><?= mysqli_num_rows($report_query) ?> menu</strong></p>
                            
                            <?php elseif ($type == 'stok'): ?>
                            <p>Total item stok: <strong><?= $summary['total_stok'] ?> item</strong></p>
                            <p>Total nilai stok: <strong>Rp <?= formatAngka($summary['nilai_stok']) ?></strong></p>
                            <p>Menu habis stok: <strong><?= $summary['habis'] ?> menu</strong></p>
                            <p>Menu stok rendah: <strong><?= $summary['rendah'] ?> menu</strong></p>
                            <?php endif; ?>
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
    
    <script>
        // Toggle custom date inputs
        function toggleCustomDates() {
            const period = document.getElementById('period').value;
            const startDateGroup = document.getElementById('start-date-group');
            const endDateGroup = document.getElementById('end-date-group');
            
            if (period === 'custom') {
                startDateGroup.style.display = 'flex';
                endDateGroup.style.display = 'flex';
            } else {
                startDateGroup.style.display = 'none';
                endDateGroup.style.display = 'none';
            }
        }
        
        // Export report to PDF
        function exportReport() {
            alert('Fitur export PDF akan segera tersedia!\nLaporan dapat dicetak terlebih dahulu.');
        }
        
        // Print report
        function printReport() {
            const printContent = document.getElementById('report-table').outerHTML;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Laporan <?= ucfirst($type) ?> - Cafe POS</title>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
                        th { background-color: #f2f2f2; font-weight: bold; }
                        h2 { color: #333; margin-bottom: 10px; }
                        .print-header { margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #ddd; }
                    </style>
                </head>
                <body>
                    <div class="print-header">
                        <h2>Laporan <?= $type == 'penjualan' ? 'Penjualan' : ($type == 'menu' ? 'Menu' : 'Stok') ?> - Cafe POS</h2>
                        <p>Periode: <?= date('d/m/Y', strtotime($start_date)) ?> - <?= date('d/m/Y', strtotime($end_date)) ?></p>
                        <p>Tanggal cetak: ${new Date().toLocaleDateString('id-ID')} ${new Date().toLocaleTimeString('id-ID')}</p>
                    </div>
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
        .filter-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }
        
        .top-items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .top-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: white;
            border-radius: var(--radius-lg);
            border: 1px solid rgba(212, 175, 55, 0.1);
            transition: all var(--transition-normal);
        }
        
        .top-item:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
            border-color: rgba(212, 175, 55, 0.2);
        }
        
        .top-rank {
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.1), rgba(212, 175, 55, 0.1));
            border-color: rgba(212, 175, 55, 0.3);
        }
        
        .mid-rank {
            background: rgba(212, 175, 55, 0.05);
        }
        
        .low-rank {
            background: rgba(255, 255, 255, 0.8);
        }
        
        .top-item-rank {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
        }
        
        .rank-number {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary-dark);
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .rank-trophy {
            font-size: 18px;
            color: var(--gold-main);
        }
        
        .top-item-info h5 {
            font-size: 16px;
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 8px;
        }
        
        .top-item-stats {
            display: flex;
            gap: 15px;
            font-size: 14px;
        }
        
        .stat-qty {
            color: var(--neutral-light);
        }
        
        .stat-total {
            color: var(--success);
            font-weight: 600;
        }
        
        .summary-content p {
            margin-bottom: 8px;
            color: var(--neutral-medium);
        }
        
        .summary-content strong {
            color: var(--primary-dark);
            font-weight: 600;
        }
        
        @media (max-width: 1200px) {
            .form-row {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .top-items-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .top-items-grid {
                grid-template-columns: 1fr;
            }
            
            .table th, .table td {
                padding: 15px 10px;
                font-size: 13px;
            }
        }
    </style>
</body>
</html>