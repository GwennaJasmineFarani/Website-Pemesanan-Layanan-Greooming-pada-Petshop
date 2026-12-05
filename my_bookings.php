
<?php
require 'config.php';

// Memastikan pengguna sudah login sebelum membuka halaman pesanan
need_login();

// Mengambil riwayat pesanan milik pelanggan yang sedang login
$q = $pdo->prepare("
    SELECT
        b.*,
        s.service_type,
        sh.name AS shampoo_name
    FROM bookings b
    JOIN services s ON s.id = b.service_id
    LEFT JOIN shampoos sh ON sh.id = b.shampoo_id
    WHERE b.user_id = ?
    ORDER BY b.booking_date DESC, b.booking_time DESC
");

// Menjalankan query berdasarkan ID pengguna yang tersimpan di session
$q->execute([$_SESSION['user']['id']]);

// Mengambil seluruh hasil query dalam bentuk array asosiatif
$rows = $q->fetchAll(PDO::FETCH_ASSOC);

// Menentukan judul halaman
$page_title = 'Pesanan Saya';

// Memanggil header yang berisi navigasi website
require 'header.php';
?>

<!-- Bagian judul dan deskripsi halaman riwayat pesanan -->
<div class="page-head">
    <span class="eyebrow">RIWAYAT</span>
    <h1>Pesanan Saya</h1>
    <p>Pantau jadwal dan status layanan grooming hewan kesayanganmu.</p>
</div>

<!-- Menampilkan pesan jika pengguna baru saja berhasil membuat pesanan -->
<?php if (isset($_GET['created'])): ?>
    <div class="success">
        Pemesanan berhasil dikirim. Terima kasih telah menggunakan PawCare!
    </div>
<?php endif; ?>

<!-- Panel yang membungkus tabel riwayat pesanan -->
<div class="panel table-wrap">

    <table>
        <!-- Bagian judul kolom tabel -->
        <thead>
            <tr>
                <th>Hewan</th>
                <th>Layanan</th>
                <th>Shampoo</th>
                <th>Jadwal</th>
                <th>Rincian Biaya</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

            <!-- Melakukan perulangan untuk menampilkan setiap data pesanan -->
            <?php foreach ($rows as $r): ?>

                <?php
                    $groomingPrice = (float)$r['service_price'];
                    $shampooPrice = (float)$r['shampoo_price'];
                    $totalPrice = (float)$r['total_price'];
                ?>

                <tr>

                    <!-- Menampilkan nama, jenis, dan ukuran hewan -->
                    <td>
                        <strong><?= e($r['pet_name']) ?></strong>
                        <small>
                            <?= e($r['animal'] . ' • ' . $r['size']) ?>
                        </small>
                    </td>

                    <!-- Menampilkan jenis layanan grooming yang dipilih -->
                    <td>
                        <?= e($r['service_type']) ?>
                    </td>

                    <!-- Menampilkan nama shampoo dan harga tambahannya -->
                    <td>
                        <?= e($r['shampoo_name'] ?? 'Tidak tersedia') ?>
                        <small>
                            Rp<?= number_format($shampooPrice, 0, ',', '.') ?>
                        </small>
                    </td>

                    <!-- Menampilkan tanggal dan waktu pemesanan -->
                    <td>
                        <!-- Mengubah format tanggal menjadi hari-bulan-tahun -->
                        <?= e(date('d-m-Y', strtotime($r['booking_date']))) ?>
                        <small>
                            <!-- Mengambil bagian jam dan menit dari waktu pemesanan -->
                            <?= e(substr($r['booking_time'], 0, 5)) ?>
                        </small>
                    </td>

                    <!-- Menampilkan total dan rincian biaya pemesanan -->
                    <td>
                        <strong>
                            <!-- Menampilkan total biaya dalam format Rupiah -->
                            Rp<?= number_format($totalPrice, 0, ',', '.') ?>
                        </strong>

                        <!-- Menampilkan harga layanan grooming -->
                        <small>
                            Grooming:
                            Rp<?= number_format($groomingPrice, 0, ',', '.') ?>
                        </small>

                        <!-- Menampilkan harga tambahan shampoo -->
                        <small>
                            Shampoo:
                            Rp<?= number_format($shampooPrice, 0, ',', '.') ?>
                        </small>
                    </td>

                    <!-- Menampilkan status pesanan pelanggan -->
                    <td>
                        <span class="status">
                            <?= e($r['status']) ?>
                        </span>
                    </td>

                </tr>

            <!-- Mengakhiri perulangan data pesanan -->
            <?php endforeach; ?>

            <!-- Memeriksa apakah pelanggan belum memiliki riwayat pesanan -->
            <?php if (!$rows): ?>

                <tr>
                    <!-- Menampilkan pesan jika data pesanan masih kosong -->
                    <td colspan="6" style="text-align:center; padding:30px;">
                        Belum ada pesanan.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>
    </table>

</div>

<?php
// Memanggil footer yang berisi informasi bagian bawah website
require 'footer.php';
?>
