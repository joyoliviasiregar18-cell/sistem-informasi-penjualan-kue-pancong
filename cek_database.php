<?php
// cek_database.php
require_once 'config/koneksi.php';

echo "<h1>Informasi Database Oracle</h1>";

try {
    $conn = db();
    
    // Daftar semua tabel
    echo "<h2>Daftar Tabel:</h2>";
    $sql = "SELECT table_name FROM user_tables ORDER BY table_name";
    $stmt = $conn->execute($sql);
    echo "<ul>";
    while ($row = oci_fetch_assoc($stmt)) {
        echo "<li>" . $row['TABLE_NAME'] . "</li>";
    }
    echo "</ul>";
    
    // Cek struktur tabel PRODUCTS
    if (in_array('PRODUCTS', getTableList())) {
        echo "<h2>Struktur Tabel PRODUCTS:</h2>";
        $sql = "SELECT column_name, data_type, data_length, nullable 
                FROM user_tab_columns 
                WHERE table_name = 'PRODUCTS'
                ORDER BY column_id";
        $stmt = $conn->execute($sql);
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Column</th><th>Type</th><th>Length</th><th>Nullable</th></tr>";
        while ($row = oci_fetch_assoc($stmt)) {
            echo "<tr>";
            echo "<td>" . $row['COLUMN_NAME'] . "</td>";
            echo "<td>" . $row['DATA_TYPE'] . "</td>";
            echo "<td>" . $row['DATA_LENGTH'] . "</td>";
            echo "<td>" . $row['NULLABLE'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Sample data dari PRODUCTS
        echo "<h2>Sample Data PRODUCTS (5 baris pertama):</h2>";
        $sql = "SELECT * FROM PRODUCTS WHERE ROWNUM <= 5";
        $stmt = $conn->execute($sql);
        
        // Get column names
        $ncols = oci_num_fields($stmt);
        echo "<table border='1' cellpadding='5'>";
        echo "<tr>";
        for ($i = 1; $i <= $ncols; $i++) {
            $column_name = oci_field_name($stmt, $i);
            echo "<th>" . $column_name . "</th>";
        }
        echo "</tr>";
        
        while ($row = oci_fetch_assoc($stmt)) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? '-') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

function getTableList() {
    global $conn;
    $tables = [];
    $sql = "SELECT table_name FROM user_tables";
    $stmt = $conn->execute($sql);
    while ($row = oci_fetch_assoc($stmt)) {
        $tables[] = $row['TABLE_NAME'];
    }
    return $tables;
}
?>