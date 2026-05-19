<?php
// status_pesanan.php - Cek Status untuk Customer
session_start();
require_once 'config/koneksi.php';

$db = db();
$orders = [];
$search_nama = '';
$error = null;

if (isset($_GET['nama']) && !empty($_GET['nama'])) {
    $search_nama = trim($_GET['nama']);
    
    try {
        $query = "SELECT 
                    p.ID_PEMBAYARAN,
                    p.TANGGAL_BAYAR,
                    p.METODE,
                    p.STATUS_BAYAR,
                    p.BUKTI_BAYAR,
                    p.TOTAL_BAYAR,
                    p.CATATAN,
                    p.METODE_PEMBAYARAN,
                    d.NAMA_PEMESAN,
                    d.NO_TELEPON,
                    d.ALAMAT
                  FROM PEMBAYARAN p
                  LEFT JOIN PESANAN_DETAIL d ON p.ID_PEMBAYARAN = d.ID_PEMBAYARAN
                  WHERE UPPER(d.NAMA_PEMESAN) LIKE UPPER(:nama)
                  ORDER BY p.TANGGAL_BAYAR DESC";
        
        $orders = $db->fetchAll($query, [':nama' => '%' . $search_nama . '%']);
        
        if (empty($orders)) {
            $error = "Tidak ditemukan pesanan dengan nama '$search_nama'";
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function getStatusBadge($status) {
    $badges = [
        'Menunggu Pembayaran' => '<span class="badge badge-warning"><i class="fas fa-clock"></i> Menunggu Pembayaran</span>',
        'Menunggu Konfirmasi' => '<span class="badge badge-warning"><i class="fas fa-clock"></i> Menunggu Konfirmasi</span>',
        'Menunggu Pengiriman' => '<span class="badge badge-info"><i class="fas fa-truck"></i> Menunggu Pengiriman</span>',
        'Dikonfirmasi' => '<span class="badge badge-info"><i class="fas fa-check-circle"></i> Dikonfirmasi</span>',
        'Diproses' => '<span class="badge badge-primary"><i class="fas fa-spinner"></i> Diproses</span>',
        'Dikirim' => '<span class="badge badge-primary"><i class="fas fa-truck"></i> Dikirim</span>',
        'Selesai' => '<span class="badge badge-success"><i class="fas fa-check-double"></i> Selesai</span>',
        'Dibatalkan' => '<span class="badge badge-danger"><i class="fas fa-times-circle"></i> Dibatalkan</span>'
    ];
    return $badges[$status] ?? '<span class="badge badge-secondary">' . $status . '</span>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Pesanan - Kue Pancong Iyang</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f3e8ff; color: #4a2c5f; }
        .container { max-width: 900px; margin: 0 auto; padding: 20px; }
        
        nav { background: white; padding: 15px 0; box-shadow: 0 2px 15px rgba(142, 68, 173, 0.2); }
        nav .container { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .logo { font-size: 1.5em; font-weight: bold; color: #8b5f9c; }
        .logo i { margin-right: 5px; }
        .nav-links { display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }
        .nav-links a { color: #4a2c5f; text-decoration: none; font-weight: 500; padding: 8px 15px; border-radius: 25px; }
        .nav-links a:hover { background: #f3e8ff; color: #8b5f9c; }
        .nav-links a.active { background: #8b5f9c; color: white; }
        
        header { background: linear-gradient(135deg, #8b5f9c 0%, #6b3e7d 100%); color: white; padding: 40px 0; text-align: center; border-radius: 0 0 50px 50px; }
        
        .search-card, .result-card { background: white; border-radius: 25px; padding: 30px; margin: 40px 0; box-shadow: 0 15px 40px rgba(139, 95, 156, 0.15); }
        
        .search-form { display: flex; gap: 15px; flex-wrap: wrap; }
        .search-form input { flex: 1; padding: 15px; border: 2px solid #e8d5ff; border-radius: 12px; font-size: 16px; }
        .search-form input:focus { outline: none; border-color: #8b5f9c; }
        
        .btn { display: inline-block; padding: 12px 30px; background: #8b5f9c; color: white; text-decoration: none; border-radius: 50px; font-weight: bold; border: none; cursor: pointer; }
        .btn:hover { background: #6b3e7d; }
        .btn-outline { background: transparent; border: 2px solid #8b5f9c; color: #8b5f9c; }
        .btn-outline:hover { background: #8b5f9c; color: white; }
        
        .order-card { background: white; border-radius: 20px; margin-bottom: 25px; overflow: hidden; box-shadow: 0 5px 20px rgba(0,0,0,0.08); border: 1px solid #e8d5ff; }
        .order-header { background: linear-gradient(135deg, #f8f0ff, #fff); padding: 15px 20px; border-bottom: 2px solid #8b5f9c; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .order-body { padding: 20px; }
        
        .badge { display: inline-block; padding: 6px 15px; border-radius: 20px; font-size: 0.85em; font-weight: 500; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-primary { background: #cce5ff; color: #004085; }
        .badge-secondary { background: #e2e3e5; color: #383d41; }
        
        .info-row { display: flex; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #f0f0f0; flex-wrap: wrap; }
        .info-label { width: 130px; font-weight: bold; color: #6b3e7d; }
        .info-value { flex: 1; }
        
        .alert-danger { background: #ffd5e8; color: #a3276b; border-left: 4px solid #c0398c; padding: 15px; border-radius: 12px; }
        .empty-state { text-align: center; padding: 50px; }
        .empty-state i { font-size: 4em; color: #8b5f9c; opacity: 0.5; }
        
        footer { background: linear-gradient(135deg, #6b3e7d, #4a2c5f); color: white; text-align: center; padding: 30px 0; margin-top: 60px; border-radius: 50px 50px 0 0; }
        
        @media (max-width: 768px) {
            .search-form { flex-direction: column; }
            .info-label { width: 100%; margin-bottom: 5px; }
        }
    </style>
</head>
<body>
    <nav>
        <div class="container">
            <div class="logo"><i class="fas fa-cake-candles"></i> Kue Pancong Iyang</div>
            <div class="nav-links">
                <a href="index.php"><i class="fas fa-home"></i> Beranda</a>
                <a href="produk.php"><i class="fas fa-utensils"></i> Menu</a>
                <a href="cart.php"><i class="fas fa-shopping-cart"></i> Keranjang</a>
                <a href="status_pesanan.php" class="active"><i class="fas fa-search"></i> Cek Status</a>
            </div>
        </div>
    </nav>
    
    <header>
        <div class="container">
            <h1><i class="fas fa-search"></i> Cek Status Pesanan</h1>
            <p>Masukkan nama Anda untuk melihat status pesanan</p>
        </div>
    </header>
    
    <div class="container">
        <div class="search-card">
            <form method="GET" class="search-form">
                <input type="text" name="nama" placeholder="Masukkan nama lengkap Anda" 
                       value="<?php echo htmlspecialchars($search_nama); ?>" required>
                <button type="submit" class="btn">
                    <i class="fas fa-search"></i> Cek Pesanan
                </button>
            </form>
            <p style="margin-top: 15px; font-size: 0.85em; color: #888;">
                <i class="fas fa-info-circle"></i> Masukkan nama sesuai saat checkout
            </p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert-danger" style="padding: 15px; border-radius: 12px;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($orders)): ?>
            <h2 style="margin-bottom: 20px;">
                <i class="fas fa-clipboard-list"></i> 
                Ditemukan <?php echo count($orders); ?> pesanan untuk "<?php echo htmlspecialchars($search_nama); ?>"
            </h2>
            
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <strong><i class="fas fa-receipt"></i> Pesanan #<?php echo $order['ID_PEMBAYARAN']; ?></strong>
                            <span style="margin-left: 15px; font-size: 0.85em;">
                                <i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($order['TANGGAL_BAYAR'])); ?>
                            </span>
                        </div>
                        <div>
                            <?php if ($order['METODE_PEMBAYARAN'] == 'cod'): ?>
                                <span style="background:#d4edda; color:#155724; padding:4px 12px; border-radius:20px; font-size:12px;">
                                    <i class="fas fa-hand-holding-usd"></i> Bayar di Tempat
                                </span>
                            <?php else: ?>
                                <span style="background:#cce5ff; color:#004085; padding:4px 12px; border-radius:20px; font-size:12px;">
                                    <i class="fas fa-university"></i> Transfer Bank
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="order-body">
                        <div class="info-row">
                            <div class="info-label">Status Pesanan</div>
                            <div class="info-value"><?php echo getStatusBadge($order['STATUS_BAYAR']); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Nama Pemesan</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['NAMA_PEMESAN']); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">No. Telepon</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['NO_TELEPON']); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Alamat</div>
                            <div class="info-value"><?php echo nl2br(htmlspecialchars($order['ALAMAT'])); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Total Pembayaran</div>
                            <div class="info-value"><strong style="color: #8b5f9c; font-size: 1.2em;"><?php echo format_rupiah($order['TOTAL_BAYAR']); ?></strong></div>
                        </div>
                        <?php if ($order['CATATAN']): ?>
                        <div class="info-row">
                            <div class="info-label">Catatan</div>
                            <div class="info-value"><?php echo nl2br(htmlspecialchars($order['CATATAN'])); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="produk.php" class="btn"><i class="fas fa-utensils"></i> Pesan Lagi</a>
            </div>
        <?php elseif ($search_nama && empty($orders) && !$error): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Tidak Ada Pesanan</h3>
                <p>Belum ada pesanan dengan nama "<?php echo htmlspecialchars($search_nama); ?>"</p>
                <a href="produk.php" class="btn btn-outline" style="margin-top: 20px;">
                    <i class="fas fa-utensils"></i> Mulai Belanja
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <footer>
        <div class="container">
            <p><i class="fas fa-cake-candles"></i> Kue Pancong Iyang - Kelezatan Tradisional</p>
            <p style="margin-top: 10px; font-size: 0.9em; opacity: 0.8;">
                <i class="far fa-copyright"></i> 2024 Kue Pancong Iyang. All Rights Reserved.
            </p>
        </div>
    </footer>
</body>
</html>