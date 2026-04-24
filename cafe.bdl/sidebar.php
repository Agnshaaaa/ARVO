<?php
// Determine active page
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = getUserRole();
?>
<!-- Sidebar -->
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <div class="logo-icon">
                <i class="fas fa-coffee"></i>
            </div>
            <div class="logo-text">CafePOS</div>
        </div>
        <div class="sidebar-subtitle">
            <?= isKasir() ? 'Kasir Edition' : 'Customer Edition' ?>
        </div>
    </div>
    
    <nav class="nav-menu">
        <?php if (isKasir()): ?>
            <!-- Menu untuk Kasir -->
            <div class="nav-item">
                <a href="index.php" class="nav-link <?= $current_page == 'index.php' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span class="nav-label">Dashboard</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="transaksi.php" class="nav-link <?= $current_page == 'transaksi.php' ? 'active' : '' ?>">
                    <i class="fas fa-cash-register"></i>
                    <span class="nav-label">Transaksi Baru</span>
                    <span class="nav-badge">New</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="menu.php" class="nav-link <?= $current_page == 'menu.php' ? 'active' : '' ?>">
                    <i class="fas fa-utensils"></i>
                    <span class="nav-label">Kelola Menu</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="kategori.php" class="nav-link <?= $current_page == 'kategori.php' ? 'active' : '' ?>">
                    <i class="fas fa-list-alt"></i>
                    <span class="nav-label">Kategori</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="laporan.php" class="nav-link <?= $current_page == 'laporan.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-pie"></i>
                    <span class="nav-label">Laporan</span>
                </a>
            </div>
            
        <?php elseif (isCustomer()): ?>
            <!-- Menu untuk Customer -->
            <div class="nav-item">
                <a href="riwayat_transaksi.php" class="nav-link <?= $current_page == 'riwayat_transaksi.php' ? 'active' : '' ?>">
                    <i class="fas fa-history"></i>
                    <span class="nav-label">Riwayat Transaksi</span>
                </a>
            </div>
            
            <div class="nav-item">
                <a href="profil.php" class="nav-link <?= $current_page == 'profil.php' ? 'active' : '' ?>">
                    <i class="fas fa-user"></i>
                    <span class="nav-label">Profil Saya</span>
                </a>
            </div>
            
        <?php endif; ?>
        
        <!-- Menu umum untuk semua role -->
        <div class="nav-item">
            <a href="pengaturan.php" class="nav-link <?= $current_page == 'pengaturan.php' ? 'active' : '' ?>">
                <i class="fas fa-cog"></i>
                <span class="nav-label">Pengaturan</span>
            </a>
        </div>
    </nav>
    
    <div class="sidebar-footer">
        <div class="user-profile">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['nama_lengkap'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="user-info">
                <h4><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'User') ?></h4>
                <p><?= isKasir() ? 'Kasir' : 'Customer' ?></p>
            </div>
        </div>
        
        <div class="nav-item" style="margin-top: 20px;">
            <a href="profile.php" class="nav-link <?= $current_page == 'profile.php' ? 'active' : '' ?>">
                <i class="fas fa-user-circle"></i>
                <span class="nav-label">Profil</span>
            </a>
        </div>
        
        <div class="nav-item">
            <a href="logout.php" class="nav-link">
                <i class="fas fa-sign-out-alt"></i>
                <span class="nav-label">Logout</span>
            </a>
        </div>
    </div>
</aside>