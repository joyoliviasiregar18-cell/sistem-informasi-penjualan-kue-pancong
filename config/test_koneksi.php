<?php
// test_koneksi.php - Test koneksi database
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'koneksi.php';

echo "<h2>Test Koneksi Oracle</h2>";

try {
    $db = db();
    
    // Test 1: Koneksi dasar
    echo "<h3>1. Test Koneksi Dasar</h3>";
    if ($db->testConnection()) {
        echo "✅ Koneksi BERHASIL!<br>";
    } else {
        echo "❌ Koneksi GAGAL!<br>";
    }
    
    // Test 2: Query sederhana
    echo "<h3>2. Test Query DUAL</h3>";
    $result = $db->fetchOne("SELECT 'Halo Oracle' as pesan, SYSDATE as tanggal FROM DUAL");
    echo "Pesan: " . ($result['PESAN'] ?? 'NULL') . "<br>";
    echo "Tanggal: " . ($result['TANGGAL'] ?? 'NULL') . "<br>";
    
    // Test 3: Cek tabel PEMBAYARAN
    echo "<h3>3. Test Tabel PEMBAYARAN</h3>";
    $columns = $db->fetchAll("SELECT COLUMN_NAME FROM USER_TAB_COLUMNS WHERE TABLE_NAME = 'PEMBAYARAN'");
    if ($columns) {
        echo "✅ Tabel PEMBAYARAN ditemukan, kolom:<br>";
        foreach ($columns as $col) {
            echo "- " . $col['COLUMN_NAME'] . "<br>";
        }
    } else {
        echo "❌ Tabel PEMBAYARAN tidak ditemukan<br>";
    }
    
} catch (Exception $e) {
    echo "<h3 style='color:red'>ERROR:</h3>";
    echo $e->getMessage();
}
?>