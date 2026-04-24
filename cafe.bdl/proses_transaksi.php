<?php
require_once "config.php";
require_once "functions.php";

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// Debug log
file_put_contents('transaksi_debug.log', date('Y-m-d H:i:s') . " - Request started\n", FILE_APPEND);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Anda belum login',
        'debug' => debugSession()
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    
    // Log raw input
    $raw_input = file_get_contents('php://input');
    file_put_contents('transaksi_debug.log', "Raw input: " . $raw_input . "\n", FILE_APPEND);
    
    // Parse JSON
    $input = json_decode($raw_input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        file_put_contents('transaksi_debug.log', "JSON Error: " . json_last_error_msg() . "\n", FILE_APPEND);
        echo json_encode([
            'success' => false,
            'message' => 'Format data tidak valid: ' . json_last_error_msg()
        ]);
        exit();
    }
    
    // Log parsed data
    file_put_contents('transaksi_debug.log', "Parsed data: " . print_r($input, true) . "\n", FILE_APPEND);
    
    $customer_name = $conn->real_escape_string($input['customer_name'] ?? 'Customer Walk-in');
    $table_number = $conn->real_escape_string($input['table_number'] ?? '');
    $order_notes = $conn->real_escape_string($input['order_notes'] ?? '');
    $total = (float)($input['total'] ?? 0);
    $items = $input['items'] ?? [];
    
    file_put_contents('transaksi_debug.log', "Customer: $customer_name, Total: $total, Items count: " . count($items) . "\n", FILE_APPEND);
    
    if (empty($items) || $total <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Data transaksi tidak valid',
            'items_count' => count($items),
            'total' => $total
        ]);
        exit();
    }
    
    // Debug items
    file_put_contents('transaksi_debug.log', "Items: " . print_r($items, true) . "\n", FILE_APPEND);
    
    // Calculate subtotal from items
    $subtotal = 0;
    $items_for_db = [];
    
    foreach ($items as $menu_id => $item) {
        if (is_array($item)) {
            $qty = (int)($item['qty'] ?? 0);
            $price = (float)($item['price'] ?? 0);
            
            if ($qty > 0 && $price > 0) {
                $subtotal += $qty * $price;
                $items_for_db[$menu_id] = [
                    'qty' => $qty,
                    'price' => $price,
                    'name' => $item['name'] ?? 'Unknown'
                ];
            }
        }
    }
    
    if (count($items_for_db) === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Tidak ada item yang valid',
            'items_original' => $items,
            'items_processed' => $items_for_db
        ]);
        exit();
    }
    
    $tax = $subtotal * 0.03;
    $grand_total = $subtotal + $tax;
    
    file_put_contents('transaksi_debug.log', "Calculated - Subtotal: $subtotal, Tax: $tax, Grand Total: $grand_total\n", FILE_APPEND);
    file_put_contents('transaksi_debug.log', "Items for DB: " . print_r($items_for_db, true) . "\n", FILE_APPEND);
    
    // Cek struktur tabel terlebih dahulu
    $table_check = $conn->query("DESCRIBE transaksi");
    $columns = [];
    while($row = $table_check->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    file_put_contents('transaksi_debug.log', "Table columns: " . print_r($columns, true) . "\n", FILE_APPEND);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Cek kolom yang tersedia di tabel
        if (in_array('nama_customer', $columns)) {
            // Jika kolom nama_customer ada
            $sql = "INSERT INTO transaksi (nama_customer, total, pajak, grand_total, catatan) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sddds", $customer_name, $subtotal, $tax, $grand_total, $order_notes);
        } elseif (in_array('customer', $columns)) {
            // Jika kolom namanya customer
            $sql = "INSERT INTO transaksi (customer, total, pajak, grand_total, catatan) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sddds", $customer_name, $subtotal, $tax, $grand_total, $order_notes);
        } elseif (in_array('nama_pelanggan', $columns)) {
            // Jika kolom namanya nama_pelanggan
            $sql = "INSERT INTO transaksi (nama_pelanggan, total, pajak, grand_total, catatan) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sddds", $customer_name, $subtotal, $tax, $grand_total, $order_notes);
        } else {
            // Jika tidak ada kolom customer, gunakan yang ada
            $sql = "INSERT INTO transaksi (total, pajak, grand_total, catatan) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ddds", $subtotal, $tax, $grand_total, $order_notes);
        }
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error . " | SQL: $sql");
        }
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error . " | SQL: $sql");
        }
        
        $transaction_id = $conn->insert_id;
        $stmt->close();
        
        file_put_contents('transaksi_debug.log', "✓ Transaction created with ID: $transaction_id\n", FILE_APPEND);
        
        // Insert transaction details
        // Cek struktur tabel detail_transaksi
        $detail_check = $conn->query("DESCRIBE detail_transaksi");
        $detail_columns = [];
        while($row = $detail_check->fetch_assoc()) {
            $detail_columns[] = $row['Field'];
        }
        
        file_put_contents('transaksi_debug.log', "Detail table columns: " . print_r($detail_columns, true) . "\n", FILE_APPEND);
        
        if (in_array('subtotal', $detail_columns)) {
            $stmt_detail = $conn->prepare("INSERT INTO detail_transaksi (id_transaksi, id_menu, qty, subtotal) VALUES (?, ?, ?, ?)");
        } elseif (in_array('harga_total', $detail_columns)) {
            $stmt_detail = $conn->prepare("INSERT INTO detail_transaksi (id_transaksi, id_menu, qty, harga_total) VALUES (?, ?, ?, ?)");
        } else {
            $stmt_detail = $conn->prepare("INSERT INTO detail_transaksi (id_transaksi, id_menu, qty) VALUES (?, ?, ?)");
        }
        
        if (!$stmt_detail) {
            throw new Exception("Prepare detail failed: " . $conn->error);
        }
        
        $items_inserted = 0;
        foreach ($items_for_db as $menu_id => $item) {
            $qty = $item['qty'];
            $price = $item['price'];
            $subtotal_item = $qty * $price;
            
            // Check stock
            $stock_query = $conn->query("SELECT stok, nama_menu FROM menu WHERE id_menu = $menu_id");
            if ($stock_query && $stock_row = $stock_query->fetch_assoc()) {
                file_put_contents('transaksi_debug.log', "Checking stock for menu $menu_id: " . $stock_row['stok'] . " available\n", FILE_APPEND);
                
                if ($stock_row['stok'] < $qty) {
                    throw new Exception("Stok '" . $stock_row['nama_menu'] . "' tidak cukup. Tersedia: " . $stock_row['stok'] . ", Dibutuhkan: $qty");
                }
            } else {
                throw new Exception("Menu ID $menu_id tidak ditemukan");
            }
            
            if (in_array('subtotal', $detail_columns)) {
                $stmt_detail->bind_param("iiid", $transaction_id, $menu_id, $qty, $subtotal_item);
            } elseif (in_array('harga_total', $detail_columns)) {
                $stmt_detail->bind_param("iiid", $transaction_id, $menu_id, $qty, $subtotal_item);
            } else {
                $stmt_detail->bind_param("iii", $transaction_id, $menu_id, $qty);
            }
            
            if (!$stmt_detail->execute()) {
                throw new Exception("Execute detail failed for menu $menu_id: " . $stmt_detail->error);
            }
            
            // Update stock
            $update_result = $conn->query("UPDATE menu SET stok = stok - $qty WHERE id_menu = $menu_id");
            if (!$update_result) {
                throw new Exception("Update stock failed for menu $menu_id: " . $conn->error);
            }
            
            $items_inserted++;
            file_put_contents('transaksi_debug.log', "✓ Item $menu_id inserted (qty: $qty)\n", FILE_APPEND);
        }
        
        $stmt_detail->close();
        
        if ($items_inserted === 0) {
            throw new Exception("Tidak ada item yang berhasil diproses");
        }
        
        // Commit transaction
        $conn->commit();
        
        file_put_contents('transaksi_debug.log', "✓ Transaction $transaction_id completed successfully with $items_inserted items\n", FILE_APPEND);
        
        echo json_encode([
            'success' => true,
            'transaction_id' => $transaction_id,
            'message' => 'Transaksi berhasil!',
            'data' => [
                'id' => $transaction_id,
                'customer' => $customer_name,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'grand_total' => $grand_total,
                'items_count' => $items_inserted
            ]
        ]);
        
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        
        file_put_contents('transaksi_debug.log', "✗ Transaction failed: " . $e->getMessage() . "\n", FILE_APPEND);
        
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'error' => $conn->error ?? null,
            'debug' => [
                'subtotal' => $subtotal ?? 0,
                'items_count' => count($items_for_db),
                'columns' => $columns ?? []
            ]
        ]);
    }
    
    $conn->close();
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Method tidak diizinkan'
    ]);
}
?>