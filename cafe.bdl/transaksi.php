<?php
require_once "config.php";
require_once "functions.php";
requireLogin();

$conn = getConnection();

// Ambil data menu aktif
$menu_query = mysqli_query($conn, "SELECT * FROM view_menu_aktif ORDER BY nama_kategori, nama_menu");

if (!$menu_query) {
    die("Error mengambil data menu: " . mysqli_error($conn));
}

$categories = [];
$menu_data = [];

if (mysqli_num_rows($menu_query) > 0) {
    while ($menu = mysqli_fetch_assoc($menu_query)) {
        $categories[$menu['nama_kategori']][] = $menu;
        $menu_data[$menu['id_menu']] = $menu;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Baru | Cafe POS System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content">
            
            <!-- Content Container -->
            <div class="content-container">
                <!-- Customer Info Section -->
                <div class="grid-card" style="margin-bottom: 30px;">
                    <div class="grid-card-header">
                        <div class="grid-card-title">
                            <i class="fas fa-user"></i>
                            <h3>Informasi Customer</h3>
                        </div>
                    </div>
                    
                    <div class="customer-info">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="customer_name" class="form-label">
                                    <i class="fas fa-user-tag"></i> Nama Customer
                                </label>
                                <input type="text" 
                                       id="customer_name" 
                                       class="form-control" 
                                       placeholder="Nama customer (opsional)">
                                <small style="color: var(--neutral-light);">
                                    Kosongkan untuk "Customer Walk-in"
                                </small>
                            </div>
                            
                            <div class="form-group">
                                <label for="table_number" class="form-label">
                                    <i class="fas fa-chair"></i> No. Meja
                                </label>
                                <input type="number" 
                                       id="table_number" 
                                       class="form-control" 
                                       min="1" 
                                       max="50"
                                       placeholder="No. meja (opsional)">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="order_notes" class="form-label">
                                <i class="fas fa-sticky-note"></i> Catatan Pesanan
                            </label>
                            <textarea id="order_notes" 
                                      class="form-control" 
                                      rows="2" 
                                      placeholder="Contoh: Kopi tanpa gula, es extra, makanan dipisah, dll."></textarea>
                        </div>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-bottom: 40px;">
                    <!-- Menu Section -->
                    <div class="grid-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-utensils"></i>
                                <h3>Menu Cafe</h3>
                            </div>
                            <div class="grid-card-actions">
                                <div style="position: relative;">
                                    <input type="text" 
                                           id="search-menu" 
                                           placeholder="Cari menu..." 
                                           style="padding: 12px 40px 12px 20px; border-radius: var(--radius-full); border: 2px solid rgba(212, 175, 55, 0.3); width: 300px; font-size: 14px;">
                                    <i class="fas fa-search" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--gold-main);"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="menu-categories">
                            <?php if (empty($categories)): ?>
                                <div class="empty-state" style="padding: 40px;">
                                    <div class="empty-state-icon">
                                        <i class="fas fa-utensils"></i>
                                    </div>
                                    <h3>Belum ada menu tersedia</h3>
                                    <p>Silakan tambahkan menu terlebih dahulu</p>
                                    <a href="tambah.php" class="action-btn action-btn-primary" style="margin-top: 20px;">
                                        <i class="fas fa-plus"></i> Tambah Menu
                                    </a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($categories as $category => $items): ?>
                                <div class="category-section">
                                    <h4 style="color: var(--primary-main); margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid rgba(212, 175, 55, 0.2);">
                                        <i class="fas fa-<?= $category == 'Coffee' ? 'coffee' : ($category == 'Snack' ? 'cookie' : 'glass-whiskey') ?>"></i>
                                        <?= htmlspecialchars($category) ?>
                                    </h4>
                                    <div class="menu-grid">
                                        <?php foreach ($items as $item): ?>
                                        <div class="menu-item" data-id="<?= $item['id_menu'] ?>" data-name="<?= htmlspecialchars($item['nama_menu']) ?>" data-price="<?= $item['harga'] ?>" data-stock="<?= $item['stok'] ?>">
                                            <div class="menu-item-image">
                                                <i class="fas fa-<?= $category == 'Coffee' ? 'mug-hot' : ($category == 'Snack' ? 'cookie-bite' : 'glass-whiskey') ?>"></i>
                                            </div>
                                            <div class="menu-item-content">
                                                <h5><?= htmlspecialchars($item['nama_menu']) ?></h5>
                                                <div class="menu-item-price">Rp <?= formatAngka($item['harga']) ?></div>
                                                <div class="menu-item-stock <?= $item['stok'] == 0 ? 'stock-empty' : ($item['stok'] <= 5 ? 'stock-low' : 'stock-good') ?>">
                                                    <?= $item['stok'] == 0 ? 'Habis' : $item['stok'] . ' pcs' ?>
                                                </div>
                                                <div class="menu-item-actions">
                                                    <?php if ($item['stok'] > 0): ?>
                                                    <button class="btn-qty minus" onclick="updateQty(<?= $item['id_menu'] ?>, -1)">-</button>
                                                    <input type="number" 
                                                           id="qty-<?= $item['id_menu'] ?>" 
                                                           value="0" 
                                                           min="0" 
                                                           max="<?= $item['stok'] ?>" 
                                                           style="width: 60px; text-align: center; border: 1px solid rgba(212, 175, 55, 0.3); border-radius: var(--radius-sm); padding: 5px;"
                                                           onchange="updateItem(<?= $item['id_menu'] ?>)">
                                                    <button class="btn-qty plus" onclick="updateQty(<?= $item['id_menu'] ?>, 1)">+</button>
                                                    <?php else: ?>
                                                    <button class="btn-disabled" disabled>Stok Habis</button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Cart Section -->
                    <div class="grid-card">
                        <div class="grid-card-header">
                            <div class="grid-card-title">
                                <i class="fas fa-shopping-cart"></i>
                                <h3>Keranjang Belanja</h3>
                            </div>
                            <div class="grid-card-actions">
                                <button onclick="clearCart()" class="action-btn action-btn-secondary">
                                    <i class="fas fa-trash-alt"></i> Kosongkan
                                </button>
                            </div>
                        </div>
                        
                        <div id="cart-items" style="min-height: 300px; max-height: 400px; overflow-y: auto; padding-right: 10px;">
                            <div class="empty-state" id="empty-cart">
                                <div class="empty-state-icon">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <h3>Keranjang Kosong</h3>
                                <p>Tambahkan item dari menu di sebelah kiri</p>
                            </div>
                        </div>
                        
                        <div class="cart-summary">
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <span id="cart-subtotal">Rp 0</span>
                            </div>
                            <div class="summary-row">
                                <span>Pajak (3%):</span>
                                <span id="cart-tax">Rp 0</span>
                            </div>
                            <div class="summary-row total">
                                <span>Grand Total:</span>
                                <span id="cart-grand-total">Rp 0</span>
                            </div>
                            
                            <div class="cart-actions">
                                <button type="button" onclick="processTransaction()" 
                                        class="action-btn action-btn-primary" 
                                        id="checkout-btn" 
                                        disabled
                                        style="width: 100%; padding: 20px; font-size: 18px;">
                                    <i class="fas fa-check-circle"></i> PROSES TRANSAKSI
                                </button>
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
let cart = {};
let menuData = <?= json_encode($menu_data) ?>;

function updateQty(menuId, change) {
    const input = document.getElementById(`qty-${menuId}`);
    if (!input) return;
    
    const currentQty = parseInt(input.value) || 0;
    const maxQty = parseInt(input.max) || 0;
    const newQty = Math.max(0, Math.min(maxQty, currentQty + change));
    
    input.value = newQty;
    updateItem(menuId);
}

function updateItem(menuId) {
    const input = document.getElementById(`qty-${menuId}`);
    if (!input) return;
    
    const qty = parseInt(input.value) || 0;
    
    if (qty > 0 && menuData[menuId]) {
        cart[menuId] = {
            qty: qty,
            price: menuData[menuId].harga,
            name: menuData[menuId].nama_menu
        };
    } else {
        delete cart[menuId];
    }
    
    updateCartDisplay();
    updateCartSummary();
}

function updateCartDisplay() {
    const cartItems = document.getElementById('cart-items');
    const emptyCart = document.getElementById('empty-cart');
    const checkoutBtn = document.getElementById('checkout-btn');
    
    if (!cartItems || !emptyCart || !checkoutBtn) return;
    
    const cartKeys = Object.keys(cart);
    
    if (cartKeys.length === 0) {
        emptyCart.style.display = 'block';
        checkoutBtn.disabled = true;
        // Clear any existing cart items
        cartItems.querySelectorAll('.cart-item').forEach(item => item.remove());
        return;
    }
    
    emptyCart.style.display = 'none';
    checkoutBtn.disabled = false;
    
    // Clear existing items first
    const existingItems = cartItems.querySelectorAll('.cart-item');
    existingItems.forEach(item => item.remove());
    
    // Add new items
    for (const [menuId, item] of Object.entries(cart)) {
        const subtotal = item.qty * item.price;
        const cartItem = document.createElement('div');
        cartItem.className = 'cart-item';
        cartItem.id = `cart-item-${menuId}`;
        cartItem.innerHTML = `
            <div class="cart-item-info">
                <h5>${item.name}</h5>
                <div style="font-size: 14px; color: var(--neutral-light);">
                    Rp ${item.price.toLocaleString('id-ID')} × ${item.qty}
                </div>
            </div>
            <div class="cart-item-actions">
                <span style="font-weight: 700; color: var(--primary-main);">
                    Rp ${subtotal.toLocaleString('id-ID')}
                </span>
                <button onclick="removeFromCart(${menuId})" class="btn-remove">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        cartItems.appendChild(cartItem);
    }
}

function updateCartSummary() {
    let totalItems = 0;
    let subtotal = 0;
    
    for (const item of Object.values(cart)) {
        totalItems += item.qty;
        subtotal += item.qty * item.price;
    }
    
    const tax = Math.round(subtotal * 0.03);
    const grandTotal = subtotal + tax;
    
    // Update cart summary
    const cartSubtotal = document.getElementById('cart-subtotal');
    const cartTax = document.getElementById('cart-tax');
    const cartGrandTotal = document.getElementById('cart-grand-total');
    
    if (cartSubtotal) cartSubtotal.textContent = `Rp ${subtotal.toLocaleString('id-ID')}`;
    if (cartTax) cartTax.textContent = `Rp ${tax.toLocaleString('id-ID')}`;
    if (cartGrandTotal) cartGrandTotal.textContent = `Rp ${grandTotal.toLocaleString('id-ID')}`;
    
    return { subtotal, tax, grandTotal };
}

function removeFromCart(menuId) {
    if (!confirm('Hapus item ini dari keranjang?')) return;
    
    delete cart[menuId];
    const input = document.getElementById(`qty-${menuId}`);
    if (input) input.value = 0;
    updateCartDisplay();
    updateCartSummary();
}

function clearCart() {
    const cartKeys = Object.keys(cart);
    if (cartKeys.length === 0) {
        alert('Keranjang sudah kosong!');
        return;
    }
    
    if (confirm('Yakin ingin mengosongkan keranjang? Semua item akan dihapus.')) {
        for (const menuId in cart) {
            const input = document.getElementById(`qty-${menuId}`);
            if (input) input.value = 0;
        }
        cart = {};
        updateCartDisplay();
        updateCartSummary();
    }
}

async function processTransaction() {
    const cartKeys = Object.keys(cart);
    if (cartKeys.length === 0) {
        alert('Keranjang kosong! Silakan tambahkan item terlebih dahulu.');
        return;
    }
    
    // Disable checkout button
    const checkoutBtn = document.getElementById('checkout-btn');
    if (checkoutBtn) {
        checkoutBtn.disabled = true;
        checkoutBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
    }
    
    // Collect data
    const customerName = document.getElementById('customer_name').value || 'Customer Walk-in';
    const tableNumber = document.getElementById('table_number').value || '';
    const orderNotes = document.getElementById('order_notes').value || '';
    
    const { grandTotal } = updateCartSummary();
    
    // Prepare cart data properly
    const itemsData = {};
    for (const [menuId, item] of Object.entries(cart)) {
        itemsData[menuId] = {
            qty: item.qty,
            price: item.price,
            name: item.name
        };
    }
    
    // Prepare data for API
    const transactionData = {
        customer_name: customerName,
        table_number: tableNumber,
        order_notes: orderNotes,
        total: grandTotal,
        items: itemsData
    };
    
    console.log('Sending transaction data:', transactionData);
    
    try {
        const response = await fetch('proses_transaksi.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(transactionData)
        });
        
        console.log('Response status:', response.status);
        const result = await response.json();
        console.log('Response data:', result);
        
        if (result.success) {
            // Show success message
            alert(`Transaksi berhasil!\nID Transaksi: #${result.transaction_id}\nGrand Total: Rp ${grandTotal.toLocaleString('id-ID')}`);
            
            // Clear cart and reset form
            clearCart();
            document.getElementById('customer_name').value = '';
            document.getElementById('table_number').value = '';
            document.getElementById('order_notes').value = '';
            
            // Option to print receipt
            if (confirm('Cetak struk?')) {
                window.open(`cetak_struk.php?id=${result.transaction_id}`, '_blank');
            }
            
            // Reload page to update stock
            setTimeout(() => {
                location.reload();
            }, 1500);
            
        } else {
            alert('Gagal memproses transaksi: ' + result.message);
        }
        
    } catch (error) {
        console.error('Error:', error);
        alert('Terjadi kesalahan: ' + error.message);
    } finally {
        // Re-enable checkout button
        if (checkoutBtn) {
            checkoutBtn.disabled = false;
            checkoutBtn.innerHTML = '<i class="fas fa-check-circle"></i> PROSES TRANSAKSI';
        }
    }
}

