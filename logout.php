
<?php

// Memanggil file konfigurasi untuk mengakses session dan koneksi database
require 'config.php';

// Mengosongkan seluruh data pengguna yang tersimpan di dalam session
$_SESSION = [];

// Mengakhiri session pengguna agar status login tidak berlaku lagi
session_destroy();

// Mengarahkan pengguna kembali ke halaman beranda setelah logout
header('Location: index.php');

// Menghentikan eksekusi program setelah proses pengalihan halaman
exit;

?>
