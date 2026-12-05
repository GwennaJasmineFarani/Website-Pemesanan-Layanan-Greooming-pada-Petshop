
<?php
require 'config.php';

// Memastikan hanya admin yang dapat mengakses halaman ini
need_admin();

// Menentukan pilihan jenis hewan yang tersedia
$daftar_hewan = ['Kucing', 'Anjing'];

// Menentukan pilihan ukuran hewan.
$daftar_ukuran = ['Kecil', 'Sedang', 'Besar'];

// Menentukan pilihan jenis layanan grooming
$daftar_layanan = ['Mandi saja', 'Full grooming'];

// Variabel untuk menyimpan pesan kesalahan
$error = '';

/*
| AJAX STATUS AKTIF / NONAKTIF
|--------------------------------------------------------------------------
| digunakan untuk mengubah status layanan atau shampoo
| tanpa harus memuat ulang seluruh halaman.
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['ajax'] ?? '') === 'status'
) {

    header('Content-Type: application/json; charset=utf-8');

    // Mengambil jenis aksi, ID data, dan status
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $active = (int)($_POST['active'] ?? -1);

    // Menentukan tabel database yang akan diperbarui.
    $tabel = null;

    if ($aksi === 'status_layanan') {
        $tabel = 'services';
    } elseif ($aksi === 'status_shampoo') {
        $tabel = 'shampoos';
    }

    // Memvalidasi tabel, ID, dan nilai status sebelum mengubah database.
    if (!$tabel || $id <= 0 || !in_array($active, [0, 1], true)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Data tidak valid.'
        ]);
        exit;
    }

    try {
        // Memeriksa apakah data dengan ID tersebut tersedia.
        $stmt = $pdo->prepare("SELECT id FROM {$tabel} WHERE id = ?");
        $stmt->execute([$id]);

        // Jika data tidak ditemukan, kirim respons kesalahan.
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Data tidak ditemukan.'
            ]);
            exit;
        }

        // Memperbarui kolom active pada tabel yang sudah ditentukan
        $stmt = $pdo->prepare(
            "UPDATE {$tabel} SET active = ? WHERE id = ?"
        );
        $stmt->execute([$active, $id]);

        // Mengirim hasil pembaruan kembali ke JavaScript dalam format JSON.
        echo json_encode([
            'success' => true,
            'active' => $active,
            'message' => $active === 1
                ? 'Berhasil mengaktifkan data.'
                : 'Berhasil menonaktifkan data.'
        ]);
        exit;

    } catch (PDOException $e) {
        // Mengirim respons jika terjadi kesalahan database.
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan saat memperbarui status.'
        ]);
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| PROSES FORM
|--------------------------------------------------------------------------
| Bagian ini menangani penambahan, pengeditan, dan penghapusan
| data layanan grooming maupun jenis shampoo.
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengambil jenis aksi dari form yang dikirim.
    $aksi = $_POST['aksi'] ?? '';

    // TAMBAH LAYANAN
    if ($aksi === 'tambah_layanan') {

        // Mengambil data layanan dari input form.
        $animal = $_POST['animal'] ?? '';
        $size = $_POST['size'] ?? '';
        $type = $_POST['service_type'] ?? '';
        $price = (int)($_POST['price'] ?? 0);

        // Memastikan data sesuai pilihan yang tersedia dan harga lebih dari nol.
        if (
            in_array($animal, $daftar_hewan, true) &&
            in_array($size, $daftar_ukuran, true) &&
            in_array($type, $daftar_layanan, true) &&
            $price > 0
        ) {
            // Menyiapkan perintah SQL untuk menambahkan layanan baru.
            // Status active otomatis diisi 1 atau aktif.
            $stmt = $pdo->prepare("
                INSERT INTO services
                (animal, size, service_type, price, active)
                VALUES (?, ?, ?, ?, 1)
            ");

            // Menyimpan data layanan ke database.
            $stmt->execute([$animal, $size, $type, $price]);

            // Mengarahkan kembali ke halaman setelah berhasil menambahkan data.
            header('Location: admin_services.php?success=layanan');
            exit;
        } else {
            // Menampilkan pesan jika data yang dimasukkan tidak valid.
            $error = 'Data layanan tidak valid. Periksa kembali isian kamu.';
        }
    }

    // EDIT LAYANAN
    elseif ($aksi === 'edit_layanan') {

        // Mengambil ID dan data layanan yang akan diperbarui.
        $id = (int)($_POST['id'] ?? 0);
        $animal = $_POST['animal'] ?? '';
        $size = $_POST['size'] ?? '';
        $type = $_POST['service_type'] ?? '';
        $price = (int)($_POST['price'] ?? 0);

        // Memvalidasi ID, jenis hewan, ukuran, layanan, dan harga.
        if (
            $id > 0 &&
            in_array($animal, $daftar_hewan, true) &&
            in_array($size, $daftar_ukuran, true) &&
            in_array($type, $daftar_layanan, true) &&
            $price > 0
        ) {
            // Menyiapkan query untuk memperbarui data layanan berdasarkan ID.
            $stmt = $pdo->prepare("
                UPDATE services
                SET animal = ?, size = ?, service_type = ?, price = ?
                WHERE id = ?
            ");

            // Menjalankan proses pembaruan data.
            $stmt->execute([$animal, $size, $type, $price, $id]);

            // Kembali ke halaman pengelolaan setelah berhasil.
            header('Location: admin_services.php?success=edit_layanan');
            exit;
        } else {
            // Pesan kesalahan jika data yang diedit tidak valid.
            $error = 'Data layanan tidak valid.';
        }
    }

    // HAPUS LAYANAN
    elseif ($aksi === 'hapus_layanan') {

        // Mengambil ID layanan yang akan dihapus.
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            $error = 'ID layanan tidak valid.';
        } else {
            try {
                // Memeriksa apakah layanan sudah pernah digunakan dalam pesanan.
                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM bookings
                    WHERE service_id = ?
                ");

                $stmt->execute([$id]);

                // Mengambil jumlah pesanan yang menggunakan layanan tersebut.
                $jumlah = (int)$stmt->fetchColumn();

                if ($jumlah > 0) {
                    // Mencegah penghapusan layanan yang masih digunakan oleh pesanan.
                    $error = 'Layanan tidak bisa dihapus karena sudah digunakan dalam pesanan.';
                } else {
                    // Menghapus layanan jika tidak memiliki hubungan dengan pesanan.
                    $stmt = $pdo->prepare("
                        DELETE FROM services WHERE id = ?
                    ");

                    $stmt->execute([$id]);

                    // Mengarahkan kembali setelah penghapusan berhasil.
                    header('Location: admin_services.php?success=hapus_layanan');
                    exit;
                }
            } catch (PDOException $e) {
                // Menampilkan pesan jika penghapusan gagal.
                $error = 'Gagal menghapus layanan.';
            }
        }
    }

    // TAMBAH SHAMPOO
    elseif ($aksi === 'tambah_shampoo') {

        // Mengambil nama, deskripsi, dan biaya tambahan shampoo.
        // trim() menghapus spasi di awal dan akhir input.
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (int)($_POST['extra_price'] ?? 0);

        // Memastikan nama tidak kosong dan biaya tambahan tidak negatif.
        if ($name === '' || $price < 0) {
            $error = 'Nama shampoo dan biaya tambahan harus valid.';
        } else {
            try {
                // Menyiapkan query untuk menambahkan shampoo baru.
                // Shampoo baru otomatis memiliki status aktif.
                $stmt = $pdo->prepare("
                    INSERT INTO shampoos
                    (name, description, extra_price, active)
                    VALUES (?, ?, ?, 1)
                ");

                // Menyimpan data shampoo ke database.
                $stmt->execute([$name, $description, $price]);

                // Kembali ke halaman setelah shampoo berhasil ditambahkan.
                header('Location: admin_services.php?success=shampoo');
                exit;
            } catch (PDOException $e) {
                // Menangani kemungkinan nama shampoo sudah digunakan atau kesalahan database.
                $error = 'Nama shampoo sudah digunakan atau terjadi kesalahan.';
            }
        }
    }

    // EDIT SHAMPOO
    elseif ($aksi === 'edit_shampoo') {

        // Mengambil ID dan data shampoo yang akan diperbarui.
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (int)($_POST['extra_price'] ?? 0);

        // Memastikan ID valid, nama tidak kosong, dan biaya tidak negatif.
        if ($id <= 0 || $name === '' || $price < 0) {
            $error = 'Data shampoo tidak valid.';
        } else {
            try {
                // Menyiapkan query untuk memperbarui data shampoo berdasarkan ID.
                $stmt = $pdo->prepare("
                    UPDATE shampoos
                    SET name = ?, description = ?, extra_price = ?
                    WHERE id = ?
                ");

                // Menjalankan proses pembaruan data shampoo.
                $stmt->execute([$name, $description, $price, $id]);

                // Kembali ke halaman setelah data berhasil diperbarui.
                header('Location: admin_services.php?success=edit_shampoo');
                exit;
            } catch (PDOException $e) {
                // Menangani kesalahan ketika memperbarui data.
                $error = 'Nama shampoo sudah digunakan atau terjadi kesalahan.';
            }
        }
    }

    // HAPUS SHAMPOO
    elseif ($aksi === 'hapus_shampoo') {

        // Mengambil ID shampoo yang akan dihapus.
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            $error = 'ID shampoo tidak valid.';
        } else {
            try {
                // Memeriksa apakah shampoo pernah digunakan dalam pesanan.
                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM bookings
                    WHERE shampoo_id = ?
                ");

                $stmt->execute([$id]);

                // Mengambil jumlah pesanan yang menggunakan shampoo tersebut.
                $jumlah = (int)$stmt->fetchColumn();

                if ($jumlah > 0) {
                    // Mencegah penghapusan shampoo yang masih digunakan oleh pesanan.
                    $error = 'Shampoo tidak bisa dihapus karena sudah digunakan dalam pesanan.';
                } else {
                    // Menghapus shampoo jika belum digunakan dalam pesanan.
                    $stmt = $pdo->prepare("
                        DELETE FROM shampoos WHERE id = ?
                    ");

                    $stmt->execute([$id]);

                    // Kembali ke halaman setelah penghapusan berhasil.
                    header('Location: admin_services.php?success=hapus_shampoo');
                    exit;
                }
            } catch (PDOException $e) {
                // Menampilkan pesan jika penghapusan gagal.
                $error = 'Gagal menghapus shampoo.';
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| AMBIL DATA
|--------------------------------------------------------------------------
| Mengambil seluruh data layanan dan shampoo dari database
| untuk ditampilkan pada tabel pengelolaan.
*/

