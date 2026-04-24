<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    
    // Get POST data
    $total = (int)($_POST['total'] ?? 0);
    $items_json = $_POST['items'] ?? '[]';
    $items = json_decode($items_json, true);
    
    if (!$items || empty($items) || $total <= 0) {
        redirectWithMessage('transaksi.php', 'error', 'Keranjang kosong atau data tidak valid!');
    }
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Calculate tax and grand total
        $tax = round($total * 0.03);
        $grand_total = $total + $tax;
        
        // Insert transaction using prepared statement
        $stmt = $conn->prepare("INSERT INTO transaksi (total, pajak, grand_total) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $total, $tax, $grand_total);
        
        if (!$stmt->execute()) {
            throw new Exception("Gagal membuat transaksi: " . $conn->error);
        }
        
        $transaction_id = $conn->insert_id;
        $stmt->close();
        
        // Insert transaction details
        $stmt = $conn->prepare("INSERT INTO detail_transaksi (id_transaksi, id_menu, qty, subtotal) VALUES (?, ?, ?, ?)");
        
        foreach ($items as $menu_id => $item) {
            // Cek stok sebelum insert
            $stock_check = mysqli_query($conn, "SELECT stok FROM menu WHERE id_menu = $menu_id");
            if ($stock_check && $stock_row = mysqli_fetch_assoc($stock_check)) {
                if ($stock_row['stok'] < $item['qty']) {
                    throw new Exception("Stok menu '" . $item['name'] . "' tidak mencukupi!");
                }
            }
            
            $subtotal = $item['qty'] * $item['price'];
            
            $stmt->bind_param("iiii", $transaction_id, $menu_id, $item['qty'], $subtotal);
            
            if (!$stmt->execute()) {
                throw new Exception("Gagal menambahkan item transaksi: " . $conn->error);
            }
            
            // Update stok menu
            $update_stock = mysqli_query($conn, 
                "UPDATE menu SET stok = stok - {$item['qty']} WHERE id_menu = $menu_id"
            );
            
            if (!$update_stock) {
                throw new Exception("Gagal update stok menu: " . $conn->error);
            }
        }
        
        $stmt->close();
        
        // Commit transaction
        mysqli_commit($conn);
        
        // Redirect to receipt page
        redirectWithMessage('detail.php?id=' . $transaction_id, 'success', 'Transaksi berhasil!');
        
    } catch (Exception $e) {
        // Rollback on error
        mysqli_rollback($conn);
        redirectWithMessage('transaksi.php', 'error', 'Gagal memproses transaksi: ' . $e->getMessage());
    }
} else {
    redirectWithMessage('transaksi.php', 'error', 'Akses tidak valid!');
}
?>