<?php
// test_curl.php

// Mulai session untuk testing
session_start();

// Set session user untuk testing
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'kasir';
$_SESSION['role'] = 'kasir';

$data = [
    'customer_name' => 'Test Customer',
    'table_number' => '1',
    'order_notes' => 'Test order',
    'total' => 51500,
    'items' => [
        '1' => ['qty' => 1, 'price' => 25000, 'name' => 'Espresso'],
        '2' => ['qty' => 1, 'price' => 25000, 'name' => 'Latte']
    ]
];

$ch = curl_init('http://localhost/kasir_cafe/proses_transaksi.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id()); // Kirim session cookie

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<h2>Test Transaction API</h2>";
echo "<p>HTTP Code: $http_code</p>";
echo "<p>Response:</p>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Cek isi tabel transaksi
require_once "config.php";
$conn = getConnection();
$result = $conn->query("SELECT * FROM transaksi ORDER BY id_transaksi DESC LIMIT 5");
echo "<h3>Latest Transactions:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Customer</th><th>Total</th><th>Grand Total</th><th>Tanggal</th></tr>";
while($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id_transaksi'] . "</td>";
    echo "<td>" . $row['nama_customer'] . "</td>";
    echo "<td>" . $row['total'] . "</td>";
    echo "<td>" . $row['grand_total'] . "</td>";
    echo "<td>" . $row['tanggal_transaksi'] . "</td>";
    echo "</tr>";
}
echo "</table>";
?>