// Mengambil seluruh data layanan dan mengurutkannya berdasarkan hewan, ukuran, dan jenis layanan.
$services = $pdo->query("
    SELECT * FROM services
    ORDER BY animal, size, service_type
")->fetchAll();

// Mengambil seluruh data shampoo dan mengurutkannya berdasarkan nama.
$shampoos = $pdo->query("
    SELECT * FROM shampoos
    ORDER BY name
")->fetchAll();

/*
|--------------------------------------------------------------------------
| RINGKASAN
|--------------------------------------------------------------------------
| Menghitung jumlah seluruh layanan dan shampoo serta jumlah
| data yang berstatus aktif.
*/

// Menghitung jumlah seluruh layanan dan shampoo.
$total_layanan = count($services);
$total_shampoo = count($shampoos);

// Menginisialisasi penghitung data aktif.
$layanan_aktif = 0;
$shampoo_aktif = 0;

// Menghitung jumlah layanan yang statusnya aktif.
foreach ($services as $s) {
    if ((int)$s['active'] === 1) {
        $layanan_aktif++;
    }
}

// Menghitung jumlah shampoo yang statusnya aktif.
foreach ($shampoos as $s) {
    if ((int)$s['active'] === 1) {
        $shampoo_aktif++;
    }
}

// Menentukan judul halaman dan memanggil header.
$page_title = 'Pengelolaan Layanan';
require 'header.php';

// Menyimpan pesan sukses berdasarkan aksi yang berhasil dilakukan.
$notifikasi = [
    'layanan' => 'Layanan grooming berhasil ditambahkan.',
    'edit_layanan' => 'Layanan grooming berhasil diperbarui.',
    'hapus_layanan' => 'Layanan grooming berhasil dihapus.',
    'shampoo' => 'Jenis shampoo berhasil ditambahkan.',
    'edit_shampoo' => 'Data shampoo berhasil diperbarui.',
    'hapus_shampoo' => 'Jenis shampoo berhasil dihapus.'
];

// Mengambil pesan sukses berdasarkan parameter success pada URL.
$pesan_sukses = $notifikasi[$_GET['success'] ?? ''] ?? '';
?>

<!-- HALAMAN UTAMA PENGELOLAAN LAYANAN -->
<div class="service-page">

    <!-- JUDUL HALAMAN -->
    <div class="service-heading">
        <div>
            <span class="service-eyebrow">ADMIN PANEL</span>
            <h1>Pengelolaan Layanan</h1>
            <p>Atur layanan grooming dan pilihan shampoo untuk pelanggan PawCare.</p>
        </div>

        <div class="service-heading-icon">🐾</div>
    </div>

    <!-- NOTIFIKASI -->
    <!-- Menampilkan pesan berhasil atau pesan kesalahan kepada admin. -->
    <div id="serviceNotification"
         class="service-notification"
         aria-live="polite">

        <?php if ($pesan_sukses): ?>
            <span>✓ <?= e($pesan_sukses) ?></span>
        <?php elseif ($error): ?>
            <span><?= e($error) ?></span>
        <?php endif; ?>

    </div>

    <!-- RINGKASAN -->
    <!-- Menampilkan jumlah layanan dan shampoo beserta jumlah yang aktif. -->
    <div class="service-summary">

        <div class="service-summary-card">
            <div class="summary-icon">✂️</div>
            <div>
                <p>Total Layanan Grooming</p>
                <h2 id="totalLayanan"><?= $total_layanan ?></h2>
                <small>
                    <span id="layananAktif"><?= $layanan_aktif ?></span>
                    layanan aktif
                </small>
            </div>
        </div>

        <div class="service-summary-card">
            <div class="summary-icon">🧴</div>
            <div>
                <p>Total Jenis Shampoo</p>
                <h2 id="totalShampoo"><?= $total_shampoo ?></h2>
                <small>
                    <span id="shampooAktif"><?= $shampoo_aktif ?></span>
                    shampoo aktif
                </small>
            </div>
        </div>

    </div>

    <!-- LAYANAN GROOMING -->
    <section class="service-section">

        <div class="service-section-heading">
            <div>
                <span class="service-eyebrow">DAFTAR PERAWATAN</span>
                <h2>Layanan Grooming</h2>
                <p>Tambahkan dan atur jenis layanan grooming yang tersedia.</p>
            </div>
        </div>

        <!-- FORM TAMBAH LAYANAN -->
        <!-- Admin mengisi jenis hewan, ukuran, jenis layanan, dan harga. -->
        <div class="service-panel">

            <h3>＋ Tambah Layanan Grooming</h3>

            <form method="POST" class="service-form">
                <!-- Menentukan bahwa form ini menjalankan aksi tambah layanan. -->
                <input type="hidden" name="aksi" value="tambah_layanan">

                <div class="service-form-grid">

                    <div>
                        <label>Jenis Hewan</label>
                        <select name="animal" required>
                            <option value="">Pilih Hewan</option>

                            <?php foreach ($daftar_hewan as $v): ?>
                                <option value="<?= e($v) ?>">
                                    <?= e($v) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label>Ukuran Hewan</label>
                        <select name="size" required>
                            <option value="">Pilih Ukuran</option>

                            <?php foreach ($daftar_ukuran as $v): ?>
                                <option value="<?= e($v) ?>">
                                    <?= e($v) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label>Jenis Layanan</label>
                        <select name="service_type" required>
                            <option value="">Pilih Layanan</option>

                            <?php foreach ($daftar_layanan as $v): ?>
                                <option value="<?= e($v) ?>">
                                    <?= e($v) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label>Harga (Rp)</label>
                        <input type="number" name="price" min="1"
                               placeholder="75000" required>
                    </div>

                </div>

                <button class="service-primary-button" type="submit">
                    + Tambah Layanan
                </button>
            </form>

        </div>

        <!-- TABEL LAYANAN -->
        <!-- Menampilkan seluruh data layanan yang tersimpan di database. -->
        <div class="service-table-panel">

            <div class="service-table-heading">
                <h3>Daftar Layanan</h3>
                <span><?= $total_layanan ?> data</span>
            </div>

            <div class="service-table-scroll">

                <table class="service-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Hewan</th>
                            <th>Ukuran</th>
                            <th>Layanan</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($services as $i => $s): ?>

                        <!-- Setiap baris mewakili satu data layanan. -->
                        <tr data-service-row>

                            <td><?= $i + 1 ?></td>
                            <td><?= e($s['animal']) ?></td>
                            <td><?= e($s['size']) ?></td>
                            <td><?= e($s['service_type']) ?></td>

                            <td class="service-price">
                                Rp<?= number_format((int)$s['price'], 0, ',', '.') ?>
                            </td>

                            <td>
                                <!-- Menampilkan status aktif atau nonaktif layanan. -->
                                <span
                                    class="service-status <?= (int)$s['active'] === 1 ? 'is-active' : 'is-inactive' ?>"
                                    data-status-badge
                                    data-active="<?= (int)$s['active'] ?>"
                                >
                                    <?= (int)$s['active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>

                            <td>
                                <div class="service-actions">

                                    <!-- FORM EDIT LAYANAN -->
                                    <!-- Elemen details digunakan untuk membuka dan menutup form edit. -->
                                    <details class="service-edit-details">
                                        <summary>Edit</summary>

                                        <form method="POST" class="service-edit-form">

                                            <!-- Menentukan aksi edit layanan. -->
                                            <input type="hidden" name="aksi"
                                                   value="edit_layanan">

                                            <!-- Menyimpan ID layanan yang akan diedit. -->
                                            <input type="hidden" name="id"
                                                   value="<?= (int)$s['id'] ?>">

                                            <label>Jenis Hewan</label>
                                            <select name="animal" required>
                                                <?php foreach ($daftar_hewan as $v): ?>
                                                    <option value="<?= e($v) ?>"
                                                        <?= $s['animal'] === $v ? 'selected' : '' ?>>
                                                        <?= e($v) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <label>Ukuran</label>
                                            <select name="size" required>
                                                <?php foreach ($daftar_ukuran as $v): ?>
                                                    <option value="<?= e($v) ?>"
                                                        <?= $s['size'] === $v ? 'selected' : '' ?>>
                                                        <?= e($v) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <label>Jenis Layanan</label>
                                            <select name="service_type" required>
                                                <?php foreach ($daftar_layanan as $v): ?>
                                                    <option value="<?= e($v) ?>"
                                                        <?= $s['service_type'] === $v ? 'selected' : '' ?>>
                                                        <?= e($v) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <label>Harga (Rp)</label>
                                            <input type="number" name="price"
                                                   min="1"
                                                   value="<?= (int)$s['price'] ?>"
                                                   required>

                                            <button class="service-primary-button" type="submit">
                                                Simpan Perubahan
                                            </button>
                                        </form>
                                    </details>

                                    <!-- FORM AKTIF / NONAKTIF LAYANAN -->
                                    <!-- Status dikirim melalui AJAX agar halaman tidak perlu dimuat ulang. -->
                                    <form method="POST" class="service-status-form">

                                        <input type="hidden" name="aksi"
                                               value="status_layanan">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$s['id'] ?>">

                                        <!-- Jika aktif, tombol akan mengirim nilai 0.
                                             Jika nonaktif, tombol akan mengirim nilai 1. -->
                                        <input type="hidden" name="active"
                                               value="<?= (int)$s['active'] === 1 ? 0 : 1 ?>">

                                        <button
                                            type="submit"
                                            class="service-toggle-button <?= (int)$s['active'] === 1 ? 'turn-off' : 'turn-on' ?>"
                                        >
                                            <?= (int)$s['active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>

                                    <!-- FORM HAPUS LAYANAN -->
                                    <!-- Konfirmasi ditampilkan sebelum admin menghapus data. -->
                                    <form method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus layanan ini?')">

                                        <input type="hidden" name="aksi"
                                               value="hapus_layanan">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$s['id'] ?>">

                                        <button type="submit"
                                                class="service-delete-button"
                                                title="Hapus layanan"
                                                aria-label="Hapus layanan">

                                            <!-- SVG digunakan untuk menampilkan ikon tempat sampah. -->
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                 width="18"
                                                 height="18"
                                                 viewBox="0 0 24 24"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 stroke-width="1.8"
                                                 stroke-linecap="round"
                                                 stroke-linejoin="round">

                                                <path d="M3 6h18"></path>
                                                <path d="M8 6V4h8v2"></path>
                                                <path d="M19 6l-1 14H6L5 6"></path>
                                                <path d="M10 11v5"></path>
                                                <path d="M14 11v5"></path>

                                            </svg>

                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <!-- Pesan jika belum ada layanan yang tersimpan. -->
                    <?php if (empty($services)): ?>
                        <tr>
                            <td colspan="7" class="service-empty">
                                Belum ada layanan grooming.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>
                </table>

            </div>
        </div>

    </section>

    <!-- PENGELOLAAN SHAMPOO -->
    <section class="service-section shampoo-section">

        <div class="service-section-heading">
            <div>
                <span class="service-eyebrow">PILIHAN PERAWATAN</span>
                <h2>Pengelolaan Jenis Shampoo</h2>
                <p>Atur pilihan shampoo, kegunaan, dan biaya tambahan.</p>
            </div>
        </div>

        <!-- FORM TAMBAH SHAMPOO -->
        <!-- Admin dapat menambahkan nama shampoo, biaya, dan kegunaannya. -->
        <div class="service-panel">

            <h3>＋ Tambah Jenis Shampoo</h3>

            <form method="POST" class="service-form">

                <input type="hidden" name="aksi" value="tambah_shampoo">

                <div class="service-form-grid shampoo-form-grid">

                    <div>
                        <label>Nama Shampoo</label>
                        <input type="text" name="name"
                               placeholder="Contoh: Shampoo Anti Kutu"
                               maxlength="100" required>
                    </div>

                    <div>
                        <label>Biaya Tambahan (Rp)</label>
                        <input type="number" name="extra_price"
                               min="0" value="0" required>
                    </div>

                </div>

                <div class="service-description-field">
                    <label>Deskripsi / Kegunaan</label>
                    <textarea name="description" rows="3"
                              placeholder="Jelaskan kegunaan shampoo..."></textarea>
                </div>

                <button class="service-primary-button" type="submit">
                    + Tambah Shampoo
                </button>

            </form>

        </div>

        <!-- TABEL SHAMPOO -->
        <!-- Menampilkan seluruh pilihan shampoo yang tersedia. -->
        <div class="service-table-panel">

            <div class="service-table-heading">
                <h3>Daftar Jenis Shampoo</h3>
                <span><?= $total_shampoo ?> data</span>
            </div>

            <div class="service-table-scroll">

                <table class="service-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Shampoo</th>
                            <th>Kegunaan</th>
                            <th>Biaya Tambahan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($shampoos as $i => $s): ?>

                        <!-- Setiap baris mewakili satu jenis shampoo. -->
                        <tr data-shampoo-row>

                            <td><?= $i + 1 ?></td>
                            <td><strong><?= e($s['name']) ?></strong></td>
                            <td><?= e($s['description'] ?: '-') ?></td>

                            <td class="service-price">
                                <?= (int)$s['extra_price'] === 0
                                    ? 'Gratis'
                                    : 'Rp' . number_format((int)$s['extra_price'], 0, ',', '.') ?>
                            </td>

                            <td>
                                <!-- Menampilkan status aktif atau nonaktif shampoo. -->
                                <span
                                    class="service-status <?= (int)$s['active'] === 1 ? 'is-active' : 'is-inactive' ?>"
                                    data-status-badge
                                    data-active="<?= (int)$s['active'] ?>"
                                >
                                    <?= (int)$s['active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>

                            <td>
                                <div class="service-actions">

                                    <!-- FORM EDIT SHAMPOO -->
                                    <details class="service-edit-details">
                                        <summary>Edit</summary>

                                        <form method="POST" class="service-edit-form">

                                            <input type="hidden" name="aksi"
                                                   value="edit_shampoo">

                                            <input type="hidden" name="id"
                                                   value="<?= (int)$s['id'] ?>">

                                            <label>Nama Shampoo</label>
                                            <input type="text" name="name"
                                                   value="<?= e($s['name']) ?>"
                                                   maxlength="100" required>

                                            <label>Deskripsi / Kegunaan</label>
                                            <textarea name="description"
                                                      rows="3"><?= e($s['description']) ?></textarea>

                                            <label>Biaya Tambahan (Rp)</label>
                                            <input type="number" name="extra_price"
                                                   min="0"
                                                   value="<?= (int)$s['extra_price'] ?>"
                                                   required>

                                            <button class="service-primary-button" type="submit">
                                                Simpan Perubahan
                                            </button>
                                        </form>
                                    </details>

                                    <!-- FORM AKTIF / NONAKTIF SHAMPOO -->
                                    <form method="POST" class="service-status-form">

                                        <input type="hidden" name="aksi"
                                               value="status_shampoo">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$s['id'] ?>">

                                        <input type="hidden" name="active"
                                               value="<?= (int)$s['active'] === 1 ? 0 : 1 ?>">

                                        <button
                                            type="submit"
                                            class="service-toggle-button <?= (int)$s['active'] === 1 ? 'turn-off' : 'turn-on' ?>"
                                        >
                                            <?= (int)$s['active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>

                                    <!-- FORM HAPUS SHAMPOO -->
                                    <form method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus shampoo ini?')">

                                        <input type="hidden" name="aksi"
                                               value="hapus_shampoo">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$s['id'] ?>">

                                        <button type="submit"
                                                class="service-delete-button"
                                                title="Hapus shampoo"
                                                aria-label="Hapus shampoo">

                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                 width="18"
                                                 height="18"
                                                 viewBox="0 0 24 24"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 stroke-width="1.8"
                                                 stroke-linecap="round"
                                                 stroke-linejoin="round">

                                                <path d="M3 6h18"></path>
                                                <path d="M8 6V4h8v2"></path>
                                                <path d="M19 6l-1 14H6L5 6"></path>
                                                <path d="M10 11v5"></path>
                                                <path d="M14 11v5"></path>

                                            </svg>

                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <!-- Pesan jika belum ada shampoo yang tersimpan. -->
                    <?php if (empty($shampoos)): ?>
                        <tr>
                            <td colspan="6" class="service-empty">
                                Belum ada jenis shampoo.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>
                </table>

            </div>
        </div>

    </section>

</div>

<script>
// Menjalankan JavaScript setelah halaman selesai dimuat.
document.addEventListener('DOMContentLoaded', function () {

    // Mengambil elemen untuk menampilkan notifikasi.
    const notification = document.getElementById('serviceNotification');

    // Fungsi untuk menampilkan pesan berhasil atau gagal.
    function showNotification(message, isError = false) {

        // Mengisi elemen notifikasi dengan pesan.
        notification.textContent = message;
        notification.className = 'service-notification show';

        // Menambahkan kelas error jika pesan merupakan kesalahan.
        if (isError) {
            notification.classList.add('error');
        }

        // Menghapus timer notifikasi sebelumnya jika masih berjalan.
        clearTimeout(window.serviceNotificationTimer);

        // Menyembunyikan notifikasi setelah 3,5 detik.
        window.serviceNotificationTimer = setTimeout(function () {
            notification.classList.remove('show');
        }, 3500);
    }

    // Fungsi untuk memperbarui jumlah layanan dan shampoo yang aktif.
    function updateSummary() {

        // Mengambil semua status layanan.
        const serviceBadges = document.querySelectorAll(
            '[data-service-row] [data-status-badge]'
        );

        // Mengambil semua status shampoo.
        const shampooBadges = document.querySelectorAll(
            '[data-shampoo-row] [data-status-badge]'
        );

        // Menghitung jumlah layanan yang aktif.
        const activeServices = [...serviceBadges].filter(
            badge => badge.dataset.active === '1'
        ).length;

        // Menghitung jumlah shampoo yang aktif.
        const activeShampoos = [...shampooBadges].filter(
            badge => badge.dataset.active === '1'
        ).length;

        // Memperbarui angka ringkasan pada halaman.
        document.getElementById('layananAktif').textContent = activeServices;
        document.getElementById('shampooAktif').textContent = activeShampoos;
    }

    // AJAX STATUS
    // Memilih semua form yang digunakan untuk mengubah status aktif/nonaktif.
    document.querySelectorAll('.service-status-form').forEach(function (form) {

        // Menjalankan fungsi ketika form dikirim.
        form.addEventListener('submit', async function (event) {

            // Mencegah form melakukan pengiriman biasa yang memuat ulang halaman.
            event.preventDefault();

            // Mengambil tombol dan teks awal tombol.
            const button = form.querySelector('button[type="submit"]');
            const originalText = button.textContent;

            // Mengambil seluruh data form untuk dikirim ke server.
            const formData = new FormData(form);

            // Menambahkan penanda bahwa permintaan ini menggunakan AJAX.
            formData.append('ajax', 'status');

            // Menonaktifkan tombol sementara proses berlangsung.
            button.disabled = true;
            button.textContent = 'Memproses...';

            try {

                // Mengirim permintaan POST ke halaman yang sama tanpa reload.
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                // Membaca respons server dalam format JSON.
                const result = await response.json();

                // Memeriksa apakah permintaan berhasil.
                if (!response.ok || !result.success) {
                    throw new Error(
                        result.message || 'Gagal memperbarui status.'
                    );
                }

                // Mengubah status yang diterima menjadi angka.
                const active = Number(result.active);

                // Mengambil label status pada baris data yang sedang diubah.
                const badge = form.closest('tr').querySelector(
                    '[data-status-badge]'
                );

                // Memperbarui nilai status dan tulisan pada halaman.
                badge.dataset.active = String(active);
                badge.textContent = active === 1 ? 'Aktif' : 'Nonaktif';

                // Mengubah kelas tampilan sesuai status terbaru.
                badge.classList.toggle('is-active', active === 1);
                badge.classList.toggle('is-inactive', active === 0);

                // Mengubah nilai input agar tombol berikutnya menjalankan kebalikan status.
                const activeInput = form.querySelector(
                    'input[name="active"]'
                );

                activeInput.value = active === 1 ? '0' : '1';

                // Mengubah teks tombol sesuai status terbaru.
                button.textContent = active === 1
                    ? 'Nonaktifkan'
                    : 'Aktifkan';

                // Mengubah tampilan tombol sesuai status.
                button.classList.toggle('turn-off', active === 1);
                button.classList.toggle('turn-on', active === 0);

                // Memperbarui jumlah layanan atau shampoo aktif.
                updateSummary();

                // Memberikan animasi pada baris data yang baru diperbarui.
                const row = form.closest('tr');

                row.classList.remove('service-row-updated');
                void row.offsetWidth;
                row.classList.add('service-row-updated');

                // Menampilkan pesan hasil pembaruan.
                showNotification(result.message);

            } catch (error) {

                // Mengembalikan teks tombol jika terjadi kesalahan.
                button.textContent = originalText;

                // Menampilkan pesan kesalahan.
                showNotification(
                    error.message || 'Terjadi kesalahan.',
                    true
                );

            } finally {
                // Mengaktifkan tombol kembali setelah proses selesai.
                button.disabled = false;
            }
        });
    });

    // MENUTUP MENU EDIT LAIN
    // Memastikan hanya satu form edit yang terbuka pada satu waktu.
    document.querySelectorAll('.service-edit-details').forEach(function (details) {

        // Mendeteksi ketika menu edit dibuka atau ditutup.
        details.addEventListener('toggle', function () {

            if (details.open) {

                // Menutup menu edit lainnya ketika salah satu menu dibuka.
                document.querySelectorAll('.service-edit-details').forEach(function (other) {

                    if (other !== details) {
                        other.open = false;
                    }

                });
            }
        });
    });

});
</script>

<?php
// Memanggil footer sebagai penutup halaman.
require 'footer.php';
?>
