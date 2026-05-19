<?php
// cek_bukti.php - Cek file bukti yang sudah diupload
require_once 'config/koneksi.php';

$db = db();

echo "<h1>🔍 Cek Bukti Pembayaran</h1>";

// Cek data di database
$bukti = $db->fetchAll("SELECT ID_PEMBAYARAN, BUKTI_BAYAR, STATUS_BAYAR FROM PEMBAYARAN WHERE BUKTI_BAYAR IS NOT NULL");

if ($bukti) {
    echo "<h2>📋 Data Bukti di Database:</h2>";
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>ID Pesanan</th><th>Path File</th><th>Status</th><th>File Exists?</th><th>Preview</th></tr>";
    
    foreach ($bukti as $b) {
        $file_exists = file_exists($b['BUKTI_BAYAR']) ? '✅ Ada' : '❌ Tidak Ada';
        $preview = '';
        
        if (file_exists($b['BUKTI_BAYAR'])) {
            $ext = strtolower(pathinfo($b['BUKTI_BAYAR'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $preview = "<img src='{$b['BUKTI_BAYAR']}' style='max-width: 100px; max-height: 100px;'>";
            } else {
                $preview = "<a href='{$b['BUKTI_BAYAR']}' target='_blank'>Lihat PDF</a>";
            }
        }
        
        echo "<tr>";
        echo "<td>{$b['ID_PEMBAYARAN']}</th>";
        echo "<td>{$b['BUKTI_BAYAR']}</th>";
        echo "<td>{$b['STATUS_BAYAR']}</th>";
        echo "<td>{$file_exists}</th>";
        echo "<td>{$preview}</th>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Tidak ada data bukti pembayaran di database</p>";
}

// Cek folder uploads
echo "<h2>📁 File di Folder Uploads:</h2>";
$upload_dir = 'uploads/bukti_pembayaran/';
if (is_dir($upload_dir)) {
    $files = scandir($upload_dir);
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $file_path = $upload_dir . $file;
            $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
            echo "<li>";
            echo "<strong>$file</strong> - " . round(filesize($file_path)/1024, 2) . " KB - ";
            if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                echo "<img src='$file_path' style='max-width: 50px; max-height: 50px; vertical-align: middle;'>";
            }
            echo "</li>";
        }
    }
    echo "</ul>";
} else {
    echo "<p style='color:red'>Folder uploads/bukti_pembayaran/ tidak ditemukan!</p>";
}
?>