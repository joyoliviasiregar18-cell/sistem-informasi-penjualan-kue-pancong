<?php
// admin/pesanan.php - Halaman Manajemen Pesanan untuk Admin (TANPA HAPUS MASSAL)
session_start();

// Header untuk mencegah caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit;
}

require_once '../config/koneksi.php';
$db = db();

$message = '';
$error = '';

// ==================== PROSES HAPUS SATU PESANAN ====================
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id_pesanan = (int)$_GET['delete'];
    
    try {
        $db->beginTransaction();
        
        // Cek apakah pesanan ada
        $check = $db->fetchOne("SELECT ID_PEMBAYARAN FROM PEMBAYARAN WHERE ID_PEMBAYARAN = :id_pesanan", [':id_pesanan' => $id_pesanan]);
        
        if ($check) {
            // 1. Hapus dari PESANAN_DETAIL terlebih dahulu (karena foreign key)
            $db->execute("DELETE FROM PESANAN_DETAIL WHERE ID_PEMBAYARAN = :id_pesanan", [':id_pesanan' => $id_pesanan]);
            
            // 2. Hapus dari PEMBAYARAN
            $db->execute("DELETE FROM PEMBAYARAN WHERE ID_PEMBAYARAN = :id_pesanan", [':id_pesanan' => $id_pesanan]);
            
            $db->commit();
            
            $_SESSION['success_message'] = "Pesanan #$id_pesanan berhasil dihapus!";
        } else {
            $_SESSION['error_message'] = "Pesanan tidak ditemukan!";
        }
        
    } catch (Exception $e) {
        $db->rollback();
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
    
    header("Location: pesanan.php");
    exit;
}

