
<?php
require 'config.php';

// Memastikan hanya admin yang dapat membuka halaman
need_admin();

// Menyimpan daftar status yang diperbolehkan untuk pesanan
$daftar_status = [
    'Menunggu',
    'Dikonfirmasi',
    'Selesai',
    'Dibatalkan'
];

// PROSES AJAX UBAH STATUS

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['ajax'] ?? '') === 'status'
) {
    // Mengatur format respons dari server menjadi JSON
    header('Content-Type: application/json; charset=utf-8');

    // Mengambil ID pesanan dari form dan mengubahnya menjadi integer
    $id = (int) ($_POST['id'] ?? 0);

    // Mengambil status baru yang dipilih oleh admin
    $status = $_POST['status'] ?? '';

    // Memvalidasi ID pesanan dan memastikan status termasuk daftar yang diperbolehkan
    if ($id <= 0 || !in_array($status, $daftar_status, true)) {
        // Mengirim kode HTTP 400 karena data yang dikirim tidak valid
        http_response_code(400);

        // Mengirim pesan kesalahan dalam format JSON
        echo json_encode([
            'success' => false,
            'message' => 'Data status tidak valid.'
        ]);
        exit;
    }

    try {
        // untuk memperbarui status pesanan berdasarkan ID
        $stmt = $pdo->prepare("
            UPDATE bookings
            SET status = ?
            WHERE id = ?
        ");

        // Menjalankan query dengan memasukkan status baru dan ID pesanan
        $stmt->execute([$status, $id]);

        // Memeriksa apakah ada data yang berubah setelah query dijalankan
        if ($stmt->rowCount() === 0) {
            // Jika tidak ada perubahan, memeriksa apakah ID pesanan tersedia di database
            $check = $pdo->prepare("
                SELECT id FROM bookings WHERE id = ?
            ");

            // Menjalankan pemeriksaan berdasarkan ID pesanan
            $check->execute([$id]);

            // Jika pesanan tidak ditemukan, mengirim respons bahwa data tidak tersedia
            if (!$check->fetch()) {
                http_response_code(404);

                echo json_encode([
                    'success' => false,
                    'message' => 'Pesanan tidak ditemukan.'
                ]);
                exit;
            }
        }

        // Mengirim respons JSON jika proses pembaruan berhasil
        echo json_encode([
            'success' => true,
            'message' => 'Status pesanan berhasil diperbarui.',
            'status' => $status
        ]);

    } catch (PDOException $e) {
        http_response_code(500);

        // Mengirim pesan kegagalan dalam format JSON
        echo json_encode([
            'success' => false,
            'message' => 'Gagal memperbarui status pesanan.'
        ]);
    }

    // Menghentikan proses PHP agar tidak melanjutkan ke tampilan HTML
    exit;
}


// Menangani perubahan status melalui pengiriman form POST biasa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengambil ID pesanan dan status yang dikirim melalui form
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    // Memastikan ID dan status yang dikirim memenuhi ketentuan
    if ($id > 0 && in_array($status, $daftar_status, true)) {

        // Menyiapkan query untuk memperbarui status pesanan
        $stmt = $pdo->prepare("
            UPDATE bookings
            SET status = ?
            WHERE id = ?
        ");

        // Menjalankan query pembaruan berdasarkan status dan ID pesanan
        $stmt->execute([$status, $id]);
    }

    // Mengarahkan kembali admin ke halaman pengelolaan pesanan
    header('Location: admin_bookings.php');
    exit;
}

// MENGAMBIL DATA PESANAN

// untuk mengambil data pesanan beserta informasi pelanggan,
// layanan yang dipilih, dan nama shampoo dari tabel 
$sql = "
    SELECT
        b.*,
        u.name,
        u.email,
        s.service_type,
        s.price,
        sh.name AS shampoo_name

    FROM bookings b

    JOIN users u
        ON u.id = b.user_id

    JOIN services s
        ON s.id = b.service_id

    LEFT JOIN shampoos sh
        ON sh.id = b.shampoo_id

    ORDER BY b.created_at DESC
";

// Menjalankan query untuk mengambil data pesanan dari database
$stmt = $pdo->query($sql);

// Mengambil seluruh hasil query dalam bentuk array
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);


// MENGHITUNG JUMLAH PESANAN
// Menghitung jumlah seluruh pesanan yang berhasil diambil
$total_pesanan = count($bookings);

// Menyiapkan variabel untuk menghitung jumlah pesanan berdasarkan status
$total_menunggu = 0;
$total_dikonfirmasi = 0;
$total_selesai = 0;
$total_dibatalkan = 0;

// Melakukan perulangan untuk memeriksa status setiap pesanan
foreach ($bookings as $b) {

    // Menambah jumlah pesanan apabila statusnya Menunggu
    if ($b['status'] === 'Menunggu') {
        $total_menunggu++;
    }

    // Menambah jumlah pesanan apabila statusnya Dikonfirmasi
    if ($b['status'] === 'Dikonfirmasi') {
        $total_dikonfirmasi++;
    }

    // Menambah jumlah pesanan apabila statusnya Selesai
    if ($b['status'] === 'Selesai') {
        $total_selesai++;
    }

    // Menambah jumlah pesanan apabila statusnya Dibatalkan
    if ($b['status'] === 'Dibatalkan') {
        $total_dibatalkan++;
    }
}

// HEADER

// Menentukan judul halaman dan memanggil file header
$page_title = 'Pengelolaan Pesanan';
require 'header.php';
?>

<!-- CONTAINER UTAMA HALAMAN PENGELOLAAN PESANAN -->
<div class="booking-page">

    <!-- BAGIAN JUDUL HALAMAN ADMIN -->
    <div class="page-head">

        <!-- Label yang menunjukkan bahwa halaman merupakan bagian admin -->
        <span class="eyebrow">ADMIN PANEL</span>

        <!-- Judul utama halaman -->
        <h1>Pengelolaan Pesanan</h1>

        <!-- Keterangan mengenai fungsi halaman -->
        <p>
            Kelola dan pantau seluruh pesanan pelanggan PawCare Grooming.
        </p>

    </div>

    <!-- TEMPAT MENAMPILKAN NOTIFIKASI BERHASIL ATAU GAGAL -->
    <div id="bookingNotification"
         class="booking-notification"
         role="status"
         aria-live="polite">
    </div>

    <!-- BAGIAN KARTU RINGKASAN JUMLAH PESANAN -->
    <div class="booking-stats">

        <!-- KARTU TOTAL SELURUH PESANAN -->
        <div class="booking-stat stat-total">

            <!-- Ikon untuk total pesanan -->
            <div class="booking-stat-icon">📋</div>

            <p>Total Pesanan</p>

            <!-- Menampilkan jumlah seluruh pesanan -->
            <h2 id="count-total"><?= $total_pesanan ?></h2>

            <small>Seluruh pesanan</small>
        </div>

        <!-- KARTU PESANAN YANG MASIH MENUNGGU -->
        <div class="booking-stat stat-waiting">

            <div class="booking-stat-icon">⏳</div>

            <p>Menunggu</p>

            <!-- Menampilkan jumlah pesanan dengan status Menunggu -->
            <h2 id="count-menunggu"><?= $total_menunggu ?></h2>

            <small>Perlu diproses</small>
        </div>

        <!-- KARTU PESANAN YANG SUDAH DIKONFIRMASI -->
        <div class="booking-stat stat-confirmed">

            <div class="booking-stat-icon">✓</div>

            <p>Dikonfirmasi</p>

            <!-- Menampilkan jumlah pesanan dengan status Dikonfirmasi -->
            <h2 id="count-dikonfirmasi"><?= $total_dikonfirmasi ?></h2>

            <small>Pesanan diterima</small>
        </div>

        <!-- KARTU PESANAN YANG SUDAH SELESAI -->
        <div class="booking-stat stat-completed">

            <div class="booking-stat-icon">🎉</div>

            <p>Selesai</p>

            <!-- Menampilkan jumlah pesanan dengan status Selesai -->
            <h2 id="count-selesai"><?= $total_selesai ?></h2>

            <small>Pesanan selesai</small>
        </div>

        <!-- KARTU PESANAN YANG DIBATALKAN -->
        <div class="booking-stat stat-cancelled">

            <div class="booking-stat-icon">✕</div>

            <p>Dibatalkan</p>

            <!-- Menampilkan jumlah pesanan dengan status Dibatalkan -->
            <h2 id="count-dibatalkan"><?= $total_dibatalkan ?></h2>

            <small>Pesanan dibatalkan</small>
        </div>

    </div>

    <!-- BAGIAN TABEL UNTUK MENAMPILKAN DATA PESANAN -->
    <div class="booking-table-section">

        <!-- JUDUL DAN INFORMASI JUMLAH PESANAN -->
        <div class="booking-table-heading">

            <div>
                <span class="eyebrow">DATA PELANGGAN</span>

                <h2>Daftar Pesanan Pelanggan</h2>

                <p>
                    Perbarui status pesanan melalui kolom tindakan.
                </p>
            </div>

            <!-- Menampilkan jumlah seluruh pesanan -->
            <div class="booking-total">
                <?= $total_pesanan ?> Pesanan
            </div>

        </div>

        <!-- PEMBUNGKUS TABEL PESANAN -->
        <div class="panel table-wrap booking-table-wrap">

            <table class="booking-table">

                <!-- BAGIAN KEPALA TABEL -->
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>Hewan</th>
                        <th>Layanan</th>
                        <th>Shampoo</th>
                        <th>Jadwal</th>
                        <th>Catatan</th>
                        <th>Status</th>
                        <th>Ubah Status</th>
                    </tr>
                </thead>

                <!-- BAGIAN ISI TABEL -->
                <tbody>

                    <!-- Melakukan perulangan untuk menampilkan setiap data pesanan -->
                    <?php foreach ($bookings as $b): ?>

                        <!-- Menampilkan satu baris untuk setiap pesanan -->
                        <tr data-booking-row="<?= (int) $b['id'] ?>">

                            <!-- KOLOM INFORMASI PELANGGAN -->
                            <td>

                                <!-- Menampilkan nama pelanggan -->
                                <strong><?= e($b['name']) ?></strong>

                                <!-- Menampilkan email pelanggan -->
                                <small>
                                    <?= e($b['email']) ?>
                                </small>
                            </td>

                            <!-- KOLOM INFORMASI HEWAN -->
                            <td>

                                <!-- Menampilkan nama hewan peliharaan -->
                                <strong>
                                    <?= e($b['pet_name']) ?>
                                </strong>

                                <!-- Menampilkan jenis dan ukuran hewan -->
                                <small>
                                    <?= e($b['animal']) ?> /
                                    <?= e($b['size']) ?>
                                </small>
                            </td>

                            <!-- KOLOM INFORMASI LAYANAN -->
                            <td>

                                <!-- Menampilkan jenis layanan yang dipilih -->
                                <strong>
                                    <?= e($b['service_type']) ?>
                                </strong>

                                <!-- Menampilkan harga layanan dengan format rupiah -->
                                <small>
                                    Rp<?= number_format(
                                        (float) $b['total_price'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </small>
                            </td>

                            <!-- KOLOM INFORMASI SHAMPOO -->
                            <td>

                                <!-- Menampilkan nama shampoo berdasarkan hasil JOIN database -->
                                <!-- Jika nilainya kosong, tampilkan tanda strip -->
                                <?= e(
                                    $b['shampoo_name'] ?? '-'
                                ) ?>
                            </td>

                            <!-- KOLOM JADWAL PESANAN -->
                            <td>

                                <!-- Menampilkan tanggal pemesanan -->
                                <?= e($b['booking_date']) ?>

                                <!-- Menampilkan jam pemesanan tanpa detik -->
                                <small>
                                    <?= e(
                                        substr($b['booking_time'], 0, 5)
                                    ) ?>
                                </small>
                            </td>

                            <!-- KOLOM CATATAN PELANGGAN -->
                            <td>

                                <!-- Menampilkan catatan jika tersedia -->
                                <!-- Jika catatan kosong, tampilkan tanda strip -->
                                <?= !empty($b['notes'])
                                    ? e($b['notes'])
                                    : '-' ?>
                            </td>

                            <!-- KOLOM STATUS PESANAN -->
                            <td>

                                <!-- Menampilkan status pesanan saat ini -->
                                <!-- Class CSS menyesuaikan dengan status pesanan -->
                                <span
                                    class="booking-status status-<?= strtolower($b['status']) ?>"
                                    data-status-display
                                >
                                    <?= e($b['status']) ?>
                                </span>
                            </td>

                            <!-- KOLOM UNTUK MENGUBAH STATUS PESANAN -->
                            <td>

                                <!-- Form untuk mengirim perubahan status pesanan -->
                                <form method="POST"
                                      class="booking-status-form"
                                      data-booking-id="<?= (int) $b['id'] ?>">

                                    <!-- Menyimpan ID pesanan yang akan diperbarui -->
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $b['id'] ?>"
                                    >

                                    <!-- Pilihan status pesanan -->
                                    <select
                                        name="status"
                                        class="booking-status-select"
                                    >

                                        <!-- Menampilkan seluruh pilihan status dari array daftar_status -->
                                        <?php foreach ($daftar_status as $st): ?>

                                            <option
                                                value="<?= e($st) ?>"
                                                <?= $b['status'] === $st
                                                    ? 'selected'
                                                    : '' ?>
                                            >
                                                <?= e($st) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <!-- Tombol untuk menyimpan perubahan status -->
                                    <button
                                        type="submit"
                                        class="button small booking-save-button"
                                    >
                                        Simpan
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <!-- MENAMPILKAN PESAN JIKA BELUM ADA PESANAN -->
                    <?php if (empty($bookings)): ?>

                        <tr>
                            <td colspan="8" class="booking-empty">

                                <!-- Ikon jika data pesanan masih kosong -->
                                <div>🐾</div>

                                <strong>Belum ada pesanan</strong>

                                <small>
                                    Pesanan pelanggan akan muncul di sini.
                                </small>

                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- JAVASCRIPT AJAX UNTUK MENGUBAH STATUS TANPA RELOAD HALAMAN -->
<script>

// Menjalankan kode setelah seluruh elemen HTML selesai dimuat
document.addEventListener('DOMContentLoaded', function () {

    // Mengambil seluruh form yang digunakan untuk mengubah status pesanan
    const forms = document.querySelectorAll('.booking-status-form');

    // Mengambil elemen HTML untuk menampilkan notifikasi
    const notification = document.getElementById('bookingNotification');

    // Variabel untuk menyimpan timer notifikasi
    let notificationTimer;

    // FUNGSI UNTUK MENAMPILKAN NOTIFIKASI
    function showNotification(message, success = true) {

        // Menghentikan timer notifikasi sebelumnya
        clearTimeout(notificationTimer);

        // Mengisi teks notifikasi dengan pesan yang diterima
        notification.textContent = message;

        // Menentukan class CSS berdasarkan keberhasilan proses
        notification.className =
            'booking-notification show ' +
            (success
                ? 'notification-success'
                : 'notification-error');

        // Menghilangkan notifikasi setelah 3 detik
        notificationTimer = setTimeout(function () {
            notification.classList.remove('show');
        }, 3000);
    }

    // FUNGSI UNTUK MEMBUAT CLASS CSS
    function statusClass(status) {

        return 'status-' + status.toLowerCase();
    }

    // FUNGSI UNTUK MEMPERBARUI JUMLAH PESANAN
    function updateStatistics(oldStatus, newStatus) {

        // Menghubungkan nama status dengan ID elemen ringkasan HTML
        const keyMap = {
            'Menunggu': 'menunggu',
            'Dikonfirmasi': 'dikonfirmasi',
            'Selesai': 'selesai',
            'Dibatalkan': 'dibatalkan'
        };

        // Jika status lama dan baru sama, tidak perlu memperbarui jumlah
        if (oldStatus === newStatus) return;

        // Mengambil kode status lama dan status baru
        const oldKey = keyMap[oldStatus];
        const newKey = keyMap[newStatus];

        // Mengambil elemen jumlah berdasarkan ID status
        const oldElement =
            document.getElementById('count-' + oldKey);

        const newElement =
            document.getElementById('count-' + newKey);

        // Mengurangi jumlah pada status sebelumnya
        if (oldElement) {
            oldElement.textContent = Math.max(
                0,
                Number(oldElement.textContent) - 1
            );
        }

        // Menambah jumlah pada status yang baru
        if (newElement) {
            newElement.textContent =
                Number(newElement.textContent) + 1;
        }
    }

    // MELAKUKAN PERULANGAN UNTUK SETIAP FORM STATUS PESANAN
    forms.forEach(function (form) {

        // Menangani kejadian ketika form dikirim atau tombol Simpan ditekan
        form.addEventListener('submit', async function (event) {

            // Mencegah form melakukan pengiriman biasa yang menyebabkan halaman dimuat ulang
            event.preventDefault();

            // Mengambil tombol Simpan dari form
            const button =
                form.querySelector('button[type="submit"]');

            // Mengambil pilihan status yang dipilih admin
            const select =
                form.querySelector('select[name="status"]');

            // Mengambil baris tabel tempat form berada
            const row = form.closest('tr');

            // Mengambil elemen yang menampilkan status pesanan
            const statusDisplay =
                row.querySelector('[data-status-display]');

            // Menyimpan status pesanan sebelum perubahan
            const oldStatus =
                statusDisplay.textContent.trim();

            // Mengambil status baru yang dipilih admin
            const newStatus = select.value;

            // Mencegah pengiriman berulang ketika proses masih berjalan
            if (button.disabled) return;

            // Memeriksa apakah status yang dipilih berbeda dari status sebelumnya
            if (oldStatus === newStatus) {

                // Menampilkan notifikasi jika status tidak mengalami perubahan
                showNotification(
                    'Status pesanan tidak berubah.',
                    true
                );
                return;
            }

            // Mengambil seluruh data form untuk dikirim ke server
            const formData = new FormData(form);

            // Menambahkan penanda agar PHP mengetahui bahwa permintaan berasal dari AJAX
            formData.append('ajax', 'status');

            // Menonaktifkan tombol selama proses penyimpanan berlangsung
            button.disabled = true;

            // Mengubah tulisan tombol sebagai tanda proses sedang berjalan
            button.textContent = 'Menyimpan...';

            // Menambahkan class CSS untuk menandai form sedang diproses
            form.classList.add('is-saving');

            try {

                // Mengirim data ke server menggunakan Fetch API 
                const response = await fetch(
                    window.location.href,
                    {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                // Mengubah respons server menjadi objek JSON
                const result = await response.json();

                // Memeriksa apakah respons server berhasil
                if (!response.ok || !result.success) {

                    // Menghentikan proses jika server mengembalikan kesalahan
                    throw new Error(
                        result.message ||
                        'Gagal memperbarui pesanan.'
                    );
                }

                // MEMPERBARUI TAMPILAN STATUS TANPA RELOAD

                // Mengubah teks status pada tabel sesuai respons dari server
                statusDisplay.textContent = result.status;

                // Mengubah class CSS agar tampilan menyesuaikan status yang baru
                statusDisplay.className =
                    'booking-status ' +
                    statusClass(result.status);

                // Memperbarui jumlah pesanan pada kartu ringkasan
                updateStatistics(
                    oldStatus,
                    result.status
                );

                // Menghapus class animasi sebelumnya jika masih ada
                row.classList.remove('row-updated');

                // Memicu ulang animasi CSS pada baris tabel
                void row.offsetWidth;

                // Menambahkan class animasi pada baris yang berhasil diperbarui
                row.classList.add('row-updated');

                // Menampilkan notifikasi bahwa status berhasil diperbarui
                showNotification(result.message, true);

            } catch (error) {

                // Menampilkan notifikasi jika terjadi kesalahan saat proses pembaruan
                showNotification(
                    error.message ||
                    'Terjadi kesalahan. Silakan coba lagi.',
                    false
                );

            } finally {

                // Mengaktifkan kembali tombol setelah proses selesai
                button.disabled = false;

                // Mengembalikan tulisan tombol menjadi Simpan
                button.textContent = 'Simpan';

                // Menghapus class penanda bahwa form sedang diproses
                form.classList.remove('is-saving');

            }

        });

    });

});
</script>

<?php
// Memanggil file footer 
require 'footer.php';
?>
