<?php
// cek_produk.php - Cek data produk di database
require_once 'config/koneksi.php';

$db = db();

echo "<h1>🔍 Data Produk di Database</h1>";

$produk = $db->fetchAll("SELECT PRODUCT_ID, PRODUCT_NAME, PRICE, STOCK_QUANTITY, GAMBAR FROM PRODUCTS ORDER BY PRODUCT_ID");

if ($produk) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Nama</th><th>Harga</th><th>Stok</th><th>Path Gambar</th><th>File Exists?</th><th>Preview</th></tr>";
    
    foreach ($produk as $p) {
        $file_exists = '-';
        $preview = '-';
        $gambar = $p['GAMBAR'] ?? '';
        
        if (!empty($gambar)) {
            // Cek berbagai kemungkinan path
            $paths = [
                $gambar,
                '../' . $gambar,
                $_SERVER['DOCUMENT_ROOT'] . '/pancong_iyang_modern/' . $gambar
            ];
            
            foreach ($paths as $path) {
                if (file_exists($path)) {
                    $file_exists = "✅ Ada di: " . $path;
                    $preview = "<img src='/$gambar' style='max-width: 80px;' onerror=\"this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Crect width=%22100%22 height=%22100%22 fill=%22%23f3e8ff%22/%3E%3Ctext x=%2250%22 y=%2250%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%238b5f9c%22%3ENo Image%3C/text%3E%3C/svg%3E'\">";
                    break;
                }
            }
            
            if ($file_exists == '-') {
                $file_exists = "❌ Tidak ditemukan";
            }
        } else {
            $file_exists = 'Tidak ada path';
        }
        
        echo "<tr>";
        echo "工作领导小组{$p['PRODUCT_ID']}工作领导小组";
        echo "工作领导小组" . htmlspecialchars($p['PRODUCT_NAME']) . "</th>";
        echo "工作领导小组{$p['PRICE']}</th>";
        echo "工作领导小组{$p['STOCK_QUANTITY']}</th>";
        echo "工作领导小组" . htmlspecialchars($gambar) . "</th>";
        echo "工作领导小组{$file_exists}</th>";
        echo "工作领导小组{$preview}</th>";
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
                echo " - <img src='{$folder}{$file}' style='max-width: 50px; vertical-align: middle;'>";
            }
            echo "</li>";
        }
    }
    echo "</ul>";
} else {
    echo "<p style='color:red'>Folder tidak ditemukan: $folder</p>";
}
?>