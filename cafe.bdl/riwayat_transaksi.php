<?php
require_once "config.php";
require_once "functions.php";

// Hanya customer yang bisa akses
if (!isCustomer()) {
    if (isKasir()) {
        header('Location: index.php');
    } else {
        header('Location: login.php');
    }
    exit();
}


// Hanya customer yang bisa akses halaman ini
if (!isCustomer()) {
    redirectWithMessage('index.php', 'error', 'Akses ditolak! Halaman ini hanya untuk customer.');
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Ambil data transaksi customer
// NOTE: Di database saat ini, transaksi tidak terhubung ke user_id
// Kita perlu modifikasi database atau asumsikan semua transaksi milik customer yang login

// Untuk sementara, kita ambil semua transaksi (nanti perlu dimodifikasi)
$transaksi_query = mysqli_query($conn, "
    SELECT t.*, 
           (SELECT COUNT(*) FROM detail_transaksi dt WHERE dt.id_transaksi = t.id_transaksi) as jumlah_item
    FROM transaksi t 
    ORDER BY t.tanggal DESC
");

if (!$transaksi_query) {
    die("Error mengambil data transaksi: " . mysqli_error($conn));
}

// Hitung total belanja customer
$total_belanja_query = mysqli_query($conn, "
    SELECT COALESCE(SUM(grand_total), 0) as total 
    FROM transaksi
");
$total_belanja = $total_belanja_query ? mysqli_fetch_assoc($total_belanja_query)['total'] : 0;

// Hitung jumlah transaksi
$jumlah_transaksi = mysqli_num_rows($transaksi_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi | Cafe POS System</title>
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
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <h1><i class="fas fa-history"></i> Riwayat Transaksi</h1>
                    <p style="color: var(--neutral-light); font-size: 14px; margin-top: 5px;">
                        Selamat datang, <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong>! Berikut adalah riwayat transaksi Anda.
                    </p>
                </div>
                <div class="header-right">
                    <div class="quick-stats">
                        <div class="stat-item">
                            <div class="stat-value"><?= $jumlah_transaksi ?></div>
                            <div class="stat-label">Total Transaksi</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value">Rp <?= formatAngka($total_belanja) ?></div>
                            <div class="stat-label">Total Belanja</div>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Content Container -->
            <div class="content-container">
                <!-- Welcome Card -->
                <section class="welcome-card">
                    <div class="welcome-content">
                        <h1 class="welcome-title">
                            Riwayat Belanja Anda <span class="highlight"><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></span> 👋
                        </h1>
                        <p class="welcome-description">
                            Lihat semua riwayat transaksi dan detail pembelian Anda di Cafe POS System. 
                            Anda telah melakukan <strong><?= $jumlah_transaksi ?> transaksi</strong> dengan total belanja 
                            <strong>Rp <?= formatAngka($total_belanja) ?></strong>.
                        </p>
                        <div class="welcome-stats">
                            <div class="welcome-stat">
                                <i class="fas fa-shopping-cart"></i>
                                <div>
                                    <h3><?= $jumlah_transaksi ?></h3>
                                    <p>Total Transaksi</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-coins"></i>
                                <div>
                                    <h3>Rp <?= formatAngka($total_belanja) ?></h3>
                                    <p>Total Belanja</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-calendar-alt"></i>
                                <div>
                                    <h3><?= date('d M Y') ?></h3>
                                    <p>Tanggal Hari Ini</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                
                <!-- Filter Section -->
                <div class="grid-card" style="margin-bottom: 30px;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-filter"></i>
                            <h3>Filter Transaksi</h3>
                        </div>
                    </div>
                    
                    <form method="GET" action="" class="filter-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tanggal_dari" class="form-label">
                                    <i class="fas fa-calendar"></i> Dari Tanggal
                                </label>
                                <input type="date" id="tanggal_dari" name="tanggal_dari" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="tanggal_sampai" class="form-label">
                                    <i class="fas fa-calendar"></i> Sampai Tanggal
                                </label>
                                <input type="date" id="tanggal_sampai" name="tanggal_sampai" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="status" class="form-label">
                                    <i class="fas fa-tag"></i> Status
                                </label>
                                <select id="status" name="status" class="form-control">
                                    <option value="">Semua Status</option>
                                    <option value="lunas">Lunas</option>
                                    <option value="pending">Pending</option>
                                    <option value="batal">Batal</option>
                                </select>
                            </div>
                            
                            <div class="form-actions" style="margin-top: 25px;">
                                <button type="submit" class="action-btn action-btn-primary">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                                <button type="button" onclick="resetFilter()" class="action-btn action-btn-secondary">
                                    <i class="fas fa-redo"></i> Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Transactions List -->
                <div class="grid-card">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-list"></i>
                            <h3>Daftar Transaksi</h3>
                        </div>
                        <div class="grid-card-actions">
                            <button onclick="printRiwayat()" class="action-btn action-btn-secondary">
                                <i class="fas fa-print"></i> Cetak
                            </button>
                            <button onclick="exportToPDF()" class="action-btn action-btn-primary">
                                <i class="fas fa-file-pdf"></i> Export PDF
                            </button>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID Transaksi</th>
                                    <th>Tanggal</th>
                                    <th>Jumlah Item</th>
                                    <th>Subtotal</th>
                                    <th>Pajak (3%)</th>
                                    <th>Grand Total</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if (mysqli_num_rows($transaksi_query) > 0) {
                                    mysqli_data_seek($transaksi_query, 0);
                                    while ($transaksi = mysqli_fetch_assoc($transaksi_query)) { 
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-primary">
                                            #<?= str_pad($transaksi['id_transaksi'], 4, '0', STR_PAD_LEFT) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= date('d/m/Y', strtotime($transaksi['tanggal'])) ?><br>
                                        <small style="color: var(--neutral-light);">
                                            <?= date('H:i', strtotime($transaksi['tanggal'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge badge-warning">
                                            <?= $transaksi['jumlah_item'] ?> item
                                        </span>
                                    </td>
                                    <td>Rp <?= formatAngka($transaksi['total']) ?></td>
                                    <td>Rp <?= formatAngka($transaksi['pajak']) ?></td>
                                    <td>
                                        <strong style="color: var(--success-light);">
                                            Rp <?= formatAngka($transaksi['grand_total']) ?>
                                        </strong>
                                    </td>
                                    <td>
                                        <div class="action-cell">
                                            <a href="detail_transaksi_customer.php?id=<?= $transaksi['id_transaksi'] ?>" 
                                               class="action-icon action-icon-view" title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="cetak_struk.php?id=<?= $transaksi['id_transaksi'] ?>" 
                                               target="_blank"
                                               class="action-icon action-icon-print" title="Cetak Struk">
                                                <i class="fas fa-print"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php } 
                                } else { ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <div class="empty-state-icon">
                                                <i class="fas fa-receipt"></i>
                                            </div>
                                            <h3>Belum ada transaksi</h3>
                                            <p>Anda belum melakukan transaksi apapun</p>
                                            <p style="font-size: 14px; color: var(--neutral-light); margin-top: 10px;">
                                                Silakan melakukan pembelian di kasir untuk melihat riwayat transaksi
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if (mysqli_num_rows($transaksi_query) > 0): ?>
                    <div class="pagination" style="margin-top: 30px; display: flex; justify-content: center; gap: 10px;">
                        <button class="action-btn action-btn-secondary">
                            <i class="fas fa-chevron-left"></i> Sebelumnya
                        </button>
                        <span style="padding: 10px 20px; background: rgba(212, 175, 55, 0.1); border-radius: var(--radius-sm);">
                            Halaman 1 dari 1
                        </span>
                        <button class="action-btn action-btn-secondary">
                            Berikutnya <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Summary Card -->
                <div class="grid-card">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-chart-pie"></i>
                            <h3>Ringkasan Belanja</h3>
                        </div>
                    </div>
                    
                    <div class="summary-grid">
                        <div class="summary-item">
                            <div class="summary-icon" style="background: rgba(212, 175, 55, 0.1);">
                                <i class="fas fa-shopping-cart" style="color: var(--gold-main);"></i>
                            </div>
                            <div class="summary-content">
                                <h4><?= $jumlah_transaksi ?></h4>
                                <p>Total Transaksi</p>
                            </div>
                        </div>
                        
                        <div class="summary-item">
                            <div class="summary-icon" style="background: rgba(46, 125, 50, 0.1);">
                                <i class="fas fa-coins" style="color: var(--success);"></i>
                            </div>
                            <div class="summary-content">
                                <h4>Rp <?= formatAngka($total_belanja) ?></h4>
                                <p>Total Belanja</p>
                            </div>
                        </div>
                        
                        <div class="summary-item">
                            <div class="summary-icon" style="background: rgba(2, 136, 209, 0.1);">
                                <i class="fas fa-box" style="color: var(--info);"></i>
                            </div>
                            <?php
                            // Hitung total item yang dibeli
                            $total_items_query = mysqli_query($conn, "
                                SELECT SUM(qty) as total_items 
                                FROM detail_transaksi
                            ");
                            $total_items = $total_items_query ? mysqli_fetch_assoc($total_items_query)['total_items'] : 0;
                            ?>
                            <div class="summary-content">
                                <h4><?= $total_items ?></h4>
                                <p>Total Item Dibeli</p>
                            </div>
                        </div>
                        
                        <div class="summary-item">
                            <div class="summary-icon" style="background: rgba(237, 108, 2, 0.1);">
                                <i class="fas fa-percentage" style="color: var(--warning);"></i>
                            </div>
                            <?php
                            // Hitung total pajak
                            $total_tax_query = mysqli_query($conn, "
                                SELECT SUM(pajak) as total_tax 
                                FROM transaksi
                            ");
                            $total_tax = $total_tax_query ? mysqli_fetch_assoc($total_tax_query)['total_tax'] : 0;
                            ?>
                            <div class="summary-content">
                                <h4>Rp <?= formatAngka($total_tax) ?></h4>
                                <p>Total Pajak Dibayar</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Footer -->
                <footer class="main-footer">
                    <div class="footer-content">
                        <div class="footer-left">
                            <p><strong>© <?= date('Y') ?> Cafe POS Customer</strong> - Riwayat Transaksi Anda</p>
                            <p>Terakhir update: <?= date('d/m/Y H:i:s') ?></p>
                        </div>
                        <div class="footer-right">
                            <div class="refresh-timer">
                                <i class="fas fa-sync-alt"></i>
                                <span id="refresh-timer">Auto refresh: 60 detik</span>
                            </div>
                        </div>
                    </div>
                </footer>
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
        let refreshTime = 60;
        const refreshTimer = document.getElementById('refresh-timer');
        
        if (refreshTimer) {
            const timerInterval = setInterval(() => {
                refreshTime--;
                refreshTimer.textContent = `Auto refresh: ${refreshTime} detik`;
                
                if (refreshTime <= 0) {
                    clearInterval(timerInterval);
                    window.location.reload();
                }
            }, 1000);
        }
        
        // Reset filter
        function resetFilter() {
            document.querySelector('.filter-form').reset();
            window.location.href = 'riwayat_transaksi.php';
        }
        
        // Print riwayat
        function printRiwayat() {
            window.print();
        }
        
        // Export to PDF (simulasi)
        function exportToPDF() {
            alert('Fitur export PDF akan segera tersedia!');
            // Di sini bisa diintegrasikan dengan library PDF seperti jsPDF
        }
        
        // Toggle Sidebar
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            if (sidebar) {
                sidebar.classList.toggle('active');
            }
        }
        
        // Add animation on load
        document.addEventListener('DOMContentLoaded', function() {
            const gridCards = document.querySelectorAll('.grid-card');
            gridCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('fade-in-up');
            });
        });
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
            align-items: end;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }
        
        .summary-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: white;
            border-radius: var(--radius-md);
            border: 1px solid rgba(212, 175, 55, 0.1);
            transition: all var(--transition-normal);
        }
        
        .summary-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }
        
        .summary-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .summary-content h4 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 5px;
        }
        
        .summary-content p {
            font-size: 14px;
            color: var(--neutral-light);
        }
        
        .action-icon-print {
            background: rgba(121, 85, 72, 0.1);
            color: #795548;
        }
        
        .action-icon-print:hover {
            background: rgba(121, 85, 72, 0.2);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }
        
        @media (max-width: 1200px) {
            .form-row {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .summary-grid {
                grid-template-columns: 1fr;
            }
            
            .table th, .table td {
                padding: 12px 8px;
                font-size: 13px;
            }
            
            .action-cell {
                flex-direction: column;
                gap: 5px;
            }
        }
        
        @media print {
            .sidebar, .top-header, .grid-card-actions, .filter-form, 
            .main-footer, .mobile-menu-toggle, .pagination {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0 !important;
            }
            
            .grid-card {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }
            
            body {
                background: white !important;
            }
        }
    </style>
</body>
</html>