<?php
// admin/laporan.php - Laporan dengan Filter Bulan dan Tahun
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

// ==================== FILTER LAPORAN ====================
// Filter jenis (hari_ini, minggu_ini, bulan_ini, tahun_ini, custom)
$filter_tanggal = $_GET['filter'] ?? 'bulan_ini';
$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');

$start_date = '';
$end_date = '';

switch ($filter_tanggal) {
    case 'hari_ini':
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
        break;
    case 'minggu_ini':
        $start_date = date('Y-m-d', strtotime('monday this week'));
        $end_date = date('Y-m-d');
        break;
    case 'bulan_ini':
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        break;
    case 'tahun_ini':
        $start_date = date('Y-01-01');
        $end_date = date('Y-12-31');
        break;
    case 'bulan':
        $start_date = date("$tahun-$bulan-01");
        $end_date = date("$tahun-$bulan-t");
        break;
    case 'tahun':
        $start_date = date("$tahun-01-01");
        $end_date = date("$tahun-12-31");
        break;
    default:
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
}

// ==================== AMBIL DATA LAPORAN ====================
$total_pendapatan = 0;
$jumlah_pesanan = 0;
$member_baru = 0;
$rata_rata = 0;
$status_stats = [];
$daily_stats = [];
$monthly_stats = [];
$error = null;

