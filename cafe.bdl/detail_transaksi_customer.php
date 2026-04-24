<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

// Hanya customer yang bisa akses halaman ini
if (!isCustomer()) {
    redirectWithMessage('index.php', 'error', 'Akses ditolak! Halaman ini hanya untuk customer.');
}

$conn = getConnection();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    redirectWithMessage('riwayat_transaksi.php', 'error', 'ID transaksi tidak valid!');
}

// Get transaction data
$trs_query = mysqli_query($conn, "SELECT * FROM transaksi WHERE id_transaksi = $id");

if (!$trs_query) {
    redirectWithMessage('riwayat_transaksi.php', 'error', 'Error mengambil data transaksi: ' . mysqli_error($conn));
}

$trs = mysqli_fetch_assoc($trs_query);

if (!$trs) {
    redirectWithMessage('riwayat_transaksi.php', 'error', 'Transaksi tidak ditemukan!');
}

// Get transaction details
$detail_query = mysqli_query($conn, "
    SELECT m.nama_menu, d.qty, d.subtotal, m.harga
    FROM detail_transaksi d 
    JOIN menu m ON d.id_menu = m.id_menu
    WHERE d.id_transaksi = $id
    ORDER BY d.id_detail
");

if (!$detail_query) {
    redirectWithMessage('riwayat_transaksi.php', 'error', 'Error mengambil detail transaksi: ' . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi #<?= $id ?> | Cafe POS System</title>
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
                    <h1><i class="fas fa-receipt"></i> Detail Transaksi</h1>
                    <p style="color: var(--neutral-light); font-size: 14px; margin-top: 5px;">
                        Transaksi #<?= str_pad($trs['id_transaksi'], 4, '0', STR_PAD_LEFT) ?> - <?= date('d/m/Y H:i', strtotime($trs['tanggal'])) ?>
                    </p>
                </div>
                <div class="header-right">
                    <a href="riwayat_transaksi.php" class="action-btn action-btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button onclick="window.print()" class="action-btn action-btn-primary">
                        <i class="fas fa-print"></i> Cetak Struk
                    </button>
                </div>
            </header>
            
            <!-- Content Container -->
            <div class="content-container">
                <div class="grid-card" style="max-width: 1000px; margin: 0 auto;">
                    <!-- Transaction Header -->
                    <div style="text-align: center; margin-bottom: 40px; padding-bottom: 30px; border-bottom: 2px solid rgba(212, 175, 55, 0.2);">
                        <div class="logo-icon" style="margin: 0 auto 20px; width: 80px; height: 80px; font-size: 32px;">
                            <i class="fas fa-coffee"></i>
                        </div>
                        <h2 style="color: var(--primary-dark); margin-bottom: 10px;">CAFE POS SYSTEM</h2>
                        <p style="color: var(--neutral-light);">Premium Coffee & More</p>
                        <p style="color: var(--neutral-light); font-size: 14px; margin-top: 5px;">
                            Jl. Contoh No. 123, Kota Contoh - (021) 123-4567
                        </p>
                    </div>
                    
                    <!-- Customer & Transaction Info -->
                    <div class="transaction-header">
                        <div class="info-section">
                            <h4><i class="fas fa-user"></i> Informasi Customer</h4>
                            <div class="info-row">
                                <span class="info-label">Nama:</span>
                                <span class="info-value"><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Username:</span>
                                <span class="info-value"><?= htmlspecialchars($_SESSION['username']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Role:</span>
                                <span class="info-value"><?= ucfirst($_SESSION['role']) ?></span>
                            </div>
                        </div>
                        
                        <div class="info-section">
                            <h4><i class="fas fa-receipt"></i> Informasi Transaksi</h4>
                            <div class="info-row">
                                <span class="info-label">ID Transaksi:</span>
                                <span class="info-value">#<?= str_pad($trs['id_transaksi'], 4, '0', STR_PAD_LEFT) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Tanggal:</span>
                                <span class="info-value"><?= date('d/m/Y', strtotime($trs['tanggal'])) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Waktu:</span>
                                <span class="info-value"><?= date('H:i:s', strtotime($trs['tanggal'])) ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Transaction Items -->
                    <div style="margin: 40px 0;">
                        <h3 style="color: var(--primary-main); margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid rgba(212, 175, 55, 0.2);">
                            <i class="fas fa-list"></i> Daftar Pembelian
                        </h3>
                        
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Menu</th>
                                        <th>Harga Satuan</th>
                                        <th>Qty</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $no = 1;
                                    $total_qty = 0;
                                    if (mysqli_num_rows($detail_query) > 0) {
                                        mysqli_data_seek($detail_query, 0);
                                        while ($d = mysqli_fetch_assoc($detail_query)) { 
                                            $total_qty += $d['qty'];
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($d['nama_menu']) ?></td>
                                        <td>Rp <?= formatAngka($d['harga']) ?></td>
                                        <td><?= $d['qty'] ?></td>
                                        <td><strong>Rp <?= formatAngka($d['subtotal']) ?></strong></td>
                                    </tr>
                                    <?php } 
                                    } else { ?>
                                    <tr>
                                        <td colspan="5" class="empty-state" style="text-align: center; padding: 40px;">
                                            <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                                            <p>Tidak ada item dalam transaksi ini</p>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Transaction Summary -->
                    <div class="transaction-summary">
                        <div class="summary-row">
                            <div class="summary-label">Total Items:</div>
                            <div class="summary-value"><?= $total_qty ?> item(s)</div>
                        </div>
                        <div class="summary-row">
                            <div class="summary-label">Subtotal:</div>
                            <div class="summary-value">Rp <?= formatAngka($trs['total']) ?></div>
                        </div>
                        <div class="summary-row">
                            <div class="summary-label">Pajak (3%):</div>
                            <div class="summary-value">Rp <?= formatAngka($trs['pajak']) ?></div>
                        </div>
                        <div class="summary-row total">
                            <div class="summary-label">Grand Total:</div>
                            <div class="summary-value" style="color: var(--success-light); font-size: 28px; font-weight: 800;">
                                Rp <?= formatAngka($trs['grand_total']) ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Info -->
                    <div style="margin-top: 40px; padding: 25px; background: rgba(212, 175, 55, 0.05); border-radius: var(--radius-md); border-left: 4px solid var(--gold-main);">
                        <h4 style="color: var(--primary-dark); margin-bottom: 15px;">
                            <i class="fas fa-credit-card"></i> Informasi Pembayaran
                        </h4>
                        <div class="info-row">
                            <span class="info-label">Status:</span>
                            <span class="badge badge-success">LUNAS</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Metode Pembayaran:</span>
                            <span class="info-value">Tunai</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Kasir:</span>
                            <span class="info-value">Admin Cafe</span>
                        </div>
                    </div>
                    
                    <!-- Footer Notes -->
                    <div style="margin-top: 40px; text-align: center; color: var(--neutral-light); font-size: 14px; border-top: 1px solid rgba(0, 0, 0, 0.1); padding-top: 20px;">
                        <p>Terima kasih telah berbelanja di Cafe POS System!</p>
                        <p style="margin-top: 5px;">Struk ini adalah bukti pembayaran yang sah.</p>
                        <p style="margin-top: 5px; font-style: italic;">"Hidup ini seperti secangkir kopi, semua tergantung bagaimana kamu menyeduhnya."</p>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="form-actions" style="margin-top: 40px; display: flex; gap: 15px; justify-content: center;">
                        <a href="riwayat_transaksi.php" class="action-btn action-btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Riwayat
                        </a>
                        <button onclick="window.print()" class="action-btn action-btn-primary">
                            <i class="fas fa-print"></i> Cetak Struk
                        </button>
                        <a href="cetak_struk.php?id=<?= $id ?>" target="_blank" class="action-btn action-btn-primary" style="background: linear-gradient(135deg, #795548, #5D4037);">
                            <i class="fas fa-file-pdf"></i> Download PDF
                        </a>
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
        .transaction-header {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .info-section {
            background: rgba(212, 175, 55, 0.05);
            border-radius: var(--radius-md);
            padding: 25px;
            border: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .info-section h4 {
            color: var(--primary-main);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(212, 175, 55, 0.2);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 600;
            color: var(--primary-dark);
        }
        
        .info-value {
            color: var(--neutral-main);
            font-weight: 500;
        }
        
        .transaction-summary {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.05), rgba(193, 154, 107, 0.05));
            border-radius: var(--radius-lg);
            padding: 30px;
            margin-top: 30px;
            border: 2px solid rgba(212, 175, 55, 0.1);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 0;
            font-size: 18px;
            border-bottom: 1px solid rgba(212, 175, 55, 0.2);
        }
        
        .summary-row:last-child {
            border-bottom: none;
        }
        
        .summary-row.total {
            font-weight: 700;
            font-size: 22px;
            margin-top: 20px;
            padding-top: 25px;
            border-top: 2px solid rgba(212, 175, 55, 0.3);
        }
        
        .summary-label {
            color: var(--primary-dark);
            font-size: 20px;
        }
        
        .summary-value {
            color: var(--neutral-main);
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .transaction-header {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        @media print {
            .sidebar, .top-header, .form-actions, .mobile-menu-toggle {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0 !important;
            }
            
            .grid-card {
                box-shadow: none !important;
                border: none !important;
                padding: 20px !important;
            }
            
            body {
                background: white !important;
                font-size: 12px !important;
            }
            
            .transaction-header {
                margin-bottom: 20px !important;
            }
            
            .info-section {
                padding: 15px !important;
            }
            
            .summary-row {
                padding: 10px 0 !important;
                font-size: 14px !important;
            }
            
            .summary-row.total {
                font-size: 18px !important;
            }
            
            .table th, .table td {
                padding: 8px 5px !important;
                font-size: 11px !important;
            }
        }
    </style>
</body>
</html>