<?php
// admin/logout.php
session_start();

// Hapus semua session admin
unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
unset($_SESSION['admin_nama']);

// Redirect ke halaman login admin
header("Location: index.php");
exit;
?>