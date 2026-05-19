<?php
// test_update_status.php - Test update status via AJAX (Versi Oracle)
require_once 'config/koneksi.php';

$db = db();

// Jika ada request POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    if ($id && $status) {
        try {
            $db->execute("UPDATE PEMBAYARAN SET STATUS_BAYAR = :status WHERE ID_PEMBAYARAN = :id", 
                         [':status' => $status, ':id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Status updated', 'new_status' => $status]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    }
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Update Status</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .order { border: 1px solid #ccc; padding: 10px; margin: 10px 0; border-radius: 5px; }
        .status { font-weight: bold; }
        select, button { padding: 5px 10px; margin: 5px; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <h1>Test Update Status Pesanan (Oracle)</h1>
    
    <?php
    // Oracle tidak pakai LIMIT, pakai ROWNUM
    $orders = $db->fetchAll("SELECT ID_PEMBAYARAN, STATUS_BAYAR, METODE_PEMBAYARAN FROM PEMBAYARAN WHERE ROWNUM <= 20 ORDER BY ID_PEMBAYARAN DESC");
    
    if (empty($orders)) {
        echo "<p>Tidak ada data pesanan.</p>";
    } else {
        foreach ($orders as $order):
    ?>
    <div class="order" data-id="<?php echo $order['ID_PEMBAYARAN']; ?>">
        <strong>Pesanan #<?php echo $order['ID_PEMBAYARAN']; ?></strong><br>
        Status saat ini: <span class="status" id="status-<?php echo $order['ID_PEMBAYARAN']; ?>"><?php echo htmlspecialchars($order['STATUS_BAYAR']); ?></span><br>
        Metode: <?php echo $order['METODE_PEMBAYARAN'] == 'cod' ? 'COD' : 'Transfer'; ?><br>
        
        <select id="select-<?php echo $order['ID_PEMBAYARAN']; ?>">
            <option value="Menunggu Pembayaran" <?php echo $order['STATUS_BAYAR'] == 'Menunggu Pembayaran' ? 'selected' : ''; ?>>Menunggu Pembayaran</option>
            <option value="Menunggu Konfirmasi" <?php echo $order['STATUS_BAYAR'] == 'Menunggu Konfirmasi' ? 'selected' : ''; ?>>Menunggu Konfirmasi</option>
            <option value="Menunggu Pengiriman" <?php echo $order['STATUS_BAYAR'] == 'Menunggu Pengiriman' ? 'selected' : ''; ?>>Menunggu Pengiriman</option>
            <option value="Dikonfirmasi" <?php echo $order['STATUS_BAYAR'] == 'Dikonfirmasi' ? 'selected' : ''; ?>>Dikonfirmasi</option>
            <option value="Diproses" <?php echo $order['STATUS_BAYAR'] == 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
            <option value="Dikirim" <?php echo $order['STATUS_BAYAR'] == 'Dikirim' ? 'selected' : ''; ?>>Dikirim</option>
            <option value="Selesai" <?php echo $order['STATUS_BAYAR'] == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
            <option value="Dibatalkan" <?php echo $order['STATUS_BAYAR'] == 'Dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
        </select>
        <button onclick="updateStatus(<?php echo $order['ID_PEMBAYARAN']; ?>)">Update Status</button>
        <span id="result-<?php echo $order['ID_PEMBAYARAN']; ?>"></span>
    </div>
    <?php 
        endforeach;
    } 
    ?>
    
    <script>
        async function updateStatus(id) {
            const select = document.getElementById(`select-${id}`);
            const status = select.value;
            const resultSpan = document.getElementById(`result-${id}`);
            
            resultSpan.innerHTML = 'Updating...';
            resultSpan.className = '';
            
            try {
                const response = await fetch('test_update_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id=${id}&status=${encodeURIComponent(status)}`
                });
                
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById(`status-${id}`).innerHTML = data.new_status;
                    resultSpan.innerHTML = '✓ Berhasil!';
                    resultSpan.className = 'success';
                    setTimeout(() => { resultSpan.innerHTML = ''; }, 2000);
                } else {
                    resultSpan.innerHTML = '✗ ' + data.message;
                    resultSpan.className = 'error';
                }
            } catch (error) {
                resultSpan.innerHTML = '✗ Error: ' + error.message;
                resultSpan.className = 'error';
            }
        }
    </script>
</body>
</html>