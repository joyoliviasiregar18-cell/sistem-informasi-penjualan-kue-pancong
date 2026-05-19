<?php
// cart.php - Halaman Keranjang Belanja dengan Pilihan COD atau Transfer
session_start();
require_once 'config/koneksi.php';

$db = db();

// Buat direktori uploads jika belum ada
if (!file_exists('uploads/bukti_pembayaran')) {
    mkdir('uploads/bukti_pembayaran', 0777, true);
}

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

// Proses hapus dari keranjang
if (isset($_GET['remove'])) {
    $index = $_GET['remove'];
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    header("Location: cart.php");
    exit;
}

// Proses update jumlah
if (isset($_POST['update_cart'])) {
    foreach ($_POST['jumlah'] as $index => $jumlah) {
        if ($jumlah > 0 && $jumlah <= 99) {
            if (isset($_SESSION['cart'][$index])) {
                $_SESSION['cart'][$index]['jumlah'] = (int)$jumlah;
            }
        } else {
            if (isset($_SESSION['cart'][$index])) {
                unset($_SESSION['cart'][$index]);
            }
        }
    }
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    header("Location: cart.php");
    exit;
}

// Proses checkout
if (isset($_POST['checkout'])) {
    $nama = $_POST['nama'] ?? '';
    $no_hp = $_POST['no_hp'] ?? '';
    $alamat = $_POST['alamat'] ?? '';
    $email = $_POST['email'] ?? '';
    $catatan = $_POST['catatan'] ?? '';
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'cod';
    
    // ========== VALIDASI ==========
    $error = null;
    
    if (empty($nama) || empty($no_hp) || empty($alamat)) {
        $error = "Nama, No HP, dan Alamat harus diisi!";
    } elseif (empty($_SESSION['cart'])) {
        $error = "Keranjang belanja kosong!";
    }
    
    // Validasi khusus untuk Transfer: WAJIB upload bukti
    if ($metode_pembayaran == 'transfer' && !$error) {
        if (!isset($_FILES['bukti_bayar']) || $_FILES['bukti_bayar']['error'] != 0) {
            $error = "Untuk pembayaran Transfer, Anda WAJIB upload bukti transfer!";
        } elseif ($_FILES['bukti_bayar']['error'] == 4) {
            $error = "Silakan pilih file bukti transfer terlebih dahulu!";
        } else {
            // Validasi file
            $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
            $ext = strtolower(pathinfo($_FILES['bukti_bayar']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($ext, $allowed)) {
                $error = "Format file tidak didukung. Gunakan JPG, PNG, atau PDF";
            }
            
            if ($_FILES['bukti_bayar']['size'] > 2 * 1024 * 1024) {
                $error = "Ukuran file maksimal 2MB";
            }
        }
    }
    
    // ========== PROSES CHECKOUT ==========
    if (!$error) {
        try {
            $db->beginTransaction();
            
            // Hitung total harga
            $total_harga = 0;
            $detail_items = [];
            foreach ($_SESSION['cart'] as $item) {
                $subtotal = $item['harga'] * $item['jumlah'];
                $total_harga += $subtotal;
                $detail_items[] = $item['nama'] . ' x' . $item['jumlah'];
            }
            
            // Proses upload bukti pembayaran (WAJIB untuk transfer)
            $bukti_bayar = null;
            $status_pesanan = '';
            $status_pembayaran = '';
            
            if ($metode_pembayaran == 'transfer') {
                // Upload file (sudah divalidasi di atas)
                $ext = strtolower(pathinfo($_FILES['bukti_bayar']['name'], PATHINFO_EXTENSION));
                $new_filename = 'payment_' . date('Ymd_His') . '_' . rand(1000, 9999) . '.' . $ext;
                $upload_path = 'uploads/bukti_pembayaran/' . $new_filename;
                
                if (move_uploaded_file($_FILES['bukti_bayar']['tmp_name'], $upload_path)) {
                    $bukti_bayar = $upload_path;
                    $status_pesanan = 'Menunggu Konfirmasi';
                    $status_pembayaran = 'Menunggu Verifikasi';
                } else {
                    throw new Exception("Gagal mengupload bukti pembayaran");
                }
            } else { // COD
                $status_pesanan = 'Menunggu Pengiriman';
                $status_pembayaran = 'Bayar di Tempat';
            }
            
            // Insert ke tabel PEMBAYARAN (tanpa ID_PEMBAYARAN - auto by trigger)
            $insertPayment = "INSERT INTO PEMBAYARAN 
                (TANGGAL_BAYAR, METODE, STATUS_BAYAR, BUKTI_BAYAR, TOTAL_BAYAR, CATATAN, METODE_PEMBAYARAN, STATUS_PEMBAYARAN) 
                VALUES (SYSDATE, :metode, :status_pesanan, :bukti, :total, :catatan, :metode_pembayaran, :status_pembayaran)";
            
            $db->execute($insertPayment, [
                ':metode' => ($metode_pembayaran == 'transfer' ? 'Transfer Bank' : 'Cash on Delivery'),
                ':status_pesanan' => $status_pesanan,
                ':bukti' => $bukti_bayar,
                ':total' => $total_harga,
                ':catatan' => $catatan,
                ':metode_pembayaran' => $metode_pembayaran,
                ':status_pembayaran' => $status_pembayaran
            ]);
            
            // Ambil ID_PEMBAYARAN yang baru saja dibuat
            $getLastId = "SELECT PEMBAYARAN_SEQ.CURRVAL FROM DUAL";
            $result = $db->fetchOne($getLastId);
            $order_id = $result['CURRVAL'];
            
            // Insert ke tabel PESANAN_DETAIL
            $insertDetail = "INSERT INTO PESANAN_DETAIL 
                (ID_PEMBAYARAN, NAMA_PEMESAN, NO_TELEPON, ALAMAT, CREATED_AT) 
                VALUES (:id_pembayaran, :nama, :no_hp, :alamat, SYSDATE)";
            
            $db->execute($insertDetail, [
                ':id_pembayaran' => $order_id,
                ':nama' => $nama,
                ':no_hp' => $no_hp,
                ':alamat' => $alamat
            ]);
            
            $db->commit();
            
            // Simpan info pesanan ke session
            $_SESSION['last_order'] = [
                'order_id' => $order_id,
                'total' => $total_harga,
                'date' => date('Y-m-d H:i:s'),
                'nama' => $nama,
                'no_hp' => $no_hp,
                'metode' => $metode_pembayaran,
                'status' => $status_pesanan
            ];
            
            // Kosongkan keranjang
            $_SESSION['cart'] = array();
            
            // Pesan sukses berdasarkan metode
            if ($metode_pembayaran == 'cod') {
                $success = "
                    <div style='text-align: center;'>
                        <i class='fas fa-hand-holding-usd' style='font-size: 3em; color: #27ae60;'></i>
                        <h3>Pesanan Berhasil Dibuat!</h3>
                        <p>ID Pesanan: <strong>#$order_id</strong></p>
                        <p>Total: <strong>" . format_rupiah($total_harga) . "</strong></p>
                        <hr>
                        <p><i class='fas fa-check-circle'></i> Anda memilih <strong>Bayar di Tempat (COD)</strong></p>
                        <p>Pesanan akan segera diproses dan dikirim ke alamat Anda.</p>
                        <p>Silakan siapkan uang pas untuk pembayaran saat pesanan tiba.</p>
                        <a href='status_pesanan.php?nama=" . urlencode($nama) . "' class='btn btn-success' style='margin-top: 15px;'>Cek Status Pesanan</a>
                    </div>
                ";
            } else {
                $success = "
                    <div style='text-align: center;'>
                        <i class='fas fa-check-circle' style='font-size: 3em; color: #27ae60;'></i>
                        <h3>Pesanan Berhasil Dibuat!</h3>
                        <p>ID Pesanan: <strong>#$order_id</strong></p>
                        <p>Total: <strong>" . format_rupiah($total_harga) . "</strong></p>
                        <hr>
                        <p><i class='fas fa-info-circle'></i> Bukti transfer sudah diupload.</p>
                        <div style='background: #e8f5e9; padding: 15px; border-radius: 10px; margin: 15px 0;'>
                            <i class='fas fa-clock'></i> Pesanan akan segera dikonfirmasi admin.<br>
                            Status pembayaran: <strong>Menunggu Verifikasi</strong>
                        </div>
                        <a href='status_pesanan.php?nama=" . urlencode($nama) . "' class='btn btn-success' style='margin-top: 15px;'>
                            <i class='fas fa-search'></i> Cek Status Pesanan
                        </a>
                    </div>
                ";
            }
            
        } catch (Exception $e) {
            $db->rollback();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Hitung total keranjang
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['harga'] * $item['jumlah'];
}
$cart_count = count($_SESSION['cart']);

function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Kue Pancong Iyang</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f3e8ff; color: #4a2c5f; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        
        nav { background: white; padding: 15px 0; box-shadow: 0 2px 15px rgba(142, 68, 173, 0.2); position: sticky; top: 0; z-index: 100; }
        nav .container { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .logo { font-size: 1.5em; font-weight: bold; color: #8b5f9c; }
        .logo i { margin-right: 5px; }
        .nav-links { display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }
        .nav-links a { color: #4a2c5f; text-decoration: none; font-weight: 500; transition: all 0.3s; padding: 8px 15px; border-radius: 25px; }
        .nav-links a:hover { background: #f3e8ff; color: #8b5f9c; }
        .nav-links a.active { background: #8b5f9c; color: white; }
        .cart-icon { position: relative; display: inline-block; }
        .cart-count { position: absolute; top: -8px; right: -8px; background: #c0398c; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; font-weight: bold; min-width: 20px; text-align: center; }
        
        header { background: linear-gradient(135deg, #8b5f9c 0%, #6b3e7d 100%); color: white; padding: 30px 0; text-align: center; border-radius: 0 0 50px 50px; }
        header h1 { font-size: 2em; margin-bottom: 10px; }
        
        .cart-section { background: white; border-radius: 25px; padding: 35px; margin: 50px 0; box-shadow: 0 15px 40px rgba(139, 95, 156, 0.15); }
        .cart-section h2 { color: #6b3e7d; font-size: 1.8em; margin-bottom: 25px; }
        .cart-table { width: 100%; border-collapse: collapse; }
        .cart-table th, .cart-table td { padding: 15px; text-align: left; border-bottom: 1px solid #e8d5ff; }
        .cart-table th { background: #f8f0ff; color: #4a2c5f; }
        .cart-table input[type="number"] { width: 70px; padding: 8px; border: 2px solid #e8d5ff; border-radius: 8px; text-align: center; }
        .cart-total { text-align: right; margin-top: 25px; padding-top: 20px; border-top: 2px dashed #8b5f9c; font-size: 1.4em; font-weight: bold; }
        .cart-total span { color: #8b5f9c; margin-left: 15px; }
        .cart-actions { display: flex; justify-content: space-between; margin-top: 25px; flex-wrap: wrap; gap: 15px; }
        .cart-actions-left, .cart-actions-right { display: flex; gap: 10px; }
        
        .btn { display: inline-block; padding: 12px 25px; text-decoration: none; border-radius: 50px; font-weight: bold; transition: all 0.3s; border: none; cursor: pointer; font-size: 0.95em; }
        .btn-outline { background: transparent; border: 2px solid #8b5f9c; color: #8b5f9c; }
        .btn-outline:hover { background: #8b5f9c; color: white; }
        .btn-success { background: #6b3e7d; color: white; }
        .btn-success:hover { background: #4a2c5f; transform: translateY(-2px); }
        .btn-danger { background: #c0398c; color: white; }
        .btn-danger:hover { background: #a3276b; }
        .btn-sm { padding: 6px 12px; font-size: 0.85em; }
        
        .empty-state { text-align: center; padding: 60px; background: white; border-radius: 25px; color: #6b5b7a; }
        .empty-state i { font-size: 4em; color: #8b5f9c; margin-bottom: 20px; }
        
        .alert { padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid; animation: slideIn 0.5s ease; display: flex; justify-content: space-between; align-items: center; }
        @keyframes slideIn { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .alert-success { background: #e8d5ff; color: #4a2c5f; border-left-color: #6b3e7d; }
        .alert-danger { background: #ffd5e8; color: #a3276b; border-left-color: #c0398c; }
        .alert-close { background: none; border: none; font-size: 20px; cursor: pointer; color: inherit; }
        
        .checkout-form { margin-top: 40px; padding-top: 30px; border-top: 2px solid #e8d5ff; }
        .checkout-form h3 { color: #6b3e7d; margin-bottom: 20px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #6b3e7d; }
        .form-group label i { margin-right: 5px; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 12px 15px; border: 2px solid #e8d5ff; border-radius: 12px; font-size: 16px; transition: all 0.3s; background: white; }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { outline: none; border-color: #8b5f9c; box-shadow: 0 0 0 3px rgba(139, 95, 156, 0.2); }
        .required { color: #c0398c; }
        .file-info { font-size: 12px; color: #7f8c8d; margin-top: 5px; }
        
        /* Payment Options */
        .payment-options { display: flex; gap: 20px; margin: 20px 0; flex-wrap: wrap; }
        .payment-card { flex: 1; min-width: 200px; border: 2px solid #e8d5ff; border-radius: 15px; padding: 20px; cursor: pointer; transition: all 0.3s; text-align: center; }
        .payment-card:hover { border-color: #8b5f9c; background: #faf5ff; transform: translateY(-3px); }
        .payment-card.selected { border-color: #8b5f9c; background: linear-gradient(135deg, #f3e8ff, #fff); box-shadow: 0 5px 15px rgba(139, 95, 156, 0.2); }
        .payment-card i { font-size: 2.5em; margin-bottom: 10px; display: block; }
        .payment-card.cod i { color: #27ae60; }
        .payment-card.transfer i { color: #8b5f9c; }
        .payment-card h4 { margin-bottom: 8px; color: #4a2c5f; }
        .payment-card p { font-size: 0.8em; color: #888; }
        
        .payment-detail { display: none; margin-top: 20px; padding: 20px; background: #f8f0ff; border-radius: 15px; }
        .payment-detail.show { display: block; }
        
        .bank-info { background: #fff3e0; border: 1px solid #ffe0b2; border-radius: 10px; padding: 15px; margin: 15px 0; }
        .bank-info h4 { color: #e67e22; margin-bottom: 10px; }
        
        footer { background: linear-gradient(135deg, #6b3e7d, #4a2c5f); color: white; text-align: center; padding: 30px 0; margin-top: 60px; border-radius: 50px 50px 0 0; }
        
        @media (max-width: 768px) {
            nav .container { flex-direction: column; gap: 15px; }
            .form-row { grid-template-columns: 1fr; }
            .cart-table { font-size: 0.85em; }
            .cart-actions { flex-direction: column; }
            .cart-actions-left, .cart-actions-right { justify-content: center; }
            .payment-options { flex-direction: column; }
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
                <a href="cart.php" class="active cart-icon">
                    <i class="fas fa-shopping-cart"></i> Keranjang
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="status_pesanan.php"><i class="fas fa-search"></i> Cek Status</a>
                <a href="admin/index.php"><i class="fas fa-lock"></i> Admin</a>
            </div>
        </div>
    </nav>
    
    <header>
        <div class="container">
            <h1><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h1>
            <p>Review dan checkout pesanan Anda</p>
        </div>
    </header>
    
    <div class="container">
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <!-- Cart Section -->
        <div class="cart-section">
            <h2><i class="fas fa-shopping-basket"></i> Keranjang Belanja Saya</h2>
            
            <?php if (empty($_SESSION['cart'])): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-basket"></i>
                    <h3>Keranjang Kosong</h3>
                    <p>Yuk, pilih menu favorit Anda terlebih dahulu!</p>
                    <a href="produk.php" class="btn btn-outline" style="margin-top: 20px;">
                        <i class="fas fa-utensils"></i> Lihat Menu
                    </a>
                </div>
            <?php else: ?>
                <form method="POST">
                    <table class="cart-table">
                        <thead>
                            <tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['cart'] as $index => $item): 
                                $subtotal = $item['harga'] * $item['jumlah'];
                            ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($item['nama']); ?></strong></td>
                                    <td><?php echo format_rupiah($item['harga']); ?></td>
                                    <td><input type="number" name="jumlah[<?php echo $index; ?>]" value="<?php echo $item['jumlah']; ?>" min="1" max="99"></td>
                                    <td><strong><?php echo format_rupiah($subtotal); ?></strong></td>
                                    <td><a href="?remove=<?php echo $index; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus item ini?')"><i class="fas fa-trash"></i> Hapus</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="cart-total">
                        Total Belanja: <span><?php echo format_rupiah($total); ?></span>
                    </div>
                    
                    <div class="cart-actions">
                        <div class="cart-actions-left">
                            <button type="submit" name="update_cart" class="btn btn-outline"><i class="fas fa-sync-alt"></i> Update Keranjang</button>
                            <a href="produk.php" class="btn btn-outline"><i class="fas fa-plus"></i> Tambah Pesanan</a>
                        </div>
                        <div class="cart-actions-right">
                            <button type="button" class="btn btn-success" onclick="showCheckoutForm()"><i class="fas fa-check"></i> Checkout</button>
                        </div>
                    </div>
                </form>
                
                <!-- Checkout Form -->
                <div id="checkoutForm" class="checkout-form" style="display: none;">
                    <h3><i class="fas fa-clipboard-list"></i> Data Pemesan</h3>
                    <form method="POST" enctype="multipart/form-data" id="checkoutFormSubmit">
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Nama Lengkap <span class="required">*</span></label>
                                <input type="text" name="nama" placeholder="Masukkan nama lengkap" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-phone"></i> No. HP / WhatsApp <span class="required">*</span></label>
                                <input type="text" name="no_hp" placeholder="Contoh: 08123456789" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> Alamat Lengkap <span class="required">*</span></label>
                            <textarea name="alamat" rows="3" placeholder="Masukkan alamat lengkap (nama jalan, gang, no rumah, kecamatan, kota)" required></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email (Opsional)</label>
                            <input type="email" name="email" placeholder="contoh@email.com">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-sticky-note"></i> Catatan Pesanan (Opsional)</label>
                            <textarea name="catatan" rows="2" placeholder="Contoh: Tolong tambah topping, dll"></textarea>
                        </div>
                        
                        <!-- Pilihan Metode Pembayaran -->
                        <h4 style="margin: 20px 0 10px 0;"><i class="fas fa-credit-card"></i> Pilih Metode Pembayaran</h4>
                        <div class="payment-options">
                            <div class="payment-card cod" data-payment="cod" onclick="selectPayment('cod')">
                                <i class="fas fa-hand-holding-usd"></i>
                                <h4>Bayar di Tempat</h4>
                                <p>Cash on Delivery (COD)</p>
                                <p style="font-size: 0.7em; color: #27ae60; margin-top: 5px;">✓ Bayar saat pesanan tiba</p>
                            </div>
                            <div class="payment-card transfer" data-payment="transfer" onclick="selectPayment('transfer')">
                                <i class="fas fa-university"></i>
                                <h4>Transfer Bank</h4>
                                <p>BCA / Mandiri</p>
                                <p style="font-size: 0.7em; color: #e74c3c; margin-top: 5px;">⚠️ WAJIB upload bukti</p>
                            </div>
                        </div>
                        <input type="hidden" name="metode_pembayaran" id="metode_pembayaran" value="cod">
                        
                        <!-- Detail untuk COD -->
                        <div id="codDetail" class="payment-detail">
                            <div style="background: #e8f8f0; border-radius: 12px; padding: 15px;">
                                <p><i class="fas fa-check-circle" style="color: #27ae60;"></i> <strong>Keuntungan Bayar di Tempat:</strong></p>
                                <ul style="margin-left: 25px; margin-top: 10px;">
                                    <li>Bayar saat pesanan tiba</li>
                                    <li>Bisa cek pesanan dulu sebelum bayar</li>
                                    <li>Lebih aman dan nyaman</li>
                                </ul>
                                <hr style="margin: 15px 0;">
                                <p><i class="fas fa-info-circle"></i> <strong>Perhatian:</strong> Pastikan alamat Anda benar dan siap menerima pesanan.</p>
                            </div>
                        </div>
                        
                        <!-- Detail untuk Transfer -->
                        <div id="transferDetail" class="payment-detail">
                            <div class="bank-info">
                                <h4><i class="fas fa-university"></i> Rekening Tujuan Transfer</h4>
                                <p><strong>Bank BCA</strong><br>No. Rekening: 123-456-7890<br>Atas Nama: Kue Pancong Iyang</p>
                                <p><strong>Bank Mandiri</strong><br>No. Rekening: 987-654-3210<br>Atas Nama: Kue Pancong Iyang</p>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-upload"></i> Upload Bukti Transfer <span class="required" style="color: red;">* WAJIB</span></label>
                                <input type="file" name="bukti_bayar" accept="image/*,.pdf" id="bukti_bayar">
                                <div class="file-info"><i class="fas fa-info-circle"></i> Format: JPG, PNG, PDF (Max 2MB) - WAJIB diisi untuk transfer</div>
                            </div>
                        </div>
                        
                        <div class="cart-actions" style="margin-top: 20px;">
                            <button type="button" class="btn btn-outline" onclick="hideCheckoutForm()"><i class="fas fa-arrow-left"></i> Kembali</button>
                            <button type="submit" name="checkout" class="btn btn-success" id="btnCheckout"><i class="fas fa-check-double"></i> Buat Pesanan</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Info Section -->
        <div style="background: #f8f0ff; border-radius: 20px; padding: 25px; margin-top: 30px;">
            <h3 style="color: #6b3e7d; margin-bottom: 15px;"><i class="fas fa-info-circle"></i> Informasi Pemesanan</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                <div><i class="fas fa-truck" style="color: #8b5f9c; margin-right: 10px;"></i> <strong>Pengiriman:</strong> hari kerja setelah pesanan diproses</div>
                <div><i class="fas fa-credit-card" style="color: #8b5f9c; margin-right: 10px;"></i> <strong>Pembayaran:</strong> COD (Bayar di Tempat) atau Transfer Bank</div>
                <div><i class="fas fa-clock" style="color: #8b5f9c; margin-right: 10px;"></i> <strong>Jam Operasional:</strong> 12.00 - 22.00 WIB</div>
                <div><i class="fas fa-whatsapp" style="color: #8b5f9c; margin-right: 10px;"></i> <strong>WhatsApp:</strong> 0821-7278-6560</div>
            </div>
        </div>
    </div>
    
    <footer>
        <div class="container">
            <p><i class="fas fa-cake-candles"></i> Kue Pancong Iyang - Kelezatan Tradisional</p>
            <p style="margin-top: 10px; font-size: 0.9em; opacity: 0.8;"><i class="far fa-copyright"></i>  Kue Pancong Iyang. All Rights Reserved.</p>
        </div>
    </footer>
    
    <script>
        function showCheckoutForm() { 
            document.getElementById('checkoutForm').style.display = 'block'; 
            document.getElementById('checkoutForm').scrollIntoView({ behavior: 'smooth' }); 
        }
        function hideCheckoutForm() { document.getElementById('checkoutForm').style.display = 'none'; }
        
        function selectPayment(method) {
            document.getElementById('metode_pembayaran').value = method;
            
            // Update UI pilihan
            document.querySelectorAll('.payment-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.querySelector(`.payment-card.${method}`).classList.add('selected');
            
            // Tampilkan detail yang sesuai
            const codDetail = document.getElementById('codDetail');
            const transferDetail = document.getElementById('transferDetail');
            
            if (method === 'cod') {
                codDetail.classList.add('show');
                transferDetail.classList.remove('show');
                // Hapus required dari file input saat pilih COD
                document.getElementById('bukti_bayar').removeAttribute('required');
            } else {
                codDetail.classList.remove('show');
                transferDetail.classList.add('show');
                // Tambah required ke file input saat pilih Transfer
                document.getElementById('bukti_bayar').setAttribute('required', 'required');
            }
        }
        
        // Validasi sebelum submit
        document.getElementById('checkoutFormSubmit').addEventListener('submit', function(e) {
            var metode = document.getElementById('metode_pembayaran').value;
            var fileInput = document.getElementById('bukti_bayar');
            
            if (metode === 'transfer') {
                if (!fileInput.files || fileInput.files.length === 0) {
                    e.preventDefault();
                    alert('⚠️ WAJIB upload bukti transfer terlebih dahulu!');
                    return false;
                }
                
                // Cek ekstensi file
                var fileName = fileInput.files[0].name;
                var extension = fileName.split('.').pop().toLowerCase();
                if (['jpg', 'jpeg', 'png', 'pdf'].indexOf(extension) === -1) {
                    e.preventDefault();
                    alert('Format file harus JPG, PNG, atau PDF');
                    return false;
                }
                
                // Cek ukuran file (2MB)
                var fileSize = fileInput.files[0].size;
                if (fileSize > 2 * 1024 * 1024) {
                    e.preventDefault();
                    alert('Ukuran file maksimal 2MB');
                    return false;
                }
            }
        });
        
        // Set default pilihan COD
        document.querySelector('.payment-card.cod').classList.add('selected');
        document.getElementById('codDetail').classList.add('show');
        document.getElementById('bukti_bayar').removeAttribute('required');
        
        setTimeout(function() { 
            var alerts = document.querySelectorAll('.alert'); 
            alerts.forEach(function(alert) { 
                setTimeout(function() { alert.style.display = 'none'; }, 5000);
            }); 
        }, 1000);
    </script>
</body>
</html>