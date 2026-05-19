<?php
// test_bukti_admin.php - Test tampil bukti di admin
session_start();
require_once 'config/koneksi.php';

$db = db();

// Ambil data pesanan 120
$pesanan = $db->fetchOne("SELECT ID_PEMBAYARAN, BUKTI_BAYAR, STATUS_BAYAR FROM PEMBAYARAN WHERE ID_PEMBAYARAN = 120");

echo "<h1>Test Bukti Pesanan #120</h1>";

if ($pesanan) {
    echo "<p>ID: {$pesanan['ID_PEMBAYARAN']}</p>";
    echo "<p>Status: {$pesanan['STATUS_BAYAR']}</p>";
    echo "<p>Path bukti: " . ($pesanan['BUKTI_BAYAR'] ?? 'NULL') . "</p>";
        
    if (!empty($pesanan['BUKTI_BAYAR'])) {
        $path = $pesanan['BUKTI_BAYAR'];
        echo "<p>Path asli: $path</p>";
        
        // Coba dengan berbagai path
        echo "<h3>Preview dengan berbagai path:</h3>";
        echo "<p><strong>Path asli:</strong> <img src='$path' style='max-width: 200px;'></p>";
        echo "<p><strong>Dengan ../ di depan:</strong> <img src='../$path' style='max-width: 200px;'></p>";
        echo "<p><strong>Path absolute dari root:</strong> <img src='/pancong_iyang_modern/$path' style='max-width: 200px;'></p>";
        
        // Cek file exists
        $full_path = $_SERVER['DOCUMENT_ROOT'] . '/pancong_iyang_modern/' . $path;
        echo "<p>File exists di server? " . (file_exists($full_path) ? '✅ Ya' : '❌ Tidak') . "</p>";
        echo "<p>Full path: $full_path</p>";
    }
} else {
    echo "<p>Pesanan tidak ditemukan</p>";
}
?>