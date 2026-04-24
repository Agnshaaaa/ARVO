<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

$conn = getConnection();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    redirectWithMessage('index.php', 'error', 'ID transaksi tidak valid!');
}

// Get transaction data
$trs_query = mysqli_query($conn, "SELECT * FROM transaksi WHERE id_transaksi = $id");

if (!$trs_query) {
    redirectWithMessage('index.php', 'error', 'Error mengambil data transaksi: ' . mysqli_error($conn));
}

$trs = mysqli_fetch_assoc($trs_query);

if (!$trs) {
    redirectWithMessage('index.php', 'error', 'Transaksi tidak ditemukan!');
}

// Get transaction details
$detail_query = mysqli_query($conn, "
    SELECT m.nama_menu, d.qty, d.subtotal 
    FROM detail_transaksi d 
    JOIN menu m ON d.id_menu = m.id_menu
    WHERE d.id_transaksi = $id
    ORDER BY d.id_detail
");

if (!$detail_query) {
    redirectWithMessage('index.php', 'error', 'Error mengambil detail transaksi: ' . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi | Cafe POS System</title>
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
                </div>
                <div class="header-right">
                    <a href="index.php" class="action-btn action-btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button onclick="window.print()" class="action-btn action-btn-primary">
                        <i class="fas fa-print"></i> Cetak
                    </button>
                </div>
            </header>
            
            <!-- Content Container -->
            <div class="content-container">
                <div class="grid-card" style="max-width: 1000px; margin: 0 auto;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-shopping-cart"></i>
                            <h3>Transaksi #<?= str_pad($trs['id_transaksi'], 4, '0', STR_PAD_LEFT) ?></h3>
                        </div>
                        <div class="grid-card-actions">
                            <span class="badge badge-success">
                                <?= date('d/m/Y', strtotime($trs['tanggal'])) ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Transaction Info -->
                    <div class="transaction-info">
                        <div class="info-row">
                            <div class="info-label">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Tanggal & Waktu</span>
                            </div>
                            <div class="info-value">
                                <?= date('d/m/Y H:i:s', strtotime($trs['tanggal'])) ?>
                            </div>
                        </div>
                        
                        <div class="info-row">
                            <div class="info-label">
                                <i class="fas fa-hashtag"></i>
                                <span>ID Transaksi</span>
                            </div>
                            <div class="info-value">
                                #<?= str_pad($trs['id_transaksi'], 4, '0', STR_PAD_LEFT) ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Transaction Items -->
                    <div class="table-responsive" style="margin: 30px 0;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Menu</th>
                                    <th>Qty</th>
                                    <th>Harga Satuan</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                $total_qty = 0;
                                if (mysqli_num_rows($detail_query) > 0) {
                                    while ($d = mysqli_fetch_assoc($detail_query)) { 
                                        $total_qty += $d['qty'];
                                        $harga_satuan = $d['subtotal'] / $d['qty'];
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($d['nama_menu']) ?></td>
                                    <td><?= $d['qty'] ?></td>
                                    <td>Rp <?= formatAngka($harga_satuan) ?></td>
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
                    
                    <!-- Transaction Summary -->
                    <div class="transaction-summary">
                        <div class="summary-row">
                            <div class="summary-label">Total Items:</div>
                            <div class="summary-value"><?= $total_qty ?> items</div>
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
                            <div class="summary-value" style="color: var(--success-light); font-size: 24px;">
                                Rp <?= formatAngka($trs['grand_total']) ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Footer Actions -->
                    <div class="form-actions" style="margin-top: 40px;">
                        <a href="index.php" class="action-btn action-btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                        </a>
                        <button onclick="window.print()" class="action-btn action-btn-primary">
                            <i class="fas fa-print"></i> Cetak Struk
                        </button>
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
        .transaction-info {
            background: rgba(212, 175, 55, 0.05);
            border-radius: var(--radius-md);
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid rgba(212, 175, 55, 0.1);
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
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: var(--primary-dark);
        }
        
        .info-value {
            font-weight: 500;
            color: var(--neutral-main);
        }
        
        .transaction-summary {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.05), rgba(193, 154, 107, 0.05));
            border-radius: var(--radius-md);
            padding: 30px;
            margin-top: 30px;
            border: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            font-size: 16px;
            border-bottom: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .summary-row:last-child {
            border-bottom: none;
        }
        
        .summary-row.total {
            font-weight: 700;
            font-size: 20px;
            margin-top: 15px;
            padding-top: 20px;
            border-top: 2px solid rgba(212, 175, 55, 0.2);
        }
        
        .summary-label {
            color: var(--primary-dark);
        }
        
        .summary-value {
            color: var(--neutral-main);
            font-weight: 600;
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
                border: 1px solid #ddd !important;
            }
            
            body {
                background: white !important;
            }
        }
    </style>
</body>
</html>