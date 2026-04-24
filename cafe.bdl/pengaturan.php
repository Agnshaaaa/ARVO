<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

// Hanya kasir yang bisa mengakses
if (!isKasir()) {
    redirectWithMessage('login.php', 'error', 'Akses ditolak! Hanya untuk kasir.');
}

$conn = getConnection();

// Initialize settings array from session or default
$settings = $_SESSION['cafe_settings'] ?? [
    'nama_cafe' => 'Cafe POS System',
    'alamat_cafe' => 'Jl. Contoh No. 123, Kota Contoh',
    'telepon_cafe' => '(021) 123-4567',
    'pajak' => 3.0,
    'currency' => 'IDR',
    'timezone' => 'Asia/Jakarta',
    'receipt_header' => 'Terima kasih telah berkunjung!',
    'receipt_footer' => 'Struk ini sebagai bukti pembayaran yang sah'
];

// Handle update system settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        // Get values from POST, use existing settings as fallback
        $nama_cafe = mysqli_real_escape_string($conn, $_POST['nama_cafe'] ?? $settings['nama_cafe']);
        $alamat_cafe = mysqli_real_escape_string($conn, $_POST['alamat_cafe'] ?? $settings['alamat_cafe']);
        $telepon_cafe = mysqli_real_escape_string($conn, $_POST['telepon_cafe'] ?? $settings['telepon_cafe']);
        $pajak = (float)($_POST['pajak'] ?? $settings['pajak']);
        $currency = mysqli_real_escape_string($conn, $_POST['currency'] ?? $settings['currency']);
        $timezone = mysqli_real_escape_string($conn, $_POST['timezone'] ?? $settings['timezone']);
        $receipt_header = mysqli_real_escape_string($conn, $_POST['receipt_header'] ?? $settings['receipt_header']);
        $receipt_footer = mysqli_real_escape_string($conn, $_POST['receipt_footer'] ?? $settings['receipt_footer']);
        
        // Update settings in session
        $_SESSION['cafe_settings'] = [
            'nama_cafe' => $nama_cafe,
            'alamat_cafe' => $alamat_cafe,
            'telepon_cafe' => $telepon_cafe,
            'pajak' => $pajak,
            'currency' => $currency,
            'timezone' => $timezone,
            'receipt_header' => $receipt_header,
            'receipt_footer' => $receipt_footer
        ];
        
        // Also update local settings variable for immediate use
        $settings = $_SESSION['cafe_settings'];
        
        $success = "Pengaturan sistem berhasil diperbarui!";
    }
    
    // Handle backup database
    if (isset($_POST['backup_database'])) {
        $backup_file = 'backup/db_backup_' . date('Y-m-d_H-i-s') . '.sql';
        
        // Create backup directory if not exists
        if (!file_exists('backup')) {
            mkdir('backup', 0777, true);
        }
        
        // Simple backup simulation
        $backup_content = "-- Cafe POS Database Backup\n";
        $backup_content .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $backup_content .= "-- Database: " . DB_NAME . "\n\n";
        
        // Get all tables
        $tables_query = mysqli_query($conn, "SHOW TABLES");
        while ($table = mysqli_fetch_array($tables_query)) {
            $table_name = $table[0];
            $backup_content .= "\n-- Table: $table_name\n";
            
            // Get create table statement
            $create_query = mysqli_query($conn, "SHOW CREATE TABLE $table_name");
            $create_row = mysqli_fetch_row($create_query);
            $backup_content .= $create_row[1] . ";\n\n";
            
            // Get table data
            $data_query = mysqli_query($conn, "SELECT * FROM $table_name");
            if (mysqli_num_rows($data_query) > 0) {
                $backup_content .= "INSERT INTO $table_name VALUES\n";
                $rows = [];
                while ($row = mysqli_fetch_row($data_query)) {
                    $values = array_map(function($value) use ($conn) {
                        return mysqli_real_escape_string($conn, $value);
                    }, $row);
                    $rows[] = "('" . implode("','", $values) . "')";
                }
                $backup_content .= implode(",\n", $rows) . ";\n";
            }
        }
        
        // Save to file
        if (file_put_contents($backup_file, $backup_content)) {
            $backup_success = "Backup database berhasil dibuat: " . basename($backup_file);
        } else {
            $backup_error = "Gagal membuat backup database!";
        }
    }
    
    // Handle restore database
    if (isset($_POST['restore_database']) && isset($_FILES['backup_file'])) {
        $backup_file = $_FILES['backup_file']['tmp_name'];
        
        if ($_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
            $content = file_get_contents($backup_file);
            
            // Execute SQL commands
            $queries = explode(';', $content);
            foreach ($queries as $query) {
                $query = trim($query);
                if (!empty($query)) {
                    mysqli_query($conn, $query);
                }
            }
            
            $restore_success = "Restore database berhasil!";
        } else {
            $restore_error = "Gagal mengupload file backup!";
        }
    }
    
    // Handle clear cache
    if (isset($_POST['clear_cache'])) {
        // Clear session cache
        $_SESSION['cache_cleared'] = time();
        $cache_success = "Cache berhasil dibersihkan!";
    }
}

