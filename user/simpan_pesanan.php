<?php
session_start();
include "../config/koneksi.php";

$db = db();
$conn = $db->getConnection();

// ambil user login
$user_id = $_SESSION['user_id'] ?? 1; // default kalau belum ada

// hitung total
$total = 0;
foreach ($_SESSION['cart'] as $PRODUCT_ID) {
    $total += 10000; // sementara
}

// =====================
// INSERT TRANSAKSI
// =====================
$sql = "INSERT INTO TRANSACTION_DETAILS
        (TRANSACTION_ID, TRANSACTION_DATE, TOTAL_AMOUNT, USER_ID)
        VALUES (trans_seq.NEXTVAL, SYSDATE, :total, :user_id)
        RETURNING TRANSACTION_ID INTO :id";

$stid = oci_parse($conn, $sql);

oci_bind_by_name($stid, ":total", $total);
oci_bind_by_name($stid, ":user_id", $user_id);
oci_bind_by_name($stid, ":id", $id_transaksi, 10);

$exec = oci_execute($stid, OCI_NO_AUTO_COMMIT);

if (!$exec) {
    $e = oci_error($stid);
    echo "Error transaksi: " . $e['message'];
    oci_rollback($conn);
    exit;
}

// =====================
// INSERT DETAIL
// =====================
foreach ($_SESSION['cart'] as $PRODUCT_ID) {

    $sql2 = "INSERT INTO TRANSACTION_DETAILS 
             (DETAIL_ID, TRANSACTION_ID, PRODUCT_ID, QUANTITY, PRICE)
             VALUES (detail_seq.NEXTVAL, :id_transaksi, :PRODUCT_ID, 1, 10000)";

    $stid2 = oci_parse($conn, $sql2);

    oci_bind_by_name($stid2, ":id_transaksi", $id_transaksi);
    oci_bind_by_name($stid2, ":PRODUCT_ID", $PRODUCT_ID);

    $exec2 = oci_execute($stid2, OCI_NO_AUTO_COMMIT);

    if (!$exec2) {
        $e = oci_error($stid2);
        echo "Error detail: " . $e['message'];
        oci_rollback($conn);
        exit;
    }
}

// =====================
// COMMIT
// =====================
oci_commit($conn);

// kosongkan cart
unset($_SESSION['cart']);

echo "Pesanan berhasil disimpan!";
?>