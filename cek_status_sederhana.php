<?php
// cek_status_sederhana.php - Versi sederhana tanpa query rumit
require_once 'config/koneksi.php';

$db = db();

echo "<h1>🔍 Cek Status Pesanan - Kue Pancong Iyang</h1>";
echo "<hr>";

// 1. Cek koneksi database
echo "<h2>✅ 1. Status Koneksi Database</h2>";
if ($db->testConnection()) {
    echo "<p style='color:green'>✓ Koneksi database BERHASIL</p>";
} else {
    echo "<p style='color:red'>✗ Koneksi database GAGAL</p>";
}

// 2. Cek semua tabel yang ada
echo "<h2>📋 2. Daftar Tabel dalam Database</h2>";
try {
    $tables = $db->fetchAll("SELECT table_name FROM user_tables ORDER BY table_name");
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>" . htmlspecialchars($table['TABLE_NAME']) . "</li>";
    }
    echo "</ul>";
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}

// 3. Cek data di tabel PEMBAYARAN
echo "<h2>💰 3. Data Tabel PEMBAYARAN</h2>";
try {
    $query = "SELECT ID_PEMBAYARAN, STATUS_BAYAR, METODE_PEMBAYARAN, TOTAL_BAYAR FROM PEMBAYARAN";
    $payments = $db->fetchAll($query);
    
    if (empty($payments)) {
        echo "<p>Tidak ada data di tabel PEMBAYARAN</p>";
    } else {
        echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
        echo "<tr style='background: #8b5f9c; color: white;'>";
        echo "<th>ID Pesanan</th><th>Status Bayar</th><th>Metode</th><th>Total</th>";
        echo "<tr>";
        
        foreach ($payments as $p) {
            $status_class = '';
            if ($p['STATUS_BAYAR'] == 'Selesai') $status_class = 'style="color:green; font-weight:bold"';
            elseif ($p['STATUS_BAYAR'] == 'Menunggu Konfirmasi') $status_class = 'style="color:orange; font-weight:bold"';
            elseif ($p['STATUS_BAYAR'] == 'Dibatalkan') $status_class = 'style="color:red; font-weight:bold"';
            
            echo "<tr>";
            echo "<td><strong>#" . htmlspecialchars($p['ID_PEMBAYARAN']) . "</strong></td>";
            echo "<td $status_class>" . htmlspecialchars($p['STATUS_BAYAR']) . "</td>";
            echo "<td>" . htmlspecialchars($p['METODE_PEMBAYARAN'] ?? 'Transfer') . "</td>";
            echo "<td>Rp " . number_format($p['TOTAL_BAYAR'], 0, ',', '.') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}

// 4. Cek struktur tabel PEMBAYARAN
echo "<h2>🔧 4. Struktur Tabel PEMBAYARAN</h2>";
try {
    $columns = $db->fetchAll("SELECT COLUMN_NAME, DATA_TYPE FROM USER_TAB_COLUMNS WHERE TABLE_NAME = 'PEMBAYARAN' ORDER BY COLUMN_ID");
    
    if ($columns) {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>Nama Kolom</th><th>Tipe Data</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($col['COLUMN_NAME']) . "</td>";
            echo "<td>" . htmlspecialchars($col['DATA_TYPE']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Tabel PEMBAYARAN tidak ditemukan</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}

// 5. Form untuk update status
echo "<h2>✏️ 5. Update Status Manual</h2>";
echo "<form method='POST'>";
echo "<label>ID Pesanan: </label>";
echo "<input type='number' name='order_id' required style='padding:5px; margin:5px;'>";
echo "<label>Status Baru: </label>";
echo "<select name='new_status' style='padding:5px; margin:5px;'>";
echo "<option value='Menunggu Pembayaran'>Menunggu Pembayaran</option>";
echo "<option value='Menunggu Konfirmasi'>Menunggu Konfirmasi</option>";
echo "<option value='Menunggu Pengiriman'>Menunggu Pengiriman</option>";
echo "<option value='Dikonfirmasi'>Dikonfirmasi</option>";
echo "<option value='Diproses'>Diproses</option>";
echo "<option value='Dikirim'>Dikirim</option>";
echo "<option value='Selesai'>Selesai</option>";
echo "<option value='Dibatalkan'>Dibatalkan</option>";
echo "</select>";
echo "<button type='submit' name='update_status' style='padding:5px 15px; background:#8b5f9c; color:white; border:none; border-radius:5px;'>Update Status</button>";
echo "</form>";

// Proses update jika ada POST
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['new_status'];
    
    try {
        $update = "UPDATE PEMBAYARAN SET STATUS_BAYAR = :status WHERE ID_PEMBAYARAN = :id";
        $db->execute($update, [':status' => $new_status, ':id' => $order_id]);
        echo "<p style='color:green; background:#d4edda; padding:10px; border-radius:5px;'>✓ BERHASIL! Pesanan #$order_id status diubah menjadi: <strong>$new_status</strong></p>";
        echo "<meta http-equiv='refresh' content='2'>";
    } catch (Exception $e) {
        echo "<p style='color:red; background:#f8d7da; padding:10px; border-radius:5px;'>✗ GAGAL: " . $e->getMessage() . "</p>";
    }
}

// 6. Tombol update cepat untuk setiap pesanan
echo "<h2>⚡ 6. Update Cepat (Klik Tombol)</h2>";
try {
    $payments = $db->fetchAll("SELECT ID_PEMBAYARAN, STATUS_BAYAR FROM PEMBAYARAN");
    if ($payments) {
        foreach ($payments as $p) {
            echo "<div style='display: inline-block; margin: 10px; padding: 10px; border: 1px solid #ccc; border-radius: 8px; background: #f9f9f9;'>";
            echo "<strong>Pesanan #{$p['ID_PEMBAYARAN']}</strong><br>";
            echo "Status: <span style='color: #8b5f9c; font-weight:bold'>{$p['STATUS_BAYAR']}</span><br>";
            echo "<div style='margin-top: 8px;'>";
            echo "<a href='?update_id={$p['ID_PEMBAYARAN']}&status=Dikonfirmasi' style='background:#28a745; color:white; padding:3px 8px; text-decoration:none; border-radius:3px; font-size:12px;'>Dikonfirmasi</a> ";
            echo "<a href='?update_id={$p['ID_PEMBAYARAN']}&status=Diproses' style='background:#17a2b8; color:white; padding:3px 8px; text-decoration:none; border-radius:3px; font-size:12px;'>Diproses</a> ";
            echo "<a href='?update_id={$p['ID_PEMBAYARAN']}&status=Dikirim' style='background:#ffc107; color:black; padding:3px 8px; text-decoration:none; border-radius:3px; font-size:12px;'>Dikirim</a> ";
            echo "<a href='?update_id={$p['ID_PEMBAYARAN']}&status=Selesai' style='background:#28a745; color:white; padding:3px 8px; text-decoration:none; border-radius:3px; font-size:12px;'>Selesai</a>";
            echo "</div>";
            echo "</div>";
        }
    }
} catch (Exception $e) {
    echo "<p>Error: " . $e->getMessage() . "</p>";
}

// Proses update via GET parameter
if (isset($_GET['update_id']) && isset($_GET['status'])) {
    $id = $_GET['update_id'];
    $status = $_GET['status'];
    try {
        $db->execute("UPDATE PEMBAYARAN SET STATUS_BAYAR = :status WHERE ID_PEMBAYARAN = :id", 
                     [':status' => $status, ':id' => $id]);
        echo "<p style='color:green; background:#d4edda; padding:10px; border-radius:5px;'>✓ UPDATE VIA TOMBOL: Pesanan #$id berhasil diupdate menjadi $status</p>";
        echo "<meta http-equiv='refresh' content='1'>";
    } catch (Exception $e) {
        echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
    }
}
?>