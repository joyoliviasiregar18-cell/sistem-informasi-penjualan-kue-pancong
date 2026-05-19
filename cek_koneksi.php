
<?php
// cek_koneksi.php
require_once 'config/koneksi.php';

echo "<h1>Informasi Koneksi Database</h1>";

try {
    $conn = db();
    
    // Cek user yang sedang login
    $sql = "SELECT USER FROM DUAL";
    $stmt = $conn->execute($sql);
    $row = oci_fetch_assoc($stmt);
    echo "<p><strong>Current User:</strong> " . $row['USER'] . "</p>";
    
    // Cek schema saat ini
    $sql = "SELECT SYS_CONTEXT('USERENV', 'CURRENT_SCHEMA') as schema_name FROM DUAL";
    $stmt = $conn->execute($sql);
    $row = oci_fetch_assoc($stmt);
    echo "<p><strong>Current Schema:</strong> " . $row['SCHEMA_NAME'] . "</p>";
    
    // Cek apakah bisa akses tabel PELANGGAN
    $sql = "SELECT COUNT(*) as cnt FROM user_tables WHERE table_name = 'PELANGGAN'";
    $stmt = $conn->execute($sql);
    $row = oci_fetch_assoc($stmt);
    
    if ($row['CNT'] > 0) {
        echo "<p style='color: green;'>✓ Tabel PELANGGAN dapat diakses</p>";
        
        // Tampilkan beberapa data
        $sql = "SELECT * FROM PELANGGAN WHERE ROWNUM <= 5";
        $stmt = $conn->execute($sql);
        
        echo "<h2>Data Pelanggan (5 baris pertama):</h2>";
        echo "<table border='1' cellpadding='5'>";
        
        // Header
        $ncols = oci_num_fields($stmt);
        echo "<tr>";
        for ($i = 1; $i <= $ncols; $i++) {
            echo "<th>" . oci_field_name($stmt, $i) . "</th>";
        }
        echo "</tr>";
        
        // Data
        while ($row = oci_fetch_assoc($stmt)) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? '-') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p style='color: red;'>✗ Tabel PELANGGAN TIDAK ditemukan di schema ini</p>";
        
        // Tampilkan semua tabel yang ada
        $sql = "SELECT table_name FROM user_tables ORDER BY table_name";
        $stmt = $conn->execute($sql);
        
        echo "<h3>Daftar tabel yang tersedia:</h3>";
        echo "<ul>";
        while ($row = oci_fetch_assoc($stmt)) {
            echo "<li>" . $row['TABLE_NAME'] . "</li>";
        }
        echo "</ul>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>