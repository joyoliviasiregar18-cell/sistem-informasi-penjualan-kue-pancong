<?php
include "../config/koneksi.php";
?>
<!DOCTYPE html>
<html>
<head>
<title>Kue Pancong Iyang</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include "../includes/navbar.php"; ?>
<div class="container mt-4">
<div class="row">
<?php
$sql="SELECT * FROM PRODUK";
$stid=oci_parse($conn,$sql);
oci_execute($stid);
while($row=oci_fetch_assoc($stid)){
?>
<div class="col-md-3 mb-4">
<div class="card shadow">
<img src="../assets/images/<?php echo $row['GAMBAR'];?>" class="card-img-top">
<div class="card-body text-center">
<h5><?php echo $row['NAMA_PRODUK'];?></h5>
<p>Rp <?php echo $row['HARGA'];?></p>
<a href="keranjang.php?id=<?php echo $row['PRODUCT_ID'];?>" class="btn btn-success">Tambah Keranjang</a>
</div>
</div>
</div>
<?php } ?>
</div>
</div>
</body>
</html>
