<?php
// admin/produk.php - Halaman Manajemen Produk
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

// ==================== PROSES HAPUS PRODUK ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product']) && isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    
    try {
        // Cek apakah produk ada di detail pesanan
        $check = $db->fetchOne("SELECT COUNT(*) as total FROM DETAIL_PESANAN WHERE ID_PRODUK = :id_produk", [':id_produk' => $id]);
        
        if ($check && $check['TOTAL'] > 0) {
            $_SESSION['error_message'] = "Produk tidak dapat dihapus karena sudah ada di pesanan!";
        } else {
            $db->execute("DELETE FROM PRODUCTS WHERE PRODUCT_ID = :id_produk", [':id_produk' => $id]);
            
            // Force commit ke database
            $conn = $db->getConnection();
            if ($conn) {
                oci_commit($conn);
            }
            
            $_SESSION['success_message'] = "Produk berhasil dihapus!";
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
    
    // Redirect untuk menghindari resubmit
    header("Location: produk.php");
    exit;
}

// ==================== PROSES TAMBAH / EDIT PRODUK ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $product_name = trim($_POST['product_name'] ?? '');
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $product_description = trim($_POST['product_description'] ?? ''); // Ganti dari 'description' jadi 'product_description'
    $price = (float)($_POST['price'] ?? 0);
    $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);
    
    // Upload gambar
    $gambar = null;
    $old_gambar = null;
    
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $upload_dir = '../uploads/products/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $new_filename = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                $gambar = 'uploads/products/' . $new_filename;
            }
        }
    }
    
    if (empty($product_name) || $price <= 0) {
        $error = "Nama produk dan harga harus diisi dengan benar!";
    } else {
        try {
            if ($_POST['action'] === 'add') {
                // Tambah produk baru - PERHATIKAN: menggunakan :deskripsi BUKAN :desc
                $new_id = $db->getLastInsertId('PRODUCTS', 'PRODUCT_ID');
                $query = "INSERT INTO PRODUCTS (PRODUCT_ID, PRODUCT_NAME, CATEGORY_ID, DESCRIPTION, PRICE, STOCK_QUANTITY, GAMBAR, CREATED_AT) 
                          VALUES (:id_produk, :nama_produk, :id_kategori, :deskripsi, :harga, :stok, :gambar_produk, SYSDATE)";
                $db->execute($query, [
                    ':id_produk' => $new_id,
                    ':nama_produk' => $product_name,
                    ':id_kategori' => $category_id,
                    ':deskripsi' => $product_description,
                    ':harga' => $price,
                    ':stok' => $stock_quantity,
                    ':gambar_produk' => $gambar
                ]);
                $message = "Produk berhasil ditambahkan!";
            } 
            elseif ($_POST['action'] === 'edit' && $product_id > 0) {
                // Update produk - PERHATIKAN: menggunakan :deskripsi BUKAN :desc
                if ($gambar) {
                    $query = "UPDATE PRODUCTS SET 
                              PRODUCT_NAME = :nama_produk, 
                              CATEGORY_ID = :id_kategori, 
                              DESCRIPTION = :deskripsi, 
                              PRICE = :harga, 
                              STOCK_QUANTITY = :stok, 
                              GAMBAR = :gambar_produk 
                              WHERE PRODUCT_ID = :id_produk";
                    $params = [
                        ':id_produk' => $product_id,
                        ':nama_produk' => $product_name,
                        ':id_kategori' => $category_id,
                        ':deskripsi' => $product_description,
                        ':harga' => $price,
                        ':stok' => $stock_quantity,
                        ':gambar_produk' => $gambar
                    ];
                } else {
                    $query = "UPDATE PRODUCTS SET 
                              PRODUCT_NAME = :nama_produk, 
                              CATEGORY_ID = :id_kategori, 
                              DESCRIPTION = :deskripsi, 
                              PRICE = :harga, 
                              STOCK_QUANTITY = :stok 
                              WHERE PRODUCT_ID = :id_produk";
                    $params = [
                        ':id_produk' => $product_id,
                        ':nama_produk' => $product_name,
                        ':id_kategori' => $category_id,
                        ':deskripsi' => $product_description,
                        ':harga' => $price,
                        ':stok' => $stock_quantity
                    ];
                }
                $db->execute($query, $params);
                
                // Commit perubahan
                $conn = $db->getConnection();
                if ($conn) {
                    oci_commit($conn);
                }
                
                $message = "Produk berhasil diupdate!";
            }
        } catch (Exception $e) {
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

// ==================== AMBIL DATA KATEGORI ====================
$categories = [];
try {
    $categories = $db->fetchAll("SELECT CATEGORY_ID, CATEGORY_NAME FROM CATEGORIES ORDER BY CATEGORY_NAME");
} catch (Exception $e) {
    // Tabel kategori mungkin tidak ada, abaikan
}

// ==================== AMBIL DATA PRODUK ====================
$products = [];
try {
    $query = "SELECT p.*, c.CATEGORY_NAME 
              FROM PRODUCTS p 
              LEFT JOIN CATEGORIES c ON p.CATEGORY_ID = c.CATEGORY_ID 
              ORDER BY p.PRODUCT_ID DESC";
    $products = $db->fetchAll($query);
} catch (Exception $e) {
    $error = "Error mengambil data: " . $e->getMessage();
}

// ==================== AMBIL DATA UNTUK EDIT ====================
$edit_product = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    try {
        $edit_product = $db->fetchOne("SELECT * FROM PRODUCTS WHERE PRODUCT_ID = :id_produk", [':id_produk' => (int)$_GET['edit']]);
    } catch (Exception $e) {
        $error = "Error mengambil data produk: " . $e->getMessage();
    }
}

// ==================== FUNGSI HELPER ====================
function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function get_stock_badge($stock) {
    if ($stock <= 0) return '<span class="badge badge-danger">Habis</span>';
    if ($stock <= 10) return '<span class="badge badge-warning">Stok Terbatas (' . $stock . ')</span>';
    return '<span class="badge badge-success">Tersedia (' . $stock . ')</span>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - Kue Pancong Iyang</title>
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
        
        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #4a2c5f;
        }
        .form-group label i { margin-right: 5px; color: #8b5f9c; }
        .form-group label .required { color: #c0398c; }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e8d5ff;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: #8b5f9c;
            box-shadow: 0 0 0 3px rgba(139, 95, 156, 0.2);
        }
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
        }
        
        /* Buttons */
        .btn {
            display: inline-block;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            font-size: 14px;
        }
        .btn-primary { background: #8b5f9c; color: white; }
        .btn-primary:hover { background: #6b3e7d; transform: translateY(-2px); }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-danger { background: #c0398c; color: white; }
        .btn-danger:hover { background: #a3276b; }
        .btn-warning { background: #f39c12; color: white; }
        .btn-warning:hover { background: #e67e22; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        
        /* Table */
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #f0f0f0; }
        th { background: #f8f0ff; color: #4a2c5f; font-weight: 600; }
        tr:hover { background: #faf5ff; }
        
        /* Badge */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75em;
            font-weight: 500;
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        
        /* Product Image Thumbnail */
        .product-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            background: #f8f0ff;
        }
        
        /* Alert */
        .alert {
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            animation: slideIn 0.5s ease;
        }
        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-danger { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .alert-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: inherit;
        }
        
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-muted { color: #6c757d; font-size: 12px; }
        .mt-3 { margin-top: 15px; }
        .mb-3 { margin-bottom: 15px; }
        
        @media (max-width: 768px) {
            .sidebar { width: 70px; }
            .sidebar-header h3, .sidebar-header p, .sidebar-menu a span { display: none; }
            .main-content { margin-left: 70px; }
            .form-grid { grid-template-columns: 1fr; }
            .top-bar { flex-direction: column; gap: 10px; text-align: center; }
        }
        
        @media print {
            .sidebar, .top-bar, .form-actions, .action-buttons { display: none; }
            .main-content { margin-left: 0; }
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
            <a href="produk.php" class="active"><i class="fas fa-cake-candles"></i><span> Produk</span></a>
            
            <a href="pesanan.php"><i class="fas fa-shopping-bag"></i><span> Pesanan</span></a>
            <a href="laporan.php"><i class="fas fa-chart-line"></i><span> Laporan</span></a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span> Logout</span></a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="top-bar">
            <h2><i class="fas fa-cake-candles"></i> Manajemen Produk</h2>
            <div>
                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_nama'] ?? $_SESSION['admin_username']); ?>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <!-- Pesan Sukses -->
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <!-- Pesan Error -->
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <!-- Form Tambah/Edit Produk -->
        <div class="card">
            <h3><i class="fas fa-<?php echo $edit_product ? 'edit' : 'plus'; ?>"></i> <?php echo $edit_product ? 'Edit Produk' : 'Tambah Produk Baru'; ?></h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?php echo $edit_product ? 'edit' : 'add'; ?>">
                <?php if ($edit_product): ?>
                    <input type="hidden" name="product_id" value="<?php echo $edit_product['PRODUCT_ID']; ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div>
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Nama Produk <span class="required">*</span></label>
                            <input type="text" name="product_name" required value="<?php echo $edit_product ? htmlspecialchars($edit_product['PRODUCT_NAME']) : ''; ?>" placeholder="Contoh: Pancong Original">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-layer-group"></i> Kategori</label>
                            <select name="category_id">
                                <option value="">-- Tanpa Kategori --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['CATEGORY_ID']; ?>" 
                                        <?php echo ($edit_product && $edit_product['CATEGORY_ID'] == $cat['CATEGORY_ID']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['CATEGORY_NAME']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-money-bill-wave"></i> Harga <span class="required">*</span></label>
                            <input type="number" name="price" step="1000" required value="<?php echo $edit_product ? $edit_product['PRICE'] : ''; ?>" placeholder="Contoh: 10000">
                        </div>
                    </div>
                    <div>
                        <div class="form-group">
                            <label><i class="fas fa-boxes"></i> Stok</label>
                            <input type="number" name="stock_quantity" value="<?php echo $edit_product ? $edit_product['STOCK_QUANTITY'] : 0; ?>" placeholder="Jumlah stok tersedia">
                            <small class="text-muted">Kosongkan atau isi 0 jika stok tidak terbatas</small>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-image"></i> Gambar Produk</label>
                            <input type="file" name="gambar" accept="image/jpeg,image/png,image/gif,image/webp">
                            <?php if ($edit_product && !empty($edit_product['GAMBAR'])): ?>
                                <div class="mt-3">
                                    <img src="../<?php echo $edit_product['GAMBAR']; ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 10px;">
                                    <small class="text-muted">Biarkan kosong jika tidak ingin mengubah gambar</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Deskripsi</label>
                    <textarea name="product_description" rows="3" placeholder="Deskripsi lengkap produk..."><?php echo $edit_product ? htmlspecialchars($edit_product['DESCRIPTION']) : ''; ?></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo $edit_product ? 'Update Produk' : 'Simpan Produk'; ?>
                    </button>
                    <?php if ($edit_product): ?>
                        <a href="produk.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Daftar Produk -->
        <div class="card">
            <h3><i class="fas fa-list"></i> Daftar Produk</h3>
            <div class="table-responsive">
                <table class="produk-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Gambar</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th width="100">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="8" class="text-center" style="padding: 40px;">
                                    <i class="fas fa-box-open" style="font-size: 2em; opacity: 0.5;"></i>
                                    <p style="margin-top: 10px;">Belum ada produk. Silakan tambah produk baru.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['PRODUCT_ID']; ?></td>
                                    <td>
                                        <?php if (!empty($product['GAMBAR'])): ?>
                                            <img src="../<?php echo $product['GAMBAR']; ?>" class="product-thumb" alt="<?php echo htmlspecialchars($product['PRODUCT_NAME']); ?>">
                                        <?php else: ?>
                                            <div class="product-thumb" style="display: flex; align-items: center; justify-content: center; background: #e8d5ff;">
                                                <i class="fas fa-cake-candles" style="font-size: 20px; color: #8b5f9c;"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($product['PRODUCT_NAME']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($product['CATEGORY_NAME'] ?? '-'); ?></td>
                                    <td><?php echo format_rupiah($product['PRICE']); ?></td>
                                    <td><?php echo $product['STOCK_QUANTITY']; ?></td>
                                    <td><?php echo get_stock_badge($product['STOCK_QUANTITY']); ?></td>
                                    <td class="action-buttons">
                                        <a href="?edit=<?php echo $product['PRODUCT_ID']; ?>" class="btn btn-warning btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Yakin ingin menghapus produk <?php echo htmlspecialchars($product['PRODUCT_NAME']); ?>?')">
                                            <input type="hidden" name="delete_id" value="<?php echo $product['PRODUCT_ID']; ?>">
                                            <button type="submit" name="delete_product" class="btn btn-danger btn-sm" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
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