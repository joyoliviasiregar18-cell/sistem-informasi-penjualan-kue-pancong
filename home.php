<?php
// home.php - Halaman Utama Website Kue Pancong Iyang
// Versi dengan struktur tabel PRODUCTS yang benar

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Mulai session
session_start();

// Include koneksi database
require_once 'config/koneksi.php';

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

// ==================== FUNGSI LOGIN ADMIN ====================
// Cek login admin menggunakan tabel ADMIN
if (isset($_POST['login_admin'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    try {
        $db = db();
        
        // Query menggunakan tabel ADMIN
        $query = "SELECT * FROM ADMIN WHERE USERNAME = :username";
        $stmt = $db->execute($query, [':username' => $username]);
        $admin = oci_fetch_assoc($stmt);
        
        if ($admin) {
            // Cek password
            if ($admin['PASSWORD'] == $password) {
                $_SESSION['admin_id'] = $admin['ID_ADMIN'];
                $_SESSION['admin_username'] = $admin['USERNAME'];
                $_SESSION['admin_login'] = true;
                $admin_success = "Login berhasil! Selamat datang, " . $admin['USERNAME'];
            } else {
                $admin_error = "Username atau password salah!";
            }
        } else {
            $admin_error = "Username atau password salah!";
        }
    } catch (Exception $e) {
        $admin_error = "Error: " . $e->getMessage();
    }
}
// ==================== FUNGSI KERANJANG ====================
// Proses tambah ke keranjang
if (isset($_POST['add_to_cart'])) {
    $id_produk = $_POST['id_produk'];
    $nama_produk = $_POST['nama_produk'];
    $harga = $_POST['harga'];
    $jumlah = $_POST['jumlah'];
    
    // Validasi jumlah
    if ($jumlah < 1 || $jumlah > 99) {
        echo "<script>alert('Jumlah tidak valid!'); window.location.href='home.php#produk';</script>";
        exit;
    }
    
    // Cek apakah produk sudah ada di keranjang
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

// Proses hapus dari keranjang
if (isset($_GET['remove_from_cart'])) {
    $index = $_GET['remove_from_cart'];
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    header("Location: cart.php");
    exit;
}

// Proses update jumlah di keranjang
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
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    
    if (empty($nama) || empty($no_hp) || empty($alamat)) {
        $checkout_error = "Nama, No HP, dan Alamat harus diisi!";
    } elseif (empty($_SESSION['cart'])) {
        $checkout_error = "Keranjang belanja kosong!";
    } else {
        try {
            $db = db();
            
            // Hitung total harga
            $total_harga = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total_harga += $item['harga'] * $item['jumlah'];
            }
            
            // Mulai transaksi
            $db->beginTransaction();
            
            // Cek apakah tabel MEMBER ada, jika tidak gunakan MEMBERSS
            $check_table = "SELECT COUNT(*) as JUMLAH FROM USER_TABLES WHERE TABLE_NAME IN ('MEMBER', 'MEMBERSS')";
            $stmt_check = $db->execute($check_table);
            $row_check = oci_fetch_assoc($stmt_check);
            $member_table = null;
            
            if ($row_check['JUMLAH'] > 0) {
                $query_table = "SELECT TABLE_NAME FROM USER_TABLES WHERE TABLE_NAME IN ('MEMBER', 'MEMBERSS') AND ROWNUM = 1";
                $stmt_table = $db->execute($query_table);
                $row_table = oci_fetch_assoc($stmt_table);
                $member_table = $row_table['TABLE_NAME'];
            }
            
            $id_member = null;
            
            // Insert ke tabel MEMBER/MEMBERSS jika ada
            if ($member_table) {
                // Cek kolom di tabel member
                $query_cols = "SELECT COLUMN_NAME FROM USER_TAB_COLUMNS WHERE TABLE_NAME = '$member_table'";
                $stmt_cols = $db->execute($query_cols);
                $member_cols = [];
                while ($col = oci_fetch_assoc($stmt_cols)) {
                    $member_cols[] = $col['COLUMN_NAME'];
                }
                
                // Bangun query insert berdasarkan kolom yang ada
                $insert_fields = [];
                $insert_values = [];
                $bind_params = [];
                
                if (in_array('ID_MEMBER', $member_cols)) {
                    $insert_fields[] = "ID_MEMBER";
                    $insert_values[] = "MEMBER_SEQ.NEXTVAL";
                }
                if (in_array('NAMA', $member_cols)) {
                    $insert_fields[] = "NAMA";
                    $insert_values[] = ":nama";
                    $bind_params[':nama'] = $nama;
                }
                if (in_array('NO_HP', $member_cols)) {
                    $insert_fields[] = "NO_HP";
                    $insert_values[] = ":no_hp";
                    $bind_params[':no_hp'] = $no_hp;
                }
                if (in_array('ALAMAT', $member_cols)) {
                    $insert_fields[] = "ALAMAT";
                    $insert_values[] = ":alamat";
                    $bind_params[':alamat'] = $alamat;
                }
                if (in_array('EMAIL', $member_cols)) {
                    $insert_fields[] = "EMAIL";
                    $insert_values[] = ":email";
                    $bind_params[':email'] = $email;
                }
                if (in_array('TANGGAL_DAFTAR', $member_cols)) {
                    $insert_fields[] = "TANGGAL_DAFTAR";
                    $insert_values[] = "SYSDATE";
                }
                
                if (!empty($insert_fields)) {
                    $query_member = "INSERT INTO $member_table (" . implode(', ', $insert_fields) . ") 
                                     VALUES (" . implode(', ', $insert_values) . ")";
                    $stmt_member = $db->execute($query_member, $bind_params);
                    
                    // Ambil ID_MEMBER
                    $query_get_id = "SELECT MEMBER_SEQ.CURRVAL as ID_MEMBER FROM DUAL";
                    $stmt_id = $db->execute($query_get_id);
                    $row_id = oci_fetch_assoc($stmt_id);
                    $id_member = $row_id['ID_MEMBER'];
                }
            }
            
            // Cek tabel PINJAMAN atau PINJAMANN untuk header pesanan
            $check_table = "SELECT COUNT(*) as JUMLAH FROM USER_TABLES WHERE TABLE_NAME IN ('PINJAMAN', 'PINJAMANN')";
            $stmt_check = $db->execute($check_table);
            $row_check = oci_fetch_assoc($stmt_check);
            $pinjaman_table = null;
            
            if ($row_check['JUMLAH'] > 0) {
                $query_table = "SELECT TABLE_NAME FROM USER_TABLES WHERE TABLE_NAME IN ('PINJAMAN', 'PINJAMANN') AND ROWNUM = 1";
                $stmt_table = $db->execute($query_table);
                $row_table = oci_fetch_assoc($stmt_table);
                $pinjaman_table = $row_table['TABLE_NAME'];
            }
            
            $id_pinjaman = null;
            
            if ($pinjaman_table) {
                // Cek kolom di tabel pinjaman
                $query_cols = "SELECT COLUMN_NAME FROM USER_TAB_COLUMNS WHERE TABLE_NAME = '$pinjaman_table'";
                $stmt_cols = $db->execute($query_cols);
                $pinjaman_cols = [];
                while ($col = oci_fetch_assoc($stmt_cols)) {
                    $pinjaman_cols[] = $col['COLUMN_NAME'];
                }
                
                // Bangun query insert
                $insert_fields = [];
                $insert_values = [];
                $bind_params = [];
                
                if (in_array('ID_PINJAMAN', $pinjaman_cols)) {
                    $insert_fields[] = "ID_PINJAMAN";
                    $insert_values[] = "PINJAMAN_SEQ.NEXTVAL";
                }
                if (in_array('ID_MEMBER', $pinjaman_cols) && $id_member) {
                    $insert_fields[] = "ID_MEMBER";
                    $insert_values[] = ":id_member";
                    $bind_params[':id_member'] = $id_member;
                }
                if (in_array('TANGGAL_PINJAM', $pinjaman_cols)) {
                    $insert_fields[] = "TANGGAL_PINJAM";
                    $insert_values[] = "SYSDATE";
                }
                if (in_array('TOTAL_PINJAMAN', $pinjaman_cols)) {
                    $insert_fields[] = "TOTAL_PINJAMAN";
                    $insert_values[] = ":total_harga";
                    $bind_params[':total_harga'] = $total_harga;
                }
                if (in_array('STATUS', $pinjaman_cols)) {
                    $insert_fields[] = "STATUS";
                    $insert_values[] = "'PENDING'";
                }
                
                if (!empty($insert_fields)) {
                    $query_pinjaman = "INSERT INTO $pinjaman_table (" . implode(', ', $insert_fields) . ") 
                                       VALUES (" . implode(', ', $insert_values) . ")";
                    $stmt_pinjaman = $db->execute($query_pinjaman, $bind_params);
                    
                    // Ambil ID_PINJAMAN
                    $query_get_id = "SELECT PINJAMAN_SEQ.CURRVAL as ID_PINJAMAN FROM DUAL";
                    $stmt_id = $db->execute($query_get_id);
                    $row_id = oci_fetch_assoc($stmt_id);
                    $id_pinjaman = $row_id['ID_PINJAMAN'];
                    
                    // Insert detail ke PINJAMANN
                    foreach ($_SESSION['cart'] as $item) {
                        $subtotal = $item['harga'] * $item['jumlah'];
                        $query_detail = "INSERT INTO PINJAMANN (ID_PINJAMAN, ID_PRODUK, JUMLAH, SUBTOTAL) 
                                         VALUES (:id_pinjaman, :id_produk, :jumlah, :subtotal)";
                        $stmt_detail = $db->execute($query_detail, [
                            ':id_pinjaman' => $id_pinjaman,
                            ':id_produk' => $item['id'],
                            ':jumlah' => $item['jumlah'],
                            ':subtotal' => $subtotal
                        ]);
                    }
                    
                    $checkout_success = "Pesanan berhasil dibuat! Nomor Pesanan: " . $id_pinjaman;
                    
                    // Kosongkan keranjang
                    unset($_SESSION['cart']);
                } else {
                    $checkout_success = "Pesanan berhasil dibuat! (Mode Demo)";
                    unset($_SESSION['cart']);
                }
            } else {
                $checkout_success = "Pesanan berhasil dibuat! (Mode Demo)";
                unset($_SESSION['cart']);
            }
            
            // Commit transaksi
            $db->commit();
            
        } catch (Exception $e) {
            if (isset($db)) $db->rollback();
            $checkout_error = "Error: " . $e->getMessage();
        }
    }
}

// ==================== AMBIL DATA PRODUK DARI DATABASE ====================
$produk_list = [];

try {
    $db = db();
    
    // Query dengan struktur tabel PRODUCTS yang benar
    $query = "SELECT 
                PRODUCT_ID,
                PRODUCT_NAME,
                PRICE,
                STOCK_QUANTITY
              FROM PRODUCTS 
              ORDER BY PRODUCT_ID";
    
    $stmt = $db->execute($query);
    
    while ($row = oci_fetch_assoc($stmt)) {
        // Ambil kategori jika ada tabel CATEGORIES
        $category_name = '';
        if (isset($row['CATEGORY_ID']) && $row['CATEGORY_ID']) {
            try {
                $cat_query = "SELECT CATEGORY_NAME FROM CATEGORIES WHERE CATEGORY_ID = :cat_id";
                $cat_stmt = $db->execute($cat_query, [':cat_id' => $row['CATEGORY_ID']]);
                $cat_row = oci_fetch_assoc($cat_stmt);
                if ($cat_row) {
                    $category_name = $cat_row['CATEGORY_NAME'];
                }
            } catch (Exception $e) {
                // Abaikan error kategori
            }
        }
        
        $produk_list[] = [
            'id_produk' => $row['PRODUCT_ID'],
            'nama_produk' => $row['PRODUCT_NAME'],
            'deskripsi' => !empty($category_name) ? "Kategori: " . $category_name : "Stok: " . ($row['STOCK_QUANTITY'] ?? 'Tersedia'),
            'harga' => $row['PRICE'],
            'gambar' => 'default.jpg', // Default image
            'stok' => $row['STOCK_QUANTITY'] ?? 0
        ];
    }
    
    // Jika tidak ada produk, gunakan data dummy
    if (empty($produk_list)) {
        $produk_list = [
            ['id_produk' => 1, 'nama_produk' => 'Pancong Original', 'deskripsi' => 'Pancong klasik dengan rasa autentik', 'harga' => 10000, 'gambar' => 'pancong_original.jpg'],
            ['id_produk' => 2, 'nama_produk' => 'Pancong Keju', 'deskripsi' => 'Pancong dengan topping keju melimpah', 'harga' => 12000, 'gambar' => 'pancong_keju.jpg'],
            ['id_produk' => 3, 'nama_produk' => 'Es Teh Manis', 'deskripsi' => 'Minuman segar pendamping pancong', 'harga' => 5000, 'gambar' => 'es_teh.jpg'],
        ];
    }
    
} catch (Exception $e) {
    $error_produk = "Error mengambil data produk: " . $e->getMessage();
    // Data dummy jika gagal
    $produk_list = [
        ['id_produk' => 1, 'nama_produk' => 'Pancong Original', 'deskripsi' => 'Pancong klasik dengan rasa autentik', 'harga' => 10000, 'gambar' => 'pancong_original.jpg'],
        ['id_produk' => 2, 'nama_produk' => 'Pancong Keju', 'deskripsi' => 'Pancong dengan topping keju melimpah', 'harga' => 12000, 'gambar' => 'pancong_keju.jpg'],
        ['id_produk' => 3, 'nama_produk' => 'Es Teh Manis', 'deskripsi' => 'Minuman segar pendamping pancong', 'harga' => 5000, 'gambar' => 'es_teh.jpg'],
    ];
}

// ==================== AMBIL DATA STATISTIK ====================
$jumlah_produk = count($produk_list);
$jumlah_pelanggan = 0;
$jumlah_pesanan = 0;

try {
    $db = db();
    
    // Jumlah pelanggan dari tabel MEMBER atau MEMBERSS
    $check_table = "SELECT TABLE_NAME FROM USER_TABLES WHERE TABLE_NAME IN ('MEMBER', 'MEMBERSS') AND ROWNUM = 1";
    $stmt_check = $db->execute($check_table);
    $row_check = oci_fetch_assoc($stmt_check);
    if ($row_check) {
        $member_table = $row_check['TABLE_NAME'];
        $query = "SELECT COUNT(*) as JUMLAH FROM $member_table";
        $stmt = $db->execute($query);
        $row = oci_fetch_assoc($stmt);
        $jumlah_pelanggan = $row['JUMLAH'];
    }
    
    // Jumlah pesanan dari tabel PINJAMAN atau PINJAMANN
    $check_table = "SELECT TABLE_NAME FROM USER_TABLES WHERE TABLE_NAME IN ('PINJAMAN', 'PINJAMANN') AND ROWNUM = 1";
    $stmt_check = $db->execute($check_table);
    $row_check = oci_fetch_assoc($stmt_check);
    if ($row_check) {
        $pinjaman_table = $row_check['TABLE_NAME'];
        $query = "SELECT COUNT(*) as JUMLAH FROM $pinjaman_table";
        $stmt = $db->execute($query);
        $row = oci_fetch_assoc($stmt);
        $jumlah_pesanan = $row['JUMLAH'];
    }
    
} catch (Exception $e) {
    // Data dummy jika gagal
    $jumlah_pelanggan = 150;
    $jumlah_pesanan = 75;
}

// ==================== FUNGSI HELPER ====================
function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// ==================== AMBIL JUMLAH PRODUK DI KERANJANG ====================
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
        /* ========== SEMUA CSS SAMA SEPERTI SEBELUMNYA ========== */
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
        
        .hero {
            background: linear-gradient(135deg, rgba(139, 95, 156, 0.9), rgba(107, 62, 125, 0.9));
            background-size: cover;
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
        }
        
        .hero p {
            font-size: 1.2em;
            margin-bottom: 30px;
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
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
            100% { transform: translateY(0px); }
        }
        
        .produk-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(139, 95, 156, 0.3);
        }
        
        .produk-img {
            width: 100%;
            height: 220px;
            object-fit: cover;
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
            min-height: 60px;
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
            position: relative;
            padding-bottom: 10px;
        }
        
        .cart-section h3:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 80px;
            height: 3px;
            background: #8b5f9c;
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
            font-weight: 600;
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
            position: relative;
            padding-bottom: 10px;
        }
        
        .footer-section h4:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 2px;
            background: #8b5f9c;
        }
        
        .footer-section p {
            margin-bottom: 10px;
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
            
            .nav-links {
                justify-content: center;
            }
            
            .produk-form {
                flex-direction: column;
            }
            
            .cart-table {
                font-size: 0.9em;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .footer-section h4:after {
                left: 50%;
                transform: translateX(-50%);
            }
            
            .social-links {
                justify-content: center;
            }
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
                <a href="home.php" class="active"><i class="fas fa-home"></i> Beranda</a>
                <a href="produk.php"><i class="fas fa-utensils"></i> Menu</a>
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i> Keranjang
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
              
                <?php if (isset($_SESSION['admin_id'])): ?>
                    <a href="admin/index.php"><i class="fas fa-crown"></i> Admin Panel</a>
                    <a href="?logout=1" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="#" onclick="openModal('loginModal')"><i class="fas fa-lock"></i> Login Admin</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('loginModal')">&times;</span>
            <h2 style="color: #6b3e7d; margin-bottom: 25px; text-align: center;">
                <i class="fas fa-lock"></i> Login Admin
            </h2>
            
            <?php if (isset($admin_error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $admin_error; ?>
                    <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($admin_success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $admin_success; ?>
                    <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Username</label>
                    <input type="text" name="username" placeholder="Masukkan username" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Password</label>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>
                <button type="submit" name="login_admin" class="btn" style="width: 100%;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal Checkout -->
    <div id="checkoutModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('checkoutModal')">&times;</span>
            <h2 style="color: #6b3e7d; margin-bottom: 25px; text-align: center;">
                <i class="fas fa-shopping-bag"></i> Checkout Pesanan
            </h2>
            
            <?php if (isset($checkout_error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $checkout_error; ?>
                    <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($checkout_success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $checkout_success; ?>
                    <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
                </div>
            <?php endif; ?>
            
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
    
    <!-- Header -->
    <header id="home">
        <div class="container">
            <h1><i class="fas fa-cake-candles"></i> Kue Pancong Iyang</h1>
            <p>Nikmati Kelezatan Kue Tradisional Khas Iyang dengan Sentuhan Modern</p>
        </div>
    </header>
    
    <div class="container">
        <!-- Alert Messages -->
        <?php if (isset($admin_success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $admin_success; ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($admin_error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $admin_error; ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($logout_success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $logout_success; ?>
                <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        <?php endif; ?>
        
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
        
        <!-- Hero Section -->
        <section class="hero">
            <h2>Selamat Datang di Kue Pancong Iyang</h2>
            <p>Kami menyajikan kue pancong tradisional dengan resep turun-temurun, menggunakan bahan-bahan berkualitas dan cinta. Setiap gigitan membawa kehangatan dan kenangan.</p>
            <a href="produk.php" class="btn"><i class="fas fa-utensils"></i> Lihat Menu</a>
        </section>
        
        <!-- Quick Stats -->
        <div class="quick-stats">
            <div class="stat-box">
                <i class="fas fa-cake-candles"></i>
                <h3><?php echo $jumlah_produk; ?></h3>
                <p>Varian Menu</p>
            </div>
            <div class="stat-box">
                <i class="fas fa-users"></i>
                <h3><?php echo $jumlah_pelanggan; ?></h3>
                <p>Pelanggan</p>
            </div>
            <div class="stat-box">
                <i class="fas fa-shopping-bag"></i>
                <h3><?php echo $jumlah_pesanan; ?></h3>
                <p>Pesanan</p>
            </div>
            <div class="stat-box">
                <i class="fas fa-clock"></i>
                <h3>24/7</h3>
                <p>Layanan</p>
            </div>
        </div>
        
        <!-- Produk Section -->
        <section id="produk" class="produk-section">
            <div class="section-title">
                <h2><i class="fas fa-utensils"></i> Menu Kami</h2>
                <p>Pilihan kue pancong terbaik untuk Anda</p>
            </div>
            
            <div class="produk-grid">
                <?php if (!empty($produk_list)): ?>
                    <?php foreach($produk_list as $row): ?>
                        <div class="produk-card">
                            <img src="uploads/<?php echo htmlspecialchars($row['gambar']); ?>" 
                                 alt="<?php echo htmlspecialchars($row['nama_produk']); ?>" 
                                 class="produk-img"
                                 onerror="this.src='https://via.placeholder.com/300x200/8b5f9c/ffffff?text=Kue+Pancong'">
                            <div class="produk-info">
                                <h3><?php echo htmlspecialchars($row['nama_produk']); ?></h3>
                                <p class="produk-deskripsi"><?php echo htmlspecialchars($row['deskripsi']); ?></p>
                                <div class="produk-harga">
                                    <?php echo format_rupiah($row['harga']); ?>
                                    <small>/porsi</small>
                                </div>
                                <form method="POST" class="produk-form">
                                    <input type="hidden" name="id_produk" value="<?php echo $row['id_produk']; ?>">
                                    <input type="hidden" name="nama_produk" value="<?php echo htmlspecialchars($row['nama_produk']); ?>">
                                    <input type="hidden" name="harga" value="<?php echo $row['harga']; ?>">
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
        
        <!-- Cart Section -->
        <section id="cart" class="cart-section">
            <h3><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h3>
            
            <?php if (empty($_SESSION['cart'])): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-basket"></i>
                    <h3>Keranjang Kosong</h3>
                    <p>Yuk, pilih menu favorit Anda!</p>
                    <a href="produk.php" class="btn btn-outline btn-small">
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
        
        <!-- Tentang Kami Section -->
        <section id="tentang" style="margin: 60px 0;">
            <div class="section-title">
                <h2><i class="fas fa-info-circle"></i> Tentang Kami</h2>
                <p>Kenali lebih dekat Kue Pancong Iyang</p>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: center;">
                <div>
                    <img src="assets/images/about.jpg" alt="Tentang Kami" style="width: 100%; border-radius: 25px; box-shadow: 0 10px 30px rgba(139,95,156,0.2);" onerror="this.src='https://via.placeholder.com/500x400/8b5f9c/ffffff?text=Kue+Pancong+Iyang'">
                </div>
                <div>
                    <h3 style="color: #6b3e7d; margin-bottom: 20px; font-size: 1.8em;">Kue Pancong Iyang</h3>
                    <p style="margin-bottom: 20px; line-height: 1.8;">Didirikan sejak 2020, Kue Pancong Iyang hadir untuk membawa kembali kenangan masa kecil melalui cita rasa kue tradisional yang autentik. Kami memadukan resep turun-temurun dengan sentuhan modern untuk menciptakan pengalaman kuliner yang tak terlupakan.</p>
                    <p style="margin-bottom: 30px; line-height: 1.8;">Setiap kue pancong kami buat dengan penuh cinta dan dedikasi, menggunakan bahan-bahan berkualitas terbaik tanpa pengawet. Kami percaya bahwa kelezatan sejati datang dari kesederhanaan dan kejujuran dalam setiap proses pembuatan.</p>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-check-circle" style="color: #8b5f9c; font-size: 1.3em;"></i>
                            <span>Bahan Alami</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-check-circle" style="color: #8b5f9c; font-size: 1.3em;"></i>
                            <span>Resep Turun-temurun</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-check-circle" style="color: #8b5f9c; font-size: 1.3em;"></i>
                            <span>Tanpa Pengawet</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-check-circle" style="color: #8b5f9c; font-size: 1.3em;"></i>
                            <span>Halal</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- Kontak Section -->
        <section id="kontak" style="margin: 60px 0;">
            <div class="section-title">
                <h2><i class="fas fa-address-card"></i> Kontak Kami</h2>
                <p>Hubungi kami untuk informasi lebih lanjut</p>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px;">
                <div style="text-align: center; padding: 30px; background: white; border-radius: 20px; box-shadow: 0 5px 15px rgba(139,95,156,0.1);">
                    <i class="fas fa-map-marker-alt" style="font-size: 3em; color: #8b5f9c; margin-bottom: 15px;"></i>
                    <h4 style="color: #6b3e7d; margin-bottom: 10px;">Alamat</h4>
                    <p>Jl. Raya Iyang No. 123, Jakarta</p>
                </div>
                
                <div style="text-align: center; padding: 30px; background: white; border-radius: 20px; box-shadow: 0 5px 15px rgba(139,95,156,0.1);">
                    <i class="fas fa-phone" style="font-size: 3em; color: #8b5f9c; margin-bottom: 15px;"></i>
                    <h4 style="color: #6b3e7d; margin-bottom: 10px;">Telepon</h4>
                    <p>(021) 1234-5678</p>
                </div>
                
                <div style="text-align: center; padding: 30px; background: white; border-radius: 20px; box-shadow: 0 5px 15px rgba(139,95,156,0.1);">
                    <i class="fas fa-envelope" style="font-size: 3em; color: #8b5f9c; margin-bottom: 15px;"></i>
                    <h4 style="color: #6b3e7d; margin-bottom: 10px;">Email</h4>
                    <p>info@kuepancongiyang.com</p>
                </div>
                
                <div style="text-align: center; padding: 30px; background: white; border-radius: 20px; box-shadow: 0 5px 15px rgba(139,95,156,0.1);">
                    <i class="fas fa-clock" style="font-size: 3em; color: #8b5f9c; margin-bottom: 15px;"></i>
                    <h4 style="color: #6b3e7d; margin-bottom: 10px;">Jam Operasional</h4>
                    <p>Senin - Sabtu: 08.00 - 20.00</p>
                </div>
            </div>
        </section>
    </div>
    
    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4><i class="fas fa-cake-candles"></i> Kue Pancong Iyang</h4>
                    <p>Menghadirkan kelezatan kue tradisional dengan resep turun-temurun dan bahan berkualitas.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4><i class="fas fa-link"></i> Link Cepat</h4>
                    <p><a href="home.php" style="color: white; text-decoration: none;"><i class="fas fa-chevron-right"></i> Beranda</a></p>
                    <p><a href="produk.php" style="color: white; text-decoration: none;"><i class="fas fa-chevron-right"></i> Menu</a></p>
                    <p><a href="home.php#tentang" style="color: white; text-decoration: none;"><i class="fas fa-chevron-right"></i> Tentang Kami</a></p>
                    <p><a href="home.php#kontak" style="color: white; text-decoration: none;"><i class="fas fa-chevron-right"></i> Kontak</a></p>
                </div>
                
                <div class="footer-section">
                    <h4><i class="fas fa-address-card"></i> Informasi Kontak</h4>
                    <p><i class="fas fa-map-marker-alt"></i> Jl. Raya Iyang No. 123, Jakarta</p>
                    <p><i class="fas fa-phone"></i> (021) 1234-5678</p>
                    <p><i class="fas fa-envelope"></i> info@kuepancongiyang.com</p>
                </div>
            </div>
            
            <div class="copyright">
                <p><i class="far fa-copyright"></i> 2024 Kue Pancong Iyang. Semua Hak Dilindungi.</p>
                <p style="margin-top: 10px;">Dibuat dengan <i class="fas fa-heart" style="color: #c0398c;"></i> untuk pecinta kue tradisional</p>
            </div>
        </div>
    </footer>
    
    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
        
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
                openModal('checkoutModal');
            <?php endif; ?>
        }
        
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.display = 'none';
            });
        }, 5000);
        
        document.getElementById('checkoutForm')?.addEventListener('submit', function(e) {
            let nama = document.querySelector('input[name="nama"]');
            let no_hp = document.querySelector('input[name="no_hp"]');
            let alamat = document.querySelector('textarea[name="alamat"]');
            let isValid = true;
            
            if (!nama.value.trim()) {
                nama.classList.add('error');
                isValid = false;
            } else {
                nama.classList.remove('error');
            }
            
            if (!no_hp.value.trim()) {
                no_hp.classList.add('error');
                isValid = false;
            } else {
                no_hp.classList.remove('error');
            }
            
            if (!alamat.value.trim()) {
                alamat.classList.add('error');
                isValid = false;
            } else {
                alamat.classList.remove('error');
            }
            
            if (!isValid) {
                e.preventDefault();
                alert('Harap isi semua field yang wajib diisi!');
            }
        });
    </script>
    
    <?php 
    if (isset($checkout_error) || isset($checkout_success)) {
        echo "<script>openModal('checkoutModal');</script>";
    }
    ?>
</body>
</html>