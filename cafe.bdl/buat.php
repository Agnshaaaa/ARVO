<?php
require "config.php";
session_start();

$menu = mysqli_query($conn, "SELECT * FROM view_menu_aktif WHERE stok > 0");

if (isset($_POST['pilih'])) {
    $total = 0;
    $order_items = [];
    
    foreach ($_POST['qty'] as $id => $qty) {
        $qty = (int)$qty;
        if ($qty > 0) {
            $m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT harga, stok FROM menu WHERE id_menu=$id"));
            if ($m['stok'] >= $qty) {
                $total += $m['harga'] * $qty;
                $order_items[$id] = $qty;
            }
        }
    }

    if ($total > 0) {
        $_SESSION['order'] = $order_items;
        $_SESSION['total'] = $total;
        header("Location: checkout.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Buat Transaksi</title>
</head>
<body>

<h2>Buat Transaksi</h2>
<form method="post">
<table border="1" cellpadding="7">
<tr><th>Menu</th><th>Harga</th><th>Stok</th><th>Qty</th></tr>

<?php while ($m = mysqli_fetch_assoc($menu)) { ?>
  <tr>
    <td><?= htmlspecialchars($m['nama_menu']) ?></td>
    <td>Rp <?= number_format($m['harga'], 0, ',', '.') ?></td>
    <td><?= $m['stok'] ?></td>
    <td><input type="number" name="qty[<?= $m['id_menu'] ?>]" min="0" max="<?= $m['stok'] ?>"></td>
  </tr>
<?php } ?>
</table>

<br>
<button type="submit" name="pilih">Lanjut Checkout</button>
</form>

</body>
</html>