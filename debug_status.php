<?php
// debug_status.php - Cek status pesanan langsung dari database (Versi Oracle)
require_once 'config/koneksi.php';

$db = db();

echo "<h1>Debug Status Pesanan</h1>";

// Cek semua data di PEMBAYARAN
echo "<h2>Data di Tabel PEMBAYARAN:</h2>";
$payments = $db->fetchAll("SELECT ID_PEMBAYARAN, STATUS_BAYAR, STATUS_PEMBAYARAN, METODE_PEMBAYARAN, TOTAL_BAYAR FROM PEMBAYARAN ORDER BY ID_PEMBAYARAN DESC");

if ($payments) {
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>ID</th><th>Status Bayar</th><th>Status Pembayaran</th><th>Metode</th><th>Total</th></th>";
    foreach ($payments as $p) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($p['ID_PEMBAYARAN']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($p['STATUS_BAYAR']) . "</strong></td>";
        echo "<td>" . htmlspecialchars($p['STATUS_PEMBAYARAN'] ?? '-') . "</td>";
        echo "<td>" . htmlspecialchars($p['METODE_PEMBAYARAN'] ?? '-') . "</td>";
        echo "<td>" . number_format($p['TOTAL_BAYAR'], 0, ',', '.') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Tidak ada data</p>";
}

// Form untuk update manual (untuk testing)
echo "<h2>Update Status Manual (Testing)</h2>";
if (isset($_POST['manual_update'])) {
    $id = $_POST['id_pesanan'];
    $status = $_POST['status'];
    try {
        $db->execute("UPDATE PEMBAYARAN SET STATUS_BAYAR = :status WHERE ID_PEMBAYARAN = :id", 
                     [':status' => $status, ':id' => $id]);
        echo "<p style='color:green'>✓ Status pesanan #$id berhasil diupdate menjadi $status</p>";
    } catch (Exception $e) {
        echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
    }
}

echo "
<form method='POST'>
    <label>ID Pesanan:</label>
    <input type='number' name='id_pesanan' required>
    <label>Status Baru:</label>
    <select name='status'>
        <option value='Menunggu Pembayaran'>Menunggu Pembayaran</option>
        <option value='Menunggu Konfirmasi'>Menunggu Konfirmasi</option>
        <option value='Menunggu Pengiriman'>Menunggu Pengiriman</option>
        <option value='Dikonfirmasi'>Dikonfirmasi</option>
        <option value='Diproses'>Diproses</option>
        <option value='Dikirim'>Dikirim</option>
        <option value='Selesai'>Selesai</option>
        <option value='Dibatalkan'>Dibatalkan</option>
    </select>
    <button type='submit' name='manual_update'>Update</button>
</form>
";

// Cek data di PESANAN_DETAIL (Oracle tidak punya LIMIT, gunakan ROWNUM)
echo "<h2>Data di Tabel PESANAN_DETAIL:</h2>";
$details = $db->fetchAll("SELECT * FROM PESANAN_DETAIL WHERE ROWNUM <= 5 ORDER BY ID_PESANAN DESC");
if ($details) {
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>ID</th><th>ID Pembayaran</th><th>Nama</th><th>No HP</th><th>Alamat</th></th>";
    foreach ($details as $d) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($d['ID_PESANAN']) . "</td>";
        echo "<td>" . htmlspecialchars($d['ID_PEMBAYARAN']) . "</td>";
        echo "<td>" . htmlspecialchars($d['NAMA_PEMESAN']) . "</td>";
        echo "<td>" . htmlspecialchars($d['NO_TELEPON']) . "</td>";
        echo "<td>" . htmlspecialchars(substr($d['ALAMAT'], 0, 50)) . "...</th>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Tidak ada data atau tabel PESANAN_DETAIL belum dibuat</p>";
}

// Cek struktur tabel PEMBAYARAN
echo "<h2>Struktur Tabel PEMBAYARAN:</h2>";
$columns = $db->fetchAll("SELECT COLUMN_NAME, DATA_TYPE FROM USER_TAB_COLUMNS WHERE TABLE_NAME = 'PEMBAYARAN' ORDER BY COLUMN_ID");
if ($columns) {
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>Nama Kolom</th><th>Tipe Data</th></th>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['COLUMN_NAME']) . "</td>";
        echo "<td>" . htmlspecialchars($col['DATA_TYPE']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test update via GET parameter (untuk debugging cepat)
if (isset($_GET['update_id']) && isset($_GET['new_status'])) {
    $id = $_GET['update_id'];
    $status = $_GET['new_status'];
    try {
        $db->execute("UPDATE PEMBAYARAN SET STATUS_BAYAR = :status WHERE ID_PEMBAYARAN = :id", 
                     [':status' => $status, ':id' => $id]);
        echo "<p style='color:green'>✓ UPDATE VIA GET: Pesanan #$id berhasil diupdate menjadi $status</p>";
        echo "<meta http-equiv='refresh' content='2'>";
    } catch (Exception $e) {
        echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
    }
}

// Tombol update cepat untuk setiap pesanan
echo "<h2>Update Cepat (Klik Tombol):</h2>";
if ($payments) {
    foreach ($payments as $p) {
        echo "<div style='display: inline-block; margin: 5px; padding: 10px; border: 1px solid #ccc; border-radius: 5px;'>";
        echo "Pesanan #{$p['ID_PEMBAYARAN']} - Status: <strong>{$p['STATUS_BAYAR']}</strong><br>";
        echo "<a href='?update_id={$p['ID_PEMBAYARAN']}&new_status=Dikonfirmasi' style='background:#28a745; color:white; padding:3px 8px; text-decoration:none; border-radius:3px;'>Dikonfirmasi</a> ";
        echo "<a href='?update_id={$p['ID_PEMBAYARAN']}&new_status=Diproses' style='background:#17a2b8; color:white; padding:3px 8px; text-decoration:none; border-radius:3px;'>Diproses</a> ";
        echo "<a href='?update_id={$p['ID_PEMBAYARAN']}&new_status=Dikirim' style='background:#ffc107; color:black; padding:3px 8px; text-decoration:none; border-radius:3px;'>Dikirim</a> ";
        echo "<a href='?update_id={$p['ID_PEMBAYARAN']}&new_status=Selesai' style='background:#28a745; color:white; padding:3px 8px; text-decoration:none; border-radius:3px;'>Selesai</a>";
        echo "</div>";
    }
}
?>