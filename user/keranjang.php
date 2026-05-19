<?php
// keranjang.php
session_start();
require_once "config/koneksi.php";

// Gunakan koneksi dari file koneksi.php
global $conn;

if(isset($_GET['id'])){
    $_SESSION['cart'][] = $_GET['id'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <style>
        .product-card {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            background: white;
        }
        .btn-checkout {
            background: #8b5f9c;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-checkout:hover {
            background: #6b3e7d;
            color: white;
        }
        .btn-remove {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
        }
        .total-price {
            font-size: 1.2em;
            font-weight: bold;
            color: #8b5f9c;
            margin-top: 20px;
            text-align: right;
        }
    </style>
</head>
<body>
<div class="container mt-4">
    <h2><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h2>
    
    <?php
    if(!empty($_SESSION['cart'])){
        // Gunakan array_unique untuk menghindari duplikat ID
        $cart_items = array_unique($_SESSION['cart']);
        $total = 0;
        
        echo '<div class="row">';
        foreach($cart_items as $id){
            // Gunakan prepared statement untuk keamanan
            $sql = "SELECT PRODUCT_ID, PRODUCT_NAME, PRICE FROM PRODUCTS WHERE PRODUCT_ID = :id";
            $stmt = oci_parse($conn, $sql);
            oci_bind_by_name($stmt, ':id', $id);
            oci_execute($stmt);
            $row = oci_fetch_assoc($stmt);
            
            if($row){
                $harga = $row['PRICE'];
                $subtotal = $harga;
                $total += $subtotal;
                ?>
                <div class="col-md-6">
                    <div class="product-card">
                        <h4><?php echo htmlspecialchars($row['PRODUCT_NAME']); ?></h4>
                        <p>Harga: Rp <?php echo number_format($harga, 0, ',', '.'); ?></p>
                        <p>Jumlah: 1</p>
                        <p>Subtotal: Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></p>
                        <a href="hapus_cart.php?id=<?php echo $id; ?>" class="btn-remove" onclick="return confirm('Hapus item ini?')">
                            <i class="fas fa-trash"></i> Hapus
                        </a>
                    </div>
                </div>
                <?php
            }
        }
        echo '</div>';
        
        echo '<div class="total-price">';
        echo 'Total: Rp ' . number_format($total, 0, ',', '.');
        echo '</div>';
        
        echo '<div class="mt-3">';
        echo '<a href="checkout.php" class="btn-checkout"><i class="fas fa-check"></i> Checkout</a>';
        echo ' <a href="index.php" class="btn btn-secondary">Kembali Belanja</a>';
        echo '</div>';
        
    } else {
        echo '<div class="alert alert-info">';
        echo 'Keranjang kosong. <a href="index.php">Yuk, belanja sekarang!</a>';
        echo '</div>';
    }
    ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></script>
</body>
</html>