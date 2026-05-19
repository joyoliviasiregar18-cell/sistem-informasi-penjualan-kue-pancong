<?php
// admin/dashboard.php - Halaman Dashboard Admin (DIPERBAIKI)
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit;
}

require_once '../config/koneksi.php';
$db = db();

try {
    // Total produk
    $result = $db->fetchOne("SELECT COUNT(*) as total FROM PRODUCTS");
    $total_produk = $result['TOTAL'] ?? 0;
    
    // Total member (perbaiki nama tabel)
    $result = $db->fetchOne("SELECT COUNT(*) as total FROM MEMBERSS");
    $total_member = $result['TOTAL'] ?? 0;
    
    // Total pesanan
    $result = $db->fetchOne("SELECT COUNT(*) as total FROM PEMBAYARAN");
    $total_pesanan = $result['TOTAL'] ?? 0;
    
    // Pesanan pending (status yang belum selesai)
    $result = $db->fetchOne("SELECT COUNT(*) as total FROM PEMBAYARAN WHERE STATUS_BAYAR IN ('Pending', 'Menunggu Pembayaran', 'Menunggu Konfirmasi', 'Menunggu Pengiriman')");
    $pending_pesanan = $result['TOTAL'] ?? 0;
    
    // ========== PERBAIKAN: Total pendapatan ==========
    // Ambil semua status yang dianggap LUNAS/SELESAI
    $result = $db->fetchOne("
        SELECT COALESCE(SUM(TOTAL_BAYAR), 0) as total 
        FROM PEMBAYARAN 
        WHERE STATUS_BAYAR IN ('Selesai', 'Dikonfirmasi', 'Diproses', 'Dikirim', 'Completed', 'Lunas')
    ");
    $total_pendapatan = $result['TOTAL'] ?? 0;
    
    // Produk terbaru
    $produk_terbaru = $db->fetchAll("SELECT * FROM PRODUCTS ORDER BY PRODUCT_ID DESC FETCH FIRST 5 ROWS ONLY");
    
    // Member terbaru (perbaiki nama tabel)
    $member_terbaru = $db->fetchAll("SELECT MEMBER_ID, FIRST_NAME, LAST_NAME, EMAIL FROM MEMBERSS ORDER BY MEMBER_ID DESC FETCH FIRST 5 ROWS ONLY");
    
    // Pesanan terbaru dengan JOIN ke PESANAN_DETAIL untuk ambil nama pemesan
    $pesanan_terbaru = $db->fetchAll("
        SELECT 
            p.ID_PEMBAYARAN, 
            p.TANGGAL_BAYAR, 
            p.METODE, 
            p.STATUS_BAYAR, 
            p.TOTAL_BAYAR,
            d.NAMA_PEMESAN
        FROM PEMBAYARAN p
        LEFT JOIN PESANAN_DETAIL d ON p.ID_PEMBAYARAN = d.ID_PEMBAYARAN
        ORDER BY p.TANGGAL_BAYAR DESC 
        FETCH FIRST 5 ROWS ONLY
    ");
    
} catch (Exception $e) {
    $error_message = "Error: " . $e->getMessage();
}

function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function get_status_badge($status) {
    $status_lower = strtolower($status);
    
    // Status sukses/lunas
    if (in_array($status_lower, ['selesai', 'completed', 'lunas', 'dikonfirmasi', 'diproses', 'dikirim'])) {
        return '<span class="badge badge-success">' . htmlspecialchars($status) . '</span>';
    }
    // Status pending/menunggu
    if (in_array($status_lower, ['pending', 'menunggu pembayaran', 'menunggu konfirmasi', 'menunggu pengiriman'])) {
        return '<span class="badge badge-warning">' . htmlspecialchars($status) . '</span>';
    }
    // Status dibatalkan
    if ($status_lower == 'dibatalkan') {
        return '<span class="badge badge-danger">' . htmlspecialchars($status) . '</span>';
    }
    
    return '<span class="badge badge-secondary">' . htmlspecialchars($status) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Kue Pancong Iyang</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f5f5f5; }
        .sidebar { position: fixed; left: 0; top: 0; width: 260px; height: 100%; background: linear-gradient(135deg, #6b3e7d 0%, #4a2c5f 100%); color: white; overflow-y: auto; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header i { font-size: 3em; }
        .sidebar-menu a { display: block; padding: 12px 25px; color: white; text-decoration: none; border-left: 3px solid transparent; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(255,255,255,0.1); border-left-color: #c0398c; }
        .sidebar-menu a i { width: 25px; margin-right: 10px; }
        .main-content { margin-left: 260px; padding: 20px; }
        .top-bar { background: white; padding: 15px 30px; border-radius: 10px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; border-left: 4px solid #8b5f9c; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card i { font-size: 2.5em; color: #8b5f9c; }
        .stat-card h3 { font-size: 2em; color: #4a2c5f; margin: 10px 0; }
        .sections-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(450px, 1fr)); gap: 20px; }
        .section-card { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .section-header { display: flex; justify-content: space-between; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 20px; }
        .section-header a { color: #8b5f9c; text-decoration: none; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #f0f0f0; }
        th { background: #f8f0ff; color: #4a2c5f; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 0.75em; font-weight: 500; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-secondary { background: #e2e3e5; color: #383d41; }
        .logout-btn { background: #c0398c; color: white; padding: 8px 15px; border-radius: 8px; text-decoration: none; }
        .alert-danger { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid #dc3545; }
        @media (max-width: 768px) { 
            .sidebar { width: 70px; } 
            .sidebar-header h3, .sidebar-menu a span { display: none; } 
            .main-content { margin-left: 70px; } 
            .sections-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><i class="fas fa-crown"></i><h3>Admin Panel</h3><p>Kue Pancong Iyang</p></div>
        <div class="sidebar-menu">
            <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i><span> Dashboard</span></a>
            <a href="produk.php"><i class="fas fa-cake-candles"></i><span> Produk</span></a>
            <a href="pesanan.php"><i class="fas fa-shopping-bag"></i><span> Pesanan</span></a>
            <a href="laporan.php"><i class="fas fa-chart-line"></i><span> Laporan</span></a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span> Logout</span></a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="top-bar">
            <h2><i class="fas fa-tachometer-alt"></i> Dashboard</h2>
            <div>
                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_nama'] ?? $_SESSION['admin_username']); ?>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <!-- Statistik Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-cake-candles"></i>
                <h3><?php echo $total_produk; ?></h3>
                <p>Total Produk</p>
            </div>
           
            <div class="stat-card">
                <i class="fas fa-shopping-bag"></i>
                <h3><?php echo $total_pesanan; ?></h3>
                <p>Total Pesanan</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-clock"></i>
                <h3><?php echo $pending_pesanan; ?></h3>
                <p>Pending / Menunggu</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-money-bill-wave"></i>
                <h3><?php echo format_rupiah($total_pendapatan); ?></h3>
                <p>Total Pendapatan</p>
            </div>
        </div>
        
        <!-- Tabel Data -->
        <div class="sections-grid">
            <div class="section-card">
                <div class="section-header">
                    <h3><i class="fas fa-cake-candles"></i> Produk Terbaru</h3>
                    <a href="produk.php">Lihat Semua →</a>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Nama</th><th>Harga</th><th>Stok</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($produk_terbaru as $p): ?>
                            <tr>
                                <td><?php echo $p['PRODUCT_ID']; ?></td>
                                <td><?php echo htmlspecialchars($p['PRODUCT_NAME']); ?></td>
                                <td><?php echo format_rupiah($p['PRICE']); ?></td>
                                <td><?php echo $p['STOCK_QUANTITY']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($produk_terbaru)): ?>
                            <tr><td colspan="4" style="text-align: center;">Belum ada produk</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="section-card">
                <div class="section-header">
                    <h3><i class="fas fa-shopping-bag"></i> Pesanan Terbaru</h3>
                    <a href="pesanan.php">Lihat Semua →</a>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Pemesan</th><th>Tanggal</th><th>Total</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($pesanan_terbaru as $ps): ?>
                            <tr>
                                <td>#<?php echo $ps['ID_PEMBAYARAN']; ?></td>
                                <td><?php echo htmlspecialchars($ps['NAMA_PEMESAN'] ?? '-'); ?></td>
                                <td><?php echo $ps['TANGGAL_BAYAR'] ? date('d/m/Y', strtotime($ps['TANGGAL_BAYAR'])) : '-'; ?></td>
                                <td><?php echo format_rupiah($ps['TOTAL_BAYAR'] ?? 0); ?></td>
                                <td><?php echo get_status_badge($ps['STATUS_BAYAR']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($pesanan_terbaru)): ?>
                            <tr><td colspan="5" style="text-align: center;">Belum ada pesanan</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>