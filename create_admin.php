
<?php
require 'config.php';

// Menentukan email dan password untuk akun admin
$email = 'admin@pawcare.local';
$password = 'admin123';

// Mengecek apakah akun admin sudah terdaftar di database
$q = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$q->execute([$email]);

// Jika akun admin belum ditemukan, maka akun baru akan dibuat
if (!$q->fetch()) {

    // Menyiapkan perintah SQL untuk menambahkan akun admin ke tabel users
    $s = $pdo->prepare("
        INSERT INTO users (name, email, password, role)
        VALUES ('Administrator', ?, ?, 'admin')
    ");

    // Menyimpan akun admin ke database
    // Password diubah menjadi hash agar tidak disimpan dalam bentuk teks biasa
    $s->execute([
        $email,
        password_hash($password, PASSWORD_DEFAULT)
    ]);
}

// Menampilkan informasi bahwa akun admin berhasil dibuat atau sudah tersedia
echo "Admin dibuat (atau sudah ada).<br>";

// Menampilkan email akun admin
echo "Email: admin@pawcare.local<br>";

// Menampilkan password akun admin
echo "Password: admin123<br>";

// Memberikan pengingat agar file create_admin.php dihapus setelah digunakan
echo "Hapus create_admin.php setelah digunakan.";
?>
