<?php
// upload_bukti.php - Upload bukti pembayaran setelah checkout
session_start();
require_once 'config/koneksi.php';

$db = db();
$error = null;
$success = null;
$order = null;

$order_id = $_GET['id'] ?? $_POST['order_id'] ?? null;

if ($order_id) {
    // Cek pesanan
    try {
        $query = "SELECT p.ID_PEMBAYARAN, p.STATUS_BAYAR, p.STATUS_PEMBAYARAN, p.TOTAL_BAYAR,
                         d.NAMA_PEMESAN
                  FROM PEMBAYARAN p
                  JOIN PESANAN_DETAIL d ON p.ID_PEMBAYARAN = d.ID_PEMBAYARAN
                  WHERE p.ID_PEMBAYARAN = :id";
        $order = $db->fetchOne($query, [':id' => $order_id]);
        
        if (!$order) {
            $error = "Pesanan tidak ditemukan!";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Proses upload bukti
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bukti_bayar'])) {
    $order_id = $_POST['order_id'];
    
    try {
        // Buat direktori jika belum ada
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/pancong_iyang_modern/uploads/bukti_pembayaran/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($_FILES['bukti_bayar']['name'], PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed)) {
            throw new Exception("Format file tidak didukung. Gunakan JPG, PNG, atau PDF");
        }
        
        // Cek ukuran file (max 2MB)
        if ($_FILES['bukti_bayar']['size'] > 2 * 1024 * 1024) {
            throw new Exception("Ukuran file maksimal 2MB");
        }
        
        $new_filename = 'payment_' . date('Ymd_His') . '_' . $order_id . '_' . rand(1000, 9999) . '.' . $ext;
        $upload_path = 'uploads/bukti_pembayaran/' . $new_filename;
        $full_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['bukti_bayar']['tmp_name'], $full_path)) {
            // Update database dengan path yang benar
            $update = "UPDATE PEMBAYARAN 
                       SET BUKTI_BAYAR = :bukti, 
                           STATUS_PEMBAYARAN = 'Menunggu Verifikasi',
                           STATUS_BAYAR = 'Menunggu Konfirmasi'
                       WHERE ID_PEMBAYARAN = :id";
            $db->execute($update, [':bukti' => $upload_path, ':id' => $order_id]);
            
            $success = "Bukti pembayaran berhasil diupload! Admin akan segera mengkonfirmasi.";
            
            // Refresh data order
            $query = "SELECT p.ID_PEMBAYARAN, p.STATUS_BAYAR, p.STATUS_PEMBAYARAN, p.TOTAL_BAYAR,
                             d.NAMA_PEMESAN
                      FROM PEMBAYARAN p
                      JOIN PESANAN_DETAIL d ON p.ID_PEMBAYARAN = d.ID_PEMBAYARAN
                      WHERE p.ID_PEMBAYARAN = :id";
            $order = $db->fetchOne($query, [':id' => $order_id]);
        } else {
            throw new Exception("Gagal mengupload file. Error code: " . $_FILES['bukti_bayar']['error']);
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Bukti Pembayaran - Kue Pancong Iyang</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f3e8ff; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .container { max-width: 500px; width: 100%; margin: 0 auto; }
        .card { background: white; border-radius: 25px; padding: 30px; box-shadow: 0 20px 40px rgba(139, 95, 156, 0.2); }
        .card-header { text-align: center; margin-bottom: 25px; }
        .card-header i { font-size: 3em; color: #8b5f9c; }
        .card-header h1 { color: #6b3e7d; margin-top: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #6b3e7d; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 2px solid #e8d5ff; border-radius: 12px; }
        .btn { width: 100%; padding: 12px; background: #8b5f9c; color: white; border: none; border-radius: 12px; font-weight: bold; cursor: pointer; }
        .btn:hover { background: #6b3e7d; }
        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #27ae60; }
        .alert-danger { background: #f8d7da; color: #721c24; border-left: 4px solid #c0398c; }
        .alert-info { background: #d1ecf1; color: #0c5460; border-left: 4px solid #17a2b8; }
        .bank-info { background: #fff3e0; padding: 15px; border-radius: 12px; margin: 20px 0; }
        .file-info { font-size: 12px; color: #888; margin-top: 5px; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #8b5f9c; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-upload"></i>
                <h1>Upload Bukti Pembayaran</h1>
                <p>Lengkapi pembayaran pesanan Anda</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
                <div class="back-link">
                    <a href="status_pesanan.php?nama=<?php echo urlencode($order['NAMA_PEMESAN']); ?>">
                        <i class="fas fa-search"></i> Cek Status Pesanan
                    </a>
                </div>
            <?php elseif ($order): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> 
                    Pesanan #<?php echo $order['ID_PEMBAYARAN']; ?> - 
                    Total: <?php echo format_rupiah($order['TOTAL_BAYAR']); ?>
                </div>
                
                <div class="bank-info">
                    <h4><i class="fas fa-university"></i> Rekening Tujuan</h4>
                    <p><strong>Bank BCA:</strong> 123-456-7890 a/n Kue Pancong Iyang</p>
                    <p><strong>Bank Mandiri:</strong> 987-654-3210 a/n Kue Pancong Iyang</p>
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Bukti Transfer</label>
                        <input type="file" name="bukti_bayar" accept="image/*,.pdf" required>
                        <div class="file-info">Format: JPG, PNG, PDF (Max 2MB)</div>
                    </div>
                    <button type="submit" class="btn">
                        <i class="fas fa-paper-plane"></i> Upload Bukti
                    </button>
                </form>
            <?php else: ?>
                <form method="GET">
                    <div class="form-group">
                        <label><i class="fas fa-receipt"></i> ID Pesanan</label>
                        <input type="text" name="id" placeholder="Masukkan ID Pesanan" required>
                    </div>
                    <button type="submit" class="btn">
                        <i class="fas fa-search"></i> Cari Pesanan
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="back-link" style="margin-top: 20px;">
                <a href="index.php"><i class="fas fa-home"></i> Kembali ke Beranda</a>
            </div>
        </div>
    </div>
</body>
</html>