// Get system info
$system_info = [
    'php_version' => phpversion(),
    'mysql_version' => mysqli_get_server_info($conn),
    'server_software' => $_SERVER['SERVER_SOFTWARE'],
    'max_upload_size' => ini_get('upload_max_filesize'),
    'max_execution_time' => ini_get('max_execution_time'),
    'memory_limit' => ini_get('memory_limit')
];

// Get disk usage
$disk_total = disk_total_space(__DIR__);
$disk_free = disk_free_space(__DIR__);
$disk_used = $disk_total - $disk_free;
$disk_usage_percent = $disk_total > 0 ? round(($disk_used / $disk_total) * 100, 2) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem | Cafe POS System</title>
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
                            Konfigurasi <span class="highlight">Sistem Cafe</span>
                        </h1>
                        <p class="welcome-description">
                            Kelola pengaturan sistem, konfigurasi aplikasi, backup data, dan monitoring performa sistem Cafe POS Anda.
                        </p>
                        <div class="welcome-stats">
                            <div class="welcome-stat">
                                <i class="fas fa-server"></i>
                                <div>
                                    <h3><?= $system_info['php_version'] ?></h3>
                                    <p>PHP Version</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-database"></i>
                                <div>
                                    <h3><?= $system_info['mysql_version'] ?></h3>
                                    <p>MySQL Version</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-hdd"></i>
                                <div>
                                    <h3><?= $disk_usage_percent ?>%</h3>
                                    <p>Disk Usage</p>
                                </div>
                            </div>
                            <div class="welcome-stat">
                                <i class="fas fa-memory"></i>
                                <div>
                                    <h3><?= $system_info['memory_limit'] ?></h3>
                                    <p>Memory Limit</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                
                <!-- Settings Tabs -->
                <div class="settings-tabs" style="margin-bottom: 30px;">
                    <div class="tabs-header">
                        <button class="tab-btn active" onclick="openTab('general')">
                            <i class="fas fa-sliders-h"></i> Umum
                        </button>
                        <button class="tab-btn" onclick="openTab('receipt')">
                            <i class="fas fa-receipt"></i> Struk
                        </button>
                        <button class="tab-btn" onclick="openTab('backup')">
                            <i class="fas fa-database"></i> Backup
                        </button>
                        <button class="tab-btn" onclick="openTab('system')">
                            <i class="fas fa-info-circle"></i> Sistem
                        </button>
                    </div>
                </div>
                
                <!-- Flash Messages -->
                <?php if (isset($success)): ?>
                <div class="flash-message flash-success">
                    <div class="flash-content">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($success) ?></span>
                        <button class="flash-close" onclick="this.parentElement.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($backup_success)): ?>
                <div class="flash-message flash-success">
                    <div class="flash-content">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($backup_success) ?></span>
                        <button class="flash-close" onclick="this.parentElement.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($backup_error)): ?>
                <div class="flash-message flash-error">
                    <div class="flash-content">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?= htmlspecialchars($backup_error) ?></span>
                        <button class="flash-close" onclick="this.parentElement.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($restore_success)): ?>
                <div class="flash-message flash-success">
                    <div class="flash-content">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($restore_success) ?></span>
                        <button class="flash-close" onclick="this.parentElement.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($restore_error)): ?>
                <div class="flash-message flash-error">
                    <div class="flash-content">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?= htmlspecialchars($restore_error) ?></span>
                        <button class="flash-close" onclick="this.parentElement.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($cache_success)): ?>
                <div class="flash-message flash-success">
                    <div class="flash-content">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($cache_success) ?></span>
                        <button class="flash-close" onclick="this.parentElement.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- General Settings Tab -->
                <div class="grid-card tab-content active" id="general-tab">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-sliders-h"></i>
                            <h3>Pengaturan Umum</h3>
                        </div>
                    </div>
                    
                    <form method="POST" action="" class="form-container">
                        <input type="hidden" name="update_settings" value="1">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nama_cafe" class="form-label">
                                    <i class="fas fa-store"></i> Nama Cafe
                                </label>
                                <input type="text" 
                                       id="nama_cafe" 
                                       name="nama_cafe" 
                                       class="form-control" 
                                       value="<?= htmlspecialchars($settings['nama_cafe']) ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="telepon_cafe" class="form-label">
                                    <i class="fas fa-phone"></i> Telepon Cafe
                                </label>
                                <input type="text" 
                                       id="telepon_cafe" 
                                       name="telepon_cafe" 
                                       class="form-control" 
                                       value="<?= htmlspecialchars($settings['telepon_cafe']) ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="alamat_cafe" class="form-label">
                                <i class="fas fa-map-marker-alt"></i> Alamat Cafe
                            </label>
                            <textarea id="alamat_cafe" 
                                      name="alamat_cafe" 
                                      class="form-control" 
                                      rows="3"
                                      required><?= htmlspecialchars($settings['alamat_cafe']) ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="pajak" class="form-label">
                                    <i class="fas fa-percentage"></i> Pajak (%)
                                </label>
                                <input type="number" 
                                       id="pajak" 
                                       name="pajak" 
                                       class="form-control" 
                                       value="<?= $settings['pajak'] ?>" 
                                       min="0" 
                                       max="100" 
                                       step="0.1" 
                                       required>
                                <small style="color: var(--neutral-light);">Persentase pajak yang diterapkan</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="currency" class="form-label">
                                    <i class="fas fa-money-bill-wave"></i> Mata Uang
                                </label>
                                <select id="currency" name="currency" class="form-control" required>
                                    <option value="IDR" <?= $settings['currency'] == 'IDR' ? 'selected' : '' ?>>IDR (Rupiah)</option>
                                    <option value="USD" <?= $settings['currency'] == 'USD' ? 'selected' : '' ?>>USD (Dollar)</option>
                                    <option value="EUR" <?= $settings['currency'] == 'EUR' ? 'selected' : '' ?>>EUR (Euro)</option>
                                    <option value="SGD" <?= $settings['currency'] == 'SGD' ? 'selected' : '' ?>>SGD (Dollar Singapura)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="timezone" class="form-label">
                                    <i class="fas fa-globe"></i> Zona Waktu
                                </label>
                                <select id="timezone" name="timezone" class="form-control" required>
                                    <option value="Asia/Jakarta" <?= $settings['timezone'] == 'Asia/Jakarta' ? 'selected' : '' ?>>Asia/Jakarta (WIB)</option>
                                    <option value="Asia/Makassar" <?= $settings['timezone'] == 'Asia/Makassar' ? 'selected' : '' ?>>Asia/Makassar (WITA)</option>
                                    <option value="Asia/Jayapura" <?= $settings['timezone'] == 'Asia/Jayapura' ? 'selected' : '' ?>>Asia/Jayapura (WIT)</option>
                                    <option value="UTC" <?= $settings['timezone'] == 'UTC' ? 'selected' : '' ?>>UTC</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="action-btn action-btn-primary">
                                <i class="fas fa-save"></i> Simpan Pengaturan
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Receipt Settings Tab -->
                <div class="grid-card tab-content" id="receipt-tab" style="display: none;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-receipt"></i>
                            <h3>Pengaturan Struk</h3>
                        </div>
                    </div>
                    
                    <form method="POST" action="" class="form-container">
                        <input type="hidden" name="update_settings" value="1">
                        <div class="form-group">
                            <label for="receipt_header" class="form-label">
                                <i class="fas fa-heading"></i> Header Struk
                            </label>
                            <textarea id="receipt_header" 
                                      name="receipt_header" 
                                      class="form-control" 
                                      rows="3"
                                      placeholder="Pesan yang muncul di bagian atas struk..."
                                      required><?= htmlspecialchars($settings['receipt_header']) ?></textarea>
                            <small style="color: var(--neutral-light);">Contoh: "Terima kasih telah berkunjung!"</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="receipt_footer" class="form-label">
                                <i class="fas fa-file-alt"></i> Footer Struk
                            </label>
                            <textarea id="receipt_footer" 
                                      name="receipt_footer" 
                                      class="form-control" 
                                      rows="3"
                                      placeholder="Pesan yang muncul di bagian bawah struk..."
                                      required><?= htmlspecialchars($settings['receipt_footer']) ?></textarea>
                            <small style="color: var(--neutral-light);">Contoh: "Struk ini sebagai bukti pembayaran yang sah"</small>
                        </div>
                        
                        <!-- Receipt Preview -->
                        <div class="receipt-preview" style="margin: 30px 0; padding: 30px; background: white; border-radius: var(--radius-lg); border: 2px dashed rgba(212, 175, 55, 0.3);">
                            <h4 style="color: var(--primary-main); margin-bottom: 20px; text-align: center;">
                                <i class="fas fa-eye"></i> Preview Struk
                            </h4>
                            <div class="preview-content" style="font-family: monospace; line-height: 1.6;">
                                <div style="text-align: center; margin-bottom: 15px; font-weight: bold;">
                                    <?= htmlspecialchars($settings['nama_cafe']) ?>
                                </div>
                                <div style="text-align: center; margin-bottom: 15px; font-size: 14px;">
                                    <?= htmlspecialchars($settings['alamat_cafe']) ?><br>
                                    <?= htmlspecialchars($settings['telepon_cafe']) ?>
                                </div>
                                <hr style="border: none; border-top: 1px dashed #ccc; margin: 15px 0;">
                                <div style="text-align: center; margin: 15px 0; font-size: 13px; color: #666;">
                                    <?= htmlspecialchars($settings['receipt_header']) ?>
                                </div>
                                <hr style="border: none; border-top: 1px dashed #ccc; margin: 15px 0;">
                                <div style="margin: 15px 0;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                        <span>Espresso</span>
                                        <span>Rp 25,000</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                        <span>Croissant</span>
                                        <span>Rp 20,000</span>
                                    </div>
                                </div>
                                <hr style="border: none; border-top: 1px dashed #ccc; margin: 15px 0;">
                                <div style="display: flex; justify-content: space-between; font-weight: bold; margin: 15px 0;">
                                    <span>TOTAL</span>
                                    <span>Rp 45,000</span>
                                </div>
                                <hr style="border: none; border-top: 1px dashed #ccc; margin: 15px 0;">
                                <div style="text-align: center; margin: 15px 0; font-size: 13px; color: #666;">
                                    <?= htmlspecialchars($settings['receipt_footer']) ?>
                                </div>
                                <div style="text-align: center; margin-top: 15px; font-size: 12px; color: #999;">
                                    <?= date('d/m/Y H:i:s') ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="action-btn action-btn-primary">
                                <i class="fas fa-save"></i> Simpan Pengaturan Struk
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Backup Settings Tab -->
                <div class="grid-card tab-content" id="backup-tab" style="display: none;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-database"></i>
                            <h3>Backup & Restore Database</h3>
                        </div>
                    </div>
                    
                    <div class="backup-options">
                        <!-- Backup Section -->
                        <div class="backup-section" style="margin-bottom: 40px; padding-bottom: 30px; border-bottom: 1px solid rgba(212, 175, 55, 0.1);">
                            <h4 style="color: var(--primary-main); margin-bottom: 20px;">
                                <i class="fas fa-download"></i> Backup Database
                            </h4>
                            <p style="color: var(--neutral-light); margin-bottom: 20px;">
                                Buat backup database untuk mengamankan data transaksi, menu, dan pengaturan.
                            </p>
                            
                            <form method="POST" action="">
                                <input type="hidden" name="backup_database" value="1">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-calendar"></i> Backup Terakhir
                                        </label>
                                        <?php
                                        $backup_files = glob('backup/*.sql');
                                        $latest_backup = $backup_files ? date('d/m/Y H:i:s', filemtime(max($backup_files))) : 'Belum ada backup';
                                        ?>
                                        <div style="padding: 15px; background: rgba(212, 175, 55, 0.05); border-radius: var(--radius-md);">
                                            <strong><?= $latest_backup ?></strong>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-hdd"></i> Jumlah Backup
                                        </label>
                                        <div style="padding: 15px; background: rgba(212, 175, 55, 0.05); border-radius: var(--radius-md);">
                                            <strong><?= count($backup_files) ?> file backup</strong>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-actions" style="margin-top: 30px;">
                                    <button type="submit" class="action-btn action-btn-primary">
                                        <i class="fas fa-database"></i> Buat Backup Sekarang
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Restore Section -->
                        <div class="restore-section" style="margin-bottom: 40px;">
                            <h4 style="color: var(--primary-main); margin-bottom: 20px;">
                                <i class="fas fa-upload"></i> Restore Database
                            </h4>
                            <p style="color: var(--neutral-light); margin-bottom: 20px;">
                                Restore database dari file backup. <span style="color: var(--warning);">PERHATIAN: Tindakan ini akan menimpa data yang ada!</span>
                            </p>
                            
                            <form method="POST" action="" enctype="multipart/form-data">
                                <input type="hidden" name="restore_database" value="1">
                                <div class="form-group">
                                    <label for="backup_file" class="form-label">
                                        <i class="fas fa-file-upload"></i> Pilih File Backup
                                    </label>
                                    <input type="file" 
                                           id="backup_file" 
                                           name="backup_file" 
                                           class="form-control" 
                                           accept=".sql,.txt"
                                           required>
                                    <small style="color: var(--neutral-light);">Hanya file SQL (maksimal 10MB)</small>
                                </div>
                                
                                <div class="form-actions" style="margin-top: 30px;">
                                    <button type="submit" class="action-btn action-btn-secondary" 
                                            onclick="return confirm('PERINGATAN: Restore database akan menimpa semua data yang ada!\\n\\nApakah Anda yakin ingin melanjutkan?')">
                                        <i class="fas fa-redo"></i> Restore Database
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <!-- List Backup Files -->
                        <?php if (!empty($backup_files)): ?>
                        <div class="backup-list-section">
                            <h4 style="color: var(--primary-main); margin-bottom: 20px;">
                                <i class="fas fa-list"></i> Daftar File Backup
                            </h4>
                            
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Nama File</th>
                                            <th>Tanggal</th>
                                            <th>Ukuran</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        rsort($backup_files); // Sort descending by date
                                        foreach (array_slice($backup_files, 0, 10) as $file): 
                                            $filename = basename($file);
                                            $filesize = filesize($file);
                                            $filedate = date('d/m/Y H:i:s', filemtime($file));
                                        ?>
                                        <tr>
                                            <td>
                                                <i class="fas fa-file-alt" style="color: var(--gold-main); margin-right: 10px;"></i>
                                                <?= htmlspecialchars($filename) ?>
                                            </td>
                                            <td><?= $filedate ?></td>
                                            <td><?= formatBytes($filesize) ?></td>
                                            <td>
                                                <div class="action-cell">
                                                    <a href="<?= $file ?>" download class="action-icon action-icon-view" title="Download">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                    <a href="javascript:void(0)" 
                                                       onclick="deleteBackup('<?= $filename ?>')"
                                                       class="action-icon action-icon-delete" title="Hapus">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- System Info Tab -->
                <div class="grid-card tab-content" id="system-tab" style="display: none;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-info-circle"></i>
                            <h3>Informasi Sistem</h3>
                        </div>
                        <div class="grid-card-actions">
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="clear_cache" value="1">
                                <button type="submit" class="action-btn action-btn-secondary">
                                    <i class="fas fa-broom"></i> Clear Cache
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- System Information -->
                    <div class="system-info-grid">
                        <div class="system-info-card">
                            <div class="system-info-header">
                                <i class="fas fa-server"></i>
                                <h4>Server Information</h4>
                            </div>
                            <div class="system-info-content">
                                <?php foreach ($system_info as $key => $value): ?>
                                <div class="info-item">
                                    <span class="info-label"><?= ucwords(str_replace('_', ' ', $key)) ?></span>
                                    <span class="info-value"><?= htmlspecialchars($value) ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="system-info-card">
                            <div class="system-info-header">
                                <i class="fas fa-hdd"></i>
                                <h4>Disk Usage</h4>
                            </div>
                            <div class="system-info-content">
                                <div class="disk-usage">
                                    <div class="disk-usage-info">
                                        <div class="disk-usage-label">
                                            <span>Used: <?= formatBytes($disk_used) ?></span>
                                            <span>Free: <?= formatBytes($disk_free) ?></span>
                                        </div>
                                        <div class="disk-usage-total">Total: <?= formatBytes($disk_total) ?></div>
                                    </div>
                                    <div class="disk-usage-bar">
                                        <div class="disk-usage-fill" style="width: <?= $disk_usage_percent ?>%;"></div>
                                    </div>
                                    <div class="disk-usage-percent"><?= $disk_usage_percent ?>% used</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="system-info-card">
                            <div class="system-info-header">
                                <i class="fas fa-database"></i>
                                <h4>Database Information</h4>
                            </div>
                            <div class="system-info-content">
                                <?php
                                $db_info = [
                                    'Host' => DB_HOST,
                                    'Database' => DB_NAME,
                                    'Username' => DB_USER,
                                    'Charset' => 'utf8mb4',
                                    'Tables' => mysqli_num_rows(mysqli_query($conn, "SHOW TABLES"))
                                ];
                                
                                foreach ($db_info as $key => $value): ?>
                                <div class="info-item">
                                    <span class="info-label"><?= $key ?></span>
                                    <span class="info-value"><?= htmlspecialchars($value) ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="system-info-card">
                            <div class="system-info-header">
                                <i class="fas fa-shield-alt"></i>
                                <h4>System Status</h4>
                            </div>
                            <div class="system-info-content">
                                <?php
                                $status_items = [
                                    'Database Connection' => mysqli_ping($conn) ? 'status-online' : 'status-offline',
                                    'Session Active' => isset($_SESSION['user_id']) ? 'status-online' : 'status-offline',
                                    'PHP Version' => version_compare(PHP_VERSION, '7.4.0', '>=') ? 'status-online' : 'status-offline',
                                    'Write Permissions' => is_writable(__DIR__) ? 'status-online' : 'status-offline'
                                ];
                                
                                foreach ($status_items as $label => $status_class): ?>
                                <div class="status-item-system">
                                    <span class="status-label"><?= $label ?></span>
                                    <span class="status-indicator <?= $status_class ?>"></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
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
        // Tab functionality
        function openTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.style.display = 'none';
            });
            
            // Remove active class from all tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').style.display = 'block';
            
            // Add active class to clicked button
            event.currentTarget.classList.add('active');
        }
        
        // Delete backup file
        async function deleteBackup(filename) {
            if (confirm(`Yakin ingin menghapus backup "${filename}"?`)) {
                try {
                    const response = await fetch(`api/delete_backup.php?file=${encodeURIComponent(filename)}`);
                    const result = await response.json();
                    
                    if (result.success) {
                        location.reload();
                    } else {
                        alert('Gagal menghapus file: ' + result.message);
                    }
                } catch (error) {
                    alert('Terjadi kesalahan: ' + error.message);
                }
            }
        }
        
        // Format bytes helper
        function formatBytes(bytes, decimals = 2) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const dm = decimals < 0 ? 0 : decimals;
            const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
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
        .settings-tabs {
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .tabs-header {
            display: flex;
            border-bottom: 1px solid rgba(212, 175, 55, 0.1);
            overflow-x: auto;
        }
        
        .tab-btn {
            padding: 20px 30px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            font-family: var(--font-heading);
            font-weight: 600;
            color: var(--neutral-light);
            cursor: pointer;
            transition: all var(--transition-normal);
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tab-btn:hover {
            color: var(--primary-main);
            background: rgba(212, 175, 55, 0.05);
        }
        
        .tab-btn.active {
            color: var(--primary-dark);
            border-bottom-color: var(--gold-main);
            background: linear-gradient(to bottom, rgba(212, 175, 55, 0.05), transparent);
        }
        
        .tab-content {
            animation: fadeIn 0.3s ease;
        }
        
        .backup-options {
            padding: 20px 0;
        }
        
        .backup-section,
        .restore-section {
            padding: 25px;
            background: rgba(255, 255, 255, 0.5);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .system-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }
        
        .system-info-card {
            background: white;
            border-radius: var(--radius-lg);
            border: 1px solid rgba(212, 175, 55, 0.1);
            overflow: hidden;
            transition: all var(--transition-normal);
        }
        
        .system-info-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
            border-color: rgba(212, 175, 55, 0.2);
        }
        
        .system-info-header {
            padding: 25px;
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(255, 215, 0, 0.1));
            border-bottom: 1px solid rgba(212, 175, 55, 0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .system-info-header i {
            font-size: 24px;
            color: var(--gold-main);
        }
        
        .system-info-header h4 {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary-dark);
            margin: 0;
        }
        
        .system-info-content {
            padding: 25px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(212, 175, 55, 0.05);
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: var(--neutral-light);
            font-size: 14px;
        }
        
        .info-value {
            color: var(--primary-dark);
            font-weight: 600;
            font-family: var(--font-mono);
            font-size: 14px;
        }
        
        .disk-usage {
            margin: 20px 0;
        }
        
        .disk-usage-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .disk-usage-label {
            display: flex;
            gap: 15px;
            font-size: 14px;
            color: var(--neutral-light);
        }
        
        .disk-usage-total {
            font-size: 14px;
            font-weight: 600;
            color: var(--primary-dark);
        }
        
        .disk-usage-bar {
            height: 10px;
            background: rgba(212, 175, 55, 0.1);
            border-radius: var(--radius-full);
            overflow: hidden;
            margin: 10px 0;
        }
        
        .disk-usage-fill {
            height: 100%;
            background: var(--gradient-gold);
            border-radius: var(--radius-full);
            transition: width 1s ease;
        }
        
        .disk-usage-percent {
            text-align: right;
            font-size: 14px;
            color: var(--neutral-light);
            font-weight: 600;
        }
        
        .status-item-system {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
        }
        
        .status-label {
            color: var(--neutral-light);
            font-size: 14px;
        }
        
        .status-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        
        .status-online {
            background: var(--success);
            box-shadow: 0 0 8px var(--success);
        }
        
        .status-offline {
            background: var(--error);
            box-shadow: 0 0 8px var(--error);
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 1200px) {
            .system-info-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .tabs-header {
                flex-direction: column;
            }
            
            .tab-btn {
                justify-content: center;
                border-bottom: 1px solid rgba(212, 175, 55, 0.1);
                border-right: 3px solid transparent;
                border-left: 3px solid transparent;
            }
            
            .tab-btn.active {
                border-right-color: var(--gold-main);
                border-bottom-color: rgba(212, 175, 55, 0.1);
            }
        }
    </style>
</body>
</html>