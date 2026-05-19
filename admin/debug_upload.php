<?php
// debug_upload.php - Cek masalah upload produk
session_start();
require_once '../config/koneksi.php';

// Inisialisasi koneksi database
$db = db();

echo "<h1>🔍 Debug Upload Produk</h1>";

// 1. Cek folder upload
echo "<h2>1. Cek Folder Upload</h2>";
$upload_dir = '../assets/images/produk/';
if (file_exists($upload_dir)) {
    echo "<p style='color:green'>✅ Folder ada: $upload_dir</p>";
    if (is_writable($upload_dir)) {
        echo "<p style='color:green'>✅ Folder bisa ditulisi (writable)</p>";
    } else {
        echo "<p style='color:red'>❌ Folder TIDAK bisa ditulisi! Set permission 777</p>";
    }
} else {
    echo "<p style='color:red'>❌ Folder TIDAK ada! Buat folder: $upload_dir</p>";
    if (mkdir($upload_dir, 0777, true)) {
        echo "<p style='color:green'>✅ Folder berhasil dibuat!</p>";
    } else {
        echo "<p style='color:red'>❌ Gagal membuat folder!</p>";
    }
}

// 2. Cek struktur tabel PRODUCTS
echo "<h2>2. Struktur Tabel PRODUCTS</h2>";

// Cek apakah koneksi berhasil
if (!$db) {
    echo "<p style='color:red'>❌ Koneksi database GAGAL!</p>";
} else {
    echo "<p style='color:green'>✅ Koneksi database BERHASIL</p>";
    
    try {
        $columns = $db->fetchAll("SELECT COLUMN_NAME, DATA_TYPE FROM USER_TAB_COLUMNS WHERE TABLE_NAME = 'PRODUCTS' ORDER BY COLUMN_ID");
        
        if ($columns) {
            echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
            echo "<tr><th>Kolom</th><th>Tipe Data</th><th>Status</th></tr>";
            foreach ($columns as $col) {
                $status = in_array($col['COLUMN_NAME'], ['PRODUCT_NAME', 'PRICE', 'STOCK_QUANTITY']) ? '✅ Wajib' : '✅ OK';
                echo "<tr>";
                echo "<td>" . htmlspecialchars($col['COLUMN_NAME']) . "</th>";
                echo "<td>" . htmlspecialchars($col['DATA_TYPE']) . "</th>";
                echo "<td>$status</th>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color:red'>❌ Tabel PRODUCTS tidak ditemukan!</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
    }
    
    // 3. Test insert produk
    echo "<h2>3. Test Insert Produk</h2>";
    try {
        // Cek ID terakhir
        $max_id = $db->fetchOne("SELECT NVL(MAX(PRODUCT_ID), 0) + 1 as NEW_ID FROM PRODUCTS");
        $test_id = $max_id['NEW_ID'];
        
        $test_sql = "INSERT INTO PRODUCTS (PRODUCT_ID, PRODUCT_NAME, PRICE, STOCK_QUANTITY, DESCRIPTION, GAMBAR) 
                     VALUES (:pid, :pname, :pprice, :pstock, :pdesc, :pgambar)";
        
        $test_data = [
            ':pid' => $test_id,
            ':pname' => 'TEST PRODUK',
            ':pprice' => 10000,
            ':pstock' => 10,
            ':pdesc' => 'Ini produk test',
            ':pgambar' => ''
        ];
        
        $db->execute($test_sql, $test_data);
        echo "<p style='color:green'>✅ Test insert BERHASIL! ID: $test_id</p>";
        
        // Hapus test data
        $db->execute("DELETE FROM PRODUCTS WHERE PRODUCT_ID = :pid", [':pid' => $test_id]);
        echo "<p style='color:green'>✅ Test data berhasil dihapus</p>";
        
    } catch (Exception $e) {
        echo "<p style='color:red'>❌ Test insert GAGAL: " . $e->getMessage() . "</p>";
    }
    
    // 4. Tampilkan data produk terakhir
    echo "<h2>4. Data Produk Terakhir (5 terbaru)</h2>";
    try {
        $produk = $db->fetchAll("SELECT * FROM PRODUCTS ORDER BY PRODUCT_ID DESC FETCH FIRST 5 ROWS ONLY");
        if ($produk) {
            echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>Nama</th><th>Harga</th><th>Stok</th><th>Gambar</th></tr>";
            foreach ($produk as $p) {
                echo "<tr>";
                echo "<td>{$p['PRODUCT_ID']}</th>";
                echo "<td>" . htmlspecialchars($p['PRODUCT_NAME']) . "</th>";
                echo "<td>{$p['PRICE']}</th>";
                echo "<td>{$p['STOCK_QUANTITY']}</th>";
                echo "<td>" . htmlspecialchars($p['GAMBAR'] ?? '-') . "</th>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>Tidak ada data produk</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
    }
}

// 5. Cek session admin
echo "<h2>5. Status Session Admin</h2>";
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    echo "<p style='color:green'>✅ Admin sedang login</p>";
    echo "<p>Username: " . htmlspecialchars($_SESSION['admin_username'] ?? 'unknown') . "</p>";
} else {
    echo "<p style='color:red'>❌ Admin belum login! Silakan login ke admin panel terlebih dahulu.</p>";
}

// 6. Cek php.ini upload settings
echo "<h2>6. PHP Upload Settings</h2>";
echo "<ul>";
echo "<li>upload_max_filesize: " . ini_get('upload_max_filesize') . "</li>";
echo "<li>post_max_size: " . ini_get('post_max_size') . "</li>";
echo "<li>max_file_uploads: " . ini_get('max_file_uploads') . "</li>";
echo "</ul>";
?>