try {
    // Query dengan bind variable yang aman
    $bind_params = [':tgl_awal' => $start_date, ':tgl_akhir' => $end_date];
    
    // Total pendapatan (hanya yang lunas/confirmed)
    $result = $db->fetchOne("
        SELECT COALESCE(SUM(TOTAL_BAYAR), 0) as total 
        FROM PEMBAYARAN 
        WHERE STATUS_BAYAR IN ('Selesai', 'Dikonfirmasi', 'Diproses', 'Dikirim', 'Completed')
        AND TRUNC(TANGGAL_BAYAR) BETWEEN TO_DATE(:tgl_awal, 'YYYY-MM-DD') AND TO_DATE(:tgl_akhir, 'YYYY-MM-DD')
    ", $bind_params);
    $total_pendapatan = $result['TOTAL'] ?? 0;
    
    // Jumlah pesanan
    $result = $db->fetchOne("
        SELECT COUNT(*) as total 
        FROM PEMBAYARAN 
        WHERE TRUNC(TANGGAL_BAYAR) BETWEEN TO_DATE(:tgl_awal, 'YYYY-MM-DD') AND TO_DATE(:tgl_akhir, 'YYYY-MM-DD')
    ", $bind_params);
    $jumlah_pesanan = $result['TOTAL'] ?? 0;
    
    // Jumlah member baru
    $result = $db->fetchOne("
        SELECT COUNT(*) as total 
        FROM MEMBER 
        WHERE TRUNC(TANGGAL_DAFTAR) BETWEEN TO_DATE(:tgl_awal, 'YYYY-MM-DD') AND TO_DATE(:tgl_akhir, 'YYYY-MM-DD')
    ", $bind_params);
    $member_baru = $result['TOTAL'] ?? 0;
    
    // Rata-rata per pesanan
    $rata_rata = $jumlah_pesanan > 0 ? $total_pendapatan / $jumlah_pesanan : 0;
    
    // Detail pesanan per status
    $status_stats = $db->fetchAll("
        SELECT STATUS_BAYAR, COUNT(*) as jumlah, COALESCE(SUM(TOTAL_BAYAR), 0) as total
        FROM PEMBAYARAN 
        WHERE TRUNC(TANGGAL_BAYAR) BETWEEN TO_DATE(:tgl_awal, 'YYYY-MM-DD') AND TO_DATE(:tgl_akhir, 'YYYY-MM-DD')
        GROUP BY STATUS_BAYAR
        ORDER BY jumlah DESC
    ", $bind_params);
    
    // Pesanan per hari (grafik)
    $daily_stats = $db->fetchAll("
        SELECT TRUNC(TANGGAL_BAYAR) as tgl, 
               COUNT(*) as jumlah, 
               COALESCE(SUM(TOTAL_BAYAR), 0) as total
        FROM PEMBAYARAN 
        WHERE TRUNC(TANGGAL_BAYAR) BETWEEN TO_DATE(:tgl_awal, 'YYYY-MM-DD') AND TO_DATE(:tgl_akhir, 'YYYY-MM-DD')
        GROUP BY TRUNC(TANGGAL_BAYAR)
        ORDER BY tgl
    ", $bind_params);
    
    // Statistik per bulan untuk chart tahunan
    if ($filter_tanggal == 'tahun_ini' || $filter_tanggal == 'tahun') {
        $monthly_stats = $db->fetchAll("
            SELECT EXTRACT(MONTH FROM TANGGAL_BAYAR) as bulan,
                   COUNT(*) as jumlah,
                   COALESCE(SUM(TOTAL_BAYAR), 0) as total
            FROM PEMBAYARAN 
            WHERE TRUNC(TANGGAL_BAYAR) BETWEEN TO_DATE(:tgl_awal, 'YYYY-MM-DD') AND TO_DATE(:tgl_akhir, 'YYYY-MM-DD')
            GROUP BY EXTRACT(MONTH FROM TANGGAL_BAYAR)
            ORDER BY bulan
        ", $bind_params);
    }
    
} catch (Exception $e) {
    $error = "Error: " . $e->getMessage();
}

// ==================== FUNGSI HELPER ====================
function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function get_filter_label($filter) {
    $labels = [
        'hari_ini' => 'Hari Ini',
        'minggu_ini' => 'Minggu Ini',
        'bulan_ini' => 'Bulan Ini',
        'tahun_ini' => 'Tahun Ini',
        'bulan' => 'Bulan',
        'tahun' => 'Tahun'
    ];
    return $labels[$filter] ?? 'Bulan Ini';
}

function get_nama_bulan($bulan) {
    $nama_bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return $nama_bulan[$bulan] ?? '-';
}

function getStatusBadge($status) {
    $s = strtolower($status);
    if ($s == 'selesai' || $s == 'completed' || $s == 'dikonfirmasi') return 'badge-success';
    if ($s == 'menunggu pembayaran' || $s == 'menunggu konfirmasi' || $s == 'pending') return 'badge-warning';
    if ($s == 'dibatalkan' || $s == 'cancelled' || $s == 'failed') return 'badge-danger';
    return 'badge-secondary';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Kue Pancong Iyang</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #8b5f9c, #6b3e7d);
            color: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card i { font-size: 2em; margin-bottom: 10px; }
        .stat-card h2 { font-size: 2em; margin-bottom: 5px; }
        
        /* Filter Bar */
        .filter-bar {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
            justify-content: space-between;
        }
        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .filter-btn {
            padding: 8px 20px;
            border: 2px solid #8b5f9c;
            background: white;
            color: #8b5f9c;
            border-radius: 25px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }
        .filter-btn.active, .filter-btn:hover {
            background: #8b5f9c;
            color: white;
        }
        .custom-filter {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
            background: #f8f0ff;
            padding: 10px 15px;
            border-radius: 40px;
        }
        .custom-filter select, .custom-filter input {
            padding: 8px 15px;
            border: 2px solid #e8d5ff;
            border-radius: 25px;
            background: white;
            cursor: pointer;
        }
        .btn-apply {
            background: #8b5f9c;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-apply:hover { background: #6b3e7d; }
        .print-btn {
            background: #6b3e7d;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .print-btn:hover { background: #4a2c5f; }
        
        /* Table */
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #f0f0f0; }
        th { background: #f8f0ff; color: #4a2c5f; font-weight: 600; }
        tr:hover { background: #faf5ff; }
        
        /* Badge */
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75em;
            font-weight: 500;
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-secondary { background: #e2e3e5; color: #383d41; }
        
        canvas { max-height: 400px; width: 100% !important; }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }
        
        @media print {
            .sidebar, .top-bar, .filter-bar, .print-btn, .logout-btn, .btn-apply { display: none; }
            .main-content { margin-left: 0; padding: 0; }
            .card { box-shadow: none; margin: 0; padding: 10px; }
            .stat-card { break-inside: avoid; }
        }
        
        @media (max-width: 768px) {
            .sidebar { width: 70px; }
            .sidebar-header h3, .sidebar-header p, .sidebar-menu a span { display: none; }
            .main-content { margin-left: 70px; }
            .filter-row { flex-direction: column; align-items: stretch; }
            .custom-filter { justify-content: center; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-crown"></i>
            <h3>Admin Panel</h3>
            <p>Kue Pancong Iyang</p>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i><span> Dashboard</span></a>
            <a href="produk.php"><i class="fas fa-cake-candles"></i><span> Produk</span></a>
           
            <a href="pesanan.php"><i class="fas fa-shopping-bag"></i><span> Pesanan</span></a>
            <a href="laporan.php" class="active"><i class="fas fa-chart-line"></i><span> Laporan</span></a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span> Logout</span></a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="top-bar">
            <h2><i class="fas fa-chart-line"></i> Laporan & Statistik</h2>
            <div>
                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_nama'] ?? $_SESSION['admin_username']); ?>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="filter-row">
                <div class="filter-buttons">
                    <a href="?filter=hari_ini" class="filter-btn <?php echo $filter_tanggal == 'hari_ini' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-day"></i> Hari Ini
                    </a>
                    <a href="?filter=minggu_ini" class="filter-btn <?php echo $filter_tanggal == 'minggu_ini' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-week"></i> Minggu Ini
                    </a>
                    <a href="?filter=bulan_ini" class="filter-btn <?php echo $filter_tanggal == 'bulan_ini' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-alt"></i> Bulan Ini
                    </a>
                    <a href="?filter=tahun_ini" class="filter-btn <?php echo $filter_tanggal == 'tahun_ini' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-year"></i> Tahun Ini
                    </a>
                </div>
                <button class="print-btn" onclick="window.print()">
                    <i class="fas fa-print"></i> Cetak Laporan
                </button>
            </div>
            
            <!-- Filter Custom Bulan dan Tahun -->
            <div class="filter-row" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee;">
                <div class="custom-filter">
                    <i class="fas fa-filter" style="color: #8b5f9c;"></i>
                    <span>Filter Manual:</span>
                    <select id="selectBulan" onchange="applyCustomFilter()">
                        <option value="">-- Pilih Bulan --</option>
                        <option value="1" <?php echo $bulan == 1 ? 'selected' : ''; ?>>Januari</option>
                        <option value="2" <?php echo $bulan == 2 ? 'selected' : ''; ?>>Februari</option>
                        <option value="3" <?php echo $bulan == 3 ? 'selected' : ''; ?>>Maret</option>
                        <option value="4" <?php echo $bulan == 4 ? 'selected' : ''; ?>>April</option>
                        <option value="5" <?php echo $bulan == 5 ? 'selected' : ''; ?>>Mei</option>
                        <option value="6" <?php echo $bulan == 6 ? 'selected' : ''; ?>>Juni</option>
                        <option value="7" <?php echo $bulan == 7 ? 'selected' : ''; ?>>Juli</option>
                        <option value="8" <?php echo $bulan == 8 ? 'selected' : ''; ?>>Agustus</option>
                        <option value="9" <?php echo $bulan == 9 ? 'selected' : ''; ?>>September</option>
                        <option value="10" <?php echo $bulan == 10 ? 'selected' : ''; ?>>Oktober</option>
                        <option value="11" <?php echo $bulan == 11 ? 'selected' : ''; ?>>November</option>
                        <option value="12" <?php echo $bulan == 12 ? 'selected' : ''; ?>>Desember</option>
                    </select>
                    
                    <select id="selectTahun" onchange="applyCustomFilter()">
                        <option value="">-- Pilih Tahun --</option>
                        <?php 
                        $current_year = date('Y');
                        for ($y = $current_year - 3; $y <= $current_year + 1; $y++):
                        ?>
                            <option value="<?php echo $y; ?>" <?php echo $tahun == $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    
                    <button class="btn-apply" onclick="applyCustomFilter()">
                        <i class="fas fa-check"></i> Tampilkan
                    </button>
                </div>
            </div>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistik Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-money-bill-wave"></i>
                <h2><?php echo format_rupiah($total_pendapatan); ?></h2>
                <p>Total Pendapatan</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-shopping-bag"></i>
                <h2><?php echo number_format($jumlah_pesanan); ?></h2>
                <p>Jumlah Pesanan</p>
            </div>
           
            <div class="stat-card">
                <i class="fas fa-chart-line"></i>
                <h2><?php echo format_rupiah($rata_rata); ?></h2>
                <p>Rata-rata transaksi</p>
            </div>
        </div>
        
        <!-- Grafik Pendapatan -->
        <div class="card">
            <h3>
                <i class="fas fa-chart-bar"></i> 
                Grafik Pendapatan - 
                <?php 
                if ($filter_tanggal == 'bulan') {
                    echo get_nama_bulan($bulan) . " $tahun";
                } elseif ($filter_tanggal == 'tahun') {
                    echo "Tahun $tahun";
                } else {
                    echo get_filter_label($filter_tanggal);
                }
                ?>
            </h3>
            <canvas id="revenueChart"></canvas>
        </div>
        
        <!-- Statistik Status Pesanan & Statistik Per Bulan -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px; margin-bottom: 30px;">
            <div class="card">
                <h3><i class="fas fa-chart-pie"></i> Statistik Status Pesanan</h3>
                <?php if (!empty($status_stats)): ?>
                    <canvas id="statusChart" style="max-width: 100%; height: 300px;"></canvas>
                    <div class="table-responsive" style="margin-top: 20px;">
                        <table style="width: 100%;">
                            <thead>
                                <tr><th>Status</th><th>Jumlah</th><th>Total</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($status_stats as $stat): ?>
                                20<tr>
                                    <td><span class="badge <?php echo getStatusBadge($stat['STATUS_BAYAR']); ?>"><?php echo htmlspecialchars($stat['STATUS_BAYAR']); ?></span></td>
                                    <td><?php echo number_format($stat['JUMLAH']); ?></td>
                                    <td><?php echo format_rupiah($stat['TOTAL']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #6b5b7a;">Belum ada data pesanan</p>
                <?php endif; ?>
            </div>
            
            <!-- Statistik Per Bulan (khusus tahunan) -->
            <?php if (($filter_tanggal == 'tahun_ini' || $filter_tanggal == 'tahun') && !empty($monthly_stats)): ?>
            <div class="card">
                <h3><i class="fas fa-chart-line"></i> Statistik Per Bulan - <?php echo $tahun; ?></h3>
                <div class="table-responsive">
                    <table style="width: 100%;">
                        <thead>
                            <tr><th>Bulan</th><th>Jumlah Pesanan</th><th>Total Pendapatan</th></tr>
                        </thead>
                        <tbody>
                            <?php 
                            $monthly_data = [];
                            for ($m = 1; $m <= 12; $m++) {
                                $found = false;
                                foreach ($monthly_stats as $stat) {
                                    if ($stat['BULAN'] == $m) {
                                        echo "<tr>
                                                <td><strong>" . get_nama_bulan($m) . "</strong></td>
                                                <td>" . number_format($stat['JUMLAH']) . "</td>
                                                <td>" . format_rupiah($stat['TOTAL']) . "</td>
                                              </tr>";
                                        $monthly_data[] = $stat['TOTAL'];
                                        $found = true;
                                        break;
                                    }
                                }
                                if (!$found) {
                                    echo "<tr>
                                            <td>" . get_nama_bulan($m) . "</td>
                                            <td>0</td>
                                            <td>" . format_rupiah(0) . "</td>
                                          </tr>";
                                    $monthly_data[] = 0;
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Detail Laporan Harian -->
        <div class="card">
            <h3><i class="fas fa-table"></i> Detail Laporan Harian</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jumlah Pesanan</th>
                            <th>Total Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($daily_stats)): ?>
                            <?php foreach($daily_stats as $stat): ?>
                            <tr>
                                <td><strong><?php echo date('d/m/Y', strtotime($stat['TGL'])); ?></strong></td>
                                <td><?php echo number_format($stat['JUMLAH']); ?> pesanan</th>
                                <td><?php echo format_rupiah($stat['TOTAL']); ?></th>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center;">Belum ada data untuk periode ini</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Informasi Periode Laporan -->
        <div class="card" style="background: #f8f0ff; text-align: center;">
            <p>
                <i class="fas fa-calendar-alt"></i> 
                <strong>Periode Laporan:</strong> 
                <?php echo date('d/m/Y', strtotime($start_date)); ?> - 
                <?php echo date('d/m/Y', strtotime($end_date)); ?>
            </p>
            <p style="margin-top: 10px; font-size: 12px; color: #666;">
                <i class="fas fa-info-circle"></i> 
                Laporan mencakup pesanan dengan status Selesai, Dikonfirmasi, Diproses, dan Dikirim
            </p>
        </div>
    </div>
    
    <script>
        // Fungsi untuk menerapkan filter custom
        function applyCustomFilter() {
            var bulan = document.getElementById('selectBulan').value;
            var tahun = document.getElementById('selectTahun').value;
            
            if (bulan && tahun) {
                window.location.href = '?filter=bulan&bulan=' + bulan + '&tahun=' + tahun;
            } else if (tahun && !bulan) {
                window.location.href = '?filter=tahun&tahun=' + tahun;
            } else {
                alert('Silakan pilih bulan dan tahun!');
            }
        }
        
        // Grafik Pendapatan Harian
        const dailyStats = <?php echo json_encode($daily_stats); ?>;
        const chartLabels = dailyStats.map(s => {
            let date = new Date(s.TGL);
            return date.toLocaleDateString('id-ID');
        });
        const chartData = dailyStats.map(s => s.TOTAL);
        
        if (dailyStats.length > 0) {
            const ctx1 = document.getElementById('revenueChart').getContext('2d');
            new Chart(ctx1, {
                type: 'line',
                data: {
                    labels: chartLabels,
                    datasets: [{
                        label: 'Pendapatan (Rp)',
                        data: chartData,
                        borderColor: '#8b5f9c',
                        backgroundColor: 'rgba(139, 95, 156, 0.1)',
                        borderWidth: 3,
                        tension: 0.3,
                        fill: true,
                        pointBackgroundColor: '#c0398c',
                        pointBorderColor: '#fff',
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { position: 'top' },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Rp ' + context.raw.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        } else {
            const revenueChart = document.getElementById('revenueChart');
            if (revenueChart) {
                revenueChart.style.display = 'none';
                revenueChart.insertAdjacentHTML('afterend', '<p style="text-align:center; color:#6b5b7a; padding: 50px;"><i class="fas fa-chart-line"></i> Belum ada data untuk grafik</p>');
            }
        }
        
        // Grafik Status Pesanan (Pie Chart)
        const statusStats = <?php echo json_encode($status_stats); ?>;
        
        if (statusStats.length > 0) {
            const ctx2 = document.getElementById('statusChart').getContext('2d');
            const statusLabels = statusStats.map(s => s.STATUS_BAYAR);
            const statusCounts = statusStats.map(s => parseInt(s.JUMLAH));
            const statusColors = ['#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6c757d', '#8b5f9c', '#fd7e14'];
            
            new Chart(ctx2, {
                type: 'pie',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusCounts,
                        backgroundColor: statusColors.slice(0, statusLabels.length),
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { 
                            position: 'bottom',
                            labels: { font: { size: 11 } }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percent = ((value / total) * 100).toFixed(1);
                                    return `${label}: ${value} pesanan (${percent}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>