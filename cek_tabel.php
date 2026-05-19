<?php
require_once 'config/koneksi.php';

echo "<h2>Daftar Tabel di Database</h2>";
echo "<ul>";

try {
    $db = db();
    $query = "SELECT TABLE_NAME FROM USER_TABLES ORDER BY TABLE_NAME";
    $stmt = $db->execute($query);
    
    while ($row = oci_fetch_assoc($stmt)) {
        echo "<li>" . $row['TABLE_NAME'] . "</li>";
        
        // Jika tabel ADMIN ada, tampilkan isinya
        if ($row['TABLE_NAME'] == 'ADMIN') {
            echo "<ul>";
            $query2 = "SELECT * FROM ADMIN";
            $stmt2 = $db->execute($query2);
            while ($admin = oci_fetch_assoc($stmt2)) {
                echo "<li>Data: " . json_encode($admin) . "</li>";
            }
            echo "</ul>";
        }
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>