// ==================== PROSES UPDATE STATUS PESANAN ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id_pembayaran = (int)$_POST['id_pembayaran'];
    $status_baru = trim($_POST['status']);
    
    if (empty($status_baru)) {
        $error = "Status tidak boleh kosong!";
    } else {
        try {
            $db->beginTransaction();
            
            // Update status bayar
            $update = "UPDATE PEMBAYARAN SET STATUS_BAYAR = :status_baru WHERE ID_PEMBAYARAN = :id_pesanan";
            $db->execute($update, [':status_baru' => $status_baru, ':id_pesanan' => $id_pembayaran]);
            
            // Update status pembayaran berdasarkan status bayar
            if ($status_baru == 'Dikonfirmasi' || $status_baru == 'Diproses' || $status_baru == 'Dikirim' || $status_baru == 'Selesai') {
                $update2 = "UPDATE PEMBAYARAN SET STATUS_PEMBAYARAN = 'Lunas', TANGGAL_KONFIRMASI = SYSDATE WHERE ID_PEMBAYARAN = :id_pesanan";
                $db->execute($update2, [':id_pesanan' => $id_pembayaran]);
        
                $db->execute($update2, [':id_pesanan' => $id_pembayaran]);
            }
            
            $db->commit();
            
            $_SESSION['success_message'] = "Status pesanan berhasil diperbarui menjadi: $status_baru";
            header("Location: pesanan.php");
            exit;
            
        } catch (Exception $e) {
            $db->rollback();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Ambil pesan dari session
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $error = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// ==================== AMBIL DATA PESANAN ====================
$pesanan_list = [];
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
                p.STATUS_PEMBAYARAN,
                p.TANGGAL_KONFIRMASI,
                p.KETERANGAN_ADMIN,
                COALESCE(d.NAMA_PEMESAN, 'Tidak diketahui') AS NAMA_PEMESAN,
                COALESCE(d.NO_TELEPON, 'Belum diisi') AS NO_TELEPON,
                COALESCE(d.ALAMAT, 'Belum diisi') AS ALAMAT,
                d.CREATED_AT AS TANGGAL_PESAN
              FROM PEMBAYARAN p
              LEFT JOIN PESANAN_DETAIL d ON p.ID_PEMBAYARAN = d.ID_PEMBAYARAN
              ORDER BY p.TANGGAL_BAYAR DESC";
    
    $pesanan_list = $db->fetchAll($query);
    
} catch (Exception $e) {
    $error = "Error mengambil data: " . $e->getMessage();
}

// ==================== HITUNG STATISTIK ====================
$total_pesanan = count($pesanan_list);
$pending_count = 0;
$diproses_count = 0;
$selesai_count = 0;


foreach ($pesanan_list as $p) {
    $status = $p['STATUS_BAYAR'];
    if ($status == 'Menunggu Pembayaran' || $status == 'Menunggu Konfirmasi') {
        $pending_count++;
    } elseif ($status == 'Diproses' || $status == 'Dikirim') {
        $diproses_count++;
    } elseif ($status == 'Selesai') {
        $selesai_count++;

    }
}

// ==================== FUNGSI HELPER ====================
function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function getStatusClass($status) {
    $s = $status;
    if ($s == 'Menunggu Pembayaran' || $s == 'Menunggu Konfirmasi') return 'status-warning';
    if ($s == 'Menunggu Pengiriman' || $s == 'Dikonfirmasi') return 'status-info';
    if ($s == 'Diproses' || $s == 'Dikirim') return 'status-primary';
    if ($s == 'Selesai') return 'status-success';
  
    return 'status-secondary';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesanan - Admin Kue Pancong Iyang</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f5f5f5; }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            height: 100%;
            background: linear-gradient(135deg, #6b3e7d 0%, #4a2c5f 100%);
            color: white;
            overflow-y: auto;
            z-index: 100;
        }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header i { font-size: 3em; }
        .sidebar-header h3 { margin-top: 10px; }
        .sidebar-header p { font-size: 12px; opacity: 0.8; }
        .sidebar-menu a {
            display: block;
            padding: 12px 25px;
            color: white;
            text-decoration: none;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(255,255,255,0.1); border-left-color: #c0398c; }
        .sidebar-menu a i { width: 25px; margin-right: 10px; }
        
        /* Main Content */
        .main-content { margin-left: 260px; padding: 20px; min-height: 100vh; }
        .top-bar {
            background: white;
            padding: 15px 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .top-bar h2 { color: #4a2c5f; }
        .top-bar h2 i { margin-right: 10px; color: #8b5f9c; }
        .logout-btn {
            background: #c0398c;
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
            margin-left: 15px;
        }
        .logout-btn:hover { background: #a3276b; }
        
        /* Card */
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .card h3 {
            color: #4a2c5f;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        .card h3 i { margin-right: 10px; color: #8b5f9c; }
        
        /* Stats Summary */
        .stats-summary {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .stat-item {
            background: linear-gradient(135deg, #8b5f9c, #6b3e7d);
            color: white;
            padding: 15px 25px;
            border-radius: 12px;
            text-align: center;
            min-width: 120px;
        }
        .stat-item .count { font-size: 1.8em; font-weight: bold; }
        .stat-item .label { font-size: 0.8em; opacity: 0.9; }
        
        /* Filter Tabs */
        .filter-tabs { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-tab { 
            padding: 8px 20px; 
            background: white; 
            border: 2px solid #e8d5ff; 
            border-radius: 25px; 
            cursor: pointer; 
            transition: all 0.3s; 
        }
        .filter-tab.active, .filter-tab:hover { background: #8b5f9c; color: white; border-color: #8b5f9c; }
        
        /* Search Box */
        .search-box { margin-bottom: 20px; display: flex; gap: 10px; }
        .search-box input { 
            flex: 1; 
            padding: 12px 15px; 
            border: 2px solid #e8d5ff; 
            border-radius: 10px; 
            font-size: 14px;
        }
        .search-box button { 
            padding: 12px 25px; 
            background: #8b5f9c; 
            color: white; 
            border: none; 
            border-radius: 10px; 
            cursor: pointer; 
        }
        .search-box button:hover { background: #6b3e7d; }
        
        /* Table */
        .table-responsive { overflow-x: auto; }
        .pesanan-table { width: 100%; border-collapse: collapse; }
        .pesanan-table th, .pesanan-table td { padding: 12px; text-align: left; border-bottom: 1px solid #f0f0f0; }
        .pesanan-table th { background: #f8f0ff; color: #4a2c5f; font-weight: 600; }
        .pesanan-table tr:hover { background: #faf5ff; }
        
        /* Badge */
        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.75em; font-weight: 500; }
        .badge-cod { background: #d4edda; color: #155724; }
        .badge-transfer { background: #cce5ff; color: #004085; }
        .status-warning { background: #fff3cd; color: #856404; }
        .status-info { background: #d1ecf1; color: #0c5460; }
        .status-success { background: #d4edda; color: #155724; }
        .status-danger { background: #f8d7da; color: #721c24; }
        .status-primary { background: #cce5ff; color: #004085; }
        .status-secondary { background: #e2e3e5; color: #383d41; }
        
        /* Buttons */
        .btn-detail { 
            padding: 6px 12px; 
            background: #8b5f9c; 
            color: white; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            transition: all 0.3s;
        }
        .btn-detail:hover { background: #6b3e7d; transform: translateY(-2px); }
        .btn-update { background: #27ae60; }
        .btn-update:hover { background: #219a52; }
        
        .btn-danger-small {
            display: inline-block;
            padding: 6px 10px;
            background: #c0398c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 12px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-danger-small:hover {
            background: #a3276b;
            transform: translateY(-2px);
        }
        
        /* Modal */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(3px); }
        .modal-content { 
            background: white; 
            margin: 50px auto; 
            padding: 30px; 
            border-radius: 20px; 
            width: 90%; 
            max-width: 600px; 
            max-height: 85vh; 
            overflow-y: auto; 
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-header { display: flex; justify-content: space-between; align-items: center; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; margin-bottom: 20px; }
        .modal-header h3 { margin: 0; color: #6b3e7d; }
        .close-modal { font-size: 28px; cursor: pointer; color: #8b5f9c; transition: all 0.3s; }
        .close-modal:hover { color: #c0398c; }
        .detail-row { display: flex; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #f0f0f0; flex-wrap: wrap; }
        .detail-label { width: 130px; font-weight: bold; color: #6b3e7d; }
        .detail-value { flex: 1; }
        .status-select { 
            padding: 8px 12px; 
            border: 2px solid #e8d5ff; 
            border-radius: 8px; 
            background: white; 
            cursor: pointer;
            width: 100%;
            max-width: 250px;
        }
        .bukti-img { max-width: 100%; max-height: 200px; border-radius: 10px; margin-top: 10px; cursor: pointer; border: 1px solid #ddd; }
        .customer-name { font-weight: bold; color: #6b3e7d; }
        
        /* Alert */
        .alert {
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.5s ease;
        }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-danger { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .alert-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: inherit;
            margin-left: auto;
        }
        
        .empty-state { text-align: center; padding: 50px; }
        .empty-state i { font-size: 4em; color: #8b5f9c; opacity: 0.5; margin-bottom: 15px; }
        
        @media (max-width: 768px) { 
            .sidebar { width: 70px; } 
            .sidebar-header h3, .sidebar-header p, .sidebar-menu a span { display: none; } 
            .main-content { margin-left: 70px; } 
            .pesanan-table { font-size: 0.8em; }
            .detail-label { width: 100%; margin-bottom: 5px; }
            .top-bar { flex-direction: column; gap: 10px; text-align: center; }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-crown"></i>
            <h3>Admin Panel</h3>
            <p>Kue Pancong Iyang</p>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i><span> Dashboard</span></a>
            <a href="produk.php"><i class="fas fa-cake-candles"></i><span> Produk</span></a>
          
            <a href="pesanan.php" class="active"><i class="fas fa-shopping-bag"></i><span> Pesanan</span></a>
            <a href="laporan.php"><i class="fas fa-chart-line"></i><span> Laporan</span></a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span> Logout</span></a>
        </div>
    </div>
    
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <h2><i class="fas fa-shopping-bag"></i> Manajemen Pesanan</h2>
            <div>
                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_nama'] ?? $_SESSION['admin_username']); ?>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <!-- Alert Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <!-- Card Utama -->
        <div class="card">
            <h3><i class="fas fa-list"></i> Daftar Semua Pesanan</h3>
            
            <!-- Statistik -->
            <div class="stats-summary">
                <div class="stat-item"><div class="count"><?php echo $total_pesanan; ?></div><div class="label">Total Pesanan</div></div>
                <div class="stat-item"><div class="count"><?php echo $pending_count; ?></div><div class="label">Perlu Tindakan</div></div>
                <div class="stat-item"><div class="count"><?php echo $diproses_count; ?></div><div class="label">Diproses/Dikirim</div></div>
                <div class="stat-item"><div class="count"><?php echo $selesai_count; ?></div><div class="label">Selesai</div></div>
          
            </div>
            
            <!-- Search Box -->
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Cari berdasarkan nama pelanggan, ID pesanan, atau no telepon..." onkeyup="searchTable()">
                <button onclick="searchTable()"><i class="fas fa-search"></i> Cari</button>
            </div>
            
            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <div class="filter-tab active" data-filter="all">Semua</div>
                <div class="filter-tab" data-filter="Menunggu Pembayaran">Menunggu Pembayaran</div>
                <div class="filter-tab" data-filter="Menunggu Konfirmasi">Menunggu Konfirmasi</div>
                <div class="filter-tab" data-filter="Menunggu Pengiriman">Menunggu Pengiriman</div>
                <div class="filter-tab" data-filter="Dikonfirmasi">Dikonfirmasi</div>
                <div class="filter-tab" data-filter="Diproses">Diproses</div>
                <div class="filter-tab" data-filter="Dikirim">Dikirim</div>
                <div class="filter-tab" data-filter="Selesai">Selesai</div>
            
            </div>
            
            <!-- Tabel Pesanan -->
            <?php if (empty($pesanan_list)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Belum Ada Pesanan</h3>
                    <p>Belum ada pesanan yang masuk dari pelanggan.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="pesanan-table" id="pesananTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th style="min-width: 150px;">Nama Pelanggan</th>
                                <th>No HP</th>
                                <th>Metode</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th width="120">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($pesanan_list as $pesanan): ?>
                            <tr data-status="<?php echo htmlspecialchars($pesanan['STATUS_BAYAR']); ?>"
                                data-name="<?php echo strtolower(htmlspecialchars($pesanan['NAMA_PEMESAN'])); ?>"
                                data-id="<?php echo $pesanan['ID_PEMBAYARAN']; ?>"
                                data-phone="<?php echo htmlspecialchars($pesanan['NO_TELEPON']); ?>">
                                <td><strong>#<?php echo $pesanan['ID_PEMBAYARAN']; ?></strong></td>
                                <td><?php echo $pesanan['TANGGAL_BAYAR'] ? date('d/m/Y H:i', strtotime($pesanan['TANGGAL_BAYAR'])) : '-'; ?></td>
                                <td><div class="customer-name"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($pesanan['NAMA_PEMESAN']); ?></div></th>
                                <td><?php echo htmlspecialchars($pesanan['NO_TELEPON']); ?></th>
                                <td>
                                    <?php if ($pesanan['METODE_PEMBAYARAN'] == 'cod'): ?>
                                        <span class="badge badge-cod"><i class="fas fa-hand-holding-usd"></i> COD</span>
                                    <?php else: ?>
                                        <span class="badge badge-transfer"><i class="fas fa-university"></i> Transfer</span>
                                    <?php endif; ?>
                                 </th>
                                <td><?php echo format_rupiah($pesanan['TOTAL_BAYAR']); ?></th>
                                <td><span class="badge <?php echo getStatusClass($pesanan['STATUS_BAYAR']); ?>"><?php echo htmlspecialchars($pesanan['STATUS_BAYAR']); ?></span></th>
                                <td>
                                    <button class="btn-detail" onclick='showDetail(<?php echo htmlspecialchars(json_encode($pesanan), ENT_QUOTES, 'UTF-8'); ?>)' style="margin-right: 5px;" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="?delete=<?php echo $pesanan['ID_PEMBAYARAN']; ?>" 
                                       class="btn-danger-small" 
                                       onclick="return confirm('Yakin ingin menghapus pesanan #<?php echo $pesanan['ID_PEMBAYARAN']; ?> dari pelanggan <?php echo htmlspecialchars($pesanan['NAMA_PEMESAN']); ?>? Data yang dihapus tidak dapat dikembalikan!')"
                                       title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                 </th>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal Detail Pesanan -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-shopping-bag"></i> Detail Pesanan</h3>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <div id="modalBody"></div>
        </div>
    </div>
    
    <script>
        // ==================== FUNGSI PENCARIAN ====================
        function searchTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const rows = document.querySelectorAll('#pesananTable tbody tr');
            
            rows.forEach(row => {
                const name = (row.dataset.name || '').toLowerCase();
                const id = row.dataset.id || '';
                const phone = row.dataset.phone || '';
                
                if (name.includes(filter) || id.includes(filter) || phone.includes(filter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        // ==================== FILTER TABS ====================
        document.querySelectorAll('.filter-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                const rows = document.querySelectorAll('#pesananTable tbody tr');
                
                rows.forEach(row => {
                    if (filter === 'all' || row.dataset.status === filter) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        });
        
        // ==================== FUNGSI DETAIL MODAL ====================
        function showDetail(pesanan) {
            const modalBody = document.getElementById('modalBody');
            let buktiHtml = '';
            
            // Cek bukti pembayaran
            if (pesanan.BUKTI_BAYAR && pesanan.BUKTI_BAYAR !== 'null' && pesanan.BUKTI_BAYAR !== '') {
                let buktiPath = pesanan.BUKTI_BAYAR;
                if (!buktiPath.startsWith('uploads/') && !buktiPath.startsWith('../uploads/')) {
                    buktiPath = '../' + buktiPath;
                } else if (buktiPath.startsWith('uploads/')) {
                    buktiPath = '../' + buktiPath;
                }
                
                const ext = buktiPath.split('.').pop().toLowerCase();
                if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
                    buktiHtml = `
                        <div style="margin-top: 10px;">
                            <p><strong><i class="fas fa-image"></i> Bukti Pembayaran:</strong></p>
                            <a href="${buktiPath}" target="_blank">
                                <img src="${buktiPath}" class="bukti-img" alt="Bukti Pembayaran">
                            </a>
                            <p><small>Klik gambar untuk memperbesar</small></p>
                        </div>`;
                } else if (ext === 'pdf') {
                    buktiHtml = `
                        <div style="margin-top: 10px;">
                            <p><strong><i class="fas fa-file-pdf"></i> Bukti Pembayaran:</strong></p>
                            <a href="${buktiPath}" target="_blank" class="btn-detail" style="background: #dc3545; display: inline-block; padding: 8px 15px; text-decoration: none;">
                                <i class="fas fa-file-pdf"></i> Lihat Bukti PDF
                            </a>
                        </div>`;
                } else {
                    buktiHtml = `<div style="margin-top: 10px;"><span class="badge status-warning">File bukti: ${buktiPath}</span></div>`;
                }
            } else {
                if (pesanan.METODE_PEMBAYARAN === 'cod') {
                    buktiHtml = '<div style="margin-top: 10px;"><span class="badge badge-cod"><i class="fas fa-hand-holding-usd"></i> Pembayaran COD (Bayar di Tempat)</span></div>';
                } else {
                    buktiHtml = '<div style="margin-top: 10px;"><span class="badge status-warning">Belum upload bukti pembayaran</span></div>';
                }
            }
            
            modalBody.innerHTML = `
                <form method="POST" action="pesanan.php">
                    <input type="hidden" name="id_pembayaran" value="${pesanan.ID_PEMBAYARAN}">
                    
                    <div class="detail-row">
                        <div class="detail-label"><i class="fas fa-hashtag"></i> ID Pesanan</div>
                        <div class="detail-value"><strong style="color: #8b5f9c;">#${pesanan.ID_PEMBAYARAN}</strong></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label"><i class="fas fa-calendar"></i> Tanggal Pesan</div>
                        <div class="detail-value">${pesanan.TANGGAL_BAYAR ? new Date(pesanan.TANGGAL_BAYAR).toLocaleString('id-ID') : '-'}</div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label"><i class="fas fa-user"></i> Nama Pemesan</div>
                        <div class="detail-value"><strong style="color: #6b3e7d;">${escapeHtml(pesanan.NAMA_PEMESAN || '-')}</strong></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label"><i class="fas fa-phone"></i> No. Telepon</div>
                        <div class="detail-value">${escapeHtml(pesanan.NO_TELEPON || '-')}</div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label"><i class="fas fa-map-marker-alt"></i> Alamat</div>
                        <div class="detail-value">${escapeHtml(pesanan.ALAMAT || '-').replace(/\n/g, '<br>')}</div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label"><i class="fas fa-money-bill-wave"></i> Total</div>
                        <div class="detail-value"><strong style="color: #8b5f9c; font-size: 1.1em;">${formatRupiah(pesanan.TOTAL_BAYAR)}</strong></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label"><i class="fas fa-credit-card"></i> Metode</div>
                        <div class="detail-value">${pesanan.METODE_PEMBAYARAN == 'cod' ? 'Bayar di Tempat (COD)' : 'Transfer Bank'}</div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label"><i class="fas fa-sticky-note"></i> Catatan</div>
                        <div class="detail-value">${escapeHtml(pesanan.CATATAN || '-')}</div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label"><i class="fas fa-tag"></i> Status Saat Ini</div>
                        <div class="detail-value"><strong class="badge ${getStatusClass(pesanan.STATUS_BAYAR)}">${pesanan.STATUS_BAYAR}</strong></div>
                    </div>
                    
                    ${buktiHtml}
                    
                    <div class="detail-row">
                        <div class="detail-label"><i class="fas fa-exchange-alt"></i> Update Status</div>
                        <div class="detail-value">
                            <select name="status" class="status-select" required>
                                <option value="">-- Pilih Status --</option>
                                <option value="Menunggu Pembayaran" ${pesanan.STATUS_BAYAR === 'Menunggu Pembayaran' ? 'selected' : ''}>Menunggu Pembayaran</option>
                                <option value="Menunggu Konfirmasi" ${pesanan.STATUS_BAYAR === 'Menunggu Konfirmasi' ? 'selected' : ''}>Menunggu Konfirmasi</option>
                                <option value="Menunggu Pengiriman" ${pesanan.STATUS_BAYAR === 'Menunggu Pengiriman' ? 'selected' : ''}>Menunggu Pengiriman</option>
                                <option value="Dikonfirmasi" ${pesanan.STATUS_BAYAR === 'Dikonfirmasi' ? 'selected' : ''}>Dikonfirmasi</option>
                                <option value="Diproses" ${pesanan.STATUS_BAYAR === 'Diproses' ? 'selected' : ''}>Diproses</option>
                                <option value="Dikirim" ${pesanan.STATUS_BAYAR === 'Dikirim' ? 'selected' : ''}>Dikirim</option>
                                <option value="Selesai" ${pesanan.STATUS_BAYAR === 'Selesai' ? 'selected' : ''}>Selesai</option>
                   
                            </select>
                        </div>
                    </div>
                    
                    <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; padding-top: 15px; border-top: 1px solid #f0f0f0;">
                        <a href="?delete=${pesanan.ID_PEMBAYARAN}" 
                           class="btn-danger-small" 
                           onclick="return confirm('Yakin ingin menghapus pesanan #${pesanan.ID_PEMBAYARAN}? Data tidak dapat dikembalikan!')"
                           style="margin-right: auto;">
                            <i class="fas fa-trash"></i> Hapus Pesanan
                        </a>
                        <button type="button" class="btn-detail" onclick="closeModal()" style="background: #95a5a6;"><i class="fas fa-times"></i> Tutup</button>
                        <button type="submit" name="update_status" class="btn-detail btn-update"><i class="fas fa-save"></i> Update Status</button>
                    </div>
                </form>
            `;
            
            document.getElementById('detailModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal() { 
            document.getElementById('detailModal').style.display = 'none'; 
            document.body.style.overflow = 'auto';
        }
        
        function escapeHtml(text) { 
            if (!text) return ''; 
            const div = document.createElement('div'); 
            div.textContent = text; 
            return div.innerHTML; 
        }
        
        function formatRupiah(angka) { 
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(angka); 
        }
        
        function getStatusClass(status) {
            const s = status;
            if (s == 'Menunggu Pembayaran' || s == 'Menunggu Konfirmasi') return 'status-warning';
            if (s == 'Menunggu Pengiriman' || s == 'Dikonfirmasi') return 'status-info';
            if (s == 'Diproses' || s == 'Dikirim') return 'status-primary';
            if (s == 'Selesai') return 'status-success';
       
            return 'status-secondary';
        }
        
        // Tutup modal klik di luar
        window.onclick = function(event) { 
            if (event.target === document.getElementById('detailModal')) {
                closeModal();
            }
        }
        
        // Auto close alert setelah 5 detik
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.display = 'none';
            });
        }, 5000);
    </script>
</body>
</html>