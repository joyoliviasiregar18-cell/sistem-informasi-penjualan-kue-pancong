<?php
// config/koneksi.php - Koneksi Database Oracle untuk Kue Pancong Iyang

class OracleConnection {
    private $username = "PANCONG_IYANG";
    private $password = "pancong123";
    private $host = "localhost";
    private $port = "1521";
    private $service = "FREEPDB1";
    private $conn = null;
    private static $instance = null;
    
    public static function getInstance() {
        if (self::$instance == null) {
            self::$instance = new OracleConnection();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->connect();
    }
    
    private function connect() {
        $connectionString = "//{$this->host}:{$this->port}/{$this->service}";
        
        $this->conn = oci_connect(
            $this->username, 
            $this->password, 
            $connectionString, 
            'AL32UTF8'
        );
        
        if (!$this->conn) {
            $connectionString = "{$this->host}:{$this->port}/{$this->service}";
            $this->conn = oci_connect(
                $this->username, 
                $this->password, 
                $connectionString, 
                'AL32UTF8'
            );
        }
        
        if (!$this->conn && $this->service != "XE") {
            $connectionString = "//{$this->host}:{$this->port}/XE";
            $this->conn = oci_connect(
                $this->username, 
                $this->password, 
                $connectionString, 
                'AL32UTF8'
            );
        }
        
        if (!$this->conn) {
            $e = oci_error();
            die("Koneksi Oracle gagal: " . htmlentities($e['message'], ENT_QUOTES));
        }
        
        try {
            $stmt = oci_parse($this->conn, "ALTER SESSION SET CURRENT_SCHEMA = {$this->username}");
            if ($stmt) {
                oci_execute($stmt);
                oci_free_statement($stmt);
            }
        } catch (Exception $e) {
            error_log("Gagal mengubah current schema: " . $e->getMessage());
        }
    }
    
    public function execute($sql, $bind = []) {
        $stmt = oci_parse($this->conn, $sql);
        
        if (!$stmt) {
            $e = oci_error($this->conn);
            throw new Exception("Error parsing query: " . $e['message']);
        }
        
        foreach ($bind as $key => $value) {
            if (is_null($value)) {
                oci_bind_by_name($stmt, $key, $bind[$key], -1, SQLT_CHR);
            } elseif (is_int($value)) {
                oci_bind_by_name($stmt, $key, $bind[$key], -1, SQLT_INT);
            } else {
                oci_bind_by_name($stmt, $key, $bind[$key], -1, SQLT_CHR);
            }
        }
        
        $result = oci_execute($stmt, OCI_NO_AUTO_COMMIT);
        
        if (!$result) {
            $e = oci_error($stmt);
            throw new Exception("Error executing query: " . $e['message']);
        }
        
       if (stripos($sql, 'DELETE') === 0 || stripos($sql, 'UPDATE') === 0 || stripos($sql, 'INSERT') === 0) {
        oci_commit($this->conn);
    }
    
    return $stmt;
}
    public function fetchOne($sql, $bind = []) {
        $stmt = $this->execute($sql, $bind);
        $row = oci_fetch_assoc($stmt);
        
        if ($row) {
            $newRow = [];
            foreach ($row as $key => $value) {
                if (is_object($value) && method_exists($value, 'load')) {
                    $value = $value->load();
                }
                $newRow[strtoupper($key)] = $value;
            }
            $row = $newRow;
        }
        
        oci_free_statement($stmt);
        return $row;
    }
    
    public function fetchAll($sql, $bind = []) {
        $stmt = $this->execute($sql, $bind);
        $result = [];
        
        while ($row = oci_fetch_assoc($stmt)) {
            $newRow = [];
            foreach ($row as $key => $value) {
                if (is_object($value) && method_exists($value, 'load')) {
                    $value = $value->load();
                }
                $newRow[strtoupper($key)] = $value;
            }
            $result[] = $newRow;
        }
        
        oci_free_statement($stmt);
        return $result;
    }
    
    public function beginTransaction() {
        return true;
    }
    
    public function commit() {
        oci_commit($this->conn);
    }
    
    public function rollback() {
        oci_rollback($this->conn);
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function getLastInsertId($table, $column) {
        $sequenceMap = [
            'MEMBERSS'    => 'MEMBERSS_SEQ',
            'PEMBAYARAN'  => 'PEMBAYARAN_SEQ',
            'PRODUCTS'    => 'SEQ_PRODUCTS',
            'ADMIN'       => 'SEQ_ADMIN',
            'KONTAK'      => 'KONTAK_SEQ'
        ];
        
        $sequence = $sequenceMap[$table] ?? null;
        
        if ($sequence) {
            try {
                $result = $this->fetchOne("SELECT $sequence.NEXTVAL as new_id FROM DUAL");
                if ($result && isset($result['NEW_ID'])) {
                    return (int)$result['NEW_ID'];
                }
            } catch (Exception $e) {
                error_log("Sequence $sequence error: " . $e->getMessage());
            }
        }
        
        $query = "SELECT COALESCE(MAX($column), 0) + 1 as new_id FROM $table";
        $result = $this->fetchOne($query);
        return $result ? (int)$result['NEW_ID'] : 1;
    }
    
    public function testConnection() {
        try {
            $result = $this->fetchOne("SELECT 'Connected' as status FROM DUAL");
            return $result && isset($result['STATUS']);
        } catch (Exception $e) {
            return false;
        }
    }
    
    public function close() {
        if ($this->conn) {
            oci_close($this->conn);
            $this->conn = null;
        }
    }
    
    public function __destruct() {
        $this->close();
    }
}

function db() {
    return OracleConnection::getInstance();
}
?>