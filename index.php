<?php
// index.php - Halaman Utama Website Kue Pancong Iyang
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Include database connection
require_once 'config/koneksi.php';

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

$db = db();

// Cek apakah admin sudah login
$is_admin_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// ==================== FUNGSI KERANJANG ====================
if (isset($_POST['add_to_cart'])) {
    $id_produk = $_POST['id_produk'];
    $nama_produk = $_POST['nama_produk'];
    $harga = $_POST['harga'];
    $jumlah = (int)$_POST['jumlah'];
    
    if ($jumlah < 1 || $jumlah > 99) {
        echo "<script>alert('Jumlah tidak valid!'); window.location.href='index.php#produk';</script>";
        exit;
    }
    
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['id'] == $id_produk) {
            $item['jumlah'] += $jumlah;
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        $_SESSION['cart'][] = array(
            'id' => $id_produk,
            'nama' => $nama_produk,
            'harga' => $harga,
            'jumlah' => $jumlah
        );
    }
    
    echo "<script>alert('Produk berhasil ditambahkan ke keranjang!'); window.location.href='cart.php';</script>";
    exit;
}

if (isset($_GET['remove_from_cart'])) {
    $index = $_GET['remove_from_cart'];
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    header("Location: cart.php");
    exit;
}

if (isset($_POST['update_cart'])) {
    foreach ($_POST['jumlah'] as $index => $jumlah) {
        if ($jumlah > 0 && $jumlah <= 99) {
            if (isset($_SESSION['cart'][$index])) {
                $_SESSION['cart'][$index]['jumlah'] = $jumlah;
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

// ==================== FUNGSI CHECKOUT ====================
if (isset($_POST['checkout'])) {
    $nama = $_POST['nama'];
    $no_hp = $_POST['no_hp'];
    $alamat = $_POST['alamat'];
    $email = $_POST['email'] ?? '';
    
    if (empty($nama) || empty($no_hp) || empty($alamat)) {
        $checkout_error = "Nama, No HP, dan Alamat harus diisi!";
    } elseif (empty($_SESSION['cart'])) {
        $checkout_error = "Keranjang belanja kosong!";
    } else {
        try {
            $db->beginTransaction();
            
            // Hitung total harga
            $total_harga = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total_harga += $item['harga'] * $item['jumlah'];
            }
            
            // Insert ke tabel MEMBER (pelanggan)
            $member_id = $db->getLastInsertId('MEMBER', 'ID_ANGGOTA');
            $tanggal_daftar = date('Y-m-d');
            
            $insertMember = "INSERT INTO MEMBER (ID_ANGGOTA, NAMA_LENGKAP, ALAMAT, NO_TELEPON, TANGGAL_DAFTAR) 
                             VALUES (:id, :nama, :alamat, :no_hp, TO_DATE(:tanggal, 'YYYY-MM-DD'))";
            
            $db->execute($insertMember, [
                ':id' => $member_id,
                ':nama' => $nama,
                ':alamat' => $alamat,
                ':no_hp' => $no_hp,
                ':tanggal' => $tanggal_daftar
            ]);
            
            // Insert ke tabel PEMBAYARAN
            $payment_id = $db->getLastInsertId('PEMBAYARAN', 'ID_PEMBAYARAN');
            $insertPayment = "INSERT INTO PEMBAYARAN (ID_PEMBAYARAN, ID_PESANAN, TANGGAL_BAYAR, METODE, STATUS_BAYAR) 
                              VALUES (:id, NULL, SYSDATE, 'Transfer Bank', 'Pending')";
            
            $db->execute($insertPayment, [':id' => $payment_id]);
            
            $db->commit();
            
            $checkout_success = "Pesanan berhasil dibuat! Terima kasih telah berbelanja.";
            unset($_SESSION['cart']);
            
        } catch (Exception $e) {
            $db->rollback();
            $checkout_error = "Error: " . $e->getMessage();
        }
    }
}

// ==================== AMBIL DATA PRODUK DARI DATABASE ====================
try {
    $query_produk = "SELECT PRODUCT_ID, PRODUCT_NAME, PRICE, STOCK_QUANTITY, GAMBAR, DESCRIPTION 
                     FROM PRODUCTS 
                     ORDER BY PRODUCT_ID";
    $produk_list = $db->fetchAll($query_produk);
} catch (Exception $e) {
    $produk_list = [];
    $error_message = "Error mengambil data produk: " . $e->getMessage();
}

// Data statistik dari database
try {
    $result = $db->fetchOne("SELECT COUNT(*) as total FROM PRODUCTS");
    $jumlah_produk = $result['TOTAL'] ?? 0;
    
    $result = $db->fetchOne("SELECT COUNT(*) as total FROM MEMBER");
    $jumlah_pelanggan = $result['TOTAL'] ?? 0;
    
    $result = $db->fetchOne("SELECT COUNT(*) as total FROM PEMBAYARAN");
    $jumlah_pesanan = $result['TOTAL'] ?? 0;
    
} catch (Exception $e) {
    $jumlah_produk = 0;
    $jumlah_pelanggan = 0;
    $jumlah_pesanan = 0;
}

$cart_count = count($_SESSION['cart']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kue Pancong Iyang - Toko Kue Tradisional</title>
    <link rel="icon" type="image/png" href="assets/images/icon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f3e8ff;
            color: #4a2c5f;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: linear-gradient(135deg, #8b5f9c 0%, #6b3e7d 100%);
            color: white;
            padding: 40px 0;
            text-align: center;
            border-radius: 0 0 50px 50px;
            box-shadow: 0 4px 15px rgba(106, 13, 173, 0.3);
        }
        
        header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(75, 0, 130, 0.4);
        }
        
        nav {
            background: white;
            padding: 15px 0;
            box-shadow: 0 2px 15px rgba(142, 68, 173, 0.2);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        nav .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .logo {
            font-size: 1.5em;
            font-weight: bold;
            color: #8b5f9c;
            text-shadow: 1px 1px 2px rgba(142, 68, 173, 0.2);
        }
        
        .logo i {
            margin-right: 5px;
        }
        
        .nav-links {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .nav-links a {
            color: #4a2c5f;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            padding: 8px 15px;
            border-radius: 25px;
        }
        
        .nav-links a:hover {
            background: #f3e8ff;
            color: #8b5f9c;
        }
        
        .nav-links a.active {
            background: #8b5f9c;
            color: white;
        }
        
        .cart-icon {
            position: relative;
            display: inline-block;
        }
        
        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #c0398c;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(192, 57, 140, 0.5);
            min-width: 20px;
            text-align: center;
        }
        
        .hero {
            background: linear-gradient(135deg, rgba(139, 95, 156, 0.9), rgba(107, 62, 125, 0.9));
            color: white;
            text-align: center;
            padding: 80px 20px;
            border-radius: 30px;
            margin: 40px 0;
            box-shadow: 0 10px 30px rgba(142, 68, 173, 0.3);
        }
        
        .hero h2 {
            font-size: 2.5em;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        
        .hero p {
            font-size: 1.2em;
            margin-bottom: 30px;
            opacity: 0.95;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 35px;
            background: #8b5f9c;
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: bold;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(139, 95, 156, 0.4);
            font-size: 1em;
        }
        
        .btn:hover {
            background: #6b3e7d;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(139, 95, 156, 0.5);
        }
        
        .btn-danger {
            background: #c0398c;
        }
        
        .btn-danger:hover {
            background: #a3276b;
        }
        
        .btn-success {
            background: #6b3e7d;
        }
        
        .btn-success:hover {
            background: #4a2c5f;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid #8b5f9c;
            color: #8b5f9c;
            box-shadow: none;
        }
        
        .btn-outline:hover {
            background: #8b5f9c;
            color: white;
        }
        
        .btn-small {
            padding: 8px 20px;
            font-size: 0.9em;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 5px solid;
            animation: slideIn 0.5s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .alert-success {
            background: #e8d5ff;
            color: #4a2c5f;
            border-left-color: #6b3e7d;
        }
        
        .alert-danger {
            background: #ffd5e8;
            color: #a3276b;
            border-left-color: #c0398c;
        }
        
        .alert-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: inherit;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(106, 13, 173, 0.3);
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            background: linear-gradient(135deg, #ffffff 0%, #f8f0ff 100%);
            margin: 50px auto;
            padding: 35px;
            border-radius: 25px;
            width: 90%;
            max-width: 500px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(139, 95, 156, 0.3);
            border: 1px solid rgba(139, 95, 156, 0.2);
            animation: modalFadeIn 0.3s ease;
        }
        
        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .close {
            color: #8b5f9c;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .close:hover {
            color: #4a2c5f;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #6b3e7d;
        }
        
        .form-group label i {
            margin-right: 5px;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e8d5ff;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
            background: white;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #8b5f9c;
            box-shadow: 0 0 0 3px rgba(139, 95, 156, 0.2);
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-title h2 {
            font-size: 2.2em;
            color: #6b3e7d;
            position: relative;
            display: inline-block;
            padding-bottom: 15px;
        }
        
        .section-title h2:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(90deg, #8b5f9c, #c0398c, #8b5f9c);
            border-radius: 2px;
        }
        
        .produk-section {
            margin: 60px 0;
        }
        
        .produk-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }
        
        .produk-card {
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(139, 95, 156, 0.15);
            transition: all 0.3s;
            position: relative;
            border: 1px solid rgba(139, 95, 156, 0.1);
        }
        
        .produk-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(139, 95, 156, 0.3);
        }
        
        .produk-img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            background: linear-gradient(135deg, #8b5f9c, #c39bd3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4em;
            color: white;
            border-bottom: 3px solid #8b5f9c;
        }
        
        .produk-info {
            padding: 25px;
            background: linear-gradient(135deg, #ffffff, #faf5ff);
        }
        
        .produk-info h3 {
            font-size: 1.4em;
            margin-bottom: 10px;
            color: #4a2c5f;
        }
        
        .produk-deskripsi {
            color: #6b5b7a;
            font-size: 0.95em;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        
        .produk-harga {
            font-size: 1.5em;
            font-weight: bold;
            color: #8b5f9c;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .produk-form {
            display: flex;
            gap: 10px;
        }
        
        .produk-form input[type="number"] {
            width: 80px;
            padding: 10px;
            border: 2px solid #e8d5ff;
            border-radius: 10px;
            text-align: center;
        }
        
        .produk-form button {
            flex: 1;
            padding: 10px 20px;
            background: #8b5f9c;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .produk-form button:hover {
            background: #6b3e7d;
            transform: scale(1.02);
        }
        
        .cart-section {
            background: white;
            border-radius: 25px;
            padding: 35px;
            margin: 50px 0;
            box-shadow: 0 15px 40px rgba(139, 95, 156, 0.15);
        }
        
        .cart-section h3 {
            color: #6b3e7d;
            font-size: 1.8em;
            margin-bottom: 25px;
        }
        
        .cart-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .cart-table th,
        .cart-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e8d5ff;
        }
        
        .cart-table th {
            background: #f8f0ff;
            color: #4a2c5f;
        }
        
        .cart-table input[type="number"] {
            width: 70px;
            padding: 8px;
            border: 2px solid #e8d5ff;
            border-radius: 8px;
            text-align: center;
        }
        
        .cart-total {
            text-align: right;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px dashed #8b5f9c;
            font-size: 1.4em;
            font-weight: bold;
        }
        
        .cart-total span {
            color: #8b5f9c;
            margin-left: 15px;
        }
        
        .cart-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 25px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 25px;
            color: #6b5b7a;
        }
        
        .empty-state i {
            font-size: 4em;
            color: #8b5f9c;
            margin-bottom: 20px;
        }
        
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 40px 0;
        }
        
        .stat-box {
            background: white;
            padding: 25px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(139, 95, 156, 0.1);
            transition: all 0.3s;
        }
        
        .stat-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(139, 95, 156, 0.2);
        }
        
        .stat-box i {
            font-size: 2.5em;
            color: #8b5f9c;
            margin-bottom: 10px;
        }
        
        .stat-box h3 {
            font-size: 1.8em;
            color: #4a2c5f;
            margin-bottom: 5px;
        }
        
        footer {
            background: linear-gradient(135deg, #6b3e7d, #4a2c5f);
            color: white;
            text-align: center;
            padding: 40px 0;
            margin-top: 80px;
            border-radius: 50px 50px 0 0;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
            text-align: left;
        }
        
        .footer-section h4 {
            margin-bottom: 20px;
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .social-links a {
            display: inline-block;
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            text-align: center;
            line-height: 40px;
            color: white;
            transition: all 0.3s;
        }
        
        .social-links a:hover {
            background: #8b5f9c;
            transform: translateY(-3px);
        }
        
        .copyright {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 30px;
            margin-top: 30px;
        }
        
        @media (max-width: 768px) {
            nav .container {
                flex-direction: column;
                gap: 15px;
            }
            
            .produk-form {
                flex-direction: column;
            }
            
            .cart-table {
                font-size: 0.9em;
            }
        }
    </style>
</head>
<body>
    <nav>
        <div class="container">
            <div class="logo">
                <i class="fas fa-cake-candles"></i> Kue Pancong Iyang
            </div>
            <div class="nav-links">
                <a href="index.php" class="active"><i class="fas fa-home"></i> Beranda</a>
                <a href="produk.php"><i class="fas fa-utensils"></i> Menu</a>
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i> Keranjang
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <?php if ($is_admin_logged_in): ?>
                    <a href="admin/dashboard.php"><i class="fas fa-crown"></i> Dashboard Admin</a>
                    <a href="admin/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="admin/index.php">
                        <i class="fas fa-lock"></i> Login Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <!-- Checkout Modal -->
    <div id="checkoutModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('checkoutModal')">&times;</span>
            <h2 style="color: #6b3e7d; margin-bottom: 25px; text-align: center;">
                <i class="fas fa-shopping-bag"></i> Checkout Pesanan
            </h2>
            <form method="POST" id="checkoutForm">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nama Lengkap *</label>
                    <input type="text" name="nama" placeholder="Masukkan nama lengkap" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> No. HP *</label>
                    <input type="text" name="no_hp" placeholder="Contoh: 08123456789" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Alamat Lengkap *</label>
                    <textarea name="alamat" rows="3" placeholder="Masukkan alamat lengkap" required></textarea>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email (Opsional)</label>
                    <input type="email" name="email" placeholder="contoh@email.com">
                </div>
                <button type="submit" name="checkout" class="btn btn-success" style="width: 100%;">
                    <i class="fas fa-check"></i> Buat Pesanan
                </button>
            </form>
        </div>
    </div>
    
    <header>
        <div class="container">
            <h1><i class="fas fa-cake-candles"></i> Kue Pancong Iyang</h1>
            <p>Nikmati Kelezatan Kue Tradisional Khas Iyang dengan Sentuhan Modern</p>
        </div>
    </header>
    
    <div class="container">
        <?php if (isset($checkout_success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $checkout_success; ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($checkout_error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $checkout_error; ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <section class="hero">
            <h2>Selamat Datang di Kue Pancong Iyang</h2>
            <p>Kami menyajikan kue pancong tradisional dengan resep turun-temurun, menggunakan bahan-bahan berkualitas dan cinta. Setiap gigitan membawa kehangatan dan kenangan.</p>
            <a href="#produk" class="btn"><i class="fas fa-utensils"></i> Lihat Menu</a>
        </section>
        
        <div class="quick-stats">
            <div class="stat-box">
                <i class="fas fa-cake-candles"></i>
                <h3><?php echo $jumlah_produk; ?></h3>
                <p>Varian Menu</p>
            </div>
            <div class="stat-box">
                <i class="fas fa-users"></i>
                <h3><?php ; ?></h3>
                <p>Pelanggan</p>
            </div>
            <div class="stat-box">
                <i class="fas fa-shopping-bag"></i>
                <h3><?php  ?></h3>
                <p>Pesanan</p>
            </div>
            <div class="stat-box">
                <i class="fas fa-clock"></i>
                <h3>24/7</h3>
                <p>Layanan</p>
            </div>
        </div>
        
        <section id="produk" class="produk-section">
            <div class="section-title">
                <h2><i class="fas fa-utensils"></i> Menu Kami</h2>
                <p>Pilihan kue pancong terbaik untuk Anda</p>
            </div>
            
          <div class="produk-grid">
    <?php if (!empty($produk_list)): ?>
        <?php foreach($produk_list as $row): ?>
            <div class="produk-card">
               <div class="produk-img">
    <?php 
    $gambar = $row['GAMBAR'] ?? '';
    if (!empty($gambar) && file_exists($gambar)): 
    ?>
        <img src="<?php echo $gambar; ?>" alt="<?php echo htmlspecialchars($row['PRODUCT_NAME']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
    <?php else: ?>
        <i class="fas fa-cake-candles"></i>
    <?php endif; ?>
</div>
                <div class="produk-info">
                    <h3><?php echo htmlspecialchars($row['PRODUCT_NAME']); ?></h3>
                    <p class="produk-deskripsi">
                        <?php echo !empty($row['DESCRIPTION']) ? htmlspecialchars($row['DESCRIPTION']) : 'Nikmati kelezatan ' . htmlspecialchars($row['PRODUCT_NAME']) . ' khas Kue Pancong Iyang.'; ?>
                    </p>
                    <div class="produk-harga">
                        <?php echo format_rupiah($row['PRICE']); ?>
                        <small>/porsi</small>
                    </div>
                    <form method="POST" class="produk-form">
                        <input type="hidden" name="id_produk" value="<?php echo $row['PRODUCT_ID']; ?>">
                        <input type="hidden" name="nama_produk" value="<?php echo htmlspecialchars($row['PRODUCT_NAME']); ?>">
                        <input type="hidden" name="harga" value="<?php echo $row['PRICE']; ?>">
                        <input type="number" name="jumlah" value="1" min="1" max="99" required>
                        <button type="submit" name="add_to_cart">
                            <i class="fas fa-cart-plus"></i> Tambah
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <h3>Belum Ada Produk</h3>
            <p>Maaf, saat ini belum ada produk yang tersedia.</p>
        </div>
    <?php endif; ?>
</div>
        </section>
        
        <section id="cart" class="cart-section">
            <h3><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h3>
            
            <?php if (empty($_SESSION['cart'])): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-basket"></i>
                    <h3>Keranjang Kosong</h3>
                    <p>Yuk, pilih menu favorit Anda!</p>
                    <a href="#produk" class="btn btn-outline btn-small">
                        <i class="fas fa-utensils"></i> Lihat Menu
                    </a>
                </div>
            <?php else: ?>
                <form method="POST">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total = 0;
                            foreach ($_SESSION['cart'] as $index => $item): 
                                $subtotal = $item['harga'] * $item['jumlah'];
                                $total += $subtotal;
                            ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($item['nama']); ?></strong></td>
                                    <td><?php echo format_rupiah($item['harga']); ?></td>
                                    <td>
                                        <input type="number" name="jumlah[<?php echo $index; ?>]" 
                                               value="<?php echo $item['jumlah']; ?>" min="1" max="99">
                                    </td>
                                    <td><strong><?php echo format_rupiah($subtotal); ?></strong></td>
                                    <td>
                                        <a href="?remove_from_cart=<?php echo $index; ?>" class="btn btn-danger btn-small" 
                                           onclick="return confirm('Hapus item ini dari keranjang?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="cart-total">
                        Total: <span><?php echo format_rupiah($total); ?></span>
                    </div>
                    
                    <div class="cart-actions">
                        <button type="submit" name="update_cart" class="btn btn-outline">
                            <i class="fas fa-sync-alt"></i> Update Keranjang
                        </button>
                        <button type="button" class="btn btn-success" onclick="openCheckout()">
                            <i class="fas fa-check"></i> Checkout
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </div>
    
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4><i class="fas fa-cake-candles"></i> Kue Pancong Iyang</h4>
                    <p>Menghadirkan kelezatan kue tradisional dengan resep turun-temurun dan bahan berkualitas.</p>
                    <div class="social-links">
                        
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4><i class="fas fa-link"></i> Link Cepat</h4>
                    <p><a href="index.php" style="color: white; text-decoration: none;"><i class="fas fa-chevron-right"></i> Beranda</a></p>
                    <p><a href="#produk" style="color: white; text-decoration: none;"><i class="fas fa-chevron-right"></i> Menu</a></p>
                </div>
                
                <div class="footer-section">
                    <p><i class="fas fa-map-marker-alt"></i> Jl. Pembangunan, Medan</p>
                    <p><i class="fas fa-phone"></i> (021) 7278-6560</p>
                    <p><i class="fas fa-envelope"></i> info@kuepancongiyang.com</p>
                </div>
            </div>
            
            <div class="copyright">
                <p><i class="far fa-copyright"></i>  Kue Pancong Iyang. Semua Hak Dilindungi.</p>
                <p style="margin-top: 10px;">Dibuat dengan <i class="fas fa-heart" style="color: #c0398c;"></i> untuk pecinta kue tradisional</p>
            </div>
        </div>
    </footer>
    
    <script>
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }
        
        function openCheckout() {
            <?php if (empty($_SESSION['cart'])): ?>
                alert('Keranjang belanja masih kosong!');
            <?php else: ?>
                document.getElementById('checkoutModal').style.display = 'block';
                document.body.style.overflow = 'hidden';
            <?php endif; ?>
        }
        
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.display = 'none';
            });
        }, 5000);
    </script>
</body>
</html>

<?php
// Fungsi format rupiah
function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>