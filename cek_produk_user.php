<?php
// cek_produk_user.php - Cek data produk dari sisi user
require_once 'config/koneksi.php';

$db = db();

echo "<h1>🔍 Cek Data Produk untuk User</h1>";

// Ambil data produk sama seperti di index.php
$query = "SELECT PRODUCT_ID, PRODUCT_NAME, PRICE, STOCK_QUANTITY, GAMBAR, DESCRIPTION 
          FROM PRODUCTS 
          ORDER BY PRODUCT_ID";
$produk_list = $db->fetchAll($query);

if ($produk_list) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Nama</th><th>Path GAMBAR di DB</th><th>File Exists?</th><th>Preview</th><th>Catatan</th></tr>";
    
    foreach ($produk_list as $row) {
        $gambar = $row['GAMBAR'] ?? '';
        $file_exists = '-';
        $preview = '-';
        $catatan = '';
        
        if (!empty($gambar)) {
            // Cek dengan berbagai kemungkinan path
            $paths_to_check = [
                $gambar,
                '../' . $gambar,
                $_SERVER['DOCUMENT_ROOT'] . '/pancong_iyang_modern/' . $gambar
            ];
            
            $found = false;
            foreach ($paths_to_check as $path) {
                if (file_exists($path)) {
                    $found = true;
                    $file_exists = "✅ Ada di: " . $path;
                    $preview = "<img src='/$gambar' style='max-width: 100px; border-radius: 8px;' onerror=\"this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Crect width=%22100%22 height=%22100%22 fill=%22%23f3e8ff%22/%3E%3Ctext x=%2250%22 y=%2250%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%238b5f9c%22%3ENo Image%3C/text%3E%3C/svg%3E'\">";
                    break;
                }
            }
            
            if (!$found) {
                $file_exists = "❌ Tidak Ada";
                $catatan = "Path: $gambar - File tidak ditemukan di folder";
            }
        } else {
            $file_exists = 'Tidak ada path foto';
            $catatan = 'Produk tidak memiliki foto';
        }
        
        echo "<tr>";
        echo "<td>{$row['PRODUCT_ID']}</th>";
        echo "<td>" . htmlspecialchars($row['PRODUCT_NAME']) . "</th>";
        echo "<td>" . htmlspecialchars($gambar) . "</th>";
        echo "<td>{$file_exists}</th>";
        echo "<td>{$preview}</th>";
        echo "<td>{$catatan}</th>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Tidak ada data produk</p>";
}

// Cek folder uploads
echo "<h2>📁 File di Folder assets/images/produk/</h2>";
$folder = 'assets/images/produk/';
if (is_dir($folder)) {
    $files = scandir($folder);
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $size = round(filesize($folder . $file) / 1024, 2);
            echo "<li><strong>$file</strong> - {$size} KB";
            
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                echo " - <img src='{$folder}{$file}' style='max-width: 50px; max-height: 50px; border-radius: 5px; vertical-align: middle;'>";
            }
            echo "</li>";
        }
    }
    echo "</ul>";
} else {
    echo "<p style='color:red'>❌ Folder tidak ditemukan: $folder</p>";
}
?>