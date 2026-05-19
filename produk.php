<?php
// produk.php - Halaman semua produk Kue Pancong Iyang
session_start();
require_once 'config/koneksi.php';

$db = db();

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

// Proses tambah ke keranjang
if (isset($_POST['add_to_cart'])) {
    $id_produk = $_POST['id_produk'];
    $nama_produk = $_POST['nama_produk'];
    $harga = $_POST['harga'];
    $jumlah = (int)$_POST['jumlah'];
    
    if ($jumlah < 1 || $jumlah > 99) {
        echo "<script>alert('Jumlah tidak valid!'); window.location.href='produk.php';</script>";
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

// Ambil semua produk dari database
$products = [];
$error = null;

try {
    $query = "SELECT PRODUCT_ID, PRODUCT_NAME, PRICE, STOCK_QUANTITY, GAMBAR, DESCRIPTION 
              FROM PRODUCTS 
              ORDER BY PRODUCT_ID";
    $products = $db->fetchAll($query);
} catch (Exception $e) {
    $products = [];
    $error = "Error mengambil data produk: " . $e->getMessage();
}

// Hitung jumlah item di keranjang
$cart_count = count($_SESSION['cart']);

function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Fungsi untuk mendapatkan path gambar yang valid
function getProductImage($gambar) {
    if (empty($gambar)) {
        return null;
    }
    
    // Daftar kemungkinan path gambar
    $paths = [
        $gambar,                           // uploads/products/nama.jpg
        '../' . $gambar,                   // ../uploads/products/nama.jpg
        'uploads/products/' . basename($gambar),  // uploads/products/nama.jpg
        '../uploads/products/' . basename($gambar), // ../uploads/products/nama.jpg
        'uploads/' . basename($gambar),    // uploads/nama.jpg
        '../uploads/' . basename($gambar)  // ../uploads/nama.jpg
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path) && is_file($path)) {
            return $path;
        }
    }
    
    return null;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Produk - Kue Pancong Iyang</title>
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
        
        /* Header */
        header {
            background: linear-gradient(135deg, #8b5f9c 0%, #6b3e7d 100%);
            color: white;
            padding: 30px 0;
            text-align: center;
            border-radius: 0 0 50px 50px;
            box-shadow: 0 4px 15px rgba(106, 13, 173, 0.3);
        }
        
        header h1 {
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        /* Navigasi */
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
            min-width: 20px;
            text-align: center;
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, rgba(139, 95, 156, 0.9), rgba(107, 62, 125, 0.9));
            color: white;
            text-align: center;
            padding: 50px 20px;
            border-radius: 30px;
            margin: 30px 0;
        }
        
        .hero h2 {
            font-size: 2em;
            margin-bottom: 15px;
        }
        
        /* Section Title */
        .section-title {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .section-title h2 {
            font-size: 2em;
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
            width: 80px;
            height: 3px;
            background: linear-gradient(90deg, #8b5f9c, #c0398c, #8b5f9c);
            border-radius: 2px;
        }
        
        /* Produk Grid */
        .produk-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }
        
        .produk-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(139, 95, 156, 0.15);
            transition: all 0.3s;
            position: relative;
        }
        
        .produk-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(139, 95, 156, 0.3);
        }
        
        .produk-img {
            height: 200px;
            background: linear-gradient(135deg, #8b5f9c, #c39bd3);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }
        
        .produk-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        
        .produk-card:hover .produk-img img {
            transform: scale(1.05);
        }
        
        .produk-img i {
            font-size: 4em;
            color: white;
            opacity: 0.7;
        }
        
        .produk-info {
            padding: 20px;
        }
        
        .produk-info h3 {
            font-size: 1.3em;
            color: #4a2c5f;
            margin-bottom: 10px;
        }
        
        .produk-deskripsi {
            color: #6b5b7a;
            font-size: 0.9em;
            margin-bottom: 15px;
            line-height: 1.5;
            min-height: 60px;
        }
        
        .produk-harga {
            font-size: 1.4em;
            font-weight: bold;
            color: #8b5f9c;
            margin-bottom: 20px;
        }
        
        .produk-harga small {
            font-size: 0.6em;
            font-weight: normal;
            color: #a569bd;
        }
        
        .produk-stok {
            font-size: 0.8em;
            margin-bottom: 15px;
            padding: 5px 10px;
            border-radius: 20px;
            display: inline-block;
        }
        
        .produk-stok.tersedia {
            background: #d4edda;
            color: #155724;
        }
        
        .produk-stok.habis {
            background: #f8d7da;
            color: #721c24;
        }
        
        .produk-stok i {
            margin-right: 5px;
        }
        
        .produk-form {
            display: flex;
            gap: 10px;
        }
        
        .produk-form input[type="number"] {
            width: 70px;
            padding: 10px;
            border: 2px solid #e8d5ff;
            border-radius: 10px;
            text-align: center;
            font-size: 14px;
        }
        
        .produk-form input[type="number"]:focus {
            outline: none;
            border-color: #8b5f9c;
        }
        
        .produk-form button {
            flex: 1;
            padding: 10px;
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
        
        .produk-form button i {
            margin-right: 5px;
        }
        
        .produk-form button:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            transform: none;
        }
        
        /* Empty State */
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
            opacity: 0.5;
        }
        
        /* Alert */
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
        
        /* Button */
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
        }
        
        .btn:hover {
            background: #6b3e7d;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid #8b5f9c;
            color: #8b5f9c;
        }
        
        .btn-outline:hover {
            background: #8b5f9c;
            color: white;
        }
        
        /* Cart Floating Button */
        .cart-floating {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #8b5f9c;
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            box-shadow: 0 5px 20px rgba(139, 95, 156, 0.4);
            transition: all 0.3s;
            z-index: 99;
            text-decoration: none;
        }
        
        .cart-floating:hover {
            background: #6b3e7d;
            transform: scale(1.1);
        }
        
        .cart-floating .cart-count {
            top: -5px;
            right: -5px;
        }
        
        /* Footer */
        footer {
            background: linear-gradient(135deg, #6b3e7d, #4a2c5f);
            color: white;
            text-align: center;
            padding: 30px 0;
            margin-top: 60px;
            border-radius: 50px 50px 0 0;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            nav .container {
                flex-direction: column;
                gap: 15px;
            }
            
            .produk-form {
                flex-direction: column;
            }
            
            .produk-form input[type="number"] {
                width: 100%;
            }
            
            .hero h2 {
                font-size: 1.5em;
            }
        }
        
        @media (max-width: 480px) {
            .produk-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f3e8ff;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #8b5f9c;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <!-- Navigasi -->
    <nav>
        <div class="container">
            <div class="logo">
                <i class="fas fa-cake-candles"></i> Kue Pancong Iyang
            </div>
            <div class="nav-links">
                <a href="index.php"><i class="fas fa-home"></i> Beranda</a>
                <a href="produk.php" class="active"><i class="fas fa-utensils"></i> Menu</a>
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i> Keranjang
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="status_pesanan.php"><i class="fas fa-search"></i> Cek Status</a>
                <?php if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true): ?>
                    <a href="admin/dashboard.php"><i class="fas fa-crown"></i> Admin Panel</a>
                    <a href="admin/logout.php" onclick="return confirm('Yakin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="admin/index.php"><i class="fas fa-lock"></i> Login Admin</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <!-- Header -->
    <header>
        <div class="container">
            <h1><i class="fas fa-utensils"></i> Menu Kue Pancong Iyang</h1>
            <p>Pilih dan pesan menu favorit Anda</p>
        </div>
    </header>
    
    <div class="container">
        <!-- Error Alert -->
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <!-- Hero Section -->
        <section class="hero">
            <h2><i class="fas fa-cake-candles"></i> Nikmati Kelezatan Pancong Iyang</h2>
            <p>Setiap gigitan membawa kebahagiaan dengan cita rasa tradisional yang otentik</p>
        </section>
        
        <!-- Produk Section -->
        <div class="section-title">
            <h2>Menu Kami</h2>
        </div>
        
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3>Belum Ada Produk</h3>
                <p>Maaf, saat ini belum ada produk yang tersedia.</p>
                <a href="index.php" class="btn btn-outline" style="margin-top: 20px;">
                    <i class="fas fa-home"></i> Kembali ke Beranda
                </a>
            </div>
        <?php else: ?>
            <div class="produk-grid">
                <?php foreach($products as $product): ?>
                    <div class="produk-card">
                        <div class="produk-img">
                            <?php 
                            // PERBAIKAN: Gunakan $product, bukan $row
                            $gambar_path = getProductImage($product['GAMBAR'] ?? '');
                            if ($gambar_path): 
                            ?>
                                <img src="<?php echo $gambar_path; ?>" alt="<?php echo htmlspecialchars($product['PRODUCT_NAME']); ?>">
                            <?php else: ?>
                                <i class="fas fa-cake-candles"></i>
                            <?php endif; ?>
                        </div>
                        <div class="produk-info">
                            <h3><?php echo htmlspecialchars($product['PRODUCT_NAME']); ?></h3>
                            <p class="produk-deskripsi">
                                <?php echo !empty($product['DESCRIPTION']) ? htmlspecialchars($product['DESCRIPTION']) : 'Pancong lezat dengan resep turun-temurun, dibuat dari bahan berkualitas pilihan.'; ?>
                            </p>
                            <div class="produk-harga">
                                <?php echo format_rupiah($product['PRICE']); ?>
                                <small>/porsi</small>
                            </div>
                            <?php 
                                $stok = $product['STOCK_QUANTITY'];
                                $stok_habis = ($stok !== null && $stok <= 0);
                            ?>
                            <div class="produk-stok <?php echo $stok_habis ? 'habis' : 'tersedia'; ?>">
                                <?php if ($stok === null || $stok === ''): ?>
                                    <i class="fas fa-infinity"></i> Stok Tidak Terbatas
                                <?php elseif ($stok > 0): ?>
                                    <i class="fas fa-box"></i> Stok: <?php echo $stok; ?>
                                <?php else: ?>
                                    <i class="fas fa-times-circle"></i> Stok Habis
                                <?php endif; ?>
                            </div>
                            <form method="POST" class="produk-form">
                                <input type="hidden" name="id_produk" value="<?php echo $product['PRODUCT_ID']; ?>">
                                <input type="hidden" name="nama_produk" value="<?php echo htmlspecialchars($product['PRODUCT_NAME']); ?>">
                                <input type="hidden" name="harga" value="<?php echo $product['PRICE']; ?>">
                                <input type="number" name="jumlah" value="1" min="1" max="99" 
                                       <?php echo $stok_habis ? 'disabled' : ''; ?>>
                                <button type="submit" name="add_to_cart" <?php echo $stok_habis ? 'disabled' : ''; ?>>
                                    <i class="fas fa-cart-plus"></i> 
                                    <?php echo $stok_habis ? 'Habis' : 'Tambah'; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Back to Home -->
        <div style="text-align: center; margin: 30px 0;">
            <a href="index.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Kembali ke Beranda
            </a>
            <a href="cart.php" class="btn">
                <i class="fas fa-shopping-cart"></i> Lihat Keranjang
            </a>
        </div>
    </div>
    
    <!-- Floating Cart Button -->
    <?php if ($cart_count > 0): ?>
        <a href="cart.php" class="cart-floating">
            <i class="fas fa-shopping-cart"></i>
            <span class="cart-count"><?php echo $cart_count; ?></span>
        </a>
    <?php endif; ?>
    
    <!-- Footer -->
    <footer>
        <div class="container">
            <p><i class="fas fa-cake-candles"></i> Kue Pancong Iyang - Kelezatan Tradisional</p>
            <p style="margin-top: 10px; font-size: 0.9em; opacity: 0.8;">
                <i class="far fa-copyright"></i>  Kue Pancong Iyang. All Rights Reserved.
            </p>
        </div>
    </footer>
    
    <script>
        // Auto close alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.display = 'none';
            });
        }, 5000);
    </script>
</body>
</html>