// Search functionality
const searchInput = document.getElementById('search-menu');
if (searchInput) {
    searchInput.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const menuItems = document.querySelectorAll('.menu-item');
        
        menuItems.forEach(item => {
            const menuName = item.dataset.name.toLowerCase();
            const categorySection = item.closest('.category-section');
            
            if (menuName.includes(searchTerm)) {
                item.style.display = 'flex';
                if (categorySection) {
                    categorySection.style.display = 'block';
                }
            } else {
                item.style.display = 'none';
            }
            
            // Hide empty categories
            document.querySelectorAll('.category-section').forEach(category => {
                const visibleItems = category.querySelectorAll('.menu-item[style*="display: flex"], .menu-item:not([style*="display"])');
                if (visibleItems.length === 0) {
                    category.style.display = 'none';
                } else {
                    category.style.display = 'block';
                }
            });
        });
    });
}

// Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // F1 for new transaction
    if (e.key === 'F1') {
        e.preventDefault();
        window.location.href = 'transaksi.php';
    }
    
    // F2 for search focus
    if (e.key === 'F2') {
        e.preventDefault();
        const searchInput = document.getElementById('search-menu');
        if (searchInput) searchInput.focus();
    }
    
    // F3 for checkout
    if (e.key === 'F3') {
        e.preventDefault();
        const checkoutBtn = document.getElementById('checkout-btn');
        if (checkoutBtn && !checkoutBtn.disabled) {
            processTransaction();
        }
    }
});

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    updateCartDisplay();
    updateCartSummary();
    
    // Add event listeners to all quantity inputs
    document.querySelectorAll('input[type="number"]').forEach(input => {
        input.addEventListener('change', function() {
            const menuId = this.id.replace('qty-', '');
            updateItem(menuId);
        });
    });
});
</script>
    
    <style>
        .customer-info {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--primary-dark);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-control {
            padding: 12px 15px;
            border: 2px solid rgba(212, 175, 55, 0.2);
            border-radius: var(--radius-md);
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--gold-main);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2);
        }
        
        .menu-categories {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .menu-item {
            background: white;
            border-radius: var(--radius-md);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-normal);
            border: 1px solid rgba(212, 175, 55, 0.1);
            display: flex;
            flex-direction: column;
        }
        
        .menu-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
            border-color: rgba(212, 175, 55, 0.3);
        }
        
        .menu-item-image {
            height: 120px;
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(193, 154, 107, 0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: var(--gold-main);
        }
        
        .menu-item-content {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .menu-item-content h5 {
            font-size: 16px;
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 10px;
            line-height: 1.4;
        }
        
        .menu-item-price {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary-main);
            margin-bottom: 10px;
        }
        
        .menu-item-stock {
            font-size: 12px;
            padding: 4px 10px;
            border-radius: var(--radius-full);
            margin-bottom: 15px;
            display: inline-block;
            width: fit-content;
        }
        
        .stock-good {
            background: rgba(46, 125, 50, 0.12);
            color: var(--success);
            border: 1px solid rgba(46, 125, 50, 0.2);
        }
        
        .stock-low {
            background: rgba(237, 108, 2, 0.12);
            color: var(--warning);
            border: 1px solid rgba(237, 108, 2, 0.2);
        }
        
        .stock-empty {
            background: rgba(211, 47, 47, 0.12);
            color: var(--error);
            border: 1px solid rgba(211, 47, 47, 0.2);
        }
        
        .menu-item-actions {
            margin-top: auto;
            display: flex;
            gap: 10px;
            align-items: center;
            justify-content: center;
        }
        
        .btn-qty {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: none;
            background: rgba(212, 175, 55, 0.1);
            color: var(--primary-main);
            font-weight: 700;
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .btn-qty:hover {
            background: rgba(212, 175, 55, 0.2);
            transform: scale(1.1);
        }
        
        .btn-disabled {
            width: 100%;
            padding: 10px;
            background: rgba(0, 0, 0, 0.05);
            border: none;
            border-radius: var(--radius-sm);
            color: var(--neutral-light);
            font-size: 14px;
            cursor: not-allowed;
        }
        
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            transition: background-color var(--transition-fast);
        }
        
        .cart-item:hover {
            background: rgba(212, 175, 55, 0.05);
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn-remove {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: none;
            background: rgba(211, 47, 47, 0.1);
            color: var(--error);
            cursor: pointer;
            transition: all var(--transition-fast);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-remove:hover {
            background: rgba(211, 47, 47, 0.2);
            transform: scale(1.1);
        }
        
        .cart-summary {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid rgba(212, 175, 55, 0.2);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .summary-row.total {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary-main);
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .cart-actions {
            margin-top: 30px;
        }
        
        @media (max-width: 1200px) {
            .content-container > div {
                grid-template-columns: 1fr;
            }
            
            .menu-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .menu-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
            
            .menu-item-image {
                height: 100px;
            }
            
            .menu-item-content {
                padding: 15px;
            }
            
            .menu-item-content h5 {
                font-size: 14px;
            }
            
            .menu-item-price {
                font-size: 16px;
            }
        }
    </style>
</body>
</html>