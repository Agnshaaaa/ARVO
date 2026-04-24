<?php
require_once "config.php";
require_once "functions.php"; // Tambahkan ini
requireLogin();

$conn = getConnection();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if ($id > 0) {
        // Cek apakah menu ada dalam transaksi
        $check_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM detail_transaksi WHERE id_menu = $id");
        $check_result = mysqli_fetch_assoc($check_query);
        
        if ($check_result['count'] > 0) {
            redirectWithMessage('index.php', 'error', 'Menu tidak dapat dihapus karena sudah digunakan dalam transaksi!');
        } else {
            $stmt = $conn->prepare("DELETE FROM menu WHERE id_menu = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                redirectWithMessage('index.php', 'success', 'Menu berhasil dihapus!');
            } else {
                redirectWithMessage('index.php', 'error', 'Gagal menghapus menu: ' . $conn->error);
            }
            $stmt->close();
        }
    }
}

redirectWithMessage('index.php', 'error', 'ID tidak valid!');
?>