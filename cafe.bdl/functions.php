<?php
// Utility Functions untuk Cafe POS System

// PERHATIAN: formatRupiah() dan formatAngka() sudah ada di config.php
// Jangan dideklarasikan ulang di sini

// Validasi input
function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// Format tanggal Indonesia
function formatTanggalIndonesia($date) {
    $hari = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
    $bulan = array(
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    $timestamp = strtotime($date);
    $day = date('w', $timestamp);
    $dateNum = date('d', $timestamp);
    $month = date('n', $timestamp) - 1;
    $year = date('Y', $timestamp);
    
    return $hari[$day] . ', ' . $dateNum . ' ' . $bulan[$month] . ' ' . $year;
}

// Format waktu
function formatWaktu($time) {
    return date('H:i', strtotime($time));
}

// Cek apakah string adalah angka
function isNumber($input) {
    return preg_match('/^[0-9]+$/', $input);
}

// Generate kode transaksi
function generateKodeTransaksi() {
    return 'TRX-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

// Hitung pajak
function hitungPajak($subtotal, $persen = 3) {
    return round($subtotal * ($persen / 100));
}

// Hitung grand total
function hitungGrandTotal($subtotal, $pajak) {
    return $subtotal + $pajak;
}

// Validasi email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Limit teks
function limitText($text, $limit = 100) {
    if (strlen($text) > $limit) {
        return substr($text, 0, $limit) . '...';
    }
    return $text;
}

// Get status badge
function getStatusBadge($status) {
    switch ($status) {
        case 'aktif':
            return '<span class="badge badge-success">Aktif</span>';
        case 'nonaktif':
            return '<span class="badge badge-danger">Nonaktif</span>';
        case 'pending':
            return '<span class="badge badge-warning">Pending</span>';
        default:
            return '<span class="badge badge-secondary">' . ucfirst($status) . '</span>';
    }
}

// Get stock indicator
function getStockIndicator($stock) {
    if ($stock == 0) {
        return '<span class="stock-indicator stock-empty"><i class="fas fa-times-circle"></i> Habis</span>';
    } elseif ($stock <= 5) {
        return '<span class="stock-indicator stock-low"><i class="fas fa-exclamation-triangle"></i> ' . $stock . '</span>';
    } else {
        return '<span class="stock-indicator stock-good"><i class="fas fa-check-circle"></i> ' . $stock . '</span>';
    }
}

// Get role badge
function getRoleBadge($role) {
    switch ($role) {
        case 'admin':
            return '<span class="badge badge-warning">Admin</span>';
        case 'kasir':
            return '<span class="badge badge-success">Kasir</span>';
        default:
            return '<span class="badge badge-secondary">' . ucfirst($role) . '</span>';
    }
}

// Calculate age from birth date
function calculateAge($birthDate) {
    $birthday = new DateTime($birthDate);
    $today = new DateTime('today');
    $age = $today->diff($birthday)->y;
    return $age;
}

// Generate random password
function generateRandomPassword($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $password;
}

// Validate phone number (Indonesia)
function validatePhoneNumber($phone) {
    // Format: +62 atau 08
    return preg_match('/^(\+62|62|0)8[1-9][0-9]{6,9}$/', $phone);
}

// Get file extension
function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

// Validate image file
function validateImageFile($file) {
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    $extension = getFileExtension($file);
    return in_array($extension, $allowedExtensions);
}

// Upload file
function uploadFile($file, $targetDir = 'uploads/') {
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    $filename = uniqid() . '_' . basename($file['name']);
    $targetFile = $targetDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return $filename;
    }
    
    return false;
}

// Delete file
function deleteFile($filename, $directory = 'uploads/') {
    if (file_exists($directory . $filename)) {
        return unlink($directory . $filename);
    }
    return false;
}

// Get month name
function getMonthName($monthNumber) {
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return $months[$monthNumber] ?? 'Unknown';
}

// Get day name
function getDayName($dayNumber) {
    $days = [
        0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
        4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'
    ];
    return $days[$dayNumber] ?? 'Unknown';
}

// Calculate discount
function calculateDiscount($price, $discountPercent) {
    return $price - ($price * ($discountPercent / 100));
}

// Format bytes to human readable
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, $precision) . ' ' . $units[$pow];
}

// Get category icon
function getCategoryIcon($category, $forImage = false) {
    $icons = [
        'Coffee' => $forImage ? 'mug-hot' : 'coffee',
        'Non Coffee' => $forImage ? 'glass-whiskey' : 'glass-whiskey',
        'Snack' => $forImage ? 'cookie-bite' : 'cookie',
        'Makanan' => $forImage ? 'hamburger' : 'utensils',
        'Minuman' => $forImage ? 'glass-martini-alt' : 'wine-glass',
        'Dessert' => $forImage ? 'ice-cream' : 'ice-cream'
    ];
    
    return $icons[$category] ?? ($forImage ? 'utensils' : 'tag');
}

// Get menu by category
function getMenuByCategory($conn, $category_id = null) {
    if ($category_id) {
        $query = "SELECT m.*, k.nama_kategori 
                  FROM menu m 
                  LEFT JOIN kategori k ON m.id_kategori = k.id_kategori 
                  WHERE m.status_menu = 'aktif' 
                  AND m.id_kategori = $category_id
                  ORDER BY m.nama_menu";
    } else {
        $query = "SELECT * FROM view_menu_aktif ORDER BY nama_kategori, nama_menu";
    }
    
    $result = mysqli_query($conn, $query);
    $menu_items = [];
    
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $menu_items[] = $row;
        }
    }
    
    return $menu_items;
}

// Get categories with menu count
function getCategoriesWithCount($conn) {
    $query = "SELECT k.*, COUNT(m.id_menu) as menu_count
              FROM kategori k
              LEFT JOIN menu m ON k.id_kategori = m.id_kategori AND m.status_menu = 'aktif'
              GROUP BY k.id_kategori
              ORDER BY k.nama_kategori";
    
    $result = mysqli_query($conn, $query);
    $categories = [];
    
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $categories[] = $row;
        }
    }
    
    return $categories;
}
?>