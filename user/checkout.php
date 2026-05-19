<?php
// checkout.php
session_start();
require_once "config/koneksi.php";

global $conn;
$db = db();

// Cek apakah keranjang kosong
if(empty($_SESSION['cart'])){
    header("Location: keranjang.php");
    exit;
}

// Proses checkout jika form disubmit
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $no_hp = $_POST['no_hp'];
    $alamat = $_POST['alamat'];
    
    // Validasi
    if(empty($nama) || empty($no_hp) || empty($alamat)){
        $error = "Semua field wajib diisi!";
    } else {
        try {
            // Hitung total
            $total_harga = 0;
            $cart_items = array_unique($_SESSION['cart']);
            $items_detail = [];
            
            foreach($cart_items as $id){
                $sql = "SELECT PRODUCT_ID, PRODUCT_NAME, PRICE FROM PRODUCTS WHERE PRODUCT_ID = :id";
                $stmt = oci_parse($conn, $sql);
                oci_bind_by_name($stmt, ':id', $id);
                oci_execute($stmt);
                $row = oci_fetch_assoc($stmt);
                
                if($row){
                    $total_harga += $row['PRICE'];
                    $items_detail[] = $row;
                }
            }
            
            // Mulai transaksi
            oci_execute(oci_parse($conn, "BEGIN TRANSACTION"), OCI_NO_AUTO_COMMIT);
            
            // Insert ke SALES_TRANSACTIONS
            $insert_trans = "INSERT INTO SALES_TRANSACTIONS (TRANSACTION_ID, USER_ID, TRANSACTION_DATE, TOTAL_AMOUNT) 
                             VALUES (SEQ_TRANSACTION.NEXTVAL, 1, SYSDATE, :total)";
            $stmt_trans = oci_parse($conn, $insert_trans);
            oci_bind_by_name($stmt_trans, ':total', $total_harga);
            oci_execute($stmt_trans, OCI_NO_AUTO_COMMIT);
            
            // Ambil transaction_id
            $get_id = "SELECT MAX(TRANSACTION_ID) as tid FROM SALES_TRANSACTIONS";
            $stmt_id = oci_parse($conn, $get_id);
            oci_execute($stmt_id);
            $row_id = oci_fetch_assoc($stmt_id);
            $transaction_id = $row_id['TID'];
            
            // Insert detail transaksi
            foreach($items_detail as $item){
                $insert_detail = "INSERT INTO TRANSACTION_DETAILS (DETAIL_ID, TRANSACTION_ID, PRODUCT_ID, QUANTITY, PRICE, SUBTOTAL) 
                                  VALUES (SEQ_DETAIL.NEXTVAL, :tid, :pid, 1, :price, :price)";
                $stmt_detail = oci_parse($conn, $insert_detail);
                oci_bind_by_name($stmt_detail, ':tid', $transaction_id);
                oci_bind_by_name($stmt_detail, ':pid', $item['PRODUCT_ID']);
                oci_bind_by_name($stmt_detail, ':price', $item['PRICE']);
                oci_execute($stmt_detail, OCI_NO_AUTO_COMMIT);
            }
            
            // Simpan ke tabel KONTAK untuk laporan admin
            $pesan = "Pesanan #$transaction_id\nNama: $nama\nNo HP: $no_hp\nAlamat: $alamat\nTotal: Rp " . number_format($total_harga, 0, ',', '.');
            $insert_kontak = "INSERT INTO KONTAK (ID_KONTAK, NAMA, EMAIL, PESAN, TANGGAL, STATUS) 
                              VALUES (SEQ_KONTAK.NEXTVAL, :nama, :email, :pesan, SYSDATE, 'pending')";
            $stmt_kontak = oci_parse($conn, $insert_kontak);
            oci_bind_by_name($stmt_kontak, ':nama', $nama);
            oci_bind_by_name($stmt_kontak, ':email', $email);
            oci_bind_by_name($stmt_kontak, ':pesan', $pesan);
            oci_execute($stmt_kontak, OCI_NO_AUTO_COMMIT);
            
            // Commit semua transaksi
            oci_commit($conn);
            
            // Kosongkan keranjang
            unset($_SESSION['cart']);
            
            $success = "Pesanan berhasil! Terima kasih $nama. Pesanan Anda akan segera diproses.";
            
        } catch(Exception $e){
            oci_rollback($conn);
            $error = "Gagal memproses pesanan: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f3e8ff; }
        .checkout-container { max-width: 600px; margin: 50px auto; }
        .card { border-radius: 20px; box-shadow: 0 10px 30px rgba(139,95,156,0.15); border: none; }
        .card-header { background: linear-gradient(135deg, #8b5f9c, #6b3e7d); color: white; border-radius: 20px 20px 0 0; padding: 20px; }
        .btn-submit { background: #8b5f9c; color: white; padding: 12px; border-radius: 10px; width: 100%; border: none; font-weight: bold; }
        .btn-submit:hover { background: #6b3e7d; }
        .form-control:focus { border-color: #8b5f9c; box-shadow: 0 0 0 0.2rem rgba(139,95,156,0.25); }
    </style>
</head>
<body>
<div class="container checkout-container">
    <div class="card">
        <div class="card-header">
            <h3 class="mb-0"><i class="fas fa-shopping-bag"></i> Checkout Pesanan</h3>
        </div>
        <div class="card-body">
            <?php if(isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
                <a href="index.php" class="btn btn-primary"><i class="fas fa-home"></i> Kembali ke Beranda</a>
            <?php elseif(isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
                <a href="keranjang.php" class="btn btn-warning"><i class="fas fa-arrow-left"></i> Kembali ke Keranjang</a>
            <?php else: ?>
                <form method="POST">
                    <div class="mb-3">
                        <label><i class="fas fa-user"></i> Nama Lengkap *</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-phone"></i> No. HP *</label>
                        <input type="text" name="no_hp" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-map-marker-alt"></i> Alamat Lengkap *</label>
                        <textarea name="alamat" class="form-control" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn-submit"><i class="fas fa-check"></i> Konfirmasi Pesanan</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>